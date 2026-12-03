<?php

namespace App\Services;

use App\Services\Contracts\ItemImageProcessor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

class InterventionItemImageProcessor implements ItemImageProcessor
{
    public function store(UploadedFile $file, string $directory): string
    {
        $disk = (string) config('marketplace.images.disk', 'public');
        $maxWidth = (int) config('marketplace.images.max_width', 1600);
        $maxHeight = (int) config('marketplace.images.max_height', 1600);
        $quality = (int) config('marketplace.images.jpeg_quality', 82);

        $path = trim($directory, '/').'/'.Str::uuid()->toString().'.jpg';

        $encoded = Image::read($file->getRealPath())
            ->scaleDown($maxWidth, $maxHeight)
            ->encodeUsingFileExtension('jpg', quality: $quality, strip: true);

        if (! Storage::disk($disk)->put($path, (string) $encoded)) {
            throw new \RuntimeException('Unable to store the processed image.');
        }

        return $path;
    }
}
