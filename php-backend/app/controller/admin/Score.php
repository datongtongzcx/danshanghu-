<?php

namespace app\controller\admin;

use app\service\ScoreService;
use think\facade\Db;
use think\facade\Log;

/** 积分流水 + 后台调整积分 */
class Score extends Base
{
    public function list()
    {
        $p     = $this->params();
        $page  = max(1, (int)($p['page'] ?? 1));
        $limit = min(50, max(1, (int)($p['limit'] ?? 10)));

        $where = [];
        if (($p['user_id'] ?? '') !== '') {
            $where[] = ['user_id', '=', (int)$p['user_id']];
        }
        if (trim((string)($p['type'] ?? '')) !== '') {
            $where[] = ['type', '=', (string)$p['type']];
        }

        $total = Db::name('score')->where($where)->count();
        $list  = Db::name('score')->where($where)
            ->order('id', 'desc')->page($page, $limit)->select();

        return $this->page($list, $total, $page, $limit);
    }

    /** 手动调整积分：结合 USER_SCORE_TOTAL / USER_SCORE_USED 并写 bx_score 流水 */
    public function adjust()
    {
        $p     = $this->params();
        $uid   = (int)($p['user_id'] ?? 0);
        $delta = (int)($p['score'] ?? 0);
        if ($uid <= 0 || $delta === 0) {
            return $this->fail('参数错误');
        }

        Db::startTrans();
        try {
            $balance = ScoreService::change(
                $uid,
                $delta,
                'admin',
                (string)($p['remark'] ?? '后台调整积分'),
                0
            );
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            Log::error('[admin/score] adjust fail: ' . $e->getMessage());
            return $this->fail('调整失败：' . $e->getMessage());
        }

        $this->writeLog('score/adjust', 'admin/score/adjust', $p);
        return $this->ok(['balance' => $balance], 'ok');
    }
}
