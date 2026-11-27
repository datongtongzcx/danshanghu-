<?php

namespace app\controller\admin;

use app\service\TokenService;
use think\facade\Db;

class Login extends Base
{
    /** 后台登录：bx_admin 大写字段 + password_verify */
    public function login()
    {
        $p        = $this->params();
        $username = trim((string)($p['username'] ?? ($p['ADMIN_NAME'] ?? '')));
        $password = (string)($p['password'] ?? '');
        if ($username === '' || $password === '') {
            return $this->fail('请输入账号密码');
        }

        $admin = Db::name('admin')->where('ADMIN_NAME', $username)->find();
        if (!$admin || !password_verify($password, $admin['ADMIN_PASSWORD'])) {
            return $this->fail('账号或密码错误');
        }
        if ((int)($admin['ADMIN_STATUS'] ?? 0) !== 1) {
            return $this->fail('账号已禁用');
        }

        Db::name('admin')->where('id', $admin['id'])->update([
            'ADMIN_LOGIN_CNT'  => Db::raw('ADMIN_LOGIN_CNT + 1'),
            'ADMIN_LOGIN_TIME' => time(),
        ]);

        $token = TokenService::make([
            'uid'  => $admin['id'],
            'type' => 'admin',
        ], 86400 * 7);

        $this->writeLog('login', 'admin/login', ['username' => $username]);

        return $this->ok([
            'token' => $token,
            'admin' => [
                'id'         => $admin['id'],
                'ADMIN_NAME' => $admin['ADMIN_NAME'],
                'ADMIN_DESC' => $admin['ADMIN_DESC'] ?? '',
                'ADMIN_TYPE' => (int)($admin['ADMIN_TYPE'] ?? 0),
            ],
        ]);
    }

    /** 当前管理员信息（AdminAuth 注入） */
    public function info()
    {
        $admin = $this->admin();
        if (!$admin) {
            return $this->fail('未登录');
        }

        return $this->ok([
            'id'               => $admin['id'],
            'ADMIN_NAME'       => $admin['ADMIN_NAME'] ?? '',
            'ADMIN_DESC'       => $admin['ADMIN_DESC'] ?? '',
            'ADMIN_TYPE'       => (int)($admin['ADMIN_TYPE'] ?? 0),
            'ADMIN_STATUS'     => (int)($admin['ADMIN_STATUS'] ?? 0),
            'ADMIN_LOGIN_CNT'  => (int)($admin['ADMIN_LOGIN_CNT'] ?? 0),
            'ADMIN_LOGIN_TIME' => (int)($admin['ADMIN_LOGIN_TIME'] ?? 0),
        ]);
    }
}
