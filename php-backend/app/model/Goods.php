<?php

namespace app\model;

use think\Model;

/** bx_goods */
class Goods extends Model
{
    protected $name = 'goods';
    protected $pk   = 'id';
    protected $autoWriteTimestamp = false;

    protected $schema = [
        'id'            => 'int',
        'GOODS_TITLE'   => 'string',
        'GOODS_DESC'    => 'string',
        'GOODS_CONTENT' => 'string',
        'GOODS_PIC'     => 'string',
        'score_price'   => 'int',
        'stock'         => 'int',
        'sold_cnt'      => 'int',
        'GOODS_STATUS'  => 'int',
        'GOODS_SORT'    => 'int',
        'add_time'      => 'int',
        'edit_time'     => 'int',
    ];
}
