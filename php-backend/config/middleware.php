<?php

return [
    // 鉴权中间件不全局挂载，只在路由组上挂
    'global' => [
        // \app\middleware\Cors::class,
    ],

    'alias' => [
        'ApiAuth'   => \app\middleware\ApiAuth::class,
        'AdminAuth' => \app\middleware\AdminAuth::class,
    ],

    'priority' => [
        \app\middleware\ApiAuth::class,
        \app\middleware\AdminAuth::class,
    ],
];
