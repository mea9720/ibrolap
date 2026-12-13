<?php

namespace Tests\Feature\Services;

use App\Models\ActivityLog;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\ProductPricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use LogicException;
use RuntimeException;
use Tests\TestCase;

class ProductPricingServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_initial_price_and_history_are_created_together_with_the_actor(): void
    {
        $product = Product::factory()->create();
        $actor = User::factory()->admin()->create();

        $price = app(ProductPricingService::class)->setInitialPrice(
            $product,
            '1299.50',
            $actor,
            'Initial catalog price',
        );

        $this->assertSame('1299.50', $price->price);
        $this->assertSame($actor->id, $price->updated_by);
        $this->assertDatabaseHas('price_histories', [
            'product_id' => $product->id,
            'old_price' => null,
            'new_price' => '1299.50',
            'changed_by' => $actor->id,
            'reason' => 'Initial catalog price',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'product.price.created',
            'user_id' => $actor->id,
            'subject_type' => Product::class,
            'subject_id' => $product->id,
        ]);
    }

    public function test_price_update_adds_history_and_updates_the_actor(): void
    {
        $product = Product::factory()->create();
        $firstActor = User::factory()->create();
        $secondActor = User::factory()->manager()->create();
        $service = app(ProductPricingService::class);

        $service->setInitialPrice($product, '499', $firstActor);
        $updated = $service->updatePrice($product, '429.95', $secondActor, 'Promotion ended');

        $this->assertSame('429.95', $updated->price);
        $this->assertSame($secondActor->id, $updated->updated_by);
        $this->assertDatabaseHas('price_histories', [
            'product_id' => $product->id,
            'old_price' => '499.00',
            'new_price' => '429.95',
            'changed_by' => $secondActor->id,
            'reason' => 'Promotion ended',
        ]);
        $this->assertSame(2, PriceHistory::query()->where('product_id', $product->id)->count());
    }

    public function test_setting_the_same_price_does_not_add_duplicate_history_or_activity(): void
    {
        $product = Product::factory()->create();
        $service = app(ProductPricingService::class);

        $service->setInitialPrice($product, '75.00');
        $returned = $service->updatePrice($product, '75');

        $this->assertSame('75.00', $returned->price);
        $this->assertSame(1, PriceHistory::query()->where('product_id', $product->id)->count());
        $this->assertSame(1, ActivityLog::query()->where('action', 'like', 'product.price.%')->count());
    }

    public function test_negative_and_invalid_precision_prices_are_rejected(): void
    {
        $product = Product::factory()->create();
        $service = app(ProductPricingService::class);

        try {
            $service->setInitialPrice($product, '-0.01');
            $this->fail('A negative price should be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame('Money amounts cannot be negative.', $exception->getMessage());
        }

        try {
            $service->setInitialPrice($product, '10.999');
            $this->fail('Prices with more than two decimal places should be rejected.');
        } catch (InvalidArgumentException) {
            $this->assertDatabaseCount('product_prices', 0);
            $this->assertDatabaseCount('price_histories', 0);
        }
    }

    public function test_a_product_cannot_receive_a_second_initial_price_or_be_updated_without_one(): void
    {
        $product = Product::factory()->create();
        $service = app(ProductPricingService::class);
        $service->setInitialPrice($product, '10.00');

        try {
            $service->setInitialPrice($product, '12.00');
            $this->fail('A second initial price should be rejected.');
        } catch (LogicException) {
            $this->assertSame(1, ProductPrice::query()->where('product_id', $product->id)->count());
        }

        $unpricedProduct = Product::factory()->create();

        $this->expectException(LogicException::class);
        $service->updatePrice($unpricedProduct, '12.00');
    }

    public function test_price_history_and_price_change_roll_back_if_activity_logging_fails(): void
    {
        $product = Product::factory()->create();
        $logger = \Mockery::mock(ActivityLogService::class);
        $logger->shouldReceive('record')->once()->andThrow(new RuntimeException('log unavailable'));
        $service = new ProductPricingService($logger);

        try {
            $service->setInitialPrice($product, '29.99');
            $this->fail('The activity log failure should abort the price transaction.');
        } catch (RuntimeException $exception) {
            $this->assertSame('log unavailable', $exception->getMessage());
        }

        $this->assertDatabaseCount('product_prices', 0);
        $this->assertDatabaseCount('price_histories', 0);
    }
}
