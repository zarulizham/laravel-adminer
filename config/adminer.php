<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Enable Adminer
    |--------------------------------------------------------------------------
    |
    */
    'enabled' => env('ADMINER_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Auto Login
    |--------------------------------------------------------------------------
    |
    | Enable autologin to database
    |
    | ATTENTION: Please only enable autologin with authenticated protection
    |
    */
    'autologin' => env('ADMINER_AUTO_LOGIN', false),

    /*
    |--------------------------------------------------------------------------
    | Route Prefix
    |--------------------------------------------------------------------------
    |
    | You may customize route prefix. (default: 'adminer')
    |
    */
    'route_prefix' => env('ADMINER_ROUTE_PREFIX', 'adminer'),

    /*
    |--------------------------------------------------------------------------
    | Middleware
    |--------------------------------------------------------------------------
    |
    | Middleware for authentication protection
    |
    | Default laravel authentication middleware: 'auth'
    |
    | Multiple middleware allowed using array:
    |    Example:
    |       'middleware' => ['auth', 'adminer']
    |
    */
    'middleware' => 'auth',

    /*
    |--------------------------------------------------------------------------
    | Safety switches (both on by default)
    |--------------------------------------------------------------------------
    |
    | disable_delete: refuse deleting data. Covers the Delete buttons (selected
    | rows, single row), Truncate, and DELETE / TRUNCATE in SQL command or Import.
    |
    | disable_destructive: everything above, plus Drop (tables, views,
    | databases, routines, users ...), removing columns in Alter table, Move
    | tables, Copy with overwrite, and DROP in SQL command or Import.
    |
    | Blocked requests get a 403 before Adminer runs, and the matching buttons
    | are hidden. SQL is matched by keyword, so a comment or string that
    | contains DROP or DELETE is refused as well.
    |
    */
    'disable_delete' => env('ADMINER_DISABLE_DELETE', true),
    'disable_destructive' => env('ADMINER_DISABLE_DESTRUCTIVE', true),

    /*
    |--------------------------------------------------------------------------
    | Plugins
    |--------------------------------------------------------------------------
    |
    | Enable Adminer plugins loaded from /resources/adminer/plugins
    |
    | Example:
    |
    |   With arguments...
    |   'PluginClassName' => ['class', 'arguments', ...]
    |
    |   or with a single argument
    |   'PluginClassName' => 'argument'
    |
    |   or without arguments
    |   'PluginClassName'
    |
    */
    'plugins' => [

    ],
];
