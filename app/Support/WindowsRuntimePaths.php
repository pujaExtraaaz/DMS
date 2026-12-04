<?php

namespace App\Support;

/**
 * When Windows Defender Controlled Folder Access (or similar) blocks Apache from
 * writing to D:\xampp\..., redirect Blade/session/file-cache paths to %LOCALAPPDATA%.
 */
class WindowsRuntimePaths
{
    public static function apply(\Illuminate\Contracts\Foundation\Application $app): void
    {
        if (PHP_OS_FAMILY !== 'Windows' || PHP_SAPI !== 'apache2handler') {
            return;
        }

        $probeDir = storage_path('framework/views');
        if (! is_dir($probeDir)) {
            @mkdir($probeDir, 0777, true);
        }

        $probe = $probeDir.DIRECTORY_SEPARATOR.'.apache_write_probe';
        if (@file_put_contents($probe, '1') !== false) {
            @unlink($probe);

            return;
        }

        $root = rtrim((string) (getenv('LOCALAPPDATA') ?: sys_get_temp_dir()), '\\/')
            .DIRECTORY_SEPARATOR
            .'dms-runtime';

        foreach (['views', 'sessions', 'cache'] as $dir) {
            $path = $root.DIRECTORY_SEPARATOR.$dir;
            if (! is_dir($path)) {
                @mkdir($path, 0777, true);
            }
        }

        $app->booting(function () use ($root) {
            config([
                'view.compiled' => $root.DIRECTORY_SEPARATOR.'views',
                'session.files' => $root.DIRECTORY_SEPARATOR.'sessions',
                'cache.stores.file.path' => $root.DIRECTORY_SEPARATOR.'cache',
                'cache.stores.file.lock_path' => $root.DIRECTORY_SEPARATOR.'cache',
            ]);
        });
    }
}
