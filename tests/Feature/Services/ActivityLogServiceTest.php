<?php

namespace Tests\Feature\Services;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_records_actor_subject_properties_and_ip_address(): void
    {
        $user = User::factory()->admin()->create();
        $product = Product::factory()->create();

        $activity = app(ActivityLogService::class)->record(
            'product.updated',
            $product,
            'Product details updated.',
            ['fields' => ['name', 'availability_status']],
            $user,
            '203.0.113.17',
        );

        $this->assertSame($user->id, $activity->user_id);
        $this->assertSame(Product::class, $activity->subject_type);
        $this->assertSame($product->id, $activity->subject_id);
        $this->assertSame(['fields' => ['name', 'availability_status']], $activity->properties);
        $this->assertSame('203.0.113.17', $activity->ip_address);
        $this->assertNotNull($activity->created_at);
    }

    public function test_activity_logs_remain_when_a_subject_is_hard_deleted(): void
    {
        $product = Product::factory()->create();
        $activity = app(ActivityLogService::class)->record('product.created', $product);

        $product->forceDelete();

        $this->assertDatabaseHas('activity_logs', [
            'id' => $activity->id,
            'subject_type' => Product::class,
            'subject_id' => $product->id,
        ]);
        $this->assertNull($activity->fresh()->subject);
    }

    public function test_actor_and_ip_are_optional(): void
    {
        $activity = app(ActivityLogService::class)->record('maintenance.completed');

        $this->assertNull($activity->user_id);
        $this->assertTrue(
            $activity->ip_address === null || filter_var($activity->ip_address, FILTER_VALIDATE_IP) !== false,
        );
        $this->assertCount(1, ActivityLog::query()->where('action', 'maintenance.completed')->get());
    }
}
