<?php

namespace app\model;

use think\Model;

/** bx_order：status 0=待发货 1=已发货 9=取消 */
class Order extends Model
{
    protected $name = 'order';
    protected $pk   = 'id';
    protected $autoWriteTimestamp = false;

    protected $schema = [
        'id'             => 'int',
        'order_no'       => 'string',
        'user_id'        => 'int',
        'openid'         => 'string',
        'goods_id'       => 'int',
        'goods_title'    => 'string',
        'goods_pic'      => 'string',
        'score_price'    => 'int',
        'num'            => 'int',
        'total_score'    => 'int',
        'contact_name'   => 'string',
        'contact_mobile' => 'string',
        'contact_addr'   => 'string',
        'status'         => 'int',
        'express_no'     => 'string',
        'remark'         => 'string',
        'add_time'       => 'int',
        'edit_time'      => 'int',
    ];
}
