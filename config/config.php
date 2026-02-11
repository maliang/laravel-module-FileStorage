<?php

return [
    'name' => 'FileStorage',

    /*
    |--------------------------------------------------------------------------
    | 默认驱动
    |--------------------------------------------------------------------------
    */
    'default' => env('STORAGE_DRIVER', 'local'),

    /*
    |--------------------------------------------------------------------------
    | 驱动配置
    |--------------------------------------------------------------------------
    */
    'drivers' => [
        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('APP_URL') . '/storage',
        ],
        'oss' => [
            'driver' => 'oss',
            'access_key' => env('OSS_ACCESS_KEY'),
            'secret_key' => env('OSS_SECRET_KEY'),
            'bucket' => env('OSS_BUCKET'),
            'endpoint' => env('OSS_ENDPOINT'),
            'url' => env('OSS_URL'),
        ],
        'cos' => [
            'driver' => 'cos',
            'secret_id' => env('COS_SECRET_ID'),
            'secret_key' => env('COS_SECRET_KEY'),
            'bucket' => env('COS_BUCKET'),
            'region' => env('COS_REGION'),
            'url' => env('COS_URL'),
        ],
        'qiniu' => [
            'driver' => 'qiniu',
            'access_key' => env('QINIU_ACCESS_KEY'),
            'secret_key' => env('QINIU_SECRET_KEY'),
            'bucket' => env('QINIU_BUCKET'),
            'url' => env('QINIU_URL'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | 上传配置
    |--------------------------------------------------------------------------
    */
    'upload' => [
        'max_size' => env('STORAGE_MAX_SIZE', 10 * 1024 * 1024), // 10MB
        'allowed_extensions' => [
            'image' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'],
            'video' => ['mp4', 'avi', 'mov', 'wmv', 'flv'],
            'audio' => ['mp3', 'wav', 'ogg', 'flac'],
            'document' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt'],
            'archive' => ['zip', 'rar', '7z', 'tar', 'gz'],
        ],
        'path_format' => '{type}/{year}/{month}/{day}', // 存储路径格式
    ],

    /*
    |--------------------------------------------------------------------------
    | 图片处理
    |--------------------------------------------------------------------------
    */
    'image' => [
        'thumbnails' => [
            'small' => ['width' => 150, 'height' => 150],
            'medium' => ['width' => 300, 'height' => 300],
            'large' => ['width' => 600, 'height' => 600],
        ],
        'quality' => 85,
        'max_width' => 2000,
        'max_height' => 2000,
    ],
];
