<?php

namespace app\model;

use think\Model;

/** bx_shop_media：表前缀 bx_ 已在 config/database.php 配置 */
class ShopMedia extends Model
{
    protected $name = 'shop_media';
    protected $pk   = 'id';
    protected $autoWriteTimestamp = false;

    protected $schema = [
        'id'        => 'int',
        'record_id' => 'int',
        'file_path' => 'string',
        'type'      => 'int',
        'duration'  => 'int',
        'add_time'  => 'int',
    ];

    /** 媒体文件归属采集记录 */
    public function record()
    {
        return $this->belongsTo(ShopRecord::class, 'record_id', 'id');
    }
}
