<?php

namespace App\Services;

use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\ItemImage;
use App\Services\Contracts\ItemImageProcessor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ItemImageService
{
    public function __construct(
        private readonly ItemImageProcessor $processor,
    ) {}

    /**
     * @param  list<UploadedFile>  $files
     * @return list<ItemImage>
     */
    public function storeMany(Item $item, array $files, ?int $primaryIndex = null): array
    {
        $max = (int) config('marketplace.images.max_per_item', 8);
        $directory = trim((string) config('marketplace.images.directory', 'marketplace/items'), '/').'/'.$item->id;

        $currentCount = $item->images()->count();
        $incoming = count($files);

        if ($currentCount + $incoming > $max) {
            throw ValidationException::withMessages([
                'images' => __('listings.validation.images_max', ['max' => $max]),
            ]);
        }

        /** @var list<string> $storedPaths */
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($item, $files, $primaryIndex, $directory, $currentCount, &$storedPaths) {
                $stored = [];
                $pickNewPrimary = $currentCount === 0 || $primaryIndex !== null;

                foreach (array_values($files) as $index => $file) {
                    $path = $this->processor->store($file, $directory);
                    $storedPaths[] = $path;

                    $isPrimary = $pickNewPrimary
                        ? ($primaryIndex === null ? $index === 0 : $index === $primaryIndex)
                        : false;

                    $image = $item->images()->create([
                        'path' => $path,
                        'is_primary' => $isPrimary,
                    ]);

                    if ($isPrimary) {
                        $this->clearOtherPrimaries($item, $image);
                    }

                    $stored[] = $image;
                }

                if ($item->images()->where('is_primary', true)->doesntExist()) {
                    $first = $item->images()->oldest('id')->first();
                    if ($first) {
                        $this->makePrimary($item, $first);
                    }
                }

                $this->requeueIfActive($item);

                return $stored;
            });
        } catch (\Throwable $exception) {
            // The database transaction was rolled back, so remove any files
            // written before the failure to avoid orphaned uploads.
            $this->deleteStoredPaths($storedPaths);

            throw $exception;
        }
    }

    public function makePrimary(Item $item, ItemImage $image): void
    {
        if ($image->item_id !== $item->id) {
            abort(403);
        }

        DB::transaction(function () use ($item, $image) {
            $this->clearOtherPrimaries($item, $image);
            $image->forceFill(['is_primary' => true])->save();
            $this->requeueIfActive($item);
        });
    }

    public function delete(Item $item, ItemImage $image): void
    {
        if ($image->item_id !== $item->id) {
            abort(403);
        }

        $min = (int) config('marketplace.images.min_per_item', 1);

        if ($item->images()->count() <= $min) {
            throw ValidationException::withMessages([
                'images' => __('listings.validation.images_min', ['min' => $min]),
            ]);
        }

        DB::transaction(function () use ($item, $image) {
            $wasPrimary = $image->is_primary;
            $image->delete();

            if ($wasPrimary) {
                $next = $item->images()->oldest('id')->first();
                if ($next) {
                    $next->forceFill(['is_primary' => true])->save();
                }
            }

            $this->requeueIfActive($item);
        });
    }

    public function deleteAllForItem(Item $item): void
    {
        $item->images()->get()->each->delete();
    }

    private function clearOtherPrimaries(Item $item, ItemImage $keep): void
    {
        $item->images()
            ->where('id', '!=', $keep->id)
            ->where('is_primary', true)
            ->update(['is_primary' => false]);
    }

    private function requeueIfActive(Item $item): void
    {
        $item->refresh();

        if ($item->status === ItemStatus::Active) {
            $item->forceFill([
                'status' => ItemStatus::Pending,
                'rejection_reason' => null,
            ])->save();
        }
    }

    /**
     * @param  list<string>  $paths
     */
    private function deleteStoredPaths(array $paths): void
    {
        if ($paths === []) {
            return;
        }

        $disk = Storage::disk((string) config('marketplace.images.disk', 'public'));

        foreach ($paths as $path) {
            if ($path !== '' && $disk->exists($path)) {
                $disk->delete($path);
            }
        }
    }
}
