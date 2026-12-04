<?php

namespace App\Domains\Organization\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class CompanyBrandingUpload
{
    /**
     * Store an image on the public disk.
     */
    public static function store(UploadedFile $file, string $directory): string|false
    {
        Storage::disk('public')->makeDirectory($directory);

        return $file->store($directory, 'public');
    }

    /**
     * Delete a previously stored public-disk path (logo/signature/stamp).
     */
    public static function delete(?string $rawPath): void
    {
        $cleanPath = self::clean($rawPath);
        if ($cleanPath && Storage::disk('public')->exists($cleanPath)) {
            Storage::disk('public')->delete($cleanPath);
        }
    }

    public static function clean(?string $rawPath): ?string
    {
        if (blank($rawPath)) {
            return null;
        }

        $path = ltrim((string) $rawPath, '/');
        if (str_starts_with($path, 'public/')) {
            $path = substr($path, 7);
        } elseif (str_starts_with($path, 'storage/')) {
            $path = substr($path, 8);
        }

        return ltrim($path, '/');
    }
}
