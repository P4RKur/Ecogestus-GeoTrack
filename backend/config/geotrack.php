<?php

return [
    // Disco das fotografias: 's3' (MinIO/AWS) ou 'local' para desenvolvimento sem S3.
    'photos_disk' => env('PHOTOS_DISK', 's3'),

    'sync' => [
        'push_batch_limit' => 50,
        'pull_page_size' => 500,
    ],

    'photos' => [
        'max_upload_kb' => 15 * 1024,
    ],
];
