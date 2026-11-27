<?php

namespace app\controller;

use app\model\Fav as FavModel;

class Fav extends Base
{
    public function add()
    {
        $uid = $this->userId();
        if (!$uid) {
            return $this->fail('未登录');
        }

        $p       = $this->params();
        $favType = trim((string)($p['fav_type'] ?? ''));
        $favId   = (int)($p['fav_id'] ?? 0);
        if ($favType === '' || $favId <= 0) {
            return $this->fail('参数错误');
        }

        $where = [
            ['user_id',  '=', $uid],
            ['fav_type', '=', $favType],
            ['fav_id',   '=', $favId],
        ];

        $exists = FavModel::where($where)->find();
        if ($exists) {
            return $this->ok(['fav_id' => $exists['id']], 'ok');
        }

        try {
            $id = FavModel::insertGetId([
                'user_id'  => $uid,
                'openid'   => $this->openid(),
                'fav_type' => $favType,
                'fav_id'   => $favId,
                'add_time' => time(),
            ]);
        } catch (\Throwable $e) {
            $exists = FavModel::where($where)->find();
            return $this->ok(['fav_id' => $exists['id'] ?? 0], 'ok');
        }

        return $this->ok(['fav_id' => $id], 'ok');
    }

    public function cancel()
    {
        $uid = $this->userId();
        if (!$uid) {
            return $this->fail('未登录');
        }

        $p       = $this->params();
        $favType = trim((string)($p['fav_type'] ?? ''));
        $favId   = (int)($p['fav_id'] ?? 0);
        if ($favType === '' || $favId <= 0) {
            return $this->fail('参数错误');
        }

        FavModel::where('user_id', $uid)
            ->where('fav_type', $favType)
            ->where('fav_id', $favId)
            ->delete();

        return $this->ok([], 'ok');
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
        $favType = trim((string)($p['fav_type'] ?? ''));
        if ($favType !== '') {
            $where[] = ['fav_type', '=', $favType];
        }

        $total = FavModel::where($where)->count();
        $list  = FavModel::where($where)
            ->order('id', 'desc')
            ->page($page, $limit)
            ->select();

        return $this->page($list, $total, $page, $limit);
    }
}
