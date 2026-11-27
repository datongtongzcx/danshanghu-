<?php

namespace app\middleware;

use app\service\TokenService;
use think\facade\Db;
use think\facade\Request;

/**
 * 后台鉴权：直接查 bx_admin 表，注入 adminId / admin
 */
class AdminAuth
{
    public function handle($request, \Closure $next)
    {
        $token = Request::header('token')
            ?: Request::header('authorization')
            ?: Request::header('admin-token')
            ?: Request::param('token');

        $payload = TokenService::parse($token);
        if (!$payload || ($payload['type'] ?? '') !== 'admin') {
            return json(['code' => -1, 'data' => null, 'msg' => '后台未登录或登录已过期']);
        }

        $uid   = (int)($payload['uid'] ?? 0);
        $admin = Db::name('admin')->where('id', $uid)->find();
        if (!$admin || (int)($admin['ADMIN_STATUS'] ?? 0) !== 1) {
            return json(['code' => -1, 'data' => null, 'msg' => '管理员不存在或已禁用']);
        }

        $request->adminId = $uid;
        $request->admin   = $admin;

        return $next($request);
    }
}
