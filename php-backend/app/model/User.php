<?php

namespace app\model;

use think\Model;

/** bx_user：表前缀 bx_ 已在 config/database.php 配置 */
class User extends Model
{
    protected $name = 'user';
    protected $pk   = 'id';
    protected $autoWriteTimestamp = false;

    protected $schema = [
        'id'               => 'int',
        'USER_OPENID'      => 'string',
        'USER_NAME'        => 'string',
        'USER_MOBILE'      => 'string',
        'USER_STATUS'      => 'int',
        'USER_SCORE_TOTAL' => 'int',
        'USER_SCORE_USED'  => 'int',
        'USER_FORMS'       => 'string',
        'USER_SOURCE'      => 'string',
        'USER_TOKEN'       => 'string',
        'USER_TOKEN_TIME'  => 'int',
        'PAY_TYPE'         => 'int',
        'PAY_ACCOUNT'      => 'string',
        'PAY_NAME'         => 'string',
        'PAY_QRCODE'       => 'string',
        'USER_BALANCE'     => 'float',
        'add_time'         => 'int',
        'edit_time'        => 'int',
    ];

    /** 可用积分 = 总积分 - 已用积分 */
    public static function availableScore($user): int
    {
        return (int)($user['USER_SCORE_TOTAL'] ?? 0) - (int)($user['USER_SCORE_USED'] ?? 0);
    }

    /** 统一用户信息输出 */
    public static function format($user): array
    {
        return [
            'id'               => $user['id'] ?? 0,
            'USER_OPENID'      => $user['USER_OPENID'] ?? '',
            'USER_NAME'        => $user['USER_NAME'] ?? '',
            'USER_MOBILE'      => $user['USER_MOBILE'] ?? '',
            'USER_STATUS'      => (int)($user['USER_STATUS'] ?? 0),
            'USER_SCORE_TOTAL' => (int)($user['USER_SCORE_TOTAL'] ?? 0),
            'USER_SCORE_USED'  => (int)($user['USER_SCORE_USED'] ?? 0),
            'USER_FORMS'       => json_decode($user['USER_FORMS'] ?? '', true) ?: [],
            'score'            => self::availableScore($user),
            'add_time'         => (int)($user['add_time'] ?? 0),
        ];
    }
}
