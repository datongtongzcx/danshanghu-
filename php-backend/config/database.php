<?php

return [
    'default' => env('DB_DRIVER', 'mysql'),

    'connections' => [
        'mysql' => [
            'type'     => 'mysql',
            'hostname' => env('DB_HOST', '127.0.0.1'),
            'database' => env('DB_NAME', ''),
            'username' => env('DB_USER', 'root'),
            'password' => env('DB_PASS', ''),
            'hostport' => env('DB_PORT', '3306'),
            'params'   => [
                \PDO::ATTR_STRINGIFY_FETCHES => false,
                \PDO::ATTR_EMULATE_PREPARES  => true,
            ],
            // 表名已带 bx_ 前缀，模型 $name / Db::name() 直接写不带前缀的名字
            'prefix'   => env('DB_PREFIX', 'bx_'),
            'charset'  => env('DB_CHARSET', 'utf8mb4'),
            'debug'    => env('DB_DEBUG', false),
            'result_type'     => \PDO::FETCH_ASSOC,
            'auto_timestamp'  => false,
            'datetime_format' => false,
        ],
    ],
];
