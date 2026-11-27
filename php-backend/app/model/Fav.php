<?php

namespace app\model;

use think\Model;

/** bx_fav */
class Fav extends Model
{
    protected $name = 'fav';
    protected $pk   = 'id';
    protected $autoWriteTimestamp = false;

    protected $schema = [
        'id'       => 'int',
        'user_id'  => 'int',
        'openid'   => 'string',
        'fav_type' => 'string',
        'fav_id'   => 'int',
        'add_time' => 'int',
    ];
}
