<?php

namespace app\model;

use think\Model;

/** bx_activity_join */
class ActivityJoin extends Model
{
    protected $name = 'activity_join';
    protected $pk   = 'id';
    protected $autoWriteTimestamp = false;

    protected $schema = [
        'id'          => 'int',
        'activity_id' => 'int',
        'user_id'     => 'int',
        'openid'      => 'string',
        'form_data'   => 'string',
        'status'      => 'int',
        'remark'      => 'string',
        'add_time'    => 'int',
        'audit_time'  => 'int',
    ];
}
