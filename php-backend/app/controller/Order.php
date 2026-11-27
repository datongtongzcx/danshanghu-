<?php

namespace app\controller;

use app\model\Order as OrderModel;
use app\service\ScoreService;
use think\facade\Db;
use think\facade\Log;

/**
 * bx_order.status：0=待发货 1=已发货 9=取消
 */
class Order extends Base
{
    /** 兑换下单：扣库存、扣积分（写流水）、生成订单 */
    public function create()
    {
        $uid    = $this->userId();
        $openid = $this->openid();
        if (!$uid) {
            return $this->fail('未登录');
        }

        $p             = $this->params();
        $goodsId       = (int)($p['goods_id'] ?? 0);
        $num           = (int)($p['num'] ?? 0);
        $contactName   = trim((string)($p['contact_name'] ?? ''));
        $contactMobile = trim((string)($p['contact_mobile'] ?? ''));
        $contactAddr   = trim((string)($p['contact_addr'] ?? ''));

        if ($goodsId <= 0 || $num <= 0) {
            return $this->fail('参数错误');
        }
        if ($contactName === '' || $contactMobile === '' || $contactAddr === '') {
            return $this->fail('请填写收货信息');
        }

        Db::startTrans();
        try {
            $goods = Db::name('goods')->where('id', $goodsId)
                ->where('GOODS_STATUS', 1)->lock(true)->find();
            if (!$goods) {
                Db::rollback();
                return $this->fail('商品不存在或已下架');
            }
            if ((int)$goods['stock'] < $num) {
                Db::rollback();
                return $this->fail('库存不足');
            }

            $scorePrice = (int)$goods['score_price'];
            $totalScore = $scorePrice * $num;

            $affected = Db::name('goods')->where('id', $goodsId)
                ->where('stock', '>=', $num)
                ->dec('stock', $num)
                ->inc('sold_cnt', $num)
                ->update();
            if (!$affected) {
                Db::rollback();
                return $this->fail('库存不足');
            }

            // 扣可用积分并写 bx_score 流水（负分）
            ScoreService::change($uid, -$totalScore, 'exchange', '积分兑换：' . $goods['GOODS_TITLE']);

            $picArr   = json_decode($goods['GOODS_PIC'] ?? '', true) ?: [];
            $first    = $picArr[0] ?? '';
            $goodsPic = is_array($first) ? (string)($first['url'] ?? '') : (string)$first;

            $orderNo = date('YmdHis') . str_pad((string)mt_rand(0, 999999), 6, '0', STR_PAD_LEFT);

            $orderId = Db::name('order')->insertGetId([
                'order_no'       => $orderNo,
                'user_id'        => $uid,
                'openid'         => $openid,
                'goods_id'       => $goodsId,
                'goods_title'    => $goods['GOODS_TITLE'],
                'goods_pic'      => substr($goodsPic, 0, 255),
                'score_price'    => $scorePrice,
                'num'            => $num,
                'total_score'    => $totalScore,
                'contact_name'   => $contactName,
                'contact_mobile' => $contactMobile,
                'contact_addr'   => $contactAddr,
                'status'         => 0,
                'express_no'     => '',
                'remark'         => '',
                'add_time'       => time(),
                'edit_time'      => time(),
            ]);

            Db::commit();
            return $this->ok([
                'order_id'    => $orderId,
                'order_no'    => $orderNo,
                'total_score' => $totalScore,
            ], 'ok');
        } catch (\Throwable $e) {
            Db::rollback();
            Log::error('[order] create fail: ' . $e->getMessage());
            return $this->fail('兑换失败：' . $e->getMessage());
        }
    }

    public function list()
    {
        $uid = $this->userId();
        if (!$uid) {
            return $this->fail('未登录');
        }

        $p     = $this->params();
        $page  = max(1, (int)($p['page'] ?? 1));
        $limit = min(50, max(1, (int)($p['limit'] ?? 10)));

        $where = [['user_id', '=', $uid]];

        $total = OrderModel::where($where)->count();
        $list  = OrderModel::where($where)
            ->order('id', 'desc')
            ->page($page, $limit)
            ->select();

        return $this->page($list, $total, $page, $limit);
    }

    public function detail()
    {
        $uid = $this->userId();
        if (!$uid) {
            return $this->fail('未登录');
        }

        $p  = $this->params();
        $id = (int)($p['id'] ?? 0);
        if ($id <= 0) {
            return $this->fail('缺少订单id');
        }

        $order = OrderModel::where('id', $id)->where('user_id', $uid)->find();
        if (!$order) {
            return $this->fail('订单不存在');
        }

        return $this->ok($order);
    }

    /** 取消订单：仅待发货(0)可取消，回滚库存/销量/积分 */
    public function cancel()
    {
        $uid = $this->userId();
        if (!$uid) {
            return $this->fail('未登录');
        }

        $p  = $this->params();
        $id = (int)($p['id'] ?? 0);
        if ($id <= 0) {
            return $this->fail('缺少订单id');
        }

        Db::startTrans();
        try {
            $order = Db::name('order')->where('id', $id)
                ->where('user_id', $uid)->lock(true)->find();
            if (!$order) {
                Db::rollback();
                return $this->fail('订单不存在');
            }
            if ((int)$order['status'] !== 0) {
                Db::rollback();
                return $this->fail('当前订单不可取消');
            }

            $num        = (int)$order['num'];
            $totalScore = (int)$order['total_score'];

            Db::name('goods')->where('id', $order['goods_id'])
                ->inc('stock', $num)
                ->dec('sold_cnt', $num)
                ->update();

            // 退回积分并写 bx_score 流水（正分）
            ScoreService::refund($uid, $totalScore, 'refund', '订单取消退回积分：' . $order['order_no'], $id);

            Db::name('order')->where('id', $id)->update([
                'status'    => 9,
                'edit_time' => time(),
            ]);

            Db::commit();
            return $this->ok([], 'ok');
        } catch (\Throwable $e) {
            Db::rollback();
            Log::error('[order] cancel fail: ' . $e->getMessage());
            return $this->fail('取消失败：' . $e->getMessage());
        }
    }
}
