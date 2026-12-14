<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Notifications\AdminActivityNotification;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationCenterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function recipient(string $role): User
    {
        $user = User::factory()->create(['status' => 'active']);
        $user->assignRole($role);

        return $user;
    }

    private function sendNote(User $user): void
    {
        $user->notify(new AdminActivityNotification('Đơn hàng mới', 'Đơn #42', '/admin/orders/42', 'Minh'));
    }

    public function test_guest_and_customer_cannot_use_admin_inbox(): void
    {
        $this->getJson(route('admin.notifications.index'))->assertUnauthorized();
        $this->actingAs($this->recipient('customer'));
        $this->getJson(route('admin.notifications.index'))->assertForbidden();
        $this->postJson(route('admin.notifications.read-all'))->assertForbidden();
    }

    public function test_listing_and_read_actions_are_scoped_to_current_user(): void
    {
        $user = $this->recipient('staff');
        $other = $this->recipient('admin');
        $this->sendNote($other);
        $foreign = $other->notifications()->firstOrFail();
        $this->sendNote($user);
        $this->sendNote($user);
        $this->actingAs($user);
        $url = route('admin.notifications.index');
        $this->getJson($url.'?count_only=1')->assertExactJson(['unread' => 2]);
        $page = $this->getJson($url)->assertOk()->assertJsonCount(2, 'items')
            ->assertJsonPath('items.0.url', '/admin/orders/42');
        $this->postJson(route('admin.notifications.read', $foreign->id))->assertNotFound();
        $this->postJson($page->json('items.0.readUrl'))->assertJsonPath('unread', 1);
        $this->postJson($page->json('items.0.readUrl'))->assertJsonPath('unread', 1);
        $this->getJson($url.'?filter=unread')->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.id', $page->json('items.1.id'));
        $this->postJson(route('admin.notifications.read-all'))->assertJsonPath('unread', 0);
        $this->getJson($url.'?filter=unread')->assertJsonCount(0, 'items');
        $this->assertTrue($foreign->refresh()->unread());
    }

    public function test_pagination_preserves_notifications_with_identical_timestamps(): void
    {
        $this->freezeTime();
        $user = $this->recipient('warehouse');
        $this->actingAs($user);
        for ($i = 0; $i < 13; $i++) {
            $this->sendNote($user);
        }
        $url = route('admin.notifications.index');
        $first = $this->getJson($url)->assertOk()->json();
        $last = $this->getJson($url.'?cursor='.urlencode($first['next']))->assertOk()->json();
        $this->assertNull($last['next']);
        $this->assertEqualsCanonicalizing(
            $user->notifications()->pluck('id')->all(),
            array_column(array_merge($first['items'], $last['items']), 'id')
        );
        $this->getJson($url.'?filter=unknown')->assertUnprocessable();
    }

    public function test_return_alert_reaches_refund_team_and_excludes_sender(): void
    {
        $actor = $this->recipient('admin');
        $sales = $this->recipient('sales');
        $warehouse = $this->recipient('warehouse');
        Notification::fake();
        $this->actingAs($actor);
        notifyAdmins('Yêu cầu trả hàng', 'Đơn #42', '/admin/orders/returns/1', 'order.refund');
        Notification::assertSentTo($sales, AdminActivityNotification::class);
        Notification::assertNotSentTo($actor, AdminActivityNotification::class);
        Notification::assertNotSentTo($warehouse, AdminActivityNotification::class);
    }
}
