<?php
return [
    /*
    |--------------------------------------------------------------------------
    | Default account
    |--------------------------------------------------------------------------
    */
    'default' => env('IMAP_DEFAULT_ACCOUNT', 'default'),
    
    /*
    |--------------------------------------------------------------------------
    | Available accounts
    |--------------------------------------------------------------------------
    */
    'accounts' => [
        'default' => [
            'host'          => env('IMAP_HOST', 'imap.gmail.com'),
            'port'          => env('IMAP_PORT', 993),
            'protocol'      => env('IMAP_PROTOCOL', 'imap'),
            'encryption'    => env('IMAP_ENCRYPTION', 'ssl'),
            'validate_cert' => env('IMAP_VALIDATE_CERT', true),
            'username'      => env('IMAP_USERNAME'),
            'password'      => env('IMAP_PASSWORD'),
            'authentication' => env('IMAP_AUTHENTICATION', null),
        ],
    ],
    
    /*
    |--------------------------------------------------------------------------
    | Available IMAP options
    |--------------------------------------------------------------------------
    */
    'options' => [
        'delimiter' => '/',
        'fetch' => 1,
        'fetch_body' => true,
        'fetch_flags' => true,
        'message_key' => 'list',
        'fetch_order' => 'asc',
        'open' => [],
        'decoder' => [
            'message' => [
                'subject' => 'utf-8'
            ],
            'attachment' => [
                'name' => 'utf-8'
            ]
        ]
    ],
    
    /*
    |--------------------------------------------------------------------------
    | Available flags
    |--------------------------------------------------------------------------
    */
    'flags' => ['recent', 'flagged', 'answered', 'deleted', 'seen', 'draft'],
    
    /*
    |--------------------------------------------------------------------------
    | Available events (disabled for now)
    |--------------------------------------------------------------------------
    */
    'events' => [],
    
    /*
    |--------------------------------------------------------------------------
    | Available masking options (disabled for now)
    |--------------------------------------------------------------------------
    */
    'masks' => []
];