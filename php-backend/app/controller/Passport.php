<?php

namespace app\controller;

use app\model\User as UserModel;
use app\service\TokenService;
use app\service\WechatService;

class Passport extends Base
{
    /** 微信登录：code -> openid -> 自动注册(USER_STATUS=0) -> 签发 token */
    public function login()
    {
        $p    = $this->params();
        $code = trim((string)($p['code'] ?? ''));
        if ($code === '') {
            return $this->fail('缺少 code');
        }

        $session = WechatService::code2Session($code);
        if (!$session || empty($session['openid'])) {
            return $this->fail('微信登录失败，请稍后重试');
        }

        $openid = $session['openid'];
        $user   = UserModel::where('USER_OPENID', $openid)->find();

        if (!$user) {
            $model = new UserModel();
            $model->save([
                'USER_OPENID'      => $openid,
                'USER_NAME'        => '',
                'USER_MOBILE'      => '',
                'USER_STATUS'      => 0,
                'USER_SCORE_TOTAL' => 0,
                'USER_SCORE_USED'  => 0,
                'USER_FORMS'       => '[]',
                'add_time'         => time(),
                'edit_time'        => time(),
            ]);
            $user = UserModel::find($model->id);
        }
        if (!$user) {
            return $this->fail('用户初始化失败');
        }

        $token = TokenService::make([
            'uid'  => $user['id'],
            'type' => 'user',
        ], 86400 * 7);

        return $this->ok([
            'token' => $this->tokenPayload($token, $user),
            'user'  => UserModel::format($user),
        ]);
    }

    /**
     * 统一构造前端需要的 token 结构：
     * { token: <jwt串>, status, id, name }
     * 前端 setToken 缓存该对象，getToken 再提取 .token 作为请求头
     */
    private function tokenPayload(string $jwt, $user): array
    {
        return [
            'token'  => $jwt,
            'status' => (int)($user['USER_STATUS'] ?? 0),
            'id'     => (int)($user['id'] ?? 0),
            'name'   => $user['USER_NAME'] ?? '',
        ];
    }

    /** 微信手机号快速验证：getPhoneNumber 的 code 换手机号 */
    public function phone()
    {
        $uid = $this->userId();
        if (!$uid) {
            return $this->fail('未登录');
        }

        $p    = $this->params();
        $code = trim((string)($p['code'] ?? ''));
        if ($code === '') {
            return $this->fail('缺少 code');
        }

        $phone = WechatService::getPhoneNumber($code);
        if ($phone === null) {
            return $this->fail('获取手机号失败，请手动输入');
        }

        return $this->ok(['phone' => $phone]);
    }

    /** 手机号一键登录：wx.login code 换 openid + getPhoneNumber code 换手机号（找不到用户则注册并激活） */
    public function loginPhone()
    {
        $p = $this->params();
        $loginCode   = trim((string)($p['loginCode'] ?? ''));
        $phoneCode   = trim((string)($p['phoneCode'] ?? ''));
        $manualPhone = trim((string)($p['phone'] ?? ''));

        // 1) 身份标识：优先 code2Session 换 openid
        $openid = '';
        if ($loginCode !== '') {
            $session = WechatService::code2Session($loginCode);
            if ($session && !empty($session['openid'])) {
                $openid = (string)$session['openid'];
            }
        }

        // 2) 手机号：优先 getPhoneNumber 快捷验证，其次手动输入
        $phone = '';
        if ($phoneCode !== '') {
            $phone = (string)(WechatService::getPhoneNumber($phoneCode) ?? '');
        }
        if ($phone === '' && $manualPhone !== '') {
            if (!preg_match('/^1\d{10}$/', $manualPhone)) {
                return $this->fail('手机号格式不正确');
            }
            $phone = $manualPhone;
        }
        if ($phone === '') {
            return $this->fail('获取手机号失败，请重新授权或手动输入');
        }

        // 3) 开发环境兜底：测试 APPID 拿不到 openid 时，用手机号生成稳定标识
        //    正式 APPID 下 code2Session 正常，此分支不会触发
        if ($openid === '') {
            $openid = 'dev_' . md5('takephoto_login_' . $phone);
        }

        $user = UserModel::where('USER_OPENID', $openid)->find();
        if (!$user) {
            $model = new UserModel();
            $model->save([
                'USER_OPENID'      => $openid,
                'USER_NAME'        => '用户' . substr($phone, -4),
                'USER_MOBILE'      => $phone,
                'USER_STATUS'      => 1,
                'USER_SCORE_TOTAL' => 0,
                'USER_SCORE_USED'  => 0,
                'USER_FORMS'       => '[]',
                'add_time'         => time(),
                'edit_time'        => time(),
            ]);
            $user = UserModel::find($model->id);
        } else {
            // 已有用户：补绑手机号并激活
            $upd = ['edit_time' => time()];
            if ((string)($user['USER_MOBILE'] ?? '') !== $phone) {
                $upd['USER_MOBILE'] = $phone;
            }
            if ((int)($user['USER_STATUS'] ?? 0) !== 1) {
                $upd['USER_STATUS'] = 1;
            }
            if (count($upd) > 1) {
                UserModel::where('id', $user['id'])->update($upd);
                $user = UserModel::find($user['id']);
            }
        }
        if (!$user) {
            return $this->fail('用户初始化失败');
        }

        $token = TokenService::make([
            'uid'  => $user['id'],
            'type' => 'user',
        ], 86400 * 7);

        return $this->ok([
            'token' => $this->tokenPayload($token, $user),
            'user'  => UserModel::format($user),
        ]);
    }

    /** 应用注册/完善资料：更新昵称、手机、扩展表单，并激活账号(USER_STATUS=1) */
    public function register()
    {        $uid = $this->userId();
        if (!$uid) {
            return $this->fail('未登录');
        }

        $user = UserModel::find($uid);
        if (!$user) {
            return $this->fail('用户不存在');
        }

        $p     = $this->params();
        $data  = $this->profileData($p);
        $data['USER_STATUS'] = 1; // 注册即激活（如需审核可改为 0）
        $data['edit_time']   = time();

        UserModel::where('id', $uid)->update($data);

        $token = TokenService::make([
            'uid'  => $uid,
            'type' => 'user',
        ], 86400 * 7);

        return $this->ok([
            'token' => $this->tokenPayload($token, UserModel::find($uid)),
            'user'  => UserModel::format(UserModel::find($uid)),
        ]);
    }

    /** 编辑资料：更新昵称、手机、扩展表单（不改变审核状态） */
    public function editBase()
    {
        $uid = $this->userId();
        if (!$uid) {
            return $this->fail('未登录');
        }

        $user = UserModel::find($uid);
        if (!$user) {
            return $this->fail('用户不存在');
        }

        $p     = $this->params();
        $data  = $this->profileData($p);
        $data['edit_time'] = time();

        UserModel::where('id', $uid)->update($data);

        return $this->ok(UserModel::format(UserModel::find($uid)));
    }

    /** 从参数中提取可更新的个人资料字段 */
    private function profileData(array $p): array
    {
        $data = [];

        $name = $p['name'] ?? ($p['USER_NAME'] ?? null);
        if ($name !== null) {
            $data['USER_NAME'] = trim((string)$name);
        }

        $mobile = $p['mobile'] ?? ($p['USER_MOBILE'] ?? null);
        if ($mobile !== null) {
            $data['USER_MOBILE'] = trim((string)$mobile);
        }

        $forms = $p['forms'] ?? ($p['USER_FORMS'] ?? null);
        if ($forms !== null) {
            $data['USER_FORMS'] = (is_array($forms) || is_object($forms))
                ? json_encode($forms, JSON_UNESCAPED_UNICODE)
                : (string)$forms;
        }

        return $data;
    }

    /** 完善个人资料 */
    public function saveProfile()
    {
        $uid = $this->userId();
        if (!$uid) {
            return $this->fail('未登录');
        }

        $user = UserModel::find($uid);
        if (!$user) {
            return $this->fail('用户不存在');
        }

        $p    = $this->params();
        $data = [];

        $name = $p['USER_NAME'] ?? ($p['name'] ?? ($p['nickname'] ?? null));
        if ($name !== null) {
            $data['USER_NAME'] = trim((string)$name);
        }

        $mobile = $p['USER_MOBILE'] ?? ($p['mobile'] ?? ($p['phone'] ?? null));
        if ($mobile !== null) {
            $data['USER_MOBILE'] = trim((string)$mobile);
        }

        $forms = $p['USER_FORMS'] ?? ($p['forms'] ?? null);
        if ($forms !== null) {
            $data['USER_FORMS'] = (is_array($forms) || is_object($forms))
                ? json_encode($forms, JSON_UNESCAPED_UNICODE)
                : (string)$forms;
        }

        if (!$data) {
            return $this->fail('无更新内容');
        }

        $data['edit_time'] = time();
        UserModel::where('id', $uid)->update($data);

        return $this->ok(UserModel::format(UserModel::find($uid)));
    }
}
