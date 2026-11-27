<?php

return [
    'appid'  => env('WX_APPID', ''),
    'secret' => env('WX_SECRET', ''),
    'mch_id' => env('WX_MCH_ID', ''),

    'login_url'         => 'https://api.weixin.qq.com/sns/jscode2session',
    'token_url'         => 'https://api.weixin.qq.com/cgi-bin/token',
    'msg_sec_check_url' => 'https://api.weixin.qq.com/wxa/msg_sec_check',
    'img_sec_check_url' => 'https://api.weixin.qq.com/wxa/img_sec_check',
    'wxacode_url'       => 'https://api.weixin.qq.com/wxa/getwxacodeunlimit',

    'access_token_key' => 'wx_access_token',
];
