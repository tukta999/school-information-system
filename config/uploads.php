<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Allowed File Extensions and MIME Types
    |--------------------------------------------------------------------------
    |
    | Define allowed extensions and MIME types for each file category.
    | These are strict allowlists - only listed types are accepted.
    |
    */

    'allowed_extensions' => [
        'image' => ['jpg', 'jpeg', 'png', 'webp'],
        'document' => ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx'],
        'certificate' => ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx'],
        'video' => ['mp4'],
    ],

    'allowed_mime_types' => [
        'image' => [
            'image/jpeg',
            'image/png',
            'image/webp',
        ],
        'document' => [
            'image/jpeg',
            'image/png',
            'image/webp',
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ],
        'certificate' => [
            'image/jpeg',
            'image/png',
            'image/webp',
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ],
        'video' => [
            'video/mp4',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | File Count Limits
    |--------------------------------------------------------------------------
    |
    | Maximum number of files allowed per category per record.
    |
    */

    'max_count' => [
        'image' => 10,
        'document' => 5,
        'certificate' => 10,
        'video' => 1,
    ],

    /*
    |--------------------------------------------------------------------------
    | File Size Limits (in MB)
    |--------------------------------------------------------------------------
    |
    | Maximum file size allowed for each file type.
    |
    */

    'max_size_mb' => [
        'image' => 5,
        'document_image' => 10,
        'pdf' => 20,
        'word' => 10,
        'certificate' => 10,
        'video' => 100,
    ],

    /*
    |--------------------------------------------------------------------------
    | Thumbnail Configuration
    |--------------------------------------------------------------------------
    |
    | Settings for thumbnail generation.
    |
    */

    'thumbnail' => [
        'max_width' => 400,
        'max_height' => 400,
        'quality' => 85,
    ],
];
