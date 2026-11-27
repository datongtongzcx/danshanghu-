<?php

namespace app\model;

use think\Model;

/** bx_score 积分流水 */
class Score extends Model
{
    protected $name = 'score';
    protected $pk   = 'id';
    protected $autoWriteTimestamp = false;

    protected $schema = [
        'id'       => 'int',
        'user_id'  => 'int',
        'openid'   => 'string',
        'score'    => 'int',
        'balance'  => 'int',
        'type'     => 'string',
        'remark'   => 'string',
        'rel_id'   => 'int',
        'add_time' => 'int',
    ];
}
