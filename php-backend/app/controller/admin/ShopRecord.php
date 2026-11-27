<?php

namespace app\controller\admin;

use app\model\ShopRecord as ShopRecordModel;
use think\facade\Db;
use think\facade\Log;

class ShopRecord extends Base
{
    /** 采集记录分页列表（支持 status / user_id / keyword 筛选） */
    public function list()
    {
        $p     = $this->params();
        $page  = max(1, (int)($p['page'] ?? 1));
        $limit = min(50, max(1, (int)($p['limit'] ?? 10)));

        $where = [];
        if (($p['status'] ?? '') !== '') {
            $where[] = ['status', '=', (int)$p['status']];
        }
        if (($p['user_id'] ?? '') !== '') {
            $where[] = ['user_id', '=', (int)$p['user_id']];
        }
        $keyword = trim((string)($p['keyword'] ?? ''));
        if ($keyword !== '') {
            $where[] = ['shop_name|phone', 'like', '%' . $keyword . '%'];
        }

        $total = ShopRecordModel::where($where)->count();
        $rows  = ShopRecordModel::where($where)
            ->order('id', 'desc')
            ->page($page, $limit)
            ->select()
            ->toArray();

        foreach ($rows as &$item) {
            $item['add_time_desc'] = $item['add_time'] ? date('Y-m-d H:i', $item['add_time']) : '';
            $item['media']        = Db::name('shop_media')->where('record_id', $item['id'])->select()->toArray();
        }
        unset($item);

        return $this->page($rows, $total, $page, $limit);
    }

    /** 审核详情：含媒体与提交用户 */
    public function detail()
    {
        $p  = $this->params();
        $id = (int)($p['id'] ?? 0);
        if ($id <= 0) {
            return $this->fail('缺少 id');
        }

        $record = Db::name('shop_record')->where('id', $id)->find();
        if (!$record) {
            return $this->fail('记录不存在');
        }

        $record['media'] = Db::name('shop_media')->where('record_id', $id)->select()->toArray();
        $record['user']  = Db::name('user')->where('id', $record['user_id'])
            ->field('id,USER_NAME,USER_MOBILE')->find() ?: [];

        return $this->ok($record);
    }

    /**
     * 审核：通过 -> 给用户加余额(USER_BALANCE) + 记 bx_score 流水 + 生成待打款单；
     *       驳回 -> 必须填写驳回原因
     */
    public function audit()
    {
        $p      = $this->params();
        $id     = (int)($p['id'] ?? 0);
        $status = (int)($p['status'] ?? -1);
        $reason = trim((string)($p['reject_reason'] ?? ''));

        if ($id <= 0 || !in_array($status, [1, 2], true)) {
            return $this->fail('参数错误');
        }
        if ($status === 2 && $reason === '') {
            return $this->fail('请填写驳回原因');
        }

        Db::startTrans();
        try {
            $record = Db::name('shop_record')->where('id', $id)->lock(true)->find();
            if (!$record) {
                Db::rollback();
                return $this->fail('采集记录不存在');
            }
            if ((int)$record['status'] !== 0) {
                Db::rollback();
                return $this->fail('该记录已审核');
            }

            $affected = Db::name('shop_record')
                ->where('id', $id)
                ->where('status', 0)
                ->update([
                    'status'        => $status,
                    'reject_reason' => $status === 2 ? $reason : '',
                    'audit_time'    => time(),
                    'edit_time'     => time(),
                ]);
            if (!$affected) {
                Db::rollback();
                return $this->fail('该记录已审核');
            }

            if ($status === 1) {
                $uid    = (int)$record['user_id'];
                $reward = (int)($p['score'] ?? ($record['score'] ?? 0));
                if ($reward <= 0) {
                    $reward = (int)(Db::name('setup')->where('key', 'shop_score')->value('value') ?: 10);
                }

                $user = Db::name('user')->where('id', $uid)->lock(true)->find();
                if ($user) {
                    $balance = (float)$user['USER_BALANCE'] + $reward;
                    Db::name('user')->where('id', $uid)->update([
                        'USER_BALANCE' => $balance,
                        'edit_time'    => time(),
                    ]);

                    // 记录 bx_score 流水（余额发放）
                    Db::name('score')->insert([
                        'user_id'  => $uid,
                        'openid'   => $user['USER_OPENID'] ?? '',
                        'score'    => $reward,
                        'balance'  => $balance,
                        'type'     => 'shop_record',
                        'remark'   => '采集审核通过-发放余额',
                        'rel_id'   => $id,
                        'add_time' => time(),
                    ]);

                    // 生成财务打款单（待打款），复制用户收款信息
                    $withdrawId = Db::name('withdraw')->insertGetId([
                        'user_id'     => $uid,
                        'openid'      => $user['USER_OPENID'] ?? '',
                        'record_id'   => $id,
                        'pay_type'    => (int)($user['PAY_TYPE'] ?? 0),
                        'pay_account' => $user['PAY_ACCOUNT'] ?? '',
                        'pay_name'    => $user['PAY_NAME'] ?? '',
                        'amount'      => $reward,
                        'status'      => 0,
                        'remark'      => '',
                        'add_time'    => time(),
                        'edit_time'   => time(),
                    ]);

                    Db::name('shop_record')->where('id', $id)->update(['withdraw_id' => $withdrawId]);
                }
            }

            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            Log::error('[admin/shop] audit fail: ' . $e->getMessage());
            return $this->fail('审核失败，请稍后重试');
        }

        $this->writeLog('shop/audit', 'admin/shop/audit', $p);
        return $this->ok([], 'ok');
    }

    /** 删除采集记录：事务内同时删除 bx_shop_media 媒体记录，并写日志 */
    public function delete()
    {
        $p  = $this->params();
        $id = (int)($p['id'] ?? 0);
        if ($id <= 0) {
            return $this->fail('缺少 id');
        }

        Db::startTrans();
        try {
            $record = Db::name('shop_record')->where('id', $id)->lock(true)->find();
            if (!$record) {
                Db::rollback();
                return $this->fail('采集记录不存在');
            }

            Db::name('shop_record')->where('id', $id)->delete();
            Db::name('shop_media')->where('record_id', $id)->delete();

            $this->writeLog('shop/delete', 'admin/shop/delete', ['id' => $id]);

            Db::commit();
            return $this->ok([], 'ok');
        } catch (\Throwable $e) {
            Db::rollback();
            Log::error('[admin/shop] delete fail: ' . $e->getMessage());
            return $this->fail('删除失败，请稍后重试');
        }
    }

    /** 财务打款列表：关联用户昵称，支持 status 筛选（0待打款 1已打款） */
    public function withdrawList()
    {
        $p     = $this->params();
        $page  = max(1, (int)($p['page'] ?? 1));
        $limit = min(50, max(1, (int)($p['limit'] ?? 10)));

        $where = [];
        if (($p['status'] ?? '') !== '') {
            $where[] = ['w.status', '=', (int)$p['status']];
        }

        $total = Db::name('withdraw')->alias('w')
            ->leftJoin('user u', 'u.id = w.user_id')
            ->where($where)->count();

        $list = Db::name('withdraw')->alias('w')
            ->leftJoin('user u', 'u.id = w.user_id')
            ->where($where)
            ->field('w.*, u.USER_NAME as user_name')
            ->order('w.id', 'desc')
            ->page($page, $limit)
            ->select()
            ->toArray();

        foreach ($list as &$item) {
            $item['add_time_desc'] = $item['add_time'] ? date('Y-m-d H:i', $item['add_time']) : '';
        }
        unset($item);

        return $this->page($list, $total, $page, $limit);
    }

    /** 标记打款：线下转账后改为已打款，并扣减用户余额(USER_BALANCE)，记 bx_score 流水 */
    public function markPaid()
    {
        $p  = $this->params();
        $id = (int)($p['id'] ?? 0);
        if ($id <= 0) {
            return $this->fail('缺少 id');
        }

        Db::startTrans();
        try {
            $wd = Db::name('withdraw')->where('id', $id)->lock(true)->find();
            if (!$wd) {
                Db::rollback();
                return $this->fail('打款记录不存在');
            }
            if ((int)$wd['status'] !== 0) {
                Db::rollback();
                return $this->fail('该记录已打款');
            }

            $uid    = (int)$wd['user_id'];
            $amount = (float)$wd['amount'];

            $user = Db::name('user')->where('id', $uid)->lock(true)->find();
            if ($user) {
                $balance = (float)$user['USER_BALANCE'] - $amount;
                if ($balance < 0) {
                    $balance = 0;
                }
                Db::name('user')->where('id', $uid)->update([
                    'USER_BALANCE' => $balance,
                    'edit_time'    => time(),
                ]);

                Db::name('score')->insert([
                    'user_id'  => $uid,
                    'openid'   => $user['USER_OPENID'] ?? '',
                    'score'    => -$amount,
                    'balance'  => $balance,
                    'type'     => 'withdraw',
                    'remark'   => '财务线下打款-扣减余额',
                    'rel_id'   => $id,
                    'add_time' => time(),
                ]);
            }

            Db::name('withdraw')->where('id', $id)->update([
                'status'    => 1,
                'edit_time' => time(),
            ]);

            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            Log::error('[admin/shop] markPaid fail: ' . $e->getMessage());
            return $this->fail('操作失败，请稍后重试');
        }

        return $this->ok([], 'ok');
    }
}
