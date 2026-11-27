<?php

namespace app\service;

use app\model\User as UserModel;
use think\facade\Db;

/**
 * 统一积分变动服务
 * 所有涉及积分的操作都必须走这里：
 *   可用积分 = USER_SCORE_TOTAL - USER_SCORE_USED
 *   加分 -> USER_SCORE_TOTAL 增加；扣分 -> USER_SCORE_USED 增加
 *   每次变动写 bx_score 流水（score 正负、balance 为变动后可用积分）
 * 调用方需自行包裹事务（Db::startTrans / commit / rollback）
 */
class ScoreService
{
    /**
     * @param int    $uid    用户ID
     * @param int    $delta  变动值，正=加分，负=扣分
     * @param string $type   login / activity / exchange / refund / admin 等
     * @param string $remark 说明
     * @param int    $relId  关联ID
     * @return int 变动后可用积分
     * @throws \RuntimeException 用户不存在或可用积分不足
     */
    public static function change($uid, $delta, $type, $remark = '', $relId = 0): int
    {
        $uid   = (int)$uid;
        $delta = (int)$delta;
        if ($uid <= 0 || $delta === 0) {
            throw new \RuntimeException('积分参数错误');
        }

        $user = Db::name('user')->where('id', $uid)->lock(true)->find();
        if (!$user) {
            throw new \RuntimeException('用户不存在');
        }

        $total     = (int)($user['USER_SCORE_TOTAL'] ?? 0);
        $used      = (int)($user['USER_SCORE_USED'] ?? 0);
        $available = $total - $used;

        if ($delta > 0) {
            $total += $delta;
        } else {
            $cost = abs($delta);
            if ($available < $cost) {
                throw new \RuntimeException('可用积分不足');
            }
            $used += $cost;
        }

        Db::name('user')->where('id', $uid)->update([
            'USER_SCORE_TOTAL' => $total,
            'USER_SCORE_USED'  => $used,
            'edit_time'        => time(),
        ]);

        $balance = $total - $used;

        Db::name('score')->insert([
            'user_id'  => $uid,
            'openid'   => $user['USER_OPENID'] ?? '',
            'score'    => $delta,
            'balance'  => $balance,
            'type'     => $type,
            'remark'   => $remark,
            'rel_id'   => $relId,
            'add_time' => time(),
        ]);

        return $balance;
    }

    /**
     * 退回积分：扣减 USER_SCORE_USED（不虚增总积分），写正向流水
     * 用于订单取消等撤销消费的场景，调用方需自行包裹事务
     */
    public static function refund($uid, $amount, $type = 'refund', $remark = '', $relId = 0): int
    {
        $uid    = (int)$uid;
        $amount = abs((int)$amount);
        if ($uid <= 0 || $amount === 0) {
            throw new \RuntimeException('积分参数错误');
        }

        $user = Db::name('user')->where('id', $uid)->lock(true)->find();
        if (!$user) {
            throw new \RuntimeException('用户不存在');
        }

        $total = (int)($user['USER_SCORE_TOTAL'] ?? 0);
        $used  = (int)($user['USER_SCORE_USED'] ?? 0);
        $used  = max(0, $used - $amount);

        Db::name('user')->where('id', $uid)->update([
            'USER_SCORE_USED' => $used,
            'edit_time'       => time(),
        ]);

        $balance = $total - $used;

        Db::name('score')->insert([
            'user_id'  => $uid,
            'openid'   => $user['USER_OPENID'] ?? '',
            'score'    => $amount,
            'balance'  => $balance,
            'type'     => $type,
            'remark'   => $remark,
            'rel_id'   => $relId,
            'add_time' => time(),
        ]);

        return $balance;
    }

    /** 读取可用积分 */
    public static function available($uid): int
    {
        $user = Db::name('user')->where('id', $uid)->find();
        return $user ? UserModel::availableScore($user) : 0;
    }
}
