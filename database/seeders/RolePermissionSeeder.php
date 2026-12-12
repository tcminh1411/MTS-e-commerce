<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'dashboard.view',
            // Sản phẩm
            'product.view',
            'product.create',
            'product.update',
            'product.delete',
            // Danh mục / Thương hiệu / Thuộc tính - chia nhỏ, không gộp manage
            'category.view',
            'category.create',
            'category.update',
            'category.delete',
            'brand.view',
            'brand.create',
            'brand.update',
            'brand.delete',
            'attribute.view',
            'attribute.create',
            'attribute.update',
            'attribute.delete',
            // Đơn hàng
            'order.view',
            'order.update',
            'order.refund',
            'order.cancel',
            // Nhập kho / Tồn kho - chia nhỏ
            'import-receipt.view',
            'import-receipt.create',
            'import-receipt.update',
            'import-receipt.approve',
            'import-receipt.cancel',
            'import-receipt.delete',
            'inventory.view',
            'inventory.adjust',
            'inventory.bulk',
            // Coupon
            'coupon.view',
            'coupon.create',
            'coupon.update',
            'coupon.delete',
            // Quản trị nội dung và dữ liệu nền
            'content.manage',
            'review.manage',
            'supplier.manage',
            'warehouse.manage',
            // Vận chuyển / User / Role
            'shipping.view',
            'shipping.update',
            'user.view',
            'user.update',
            'user.delete',
            'role.view',
            'role.update',
        ];

        foreach ($permissions as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $staff = Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'web']);
        $warehouse = Role::firstOrCreate(['name' => 'warehouse', 'guard_name' => 'web']);
        $sales = Role::firstOrCreate(['name' => 'sales', 'guard_name' => 'web']);
        $catalog = Role::firstOrCreate(['name' => 'catalog', 'guard_name' => 'web']);
        $customer = Role::firstOrCreate(['name' => 'customer', 'guard_name' => 'web']);

        // Admin: tất cả
        $admin->syncPermissions($permissions);

        // Staff: quyền nghiệp vụ chung, không có quyền xóa, hoàn tiền hoặc duyệt phiếu nhập.
        $staff->syncPermissions([
            'dashboard.view',
            'product.view',
            'product.create',
            'product.update',
            'category.view',
            'category.create',
            'category.update',
            'brand.view',
            'brand.create',
            'brand.update',
            'attribute.view',
            'order.view',
            'order.update',
            'import-receipt.view',
            'import-receipt.create',
            'import-receipt.update',
            'inventory.view',
            'inventory.adjust',
            'coupon.view',
            'coupon.create',
            'coupon.update',
        ]);

        // Warehouse: tồn kho và phiếu nhập nháp; không được duyệt, hủy hoặc xóa phiếu.
        $warehouse->syncPermissions([
            'import-receipt.view',
            'import-receipt.create',
            'import-receipt.update',
            'inventory.view',
            'inventory.adjust',
        ]);

        // Bốn cụm vai trò của menu quản trị: Quản trị (admin), Bán hàng (sales),
        // Sản phẩm & nội dung (catalog), Kho vận (warehouse).

        // Sales: xử lý đơn, đổi trả/hoàn tiền, mã giảm giá và đánh giá; không đụng tới sản phẩm hay kho.
        $sales->syncPermissions([
            'order.view',
            'order.update',
            'order.cancel',
            'order.refund',
            'coupon.view',
            'coupon.create',
            'coupon.update',
            'review.manage',
        ]);

        // Catalog: danh mục hàng hóa và nội dung hiển thị (banner, trang, bài viết, FAQ); không có quyền xóa.
        $catalog->syncPermissions([
            'product.view',
            'product.create',
            'product.update',
            'category.view',
            'category.create',
            'category.update',
            'brand.view',
            'brand.create',
            'brand.update',
            'attribute.view',
            'attribute.create',
            'attribute.update',
            'content.manage',
        ]);

        $customer->syncPermissions([]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
