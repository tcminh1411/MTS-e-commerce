<?php

// Định nghĩa các route cho cửa hàng và khu vực quản trị.

use App\Http\Controllers\AddressController;
use App\Http\Controllers\Admin\AttributeController as AdminAttributeController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\ImportReceiptController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PostCategoryController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ProductVariantController;
use App\Http\Controllers\Admin\ReturnRequestController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\SupplierController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WarehouseController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Shop\BlogController;
use App\Http\Controllers\Shop\CartController;
use App\Http\Controllers\Shop\ChatbotController;
use App\Http\Controllers\Shop\CheckoutController;
use App\Http\Controllers\Shop\HomeController;
use App\Http\Controllers\Shop\InvoiceController;
use App\Http\Controllers\Shop\ProductController as ShopProductController;
use App\Http\Controllers\Shop\StockAlertController;
use App\Http\Controllers\Shop\VNPayController;
use App\Http\Controllers\Shop\WishlistController;
use App\Models\User;
use App\Services\AIService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

/*
1. STOREFRONT
Trang chủ, danh sách sản phẩm và trang chi tiết sản phẩm.
*/

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/products', [ShopProductController::class, 'index'])->name('products.index');
Route::get('/products/{slug}', [ShopProductController::class, 'show'])->name('products.show');

/*
2. DASHBOARD
Điều hướng theo quyền: admin/staff vào khu quản trị, warehouse vào khu kho.
*/

Route::get('/dashboard', function () {
    /** @var User|null $user */
    $user = Auth::user();

    if ($user && $user->hasRole('admin') && $user->can('dashboard.view')) {
        return redirect()->route('admin.dashboard');
    }

    if ($user && $user->can('product.view')) {
        return redirect()->route('admin.products.index');
    }

    if ($user && $user->can('inventory.view')) {
        return redirect()->route('admin.inventories.index');
    }

    if ($user && $user->can('import-receipt.view')) {
        return redirect()->route('admin.import_receipts.index');
    }

    if ($user && $user->can('dashboard.view')) {
        return redirect()->route('admin.dashboard');
    }

    if ($user && $user->can('order.view')) {
        return redirect()->route('admin.orders.index');
    }

    if ($user && $user->can('order.refund')) {
        return redirect()->route('admin.orders.returns.index');
    }

    if ($user && $user->can('category.view')) {
        return redirect()->route('admin.categories.index');
    }

    if ($user && $user->can('brand.view')) {
        return redirect()->route('admin.brands.index');
    }

    if ($user && $user->can('attribute.view')) {
        return redirect()->route('admin.attributes.index');
    }

    if ($user && $user->can('coupon.view')) {
        return redirect()->route('admin.coupons.index');
    }

    if ($user && $user->can('user.view')) {
        return redirect()->route('admin.users.index');
    }

    if ($user && $user->can('review.manage')) {
        return redirect()->route('admin.reviews.index');
    }

    if ($user && $user->can('content.manage')) {
        return redirect()->route('admin.banners.index');
    }

    if ($user && $user->can('warehouse.manage')) {
        return redirect()->route('admin.warehouses.index');
    }

    if ($user && $user->can('supplier.manage')) {
        return redirect()->route('admin.suppliers.index');
    }

    return redirect()->route('home');
})->middleware(['auth'])->name('dashboard');

/*
3. TÀI KHOẢN NGƯỜI DÙNG
Hồ sơ cá nhân và danh sách sản phẩm yêu thích, bắt buộc đăng nhập.
*/

Route::middleware('auth')->group(function () {
    // Hồ sơ cá nhân
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    // Địa chỉ giao hàng
    Route::post('addresses', [AddressController::class, 'store'])->middleware('throttle:30,1')->name('addresses.store');
    Route::post('addresses/{address}/default', [AddressController::class, 'setDefault'])->middleware('throttle:30,1')->name('addresses.default');
    Route::delete('addresses/{address}', [AddressController::class, 'destroy'])->middleware('throttle:30,1')->name('addresses.destroy');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Danh sách yêu thích
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/{product}', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
});

/*
4. GIỎ HÀNG
Công khai, giới hạn 60 request/phút.
*/

Route::prefix('cart')->name('cart.')->middleware('throttle:60,1')->group(function () {
    Route::get('/', [CartController::class, 'index'])->name('index');
    Route::post('/', [CartController::class, 'store'])->name('store');
    Route::patch('/{item}', [CartController::class, 'update'])->name('update');
    Route::delete('/{item}', [CartController::class, 'destroy'])->name('destroy');
    Route::delete('/', [CartController::class, 'clear'])->name('clear');
});

/*
5. THÔNG BÁO TỒN KHO
Công khai, giới hạn 5 request/phút.
Khách để lại email để nhận thông báo khi sản phẩm có hàng trở lại.
*/

Route::post('/stock-alerts/{product}', [StockAlertController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('stock-alerts.store');

/*
6. THANH TOÁN
Công khai, đặt hàng giới hạn 10 request/phút.
*/

Route::prefix('checkout')->name('checkout.')->group(function () {
    Route::get('/', [CheckoutController::class, 'index'])->name('index');
    Route::post('/buy-now', [CheckoutController::class, 'buyNow'])->middleware('throttle:10,1,checkout:')->name('buy-now');
    Route::post('/check-coupon', [CheckoutController::class, 'checkCoupon'])->middleware('throttle:30,1')->name('check-coupon');
    Route::post('/', [CheckoutController::class, 'place'])->middleware('throttle:10,1,checkout:')->name('place');
    Route::get('/success/{order}', [CheckoutController::class, 'success'])->name('success');
});

/*
7. VNPAY
return: trình duyệt người dùng quay về.
ipn: VNPay gọi server-to-server để xác nhận giao dịch.
*/

Route::middleware('throttle:30,1')->group(function () {
    Route::post('/vnpay/{order}/retry', [VNPayController::class, 'retry'])->name('vnpay.retry');
    Route::get('/vnpay/{order}/status', [VNPayController::class, 'status'])->name('vnpay.status');
    Route::get('/vnpay/return', [VNPayController::class, 'return'])->name('vnpay.return');
    Route::get('/vnpay/ipn', [VNPayController::class, 'ipn'])->name('vnpay.ipn');
});

/*
8. ĐƠN HÀNG CỦA KHÁCH
Tra cứu đơn hàng, tải hóa đơn, yêu cầu trả hàng và đánh giá sản phẩm.
*/

Route::prefix('orders')->name('orders.')->group(function () {
    Route::get('/', [App\Http\Controllers\Shop\OrderController::class, 'index'])->name('index');
    Route::get('/{order}', [App\Http\Controllers\Shop\OrderController::class, 'show'])->name('show');
    Route::post('/{order}/cancel', [App\Http\Controllers\Shop\OrderController::class, 'cancel'])->middleware('throttle:30,1')->name('cancel');
    Route::patch('/{order}/confirm-received', [App\Http\Controllers\Shop\OrderController::class, 'confirmReceived'])->middleware('throttle:30,1')->name('confirm-received');
    Route::get('/{order}/invoice', [InvoiceController::class, 'download'])->name('invoice');

    // Yêu cầu trả hàng
    Route::get('/{order}/return', [App\Http\Controllers\Shop\ReturnRequestController::class, 'create'])->name('return.create');
    Route::post('/{order}/return', [App\Http\Controllers\Shop\ReturnRequestController::class, 'store'])->name('return.store');

    // Đánh giá sản phẩm, bắt buộc đăng nhập và chỉ áp dụng cho đơn đã hoàn thành
    Route::middleware('auth')->group(function () {
        Route::get('/{order}/reviews/create', [App\Http\Controllers\Shop\ReviewController::class, 'create'])->name('reviews.create');
        Route::post('/{order}/reviews', [App\Http\Controllers\Shop\ReviewController::class, 'store'])->name('reviews.store');
    });
});

/*
9. TRANG NỘI DUNG CÔNG KHAI
FAQ, trang tĩnh và blog.
*/

// Câu hỏi thường gặp
Route::get('/faq', [App\Http\Controllers\Shop\FaqController::class, 'index'])->name('faq.index');

// Trang tĩnh: About / Terms / Privacy
Route::get('/page/{page}', [App\Http\Controllers\Shop\PageController::class, 'show'])->name('page.show');

// Blog
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{post}', [BlogController::class, 'show'])->name('blog.show');

// Chatbot AI
Route::post('/chatbot', [ChatbotController::class, 'reply'])
    ->middleware('throttle:10,1')
    ->name('chatbot.reply');
/*
10. KHU VỰC QUẢN TRỊ
Yêu cầu đăng nhập; quyền được kiểm soát bằng permission trên từng route.
Thứ tự nhóm: Dashboard → Danh mục → Đơn hàng → Nội dung → Kho hàng.
*/

Route::middleware(['auth'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // 10.1 DASHBOARD
        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->middleware('permission:dashboard.view')
            ->name('dashboard');

        Route::post('products/generate-description', function (Request $request, AIService $ai) {
            $request->validate(['name' => ['required', 'string'], 'category' => ['nullable', 'string']]);
            try {
                $description = $ai->generateProductDescription($request->name, $request->category ?? 'Sản phẩm công nghệ');

                return response()->json(['ok' => true, 'description' => $description]);
            } catch (Throwable $e) {
                Log::error('AI Generate Description Failed', [
                    'exception' => $e,
                ]);

                return response()->json([
                    'ok' => false,
                    'message' => 'Không thể tạo mô tả tự động lúc này. Vui lòng thử lại sau.',
                ], 500);
            }
        })->middleware('permission:product.create')->name('products.generate-description');

        // 10.2 SẢN PHẨM
        Route::get('products', [AdminProductController::class, 'index'])
            ->middleware('permission:product.view')->name('products.index');
        Route::get('products/create', [AdminProductController::class, 'create'])
            ->middleware('permission:product.create')->name('products.create');
        Route::post('products', [AdminProductController::class, 'store'])
            ->middleware('permission:product.create')->name('products.store');
        Route::get('products/{product}/edit', [AdminProductController::class, 'edit'])
            ->middleware('permission:product.update')->name('products.edit');
        Route::match(['put', 'patch'], 'products/{product}', [AdminProductController::class, 'update'])
            ->middleware('permission:product.update')->name('products.update');
        Route::delete('products/{product}', [AdminProductController::class, 'destroy'])
            ->middleware('permission:product.delete')->name('products.destroy');

        Route::prefix('products/{product}')->name('products.')->group(function () {
            Route::post('variants', [ProductVariantController::class, 'store'])->middleware('permission:product.create')->name('variants.store');
            Route::put('variants/{variant}', [ProductVariantController::class, 'update'])->middleware('permission:product.update')->name('variants.update');
            Route::delete('variants/{variant}', [ProductVariantController::class, 'destroy'])->middleware('permission:product.delete')->name('variants.destroy');
        });

        // Danh mục / Thương hiệu / Thuộc tính
        Route::get('categories', [CategoryController::class, 'index'])
            ->middleware('permission:category.view')->name('categories.index');
        Route::get('categories/create', [CategoryController::class, 'create'])
            ->middleware('permission:category.create')->name('categories.create');
        Route::post('categories', [CategoryController::class, 'store'])
            ->middleware('permission:category.create')->name('categories.store');
        Route::get('categories/{category}/edit', [CategoryController::class, 'edit'])
            ->middleware('permission:category.update')->name('categories.edit');
        Route::match(['put', 'patch'], 'categories/{category}', [CategoryController::class, 'update'])
            ->middleware('permission:category.update')->name('categories.update');
        Route::delete('categories/{category}', [CategoryController::class, 'destroy'])
            ->middleware('permission:category.delete')->name('categories.destroy');

        Route::get('brands', [BrandController::class, 'index'])
            ->middleware('permission:brand.view')->name('brands.index');
        Route::get('brands/create', [BrandController::class, 'create'])
            ->middleware('permission:brand.create')->name('brands.create');
        Route::post('brands', [BrandController::class, 'store'])
            ->middleware('permission:brand.create')->name('brands.store');
        Route::get('brands/{brand}/edit', [BrandController::class, 'edit'])
            ->middleware('permission:brand.update')->name('brands.edit');
        Route::match(['put', 'patch'], 'brands/{brand}', [BrandController::class, 'update'])
            ->middleware('permission:brand.update')->name('brands.update');
        Route::delete('brands/{brand}', [BrandController::class, 'destroy'])
            ->middleware('permission:brand.delete')->name('brands.destroy');

        Route::get('attributes', [AdminAttributeController::class, 'index'])
            ->middleware('permission:attribute.view')->name('attributes.index');
        Route::get('attributes/create', [AdminAttributeController::class, 'create'])
            ->middleware('permission:attribute.create')->name('attributes.create');
        Route::post('attributes', [AdminAttributeController::class, 'store'])
            ->middleware('permission:attribute.create')->name('attributes.store');
        Route::get('attributes/{attribute}/edit', [AdminAttributeController::class, 'edit'])
            ->middleware('permission:attribute.update')->name('attributes.edit');
        Route::match(['put', 'patch'], 'attributes/{attribute}', [AdminAttributeController::class, 'update'])
            ->middleware('permission:attribute.update')->name('attributes.update');
        Route::delete('attributes/{attribute}', [AdminAttributeController::class, 'destroy'])
            ->middleware('permission:attribute.delete')->name('attributes.destroy');

        // 10.3 ĐƠN HÀNG
        Route::prefix('orders')->name('orders.')->group(function () {
            Route::get('/', [OrderController::class, 'index'])->middleware('permission:order.view')->name('index');
            Route::middleware('permission:order.refund')->prefix('returns')->name('returns.')->group(function () {
                Route::get('/', [ReturnRequestController::class, 'index'])->name('index');
                Route::get('/{returnRequest}', [ReturnRequestController::class, 'show'])->name('show');
                Route::patch('/{returnRequest}/approve', [ReturnRequestController::class, 'approve'])->name('approve');
                Route::patch('/{returnRequest}/reject', [ReturnRequestController::class, 'reject'])->name('reject');
                Route::patch('/{returnRequest}/mark-refunded', [ReturnRequestController::class, 'markRefunded'])->name('markRefunded');
            });
            Route::get('/{order}', [OrderController::class, 'show'])->middleware('permission:order.view')->name('show');
            Route::get('/{order}/invoice', [InvoiceController::class, 'download'])->middleware('permission:order.view')->name('invoice');
            Route::patch('/{order}/status', [OrderController::class, 'updateStatus'])->middleware('permission:order.update|order.cancel')->name('updateStatus');
            Route::post('/{order}/refunds', [ReturnRequestController::class, 'refund'])->middleware('permission:order.refund')->name('refund');
            Route::patch('/{order}/payment-status', [OrderController::class, 'updatePaymentStatus'])->middleware('permission:order.refund')->name('updatePaymentStatus');
        });

        // 10.4 NỘI DUNG
        Route::middleware('permission:content.manage')->group(function () {
            Route::resource('banners', BannerController::class)->except('show');
            Route::resource('faqs', FaqController::class)->except('show');
            Route::resource('pages', PageController::class)->except('show');
            Route::resource('post_categories', PostCategoryController::class)->except('show');
            Route::resource('posts', PostController::class)->except('show');
        });

        Route::middleware('permission:review.manage')->group(function () {
            Route::prefix('reviews')->name('reviews.')->group(function () {
                Route::get('/', [ReviewController::class, 'index'])->name('index');
                Route::patch('/{review}/hide', [ReviewController::class, 'hide'])->name('hide');
                Route::patch('/{review}/show', [ReviewController::class, 'show'])->name('show');
            });
        });

        // Dữ liệu nền
        Route::middleware('permission:warehouse.manage')->group(function () {
            Route::resource('warehouses', WarehouseController::class)->except('show');
        });
        Route::middleware('permission:supplier.manage')->group(function () {
            Route::resource('suppliers', SupplierController::class)->except('show');
        });

        Route::prefix('users')->name('users.')->group(function () {
            Route::get('/', [UserController::class, 'index'])
                ->middleware('permission:user.view')->name('index');
            Route::get('/create', [UserController::class, 'create'])
                ->middleware(['permission:user.update', 'permission:role.update'])->name('create');
            Route::post('/', [UserController::class, 'store'])
                ->middleware(['permission:user.update', 'permission:role.update'])->name('store');
            Route::get('/{user}/edit', [UserController::class, 'edit'])
                ->middleware('permission:user.update')->name('edit');
            Route::patch('/{user}/role', [UserController::class, 'updateRole'])
                ->middleware(['permission:user.update', 'permission:role.update'])->name('role');
            Route::patch('/{user}', [UserController::class, 'update'])
                ->middleware('permission:user.update')->name('update');
            Route::patch('/{user}/permissions', [UserController::class, 'updatePermissions'])
                ->middleware(['permission:user.update', 'permission:role.update'])->name('permissions');
        });

        // Coupon
        Route::get('coupons', [CouponController::class, 'index'])
            ->middleware('permission:coupon.view')->name('coupons.index');
        Route::get('coupons/create', [CouponController::class, 'create'])
            ->middleware('permission:coupon.create')->name('coupons.create');
        Route::post('coupons', [CouponController::class, 'store'])
            ->middleware('permission:coupon.create')->name('coupons.store');
        Route::get('coupons/{coupon}/edit', [CouponController::class, 'edit'])
            ->middleware('permission:coupon.update')->name('coupons.edit');
        Route::match(['put', 'patch'], 'coupons/{coupon}', [CouponController::class, 'update'])
            ->middleware('permission:coupon.update')->name('coupons.update');
        Route::delete('coupons/{coupon}', [CouponController::class, 'destroy'])
            ->middleware('permission:coupon.delete')->name('coupons.destroy');
        Route::get('coupons/{coupon}/usages', [CouponController::class, 'usages'])
            ->middleware('permission:coupon.view')->name('coupons.usages');

        // Nhập / Xuất kho
        Route::prefix('inventories')->name('inventories.')->group(function () {
            Route::get('/', [InventoryController::class, 'index'])->middleware('permission:inventory.view')->name('index');
            Route::get('/create', [InventoryController::class, 'create'])->middleware('permission:inventory.adjust')->name('create');
            Route::post('/', [InventoryController::class, 'store'])->middleware('permission:inventory.adjust')->name('store');
        });

        // Phiếu nhập - quyền warehouse chỉ cho xem, lập và sửa phiếu.
        Route::get('import_receipts', [ImportReceiptController::class, 'index'])
            ->middleware('permission:import-receipt.view')->name('import_receipts.index');
        Route::get('import_receipts/create', [ImportReceiptController::class, 'create'])
            ->middleware('permission:import-receipt.create')->name('import_receipts.create');
        Route::post('import_receipts', [ImportReceiptController::class, 'store'])
            ->middleware('permission:import-receipt.create')->name('import_receipts.store');
        Route::get('import_receipts/{import_receipt}', [ImportReceiptController::class, 'show'])
            ->middleware('permission:import-receipt.view')->name('import_receipts.show');
        Route::get('import_receipts/{import_receipt}/edit', [ImportReceiptController::class, 'edit'])
            ->middleware('permission:import-receipt.update')->name('import_receipts.edit');
        Route::match(['put', 'patch'], 'import_receipts/{import_receipt}', [ImportReceiptController::class, 'update'])
            ->middleware('permission:import-receipt.update')->name('import_receipts.update');
        Route::get('import-receipts/{receipt}/print', [ImportReceiptController::class, 'print'])
            ->middleware('permission:import-receipt.view')->name('import-receipts.print');
        Route::delete('import_receipts/{import_receipt}', [ImportReceiptController::class, 'destroy'])
            ->middleware('permission:import-receipt.delete')->name('import_receipts.destroy');
        Route::post('import_receipts/{import_receipt}/confirm', [ImportReceiptController::class, 'confirm'])
            ->middleware('permission:import-receipt.approve')->name('import_receipts.confirm');
        Route::post('import_receipts/{import_receipt}/cancel', [ImportReceiptController::class, 'cancel'])
            ->middleware('permission:import-receipt.cancel')->name('import_receipts.cancel');

        Route::prefix('notifications')->name('notifications.')
            ->middleware('role:admin|staff|sales|catalog|warehouse')
            ->controller(NotificationController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('read-all', 'readAll')->name('read-all');
                Route::post('{id}/read', 'read')->whereUuid('id')->name('read');
            });
    });

require __DIR__.'/auth.php';
