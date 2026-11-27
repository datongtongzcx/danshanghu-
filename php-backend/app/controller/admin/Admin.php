<?php

namespace app\controller\admin;

use think\facade\Db;

/** 管理员 CRUD：仅 ADMIN_TYPE=1 超管可增删改 */
class Admin extends Base
{
    private const SUPER = 1;

    public function list()
    {
        $p     = $this->params();
        $page  = max(1, (int)($p['page'] ?? 1));
        $limit = min(50, max(1, (int)($p['limit'] ?? 10)));

        $total = Db::name('admin')->count();
        $list  = Db::name('admin')
            ->field('id, ADMIN_NAME, ADMIN_DESC, ADMIN_TYPE, ADMIN_STATUS, ADMIN_LOGIN_CNT, ADMIN_LOGIN_TIME, add_time')
            ->order('id', 'desc')
            ->page($page, $limit)
            ->select();

        return $this->page($list, $total, $page, $limit);
    }

    public function add()
    {
        if ($res = $this->checkSuper()) {
            return $res;
        }

        $p        = $this->params();
        $username = trim((string)($p['username'] ?? ($p['ADMIN_NAME'] ?? '')));
        $password = (string)($p['password'] ?? '');
        if ($username === '' || $password === '') {
            return $this->fail('账号和密码不能为空');
        }
        if (Db::name('admin')->where('ADMIN_NAME', $username)->find()) {
            return $this->fail('账号已存在');
        }

        $id = Db::name('admin')->insertGetId([
            'ADMIN_NAME'       => $username,
            'ADMIN_PASSWORD'   => password_hash($password, PASSWORD_BCRYPT),
            'ADMIN_DESC'       => (string)($p['ADMIN_DESC'] ?? ($p['desc'] ?? '')),
            'ADMIN_TYPE'       => (int)($p['ADMIN_TYPE'] ?? 0),
            'ADMIN_STATUS'     => 1,
            'ADMIN_LOGIN_CNT'  => 0,
            'ADMIN_LOGIN_TIME' => 0,
            'add_time'         => time(),
            'edit_time'        => time(),
        ]);

        $this->writeLog('admin/add', 'admin/admin/add', ['ADMIN_NAME' => $username]);
        return $this->ok(['id' => $id], 'ok');
    }

    public function edit()
    {
        if ($res = $this->checkSuper()) {
            return $res;
        }

        $p  = $this->params();
        $id = (int)($p['id'] ?? 0);
        if ($id <= 0 || !Db::name('admin')->where('id', $id)->find()) {
            return $this->fail('管理员不存在');
        }

        $data = [];
        if (!empty($p['password'])) {
            $data['ADMIN_PASSWORD'] = password_hash((string)$p['password'], PASSWORD_BCRYPT);
        }
        foreach (['ADMIN_DESC', 'ADMIN_TYPE', 'ADMIN_STATUS'] as $f) {
            if (array_key_exists($f, $p)) {
                $data[$f] = $f === 'ADMIN_DESC' ? (string)$p[$f] : (int)$p[$f];
            }
        }
        if (!$data) {
            return $this->fail('无更新内容');
        }

        $data['edit_time'] = time();
        Db::name('admin')->where('id', $id)->update($data);

        $this->writeLog('admin/edit', 'admin/admin/edit', ['id' => $id]);
        return $this->ok([], 'ok');
    }

    public function delete()
    {
        if ($res = $this->checkSuper()) {
            return $res;
        }

        $p  = $this->params();
        $id = (int)($p['id'] ?? 0);
        if ($id <= 0) {
            return $this->fail('缺少 id');
        }
        if ($id === $this->adminId()) {
            return $this->fail('不能删除自己');
        }

        $target = Db::name('admin')->where('id', $id)->find();
        if (!$target) {
            return $this->fail('管理员不存在');
        }
        if ((int)($target['ADMIN_TYPE'] ?? 0) === self::SUPER) {
            return $this->fail('不能删除超级管理员');
        }

        Db::name('admin')->where('id', $id)->delete();

        $this->writeLog('admin/delete', 'admin/admin/delete', ['id' => $id]);
        return $this->ok([], 'ok');
    }

    private function checkSuper()
    {
        $admin = $this->admin();
        if (!$admin || (int)($admin['ADMIN_TYPE'] ?? 0) !== self::SUPER) {
            return $this->fail('仅超级管理员可操作');
        }
        return null;
    }
}
