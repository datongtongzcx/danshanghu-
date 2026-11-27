<?php

namespace app\controller\admin;

use app\model\User as UserModel;
use app\service\ScoreService;
use think\facade\Db;
use think\facade\Log;

/** 用户管理：列表/详情/禁用启用/调整积分 */
class User extends Base
{
    public function list()
    {
        $p     = $this->params();
        $page  = max(1, (int)($p['page'] ?? 1));
        $limit = min(50, max(1, (int)($p['limit'] ?? 10)));

        $where = [];
        if (($p['USER_STATUS'] ?? '') !== '') {
            $where[] = ['USER_STATUS', '=', (int)$p['USER_STATUS']];
        }
        $keyword = trim((string)($p['keyword'] ?? ''));
        if ($keyword !== '') {
            $where[] = ['USER_NAME|USER_MOBILE|USER_OPENID', 'like', '%' . $keyword . '%'];
        }

        $total = Db::name('user')->where($where)->count();
        $list  = Db::name('user')->where($where)
            ->field('id, USER_OPENID, USER_NAME, USER_MOBILE, USER_STATUS, USER_SCORE_TOTAL, USER_SCORE_USED, add_time')
            ->order('id', 'desc')
            ->page($page, $limit)
            ->select()
            ->toArray();

        foreach ($list as &$item) {
            $item['score'] = UserModel::availableScore($item);
        }
        unset($item);

        return $this->page($list, $total, $page, $limit);
    }

    public function detail()
    {
        $p  = $this->params();
        $id = (int)($p['id'] ?? 0);
        if ($id <= 0) {
            return $this->fail('缺少 id');
        }

        $user = Db::name('user')->where('id', $id)->find();
        if (!$user) {
            return $this->fail('用户不存在');
        }
        return $this->ok(UserModel::format($user));
    }

    /** 禁用 / 启用：USER_STATUS 0=待审 1=正常 8=未通过 9=禁用 */
    public function setStatus()
    {
        $p  = $this->params();
        $id = (int)($p['id'] ?? 0);
        if ($id <= 0 || !Db::name('user')->where('id', $id)->find()) {
            return $this->fail('用户不存在');
        }

        Db::name('user')->where('id', $id)->update([
            'USER_STATUS' => (int)($p['USER_STATUS'] ?? 0),
            'edit_time'   => time(),
        ]);

        $this->writeLog('user/status', 'admin/user/set_status', $p);
        return $this->ok([], 'ok');
    }

    /** 调整积分：结合 USER_SCORE_TOTAL / USER_SCORE_USED 并写 bx_score 流水 */
    public function adjustScore()
    {
        $p     = $this->params();
        $uid   = (int)($p['id'] ?? 0);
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
            Log::error('[admin/user] adjustScore fail: ' . $e->getMessage());
            return $this->fail('调整失败：' . $e->getMessage());
        }

        $this->writeLog('user/adjust_score', 'admin/user/adjust_score', $p);
        return $this->ok(['balance' => $balance], 'ok');
    }
}
