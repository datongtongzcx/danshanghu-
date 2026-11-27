<?php

namespace app\controller;

use app\model\Score as ScoreModel;
use app\model\User as UserModel;
use think\facade\Db;

class Score extends Base
{
    /** 我的积分流水 */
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

        $total = ScoreModel::where($where)->count();
        $list  = ScoreModel::where($where)
            ->order('id', 'desc')
            ->page($page, $limit)
            ->select();

        return $this->page($list, $total, $page, $limit);
    }

    /** 积分排行榜：按可用积分 USER_SCORE_TOTAL - USER_SCORE_USED 排序 */
    public function rank()
    {
        $p     = $this->params();
        $limit = min(100, max(1, (int)($p['limit'] ?? 20)));

        $list = Db::name('user')
            ->field('id, USER_NAME, USER_MOBILE, USER_SCORE_TOTAL, USER_SCORE_USED')
            ->orderRaw('(USER_SCORE_TOTAL - USER_SCORE_USED) DESC, id ASC')
            ->limit($limit)
            ->select()
            ->toArray();

        foreach ($list as &$item) {
            $item['score'] = UserModel::availableScore($item);
        }
        unset($item);

        return $this->ok($list);
    }
}
