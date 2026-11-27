<?php

namespace app\middleware;

use app\service\TokenService;
use think\facade\Db;
use think\facade\Request;

/**
 * 用户端鉴权：直接查 bx_user 表
 * USER_STATUS：0=待审核、1=正常，二者均放行；8=未通过、9=禁用 才拒绝
 */
class ApiAuth
{
    public function handle($request, \Closure $next)
    {
        $token = Request::header('token')
            ?: Request::header('authorization')
            ?: Request::param('token');

        $payload = TokenService::parse($token);
        if (!$payload || ($payload['type'] ?? '') !== 'user') {
            return json(['code' => -1, 'data' => null, 'msg' => '未登录或登录已过期']);
        }

        $uid  = (int)($payload['uid'] ?? 0);
        $user = Db::name('user')->where('id', $uid)->find();
        if (!$user) {
            return json(['code' => -1, 'data' => null, 'msg' => '用户不存在']);
        }

        $status = (int)($user['USER_STATUS'] ?? 0);
        if (!in_array($status, [0, 1], true)) {
            return json(['code' => -1, 'data' => null, 'msg' => '账号未通过审核或已被禁用']);
        }

        $request->uid    = $uid;
        $request->openid = $user['USER_OPENID'] ?? '';
        $request->user   = $user;

        return $next($request);
    }
}
