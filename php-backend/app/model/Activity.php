<?php

namespace app\model;

use think\Model;

/** bx_activity */
class Activity extends Model
{
    protected $name = 'activity';
    protected $pk   = 'id';
    protected $autoWriteTimestamp = false;

    protected $schema = [
        'id'                 => 'int',
        'ACTIVITY_TITLE'     => 'string',
        'ACTIVITY_DESC'      => 'string',
        'ACTIVITY_OBJ'       => 'string',
        'ACTIVITY_PIC'       => 'string',
        'ACTIVITY_START'     => 'int',
        'ACTIVITY_END'       => 'int',
        'ACTIVITY_START_DAY' => 'string',
        'ACTIVITY_ADD_MONTH' => 'string',
        'join_cnt'           => 'int',
        'join_limit'         => 'int',
        'score_reward'       => 'int',
        'ACTIVITY_STATUS'    => 'int',
        'ACTIVITY_SORT'      => 'int',
        'add_time'           => 'int',
        'edit_time'          => 'int',
    ];
}
