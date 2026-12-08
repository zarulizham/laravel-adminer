<?php

function adminer_object() {
    include_once __DIR__ . '/plugin.php';
    include_once __DIR__ . '/sidebar-tables.php';
    include_once __DIR__ . '/safe-mode.php';
    include_once __DIR__ . '/version-badge.php';
    include_once __DIR__ . '/oracle-foreign-keys.php';

    foreach (glob(resource_path('/adminer/plugins/*.php')) as $filename) {
        include_once $filename;
    }

    $plugins = array(new AdminerSidebarTables(), new AdminerOracleForeignKeys());

    // Package version from Composer, e.g. v7.0.0. Without it Adminer's own version stays.
    if (class_exists(\Composer\InstalledVersions::class)) {
        try {
            $packageVersion = \Composer\InstalledVersions::getPrettyVersion('zarulzubir/laravel-adminer');
            if ($packageVersion) {
                array_push($plugins, new AdminerVersionBadge($packageVersion));
            }
        } catch (\OutOfBoundsException $e) {
            // Package not registered with Composer (for example a local path copy).
        }
    }

    $disableDelete = (bool) config('adminer.disable_delete', true);
    $disableDestructive = (bool) config('adminer.disable_destructive', true);
    if ($disableDelete || $disableDestructive) {
        array_push($plugins, new AdminerSafeMode($disableDelete, $disableDestructive));
    }

    foreach (config('adminer.plugins', []) as $class => $args) {
        if (is_numeric($class)) {
            $class = $args;
            array_push($plugins, new $class());
        }
        else {
            $args = is_array($args) ? $args : [$args];
            array_push($plugins, new $class(...$args));
        }
    }
    return new AdminerPlugin($plugins);
}
