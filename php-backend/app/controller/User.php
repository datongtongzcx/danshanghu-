<?php

namespace app\controller;

use app\model\User as UserModel;
use think\facade\Db;

class User extends Base
{
    /** 当前用户详情，可用积分 = USER_SCORE_TOTAL - USER_SCORE_USED */
    public function info()
    {
        $uid = $this->userId();
        if (!$uid) {
            return $this->fail('未登录');
        }

        $user = UserModel::find($uid);
        if (!$user) {
            return $this->fail('用户不存在');
        }

        return $this->ok(UserModel::format($user));
    }

    /** 获取收款信息 */
    public function getPayInfo()
    {
        $uid = $this->userId();
        if (!$uid) {
            return $this->fail('未登录');
        }

        $user = UserModel::find($uid);
        if (!$user) {
            return $this->fail('用户不存在');
        }

        return $this->ok([
            'PAY_TYPE'    => (int)($user['PAY_TYPE'] ?? 0),
            'PAY_ACCOUNT' => $user['PAY_ACCOUNT'] ?? '',
            'PAY_NAME'    => $user['PAY_NAME'] ?? '',
            'PAY_QRCODE'  => $user['PAY_QRCODE'] ?? '',
        ]);
    }

    /** 保存收款信息（人工打款模式：微信/支付宝账号 + 实名姓名） */
    public function savePayInfo()
    {
        $uid = $this->userId();
        if (!$uid) {
            return $this->fail('未登录');
        }

        $p    = $this->params();
        $type = (int)($p['payType'] ?? $p['PAY_TYPE'] ?? 0);
        if (!in_array($type, [1, 2], true)) {
            return $this->fail('请选择收款方式');
        }

        $account = trim((string)($p['account'] ?? $p['PAY_ACCOUNT'] ?? ''));
        $name    = trim((string)($p['name'] ?? $p['PAY_NAME'] ?? ''));
        $qrcode  = trim((string)($p['qrcode'] ?? $p['PAY_QRCODE'] ?? ''));
        if ($account === '') {
            return $this->fail($type === 1 ? '请输入微信号' : '请输入支付宝账号');
        }
        if ($name === '') {
            return $this->fail('请填写收款人姓名');
        }
        if ($qrcode !== '' && !preg_match('#^(https?://|/uploads/)#i', $qrcode)) {
            return $this->fail('收款二维码地址不合法');
        }

        // 旧库可能没有 PAY_QRCODE 列，自动补齐后再写入
        try {
            $this->ensurePayQrcodeColumn();
        } catch (\Throwable $e) {
            return $this->fail('数据库缺少 PAY_QRCODE 字段，请先执行升级 SQL');
        }

        UserModel::where('id', $uid)->update([
            'PAY_TYPE'    => $type,
            'PAY_ACCOUNT' => $account,
            'PAY_NAME'    => $name,
            'PAY_QRCODE'  => mb_substr($qrcode, 0, 255),
            'edit_time'   => time(),
        ]);

        return $this->ok([], '保存成功');
    }

    /** 兼容旧库：确保 bx_user 存在收款二维码字段（同一次请求只检查一次） */
    private function ensurePayQrcodeColumn(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }

        $table = Db::name('user')->getTable();
        $found = Db::query("SHOW COLUMNS FROM `{$table}` LIKE 'PAY_QRCODE'");
        if (empty($found)) {
            Db::execute("ALTER TABLE `{$table}` ADD COLUMN `PAY_QRCODE` VARCHAR(255) NOT NULL DEFAULT '' COMMENT '收款二维码图片URL' AFTER `PAY_NAME`");
        }
        $checked = true;
    }
}
