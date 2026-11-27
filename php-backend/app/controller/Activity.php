<?php

namespace app\controller;

use app\model\Activity as ActivityModel;
use app\model\ActivityJoin as ActivityJoinModel;
use app\service\ScoreService;
use think\facade\Db;
use think\facade\Log;

class Activity extends Base
{
    /** 活动列表：仅 ACTIVITY_STATUS=1 */
    public function list()
    {
        $p     = $this->params();
        $page  = max(1, (int)($p['page'] ?? 1));
        $limit = min(50, max(1, (int)($p['limit'] ?? 10)));

        $where = [['ACTIVITY_STATUS', '=', 1]];

        $total = ActivityModel::where($where)->count();
        $list  = ActivityModel::where($where)
            ->order('ACTIVITY_SORT', 'desc')
            ->order('id', 'desc')
            ->page($page, $limit)
            ->select();

        return $this->page($list, $total, $page, $limit);
    }

    /** 活动详情：ACTIVITY_OBJ 解码后返回 */
    public function detail()
    {
        $p  = $this->params();
        $id = (int)($p['id'] ?? 0);
        if ($id <= 0) {
            return $this->fail('缺少 id');
        }

        $activity = ActivityModel::where('id', $id)
            ->where('ACTIVITY_STATUS', 1)
            ->find();
        if (!$activity) {
            return $this->fail('活动不存在或已下架');
        }

        $data = $activity->toArray();
        $data['ACTIVITY_OBJ'] = json_decode($data['ACTIVITY_OBJ'] ?? '', true) ?: [];
        $data['ACTIVITY_PIC'] = json_decode($data['ACTIVITY_PIC'] ?? '', true) ?: [];

        return $this->ok($data);
    }

    /**
     * 报名：事务内插报名记录、join_cnt+1、按 score_reward 发积分并写流水
     */
    public function join()
    {
        $uid    = $this->userId();
        $openid = $this->openid();
        if (!$uid) {
            return $this->fail('未登录');
        }

        $p        = $this->params();
        $id       = (int)($p['id'] ?? 0);
        $formData = $p['form_data'] ?? [];
        if ($id <= 0) {
            return $this->fail('缺少活动id');
        }

        $activity = ActivityModel::where('id', $id)
            ->where('ACTIVITY_STATUS', 1)
            ->find();
        if (!$activity) {
            return $this->fail('活动不存在或已下架');
        }

        // 0=待审 1=通过 都算已报名，9=驳回 可重新报名
        $exists = ActivityJoinModel::where('activity_id', $id)
            ->where('user_id', $uid)
            ->whereIn('status', [0, 1])
            ->find();
        if ($exists) {
            return $this->fail('请勿重复报名');
        }

        $joinLimit = (int)$activity['join_limit'];
        if ($joinLimit > 0 && (int)$activity['join_cnt'] >= $joinLimit) {
            return $this->fail('报名人数已满');
        }

        $reward   = (int)$activity['score_reward'];
        $formJson = is_array($formData)
            ? json_encode($formData, JSON_UNESCAPED_UNICODE)
            : (string)$formData;

        Db::startTrans();
        try {
            $joinId = Db::name('activity_join')->insertGetId([
                'activity_id' => $id,
                'user_id'     => $uid,
                'openid'      => $openid,
                'form_data'   => $formJson,
                'status'      => 1,
                'remark'      => '',
                'add_time'    => time(),
                'audit_time'  => 0,
            ]);

            Db::name('activity')->where('id', $id)->inc('join_cnt')->update();

            if ($reward !== 0) {
                ScoreService::change(
                    $uid,
                    $reward,
                    'activity',
                    '参与活动奖励积分：' . $activity['ACTIVITY_TITLE'],
                    $joinId
                );
            }

            Db::commit();
            return $this->ok(['join_id' => $joinId, 'score' => $reward], 'ok');
        } catch (\Throwable $e) {
            Db::rollback();
            Log::error('[activity] join fail: ' . $e->getMessage());
            return $this->fail('报名失败：' . $e->getMessage());
        }
    }

    /** 我的报名记录 */
    public function myJoin()
    {
        $uid = $this->userId();
        if (!$uid) {
            return $this->fail('未登录');
        }

        $p     = $this->params();
        $page  = max(1, (int)($p['page'] ?? 1));
        $limit = min(50, max(1, (int)($p['limit'] ?? 10)));

        $where = [['user_id', '=', $uid]];

        $total = ActivityJoinModel::where($where)->count();
        $list  = ActivityJoinModel::where($where)
            ->order('id', 'desc')
            ->page($page, $limit)
            ->select()
            ->toArray();

        $ids    = array_unique(array_column($list, 'activity_id'));
        $titles = $ids
            ? ActivityModel::whereIn('id', $ids)->column('ACTIVITY_TITLE', 'id')
            : [];

        foreach ($list as &$item) {
            $item['activity_title'] = $titles[$item['activity_id']] ?? '';
            $item['form_data']      = json_decode($item['form_data'] ?? '', true) ?: [];
        }
        unset($item);

        return $this->page($list, $total, $page, $limit);
    }
}
