<?php

namespace app\model;

use think\Model;

/** bx_shop_record：表前缀 bx_ 已在 config/database.php 配置 */
class ShopRecord extends Model
{
    protected $name = 'shop_record';
    protected $pk   = 'id';
    protected $autoWriteTimestamp = false;

    protected $schema = [
        'id'            => 'int',
        'user_id'       => 'int',
        'shop_name'     => 'string',
        'lat'           => 'float',
        'lng'           => 'float',
        'shop_lat'      => 'float',
        'shop_lng'      => 'float',
        'distance'      => 'int',
        'phone'         => 'string',
        'status'        => 'int',
        'reject_reason' => 'string',
        'score'         => 'int',
        'audit_time'    => 'int',
        'add_time'      => 'int',
        'edit_time'     => 'int',
    ];

    /** 一个采集记录对应多个媒体文件 */
    public function media()
    {
        return $this->hasMany(ShopMedia::class, 'record_id', 'id');
    }
}
