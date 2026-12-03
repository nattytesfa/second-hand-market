<?php

namespace App\Services;

use App\Services\Contracts\ItemImageProcessor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Fallback used when GD/Imagick are unavailable (e.g. constrained CI hosts).
 * Still stores under a unique filename on the public disk.
 */
class PassthroughItemImageProcessor implements ItemImageProcessor
{
    public function store(UploadedFile $file, string $directory): string
    {
        $disk = (string) config('marketplace.images.disk', 'public');
        $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $extension = in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true) ? $extension : 'jpg';
        $path = trim($directory, '/').'/'.Str::uuid()->toString().'.'.$extension;

        if (! Storage::disk($disk)->put($path, file_get_contents($file->getRealPath()) ?: '')) {
            throw new \RuntimeException('Unable to store the uploaded image.');
        }

        return $path;
    }
}
