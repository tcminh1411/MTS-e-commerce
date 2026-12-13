<?php

namespace Tests\Feature\Seeders;

use App\Models\User;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoUserSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_creates_demo_customers_with_unique_contacts(): void
    {
        $this->seed(DemoUserSeeder::class);

        $users = User::where('email', 'like', 'customer%@gmail.com')->with('roles')->get();
        $this->assertNotEmpty($users);
        $this->assertCount($users->count(), $users->pluck('phone')->unique());
        $this->assertCount($users->count(), $users->pluck('email')->unique());
        foreach ($users as $user) {
            $this->assertNotEmpty($user->phone);
            $this->assertTrue($user->hasRole('customer'));
        }
    }

    public function test_created_at_is_distributed_and_never_in_the_future(): void
    {
        $this->travelTo(now()->startOfMonth()->addDays(3)->setTime(12, 0));
        $this->seed(DemoUserSeeder::class);

        $users = User::where('email', 'like', 'customer%@gmail.com')
            ->orderBy('created_at')
            ->get();

        // All within 365 days ago
        $min = $users->min('created_at');
        $max = $users->max('created_at');
        $this->assertTrue(
            $min->gte(now()->subDays(366)),
            "Min created_at {$min} phải >= now()-366d"
        );
        $this->assertTrue(
            $max->lte(now()),
            "Max created_at {$max} phải <= now()"
        );

        // Giữ yêu cầu phân bố ngày của bộ test gốc.
        $distinct = $users->pluck('created_at')->map(fn ($d) => $d->toDateString())->unique()->count();
        $this->assertGreaterThanOrEqual(
            20,
            $distinct,
            "Chỉ có $distinct distinct dates — spread không đủ"
        );
    }

    public function test_email_verified_at_matches_created_at(): void
    {
        $this->seed(DemoUserSeeder::class);

        $users = User::where('email', 'like', 'customer%@gmail.com')->get();
        foreach ($users as $u) {
            $this->assertNotNull($u->email_verified_at);
            $this->assertTrue(
                abs($u->email_verified_at->diffInSeconds($u->created_at)) <= 1,
                "User {$u->email}: verified_at {$u->email_verified_at} phải == created_at {$u->created_at}"
            );
        }
    }

    public function test_non_demo_users_untouched(): void
    {
        $custom = User::factory()->create([
            'email' => 'custom@example.com',
        ]);
        $originalCreated = $custom->created_at->toDateTimeString();

        $this->seed(DemoUserSeeder::class);

        $fresh = $custom->fresh();
        $this->assertSame(
            $originalCreated,
            $fresh->created_at->toDateTimeString(),
            'User không phải @gmail.com không được đụng created_at'
        );
    }

    public function test_idempotent_rerun(): void
    {
        $this->seed(DemoUserSeeder::class);

        $snapshot = User::where('email', 'like', 'customer%@gmail.com')
            ->orderBy('id')
            ->get()
            ->map(fn ($u) => $u->id.'|'.$u->created_at->toDateTimeString())
            ->all();

        $this->seed(DemoUserSeeder::class);

        $after = User::where('email', 'like', 'customer%@gmail.com')
            ->orderBy('id')
            ->get()
            ->map(fn ($u) => $u->id.'|'.$u->created_at->toDateTimeString())
            ->all();

        $this->assertSame($snapshot, $after, 'Chạy lại không được đổi created_at');
    }

    public function test_similar_email_on_another_domain_is_not_the_seeded_customer(): void
    {
        $other = User::factory()->create([
            'email' => 'customer1@demo.local',
            'phone' => null,
        ]);

        $this->seed(DemoUserSeeder::class);

        $user = User::where('email', 'customer1@gmail.com')->firstOrFail();
        $this->assertNotNull($user->phone);
        $this->assertNotSame($other->id, $user->id);
        $this->assertNull($other->fresh()->phone);
    }

    public function test_at_least_some_users_in_last_30_days(): void
    {
        $this->seed(DemoUserSeeder::class);

        $recent = User::where('email', 'like', 'customer%@gmail.com')
            ->whereBetween('created_at', [now()->subDays(30), now()])
            ->count();

        $this->assertGreaterThanOrEqual(
            1,
            $recent,
            'Cần >=1 user trong 30 ngày để dashboard chart có cột'
        );
    }
}
