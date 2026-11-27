<?php

namespace app\controller\admin;

use think\facade\Db;

class Log extends Base
{
    /** 操作日志：按 id desc，支持 admin_name / action 筛选 */
    public function list()
    {
        $p     = $this->params();
        $page  = max(1, (int)($p['page'] ?? 1));
        $limit = min(50, max(1, (int)($p['limit'] ?? 10)));

        $where = [];
        $adminName = trim((string)($p['admin_name'] ?? ''));
        if ($adminName !== '') {
            $where[] = ['admin_name', 'like', '%' . $adminName . '%'];
        }
        $action = trim((string)($p['action'] ?? ''));
        if ($action !== '') {
            $where[] = ['action', '=', $action];
        }

        $total = Db::name('log')->where($where)->count();
        $list  = Db::name('log')->where($where)
            ->order('id', 'desc')
            ->page($page, $limit)
            ->select();

        return $this->page($list, $total, $page, $limit);
    }
}
