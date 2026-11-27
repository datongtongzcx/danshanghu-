<?php

namespace app\model;

use think\Model;

/** bx_admin */
class Admin extends Model
{
    protected $name = 'admin';
    protected $pk   = 'id';
    protected $autoWriteTimestamp = false;

    protected $schema = [
        'id'               => 'int',
        'ADMIN_NAME'       => 'string',
        'ADMIN_PASSWORD'   => 'string',
        'ADMIN_DESC'       => 'string',
        'ADMIN_TYPE'       => 'int',
        'ADMIN_STATUS'     => 'int',
        'ADMIN_LOGIN_CNT'  => 'int',
        'ADMIN_LOGIN_TIME' => 'int',
        'ADMIN_TOKEN'      => 'string',
        'ADMIN_TOKEN_TIME' => 'int',
        'add_time'         => 'int',
        'edit_time'        => 'int',
    ];
}
