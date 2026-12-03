<?php

namespace App\Services\Contracts;

use Illuminate\Http\UploadedFile;

interface ItemImageProcessor
{
    /**
     * Persist an uploaded image and return the relative storage path.
     */
    public function store(UploadedFile $file, string $directory): string;
}
