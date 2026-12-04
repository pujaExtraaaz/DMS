<?php

namespace App\Support;

use Illuminate\Filesystem\Filesystem;

/**
 * Windows/XAMPP-safe filesystem writes.
 *
 * Laravel's Filesystem::replace() uses tempnam(dirname($path), basename($path)).
 * On Windows that often falls back to %TEMP% on C:, then rename() to D:\ fails
 * with "The system cannot find the file specified".
 *
 * If same-directory temp creation still fails (Apache ACL/AV), fall back to a
 * direct non-atomic write so Blade compilation can continue.
 */
class WindowsSafeFilesystem extends Filesystem
{
    /**
     * Controlled Folder Access / filtered volumes often reject LOCK_EX with
     * "Exclusive locks are not supported for this stream".
     */
    public function put($path, $contents, $lock = false)
    {
        $flags = $lock ? LOCK_EX : 0;
        $written = @file_put_contents($path, $contents, $flags);

        if ($written === false && $lock) {
            $written = @file_put_contents($path, $contents, 0);
        }

        return $written;
    }

    public function replace($path, $content, $mode = null)
    {
        clearstatcache(true, $path);

        $path = realpath($path) ?: $path;
        $directory = dirname($path);

        if (! is_dir($directory)) {
            $this->ensureDirectoryExists($directory, 0777);
        }

        try {
            $tempPath = $this->createTempFileInDirectory($directory);
        } catch (\RuntimeException) {
            if ($this->putDirect($path, $content, $mode) === false) {
                throw new \RuntimeException("Unable to write file [{$path}].");
            }

            return;
        }

        try {
            if (! is_null($mode)) {
                @chmod($tempPath, $mode);
            } else {
                @chmod($tempPath, 0777 - umask());
            }

            if (@file_put_contents($tempPath, $content) === false) {
                throw new \RuntimeException("Unable to write temporary file [{$tempPath}].");
            }

            // Same-directory rename stays on one volume (required on Windows).
            if (! @rename($tempPath, $path)) {
                // Last resort: copy contents then remove temp.
                if (@file_put_contents($path, $content) === false) {
                    throw new \RuntimeException("Unable to write file [{$path}].");
                }
                @unlink($tempPath);
            }
        } catch (\Throwable $e) {
            if (isset($tempPath) && is_file($tempPath)) {
                @unlink($tempPath);
            }

            // Prefer availability over atomicity on flaky Windows/XAMPP setups.
            if ($this->putDirect($path, $content, $mode) !== false) {
                return;
            }

            throw $e;
        }
    }

    protected function putDirect(string $path, string $content, $mode = null): int|false
    {
        $written = @file_put_contents($path, $content);

        if ($written === false) {
            return false;
        }

        if (! is_null($mode)) {
            @chmod($path, $mode);
        }

        return $written;
    }

    protected function createTempFileInDirectory(string $directory): string
    {
        $targetDir = realpath($directory) ?: $directory;

        // Prefer a short prefix — long basenames make Windows tempnam() fall back to %TEMP%.
        $tempPath = @tempnam($targetDir, 'lar');

        if (is_string($tempPath) && is_file($tempPath)) {
            $tempDir = realpath(dirname($tempPath)) ?: dirname($tempPath);
            if (strcasecmp((string) $tempDir, (string) $targetDir) === 0) {
                return $tempPath;
            }

            @unlink($tempPath);
        }

        $fallback = rtrim($targetDir, DIRECTORY_SEPARATOR)
            .DIRECTORY_SEPARATOR
            .'lar'.str_replace('.', '', uniqid('', true)).'.tmp';

        if (@file_put_contents($fallback, '') === false) {
            throw new \RuntimeException("Unable to create temporary file in [{$directory}].");
        }

        return $fallback;
    }
}
