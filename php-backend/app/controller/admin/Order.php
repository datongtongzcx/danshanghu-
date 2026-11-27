<?php

namespace app\controller\admin;

use app\service\ScoreService;
use think\facade\Db;
use think\facade\Log;

/**
 * 订单管理
 * bx_order.status：0=待发货 1=已发货 9=取消（按已建表字段定义）
 * 发货即把状态置 1；完成用于管理员确认已收货（当前表仅定义 0/1/9，finish 仅做确认记录）
 */
class Order extends Base
{
    public function list()
    {
        $p     = $this->params();
        $page  = max(1, (int)($p['page'] ?? 1));
        $limit = min(50, max(1, (int)($p['limit'] ?? 10)));

        $where = [];
        if (($p['status'] ?? '') !== '') {
            $where[] = ['status', '=', (int)$p['status']];
        }
        $orderNo = trim((string)($p['order_no'] ?? ''));
        if ($orderNo !== '') {
            $where[] = ['order_no', '=', $orderNo];
        }

        $total = Db::name('order')->where($where)->count();
        $list  = Db::name('order')->where($where)
            ->order('id', 'desc')->page($page, $limit)->select();

        return $this->page($list, $total, $page, $limit);
    }

    public function detail()
    {
        $p  = $this->params();
        $id = (int)($p['id'] ?? 0);
        if ($id <= 0) {
            return $this->fail('缺少 id');
        }

        $order = Db::name('order')->where('id', $id)->find();
        if (!$order) {
            return $this->fail('订单不存在');
        }
        return $this->ok($order);
    }

    /** 发货：填 express_no，status 0 -> 1 */
    public function ship()
    {
        $p         = $this->params();
        $id        = (int)($p['id'] ?? 0);
        $expressNo = trim((string)($p['express_no'] ?? ''));
        if ($id <= 0 || $expressNo === '') {
            return $this->fail('缺少订单id或快递单号');
        }

        $order = Db::name('order')->where('id', $id)->find();
        if (!$order) {
            return $this->fail('订单不存在');
        }
        if ((int)$order['status'] !== 0) {
            return $this->fail('仅待发货订单可发货');
        }

        Db::name('order')->where('id', $id)->update([
            'express_no' => $expressNo,
            'status'     => 1,
            'edit_time'  => time(),
        ]);

        $this->writeLog('order/ship', 'admin/order/ship', $p);
        return $this->ok([], 'ok');
    }

    /**
     * 完成：当前表 status 仅定义 0/1/9，发货(1)即终态。
     * 这里作为管理员"确认收货/完成"的操作记录，只更新 edit_time + 日志，不改变状态。
     * 若需独立"完成态"，请为 bx_order.status 增加枚举值并同步前端。
     */
    public function finish()
    {
        $p  = $this->params();
        $id = (int)($p['id'] ?? 0);
        if ($id <= 0) {
            return $this->fail('缺少 id');
        }

        $order = Db::name('order')->where('id', $id)->find();
        if (!$order) {
            return $this->fail('订单不存在');
        }
        if ((int)$order['status'] !== 1) {
            return $this->fail('仅已发货订单可确认完成');
        }

        Db::name('order')->where('id', $id)->update(['edit_time' => time()]);

        $this->writeLog('order/finish', 'admin/order/finish', $p);
        return $this->ok([], 'ok');
    }

    /** 后台取消：status -> 9，回滚库存/销量/积分 */
    public function cancel()
    {
        $p  = $this->params();
        $id = (int)($p['id'] ?? 0);
        if ($id <= 0) {
            return $this->fail('缺少 id');
        }

        Db::startTrans();
        try {
            $order = Db::name('order')->where('id', $id)->lock(true)->find();
            if (!$order) {
                Db::rollback();
                return $this->fail('订单不存在');
            }
            if ((int)$order['status'] === 9) {
                Db::rollback();
                return $this->fail('订单已取消');
            }

            $num        = (int)$order['num'];
            $totalScore = (int)$order['total_score'];

            Db::name('goods')->where('id', $order['goods_id'])
                ->inc('stock', $num)
                ->dec('sold_cnt', $num)
                ->update();

            if ($totalScore !== 0) {
                ScoreService::refund(
                    $order['user_id'],
                    $totalScore,
                    'refund',
                    '后台取消订单退回积分：' . $order['order_no'],
                    $id
                );
            }

            Db::name('order')->where('id', $id)->update([
                'status'    => 9,
                'edit_time' => time(),
            ]);

            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            Log::error('[admin/order] cancel fail: ' . $e->getMessage());
            return $this->fail('取消失败：' . $e->getMessage());
        }

        $this->writeLog('order/cancel', 'admin/order/cancel', $p);
        return $this->ok([], 'ok');
    }
}
