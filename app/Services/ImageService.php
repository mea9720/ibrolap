<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use RuntimeException;

class ImageService
{
    private ImageManager $manager;

    public function __construct(private readonly ActivityLogService $activityLogService)
    {
        $this->manager = new ImageManager(new Driver);
    }

    public function storeOptimized(UploadedFile $upload, string $directory): string
    {
        $image = $this->manager->read($upload->getRealPath())->scaleDown(width: 2000, height: 2000);
        $path = trim($directory, '/').'/'.bin2hex(random_bytes(20)).'.webp';

        if (! Storage::disk('public')->put($path, (string) $image->toWebp(82, strip: true))) {
            throw new RuntimeException('The optimized image could not be saved.');
        }

        return $path;
    }

    public function addProductImage(Product $product, UploadedFile $upload, ?string $altText = null): ProductImage
    {
        $path = $this->storeOptimized($upload, 'products/'.$product->getKey());

        try {
            return DB::transaction(function () use ($product, $path, $altText): ProductImage {
                $lockedProduct = Product::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();
                $isPrimary = ! $lockedProduct->images()->where('is_primary', true)->exists();
                $sortOrder = (int) $lockedProduct->images()->max('sort_order') + 1;

                $image = $lockedProduct->images()->create([
                    'image_path' => $path,
                    'alt_text' => $altText,
                    'sort_order' => $sortOrder,
                    'is_primary' => $isPrimary,
                ]);

                $this->activityLogService->record('product.image.added', $lockedProduct, 'Product image added.', ['image_id' => $image->id]);

                return $image;
            });
        } catch (\Throwable $exception) {
            $this->delete($path);
            throw $exception;
        }
    }

    /**
     * @param  list<UploadedFile>  $uploads
     * @return list<ProductImage>
     */
    public function addProductImages(Product $product, array $uploads, ?string $altText = null): array
    {
        if ($uploads === []) {
            return [];
        }

        $paths = [];

        try {
            return DB::transaction(function () use ($product, $uploads, $altText, &$paths): array {
                $lockedProduct = Product::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();
                $isPrimary = ! $lockedProduct->images()->where('is_primary', true)->exists();
                $sortOrder = (int) $lockedProduct->images()->max('sort_order') + 1;
                $createdImages = [];

                foreach ($uploads as $upload) {
                    $path = $this->storeOptimized($upload, 'products/'.$lockedProduct->getKey());
                    $paths[] = $path;

                    $image = $lockedProduct->images()->create([
                        'image_path' => $path,
                        'alt_text' => $altText,
                        'sort_order' => $sortOrder++,
                        'is_primary' => $isPrimary,
                    ]);

                    $this->activityLogService->record('product.image.added', $lockedProduct, 'Product image added.', ['image_id' => $image->id]);
                    $createdImages[] = $image;
                    $isPrimary = false;
                }

                return $createdImages;
            });
        } catch (\Throwable $exception) {
            foreach ($paths as $path) {
                $this->delete($path);
            }

            throw $exception;
        }
    }

    public function replaceProductImage(Product $product, ProductImage $image, UploadedFile $upload, ?string $altText = null): ProductImage
    {
        $this->assertBelongsTo($product, $image);
        $newPath = $this->storeOptimized($upload, 'products/'.$product->getKey());
        $oldPath = $image->image_path;

        try {
            DB::transaction(function () use ($product, $image, $newPath, $altText): void {
                Product::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();
                $lockedImage = ProductImage::query()->whereKey($image->getKey())->lockForUpdate()->firstOrFail();
                $this->assertBelongsTo($product, $lockedImage);
                $lockedImage->forceFill(['image_path' => $newPath, 'alt_text' => $altText])->save();
                $this->activityLogService->record('product.image.replaced', $product, 'Product image replaced.', ['image_id' => $image->id]);
            });
        } catch (\Throwable $exception) {
            $this->delete($newPath);
            throw $exception;
        }

        $this->delete($oldPath);

        return $image->refresh();
    }

    public function setPrimary(Product $product, ProductImage $image): void
    {
        $this->assertBelongsTo($product, $image);

        DB::transaction(function () use ($product, $image): void {
            $lockedProduct = Product::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();
            $lockedImage = $lockedProduct->images()->whereKey($image->getKey())->lockForUpdate()->firstOrFail();
            $lockedProduct->images()->update(['is_primary' => false]);
            $lockedImage->forceFill(['is_primary' => true])->save();
            $this->activityLogService->record('product.image.primary_changed', $lockedProduct, 'Primary product image changed.', ['image_id' => $lockedImage->id]);
        });
    }

    /** @param list<int> $imageIds */
    public function reorder(Product $product, array $imageIds): void
    {
        DB::transaction(function () use ($product, $imageIds): void {
            $lockedProduct = Product::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();
            $existingIds = $lockedProduct->images()->lockForUpdate()->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();
            $requestedIds = array_map('intval', $imageIds);

            if (count($requestedIds) !== count(array_unique($requestedIds)) || $existingIds !== collect($requestedIds)->sort()->values()->all()) {
                throw new RuntimeException('The image order must include every product image exactly once.');
            }

            foreach ($requestedIds as $sortOrder => $imageId) {
                ProductImage::query()->where('product_id', $lockedProduct->getKey())->whereKey($imageId)->update(['sort_order' => $sortOrder]);
            }

            $this->activityLogService->record('product.images.reordered', $lockedProduct, 'Product images reordered.', ['image_ids' => $requestedIds]);
        });
    }

    public function deleteProductImage(Product $product, ProductImage $image): void
    {
        $this->assertBelongsTo($product, $image);
        $oldPath = $image->image_path;

        DB::transaction(function () use ($product, $image): void {
            $lockedProduct = Product::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();
            $lockedImage = $lockedProduct->images()->whereKey($image->getKey())->lockForUpdate()->firstOrFail();
            $wasPrimary = $lockedImage->is_primary;
            $lockedImage->delete();

            if ($wasPrimary) {
                $nextImage = $lockedProduct->images()->orderBy('sort_order')->first();
                $nextImage?->forceFill(['is_primary' => true])->save();
            }

            $this->activityLogService->record('product.image.deleted', $lockedProduct, 'Product image deleted.', ['image_id' => $image->id]);
        });

        $this->delete($oldPath);
    }

    public function delete(?string $path): void
    {
        if ($path !== null && $path !== '') {
            Storage::disk('public')->delete($path);
        }
    }

    private function assertBelongsTo(Product $product, ProductImage $image): void
    {
        if ((int) $image->product_id !== (int) $product->getKey()) {
            abort(404);
        }
    }
}
