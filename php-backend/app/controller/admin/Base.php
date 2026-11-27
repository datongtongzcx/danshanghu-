<?php

namespace app\controller\admin;

use app\controller\Base as BaseController;
use think\facade\Db;

abstract class Base extends BaseController
{
    protected function adminId()
    {
        $admin = request()->admin ?? null;
        return (int)(request()->adminId ?? ($admin['id'] ?? 0));
    }

    /** 后台操作写 bx_log */
    protected function writeLog($action, $route, $p = [])
    {
        $admin = $this->admin() ?? [];
        Db::name('log')->insert([
            'admin_id'   => $this->adminId(),
            'admin_name' => $admin['ADMIN_NAME'] ?? '',
            'action'     => $action,
            'route'      => $route,
            'params'     => json_encode($p, JSON_UNESCAPED_UNICODE),
            'ip'         => request()->ip(),
            'add_time'   => time(),
        ]);
    }

    /** JSON 字段统一编码 */
    protected function toJson($v)
    {
        return is_array($v) || is_object($v)
            ? json_encode($v, JSON_UNESCAPED_UNICODE)
            : (string)$v;
    }
}
