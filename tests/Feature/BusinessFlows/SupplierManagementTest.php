<?php

namespace Tests\Feature\BusinessFlows;

use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SupplierManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);
    }

    public function test_create_edit_deactivate_and_delete_unused_supplier(): void
    {
        $index = route('admin.suppliers.index');
        $this->get(route('admin.suppliers.create'))->assertOk()->assertViewIs('admin.suppliers.create');
        $this->post(route('admin.suppliers.store'), [
            'name' => 'Alpha', 'email' => 'alpha@example.test', 'is_active' => '1',
        ])->assertRedirect($index)->assertSessionHasNoErrors();
        $supplier = Supplier::active()->sole();
        $this->assertSame('alpha@example.test', $supplier->email);
        $this->get(route('admin.suppliers.edit', $supplier))->assertOk()
            ->assertViewHas('supplier', fn ($row) => $row->is($supplier));
        $this->put(route('admin.suppliers.update', $supplier), ['name' => 'Beta'])
            ->assertRedirect($index)->assertSessionHasNoErrors();
        $this->assertFalse($supplier->refresh()->is_active);
        $this->assertSame('Beta', $supplier->name);
        $this->assertSame(0, Supplier::active()->count());
        $this->delete(route('admin.suppliers.destroy', $supplier))->assertRedirect($index);
        $this->assertModelMissing($supplier);
    }

    public static function searchCases(): array
    {
        return [
            ['Alpha', 'active'], ['01234567', 'inactive'],
            ['0900001111', 'active'], ['sales@example.test', 'inactive'],
        ];
    }

    #[DataProvider('searchCases')]
    public function test_search_respects_status_for_every_searchable_field(string $term, string $status): void
    {
        $fields = ['name' => 'Alpha', 'tax_code' => '01234567', 'phone' => '0900001111', 'email' => 'sales@example.test'];
        $active = $status === 'active';
        $target = Supplier::create($fields + ['is_active' => $active]);
        Supplier::create($fields + ['is_active' => ! $active]);
        Supplier::create(['name' => 'Beta', 'is_active' => $active]);

        $this->get(route('admin.suppliers.index', ['q' => ' '.$term.' ', 'status' => $status]))
            ->assertOk()->assertViewHas('suppliers', fn ($rows) => $rows->total() === 1 && $rows->first()->is($target));
    }

    public static function invalidFields(): array
    {
        return [
            ['name', '  '], ['name', str_repeat('a', 201)], ['email', 'bad-email'],
            ['tax_code', str_repeat('1', 51)], ['phone', str_repeat('1', 31)],
            ['address', str_repeat('a', 501)], ['is_active', 'maybe'],
        ];
    }

    #[DataProvider('invalidFields')]
    public function test_invalid_input_cannot_create_or_overwrite_supplier(string $field, string $value): void
    {
        $supplier = Supplier::create(['name' => 'Original', 'is_active' => true]);
        $before = $supplier->fresh()->getAttributes();
        $payload = [$field => $value] + ['name' => 'Replacement'];
        $this->postJson(route('admin.suppliers.store'), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->putJson(route('admin.suppliers.update', $supplier), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertSame($before, Supplier::sole()->getAttributes());
    }

    public function test_warehouse_access_alone_does_not_allow_supplier_changes(): void
    {
        $staff = User::factory()->create();
        $staff->assignRole('warehouse');
        $supplier = Supplier::create(['name' => 'Original']);
        $this->actingAs($staff);
        $this->get(route('admin.suppliers.index'))->assertForbidden();
        $this->post(route('admin.suppliers.store'), ['name' => 'New'])->assertForbidden();
        $this->put(route('admin.suppliers.update', $supplier), ['name' => 'Edited'])->assertForbidden();
        $this->delete(route('admin.suppliers.destroy', $supplier))->assertForbidden();
        $this->assertSame('Original', Supplier::sole()->name);
    }
}
