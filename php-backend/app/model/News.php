<?php

namespace app\model;

use think\Model;

/** bx_news */
class News extends Model
{
    protected $name = 'news';
    protected $pk   = 'id';
    protected $autoWriteTimestamp = false;

    protected $schema = [
        'id'           => 'int',
        'NEWS_TITLE'   => 'string',
        'NEWS_DESC'    => 'string',
        'NEWS_CONTENT' => 'string',
        'NEWS_PIC'     => 'string',
        'NEWS_TYPE'    => 'int',
        'NEWS_STATUS'  => 'int',
        'NEWS_SORT'    => 'int',
        'add_time'     => 'int',
        'edit_time'    => 'int',
    ];
}
