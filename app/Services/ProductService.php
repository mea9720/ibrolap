<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductService
{
    public function __construct(
        private readonly ProductPricingService $pricingService,
        private readonly ActivityLogService $activityLogService,
    ) {}

    /** @param array<string, mixed> $data @param array<int, string|null> $specifications */
    public function create(array $data, array $specifications, User $actor): Product
    {
        return DB::transaction(function () use ($data, $specifications, $actor): Product {
            $productData = collect($data)->except([
                'price',
                'reason',
                'specifications',
                'suppliers',
                'supplier_details',
                'suppliers_present',
            ])->all();
            $productData['sku'] = 'TEMP-'.(string) Str::ulid();
            $product = Product::query()->create($productData);
            $product->forceFill(['sku' => $this->generateSku($product)])->save();
            $product->productAttributeValues()->createMany($this->specificationRows($product, $specifications));
            $this->syncSuppliers($product, $data['suppliers'] ?? [], $data['supplier_details'] ?? []);
            $this->pricingService->setInitialPrice($product, $data['price'], $actor, $data['reason'] ?? 'Initial product price');
            $this->activityLogService->record('product.created', $product, 'Product created.', ['sku' => $product->sku], $actor);

            return $product;
        });
    }

    /** @param array<string, mixed> $data @param array<int, string|null> $specifications */
    public function update(Product $product, array $data, array $specifications, User $actor): Product
    {
        return DB::transaction(function () use ($product, $data, $specifications, $actor): Product {
            $product->fill(collect($data)->except([
                'price',
                'reason',
                'specifications',
                'suppliers',
                'supplier_details',
                'suppliers_present',
            ])->all())->save();
            $rows = $this->specificationRows($product, $specifications);
            $keepIds = array_column($rows, 'attribute_id');
            $product->productAttributeValues()->whereNotIn('attribute_id', $keepIds ?: [0])->delete();

            foreach ($rows as $row) {
                $product->productAttributeValues()->updateOrCreate(
                    ['attribute_id' => $row['attribute_id']],
                    ['value' => $row['value']],
                );
            }

            if (array_key_exists('suppliers', $data) || ! empty($data['suppliers_present'])) {
                $this->syncSuppliers($product, $data['suppliers'] ?? [], $data['supplier_details'] ?? []);
            }

            $this->activityLogService->record('product.updated', $product, 'Product details updated.', ['sku' => $product->sku], $actor);

            return $product->refresh();
        });
    }

    /**
     * @param  array<int, int|string>  $supplierIds
     * @param  array<int|string, array<string, mixed>>  $supplierDetails
     */
    private function syncSuppliers(Product $product, array $supplierIds, array $supplierDetails): void
    {
        $syncData = [];

        foreach ($supplierIds as $supplierId) {
            $id = (int) $supplierId;
            if ($id <= 0) {
                continue;
            }

            $detail = $supplierDetails[$id] ?? $supplierDetails[(string) $id] ?? [];
            $costPrice = $detail['cost_price'] ?? null;
            $notes = isset($detail['notes']) ? trim((string) $detail['notes']) : null;

            $syncData[$id] = [
                'cost_price' => ($costPrice !== null && $costPrice !== '') ? $costPrice : null,
                'notes' => ($notes !== null && $notes !== '') ? $notes : null,
            ];
        }

        $product->suppliers()->sync($syncData);
    }

    private function generateSku(Product $product): string
    {
        $base = 'IBR-'.str_pad((string) $product->getKey(), 6, '0', STR_PAD_LEFT);
        $sku = $base;
        $suffix = 2;

        while (Product::withTrashed()->where('sku', $sku)->where('id', '!=', $product->getKey())->exists()) {
            $sku = $base.'-'.$suffix++;
        }

        return $sku;
    }

    /** @param array<int, string|null> $specifications @return list<array{attribute_id: int, value: string}> */
    private function specificationRows(Product $product, array $specifications): array
    {
        $attributeIds = Category::query()->findOrFail($product->category_id)->attributes()->pluck('attributes.id')->map(fn ($id) => (int) $id)->all();

        return collect($specifications)
            ->filter(fn ($value, $id) => in_array((int) $id, $attributeIds, true) && $value !== null && $value !== '')
            ->map(fn ($value, $id) => ['attribute_id' => (int) $id, 'value' => (string) $value])
            ->values()
            ->all();
    }
}
