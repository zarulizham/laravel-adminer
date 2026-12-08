# Laravel Adminer Database Manager

Light weight [Adminer](https://www.adminer.org) database management tool integrated into Laravel 5 and above.

Various database support: MySQL, SQLite, PostgreSQL, Oracle, MS SQL, Firebird, SimpleDB, MongoDB, Elasticsearch, and etc.

This is a fork of [onecentlin/laravel-adminer](https://github.com/onecentlin/laravel-adminer), published as `zarulzubir/laravel-adminer`. It bundles Adminer 5.0.4 with a dark theme and safety switches that block deleting data and destructive actions by default.

![Screenshot](https://raw.githubusercontent.com/zarulizham/laravel-adminer/master/screenshots/adminer-db-support.png "Adminer login")

## v7.0.0 (this fork)

- Dark theme for every page: login card, fixed sidebar, sticky top bar, card tables, a one-row filter toolbar on Select data, and full-width Edit and Insert forms. Only wide tables scroll; the page itself does not.
- Sidebar: a filter box for table names, table names open Select data (the icon opens the structure), and icon-only action buttons with tooltips.
- Safety switches `disable_delete` and `disable_destructive`, both on by default. See [Safety switches](#safety-switches-disable_delete-and-disable_destructive).
- The version badge shows the package version. The bundled Adminer version is in its tooltip.
- `/adminer/` redirects to `/adminer`, so the theme also loads with a trailing slash.
- No donation link in the logout message.

## Installation

```
composer require zarulzubir/laravel-adminer
```

OR

Update `composer.json` in require section:

```json
"require": {
    "zarulzubir/laravel-adminer": "^7.0"
},
```

Run:
```
composer update zarulzubir/laravel-adminer
```

### Switching from onecentlin/laravel-adminer

The PHP namespace is still `Onecentlin\Adminer`, so your config, middleware and plugins keep working.

```
composer remove onecentlin/laravel-adminer
composer require zarulzubir/laravel-adminer
php artisan vendor:publish --provider="Onecentlin\Adminer\ServiceProvider" --force
```

`--force` replaces your published `config/adminer.php` and `public/adminer.css`. Back up any changes you made to them first. Deleting data is blocked after the switch; see [Safety switches](#safety-switches-disable_delete-and-disable_destructive) to allow it.

## Register package

> Laravel auto package discovery feature added since package v6.0, you may skip this step.

Update `config/app.php`

```php
'providers' => [
    ...
    Onecentlin\Adminer\ServiceProvider::class,
];
```

## Publish config and theme file

```
php artisan vendor:publish --provider="Onecentlin\Adminer\ServiceProvider"
```

This action will copy two files and one folder:

- `config/adminer.php` - Adminer config file
- `public/adminer.css` - Adminer theme file
- `resources/adminer/plugins` - Adminer plugins directory

### config file: `config/adminer.php`

```php
<?php

return [
    'enabled' => env('ADMINER_ENABLED', true),
    'autologin' => env('ADMINER_AUTO_LOGIN', false),
    'route_prefix' => env('ADMINER_ROUTE_PREFIX', 'adminer'),
    'middleware' => 'auth',
    'disable_delete' => env('ADMINER_DISABLE_DELETE', true),
    'disable_destructive' => env('ADMINER_DISABLE_DESTRUCTIVE', true),
    'plugins' => [],
];
```

> <span style="color: #a00">ATTENTION: Please only enable autologin with authenticated protection.</span>

### Safety switches: `disable_delete` and `disable_destructive`

Both are on by default. `disable_destructive` also blocks deletes, so allowing deletes needs both set to `false`:

```
ADMINER_DISABLE_DELETE=false
ADMINER_DISABLE_DESTRUCTIVE=false
```

Set only `ADMINER_DISABLE_DESTRUCTIVE=false` to allow Drop but keep deletes blocked.

- `disable_delete` refuses deleting data: the Delete buttons, Truncate, and `DELETE` / `TRUNCATE` in SQL command or Import.
- `disable_destructive` refuses everything above plus Drop (tables, views, databases, routines, users), removing columns in Alter table, Move tables, Copy with overwrite, and `DROP` in SQL command or Import.

Blocked requests get a 403 before Adminer runs, and the matching buttons are hidden. SQL is matched by keyword, so a comment or string that contains `DROP` or `DELETE` is refused too. Compressed imports and server-file imports are refused while either switch is on, because their contents can't be checked.

### theme file: `public/adminer.css`

The package ships a dark theme as `public/adminer.css`. After you update the package, publish it again with `--force` to get theme changes:

```
php artisan vendor:publish --provider="Onecentlin\Adminer\ServiceProvider" --force
```

To use your own style instead, replace `public/adminer.css` with any Adminer theme from [Adminer](https://www.adminer.org).

## Setup Access Permission (Middleware)

> Package v6.0 allow customized middleware config, you may skip this step or modify to fit your needs.

### Laravel 11 middleware setup changes

Since Laravel v11 remove `Kernel.php`, the middleware setup point to `bootstrap/app.php`

Add your middleware group in `withMiddleware` section:

```php
return Application::configure(basePath: dirname(__DIR__))
    ->withProviders()
    ->withRouting()
    ->withMiddleware(function (Middleware $middleware) {

        // [SETUP HERE] Adminer Middleware group
        $middleware->group('adminer', [
            \Illuminate\Cookie\Middleware\EncryptCookies::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\Auth\Middleware\Authenticate::class,
        ]);

    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
```

### Laravel 5.2 and above

Setup for middleware group supported for Laravel 5.2 above (~v10)

Modify `config/adminer.php` : `'middleware' => 'adminer',`

Modify `app/Http/Kernel.php` file with `adminer` in `$middlewareGroups`

```php
protected $middlewareGroups = [
    ...
    'adminer' => [
        \App\Http\Middleware\EncryptCookies::class,
        \Illuminate\Session\Middleware\StartSession::class,
        // TODO: you may create customized middleware to fit your needs
        // example uses Laravel default authentication (default protection)
        \Illuminate\Auth\Middleware\Authenticate::class,
    ],
];
```

## Enable Plugins

Drop your plugin files in `resources/adminer/plugins`

Modify `config/adminer.php` : `'plugins' => []` by adding the name of the plugin class and any argument required

```php
return [
    ...
    'plugins' => [
        'PluginClassNameWithoutArguments',
        'PluginClassNameWithArgument' => 'argument_value',
        'PluginClassNameWithMultipleArguments' => ['arg1', 'arg2', ...],
    ],
];
```

> Notice: since Adminer 5, plugins must use the `Adminer` namespace.

- [Adminer Plugins](https://www.adminer.org/en/plugins/)

## Access adminer

Open URL in web browser

```
http://[your.domain.com]/adminer
```

## Upstream history (onecentlin/laravel-adminer)

These are the original package's versions, before this fork.

### v8.0

- Adminer update to v5.0.x (namespace added)

### v7.2

- Laravel 12.x Compatibility
- Adminer update to v4.17.1

### v7.0

- Laravel 11.x Compatibility
- Adminer plugins support

### v6.0

 Make life easier with minimized package setup =)

- Enable laravel auto package discovery
- New config setting: `middleware` (default value: `auth`)
- Enable env variables to setup adminer config
    - `ADMINER_ENABLED`
    - `ADMINER_AUTO_LOGIN`
    - `ADMINER_ROUTE_PREFIX`

## Remarks

Due to function name conflicts of Laravel 5 and Adminer, adminer.php file
functions `cookie()`, `redirect()` and `view()` are prefixed with `adm_` prefix.

Original package by [Winnie Lin (onecentlin)](https://github.com/onecentlin/laravel-adminer). Inspired by [miroc](https://github.com/miroc/Laravel-Adminer).
