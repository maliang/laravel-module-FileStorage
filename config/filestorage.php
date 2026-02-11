<?php
return [
    'models' => [
        'user' => env('FILESTORAGE_USER_MODEL', \Modules\Member\Models\Member::class),
    ],
    'fields' => [
        'user' => [
            'name' => 'nickname',
            'display' => 'nickname',
        ],
    ],
    'features' => [],
];
