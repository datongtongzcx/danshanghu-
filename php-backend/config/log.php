<?php

return [
    'default' => env('LOG_CHANNEL', 'file'),

    'channels' => [
        'file' => [
            'type'         => 'file',
            'path'         => '',
            'file_size'    => 29614528,
            'time_format'  => 'c',
            'single'       => false,
            'format'       => '[%s][%s] %s',
            'apart_level'  => [],
            'max_files'    => 30,
            'json'         => false,
            'json_options' => JSON_UNESCAPED_UNICODE,
        ],
    ],

    'close' => false,
];
