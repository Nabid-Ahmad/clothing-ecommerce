<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AttributeController;
use App\Http\Controllers\Admin\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CmsController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\CourierController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest:admin')->group(function (): void {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:auth-login')
        ->name('login.store');
});

Route::middleware(['auth:admin', 'admin.access'])->group(function (): void {
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/', DashboardController::class)
        ->middleware('permission:dashboard.view,admin')
        ->name('dashboard');

    // Categories
    Route::prefix('categories')->name('categories.')->group(function (): void {
        Route::get('/', [CategoryController::class, 'index'])->middleware('permission:categories.view,admin')->name('index');
        Route::get('/create', [CategoryController::class, 'create'])->middleware('permission:categories.create,admin')->name('create');
        Route::post('/', [CategoryController::class, 'store'])->middleware('permission:categories.create,admin')->name('store');
        Route::get('/{category}/edit', [CategoryController::class, 'edit'])->middleware('permission:categories.edit,admin')->name('edit');
        Route::put('/{category}', [CategoryController::class, 'update'])->middleware('permission:categories.edit,admin')->name('update');
        Route::delete('/{category}', [CategoryController::class, 'destroy'])->middleware('permission:categories.delete,admin')->name('destroy');
    });

    // Brands
    Route::prefix('brands')->name('brands.')->group(function (): void {
        Route::get('/', [BrandController::class, 'index'])->middleware('permission:brands.view,admin')->name('index');
        Route::get('/create', [BrandController::class, 'create'])->middleware('permission:brands.create,admin')->name('create');
        Route::post('/', [BrandController::class, 'store'])->middleware('permission:brands.create,admin')->name('store');
        Route::get('/{brand}/edit', [BrandController::class, 'edit'])->middleware('permission:brands.edit,admin')->name('edit');
        Route::put('/{brand}', [BrandController::class, 'update'])->middleware('permission:brands.edit,admin')->name('update');
        Route::delete('/{brand}', [BrandController::class, 'destroy'])->middleware('permission:brands.delete,admin')->name('destroy');
    });

    // Attributes & Values
    Route::prefix('attributes')->name('attributes.')->group(function (): void {
        Route::get('/', [AttributeController::class, 'index'])->middleware('permission:attributes.view,admin')->name('index');
        Route::post('/', [AttributeController::class, 'store'])->middleware('permission:attributes.manage,admin')->name('store');
        Route::put('/{attribute}', [AttributeController::class, 'update'])->middleware('permission:attributes.manage,admin')->name('update');
        Route::delete('/{attribute}', [AttributeController::class, 'destroy'])->middleware('permission:attributes.manage,admin')->name('destroy');
        Route::post('/{attribute}/values', [AttributeController::class, 'storeValue'])->middleware('permission:attributes.manage,admin')->name('values.store');
        Route::delete('/{attribute}/values/{value}', [AttributeController::class, 'destroyValue'])->middleware('permission:attributes.manage,admin')->name('values.destroy');
    });

    // Products & Gallery
    Route::prefix('products')->name('products.')->group(function (): void {
        Route::get('/', [ProductController::class, 'index'])->middleware('permission:products.view,admin')->name('index');
        Route::get('/create', [ProductController::class, 'create'])->middleware('permission:products.create,admin')->name('create');
        Route::post('/', [ProductController::class, 'store'])->middleware('permission:products.create,admin')->name('store');
        Route::post('/bulk', [ProductController::class, 'bulkAction'])->middleware('permission:products.edit,admin')->name('bulk');
        Route::get('/{product}/edit', [ProductController::class, 'edit'])->middleware('permission:products.edit,admin')->name('edit');
        Route::put('/{product}', [ProductController::class, 'update'])->middleware('permission:products.edit,admin')->name('update');
        Route::delete('/{product}', [ProductController::class, 'destroy'])->middleware('permission:products.delete,admin')->name('destroy');
        Route::post('/{product}/images/{image}/primary', [ProductController::class, 'setPrimaryImage'])->middleware('permission:products.edit,admin')->name('images.primary');
        Route::delete('/{product}/images/{image}', [ProductController::class, 'destroyImage'])->middleware('permission:products.edit,admin')->name('images.destroy');
    });

    // Inventory & Stock Ledger
    Route::prefix('inventory')->name('inventory.')->group(function (): void {
        Route::get('/', [InventoryController::class, 'index'])->middleware('permission:inventory.view,admin')->name('index');
        Route::post('/adjust', [InventoryController::class, 'adjust'])->middleware('permission:inventory.adjust,admin')->name('adjust');
        Route::get('/movements', [InventoryController::class, 'movements'])->middleware('permission:inventory.view,admin')->name('movements');
        Route::get('/export', [InventoryController::class, 'export'])->middleware('permission:inventory.manage,admin')->name('export');
    });

    // Orders & Fulfillment
    Route::prefix('orders')->name('orders.')->group(function (): void {
        Route::get('/', [OrderController::class, 'index'])->middleware('permission:orders.view,admin')->name('index');
        Route::post('/bulk-status', [OrderController::class, 'bulkStatus'])->middleware('permission:orders.manage,admin')->name('bulk-status');
        Route::get('/{order}', [OrderController::class, 'show'])->middleware('permission:orders.view,admin')->name('show');
        Route::post('/{order}/status', [OrderController::class, 'updateStatus'])->middleware('permission:orders.manage,admin')->name('status');
        Route::post('/{order}/restock', [OrderController::class, 'restockReturn'])->middleware('permission:inventory.adjust,admin')->name('restock');
        Route::post('/{order}/note', [OrderController::class, 'updateNote'])->middleware('permission:orders.manage,admin')->name('note');
        Route::post('/{order}/shipments', [OrderController::class, 'createShipment'])->middleware('permission:couriers.manage,admin')->name('shipments.store');
        Route::post('/{order}/shipments/{shipment}/status', [OrderController::class, 'updateShipmentStatus'])->middleware('permission:couriers.manage,admin')->name('shipments.status');
        Route::get('/{order}/invoice', [OrderController::class, 'invoice'])->middleware('permission:orders.view,admin')->name('invoice');
    });

    // Customers
    Route::prefix('customers')->name('customers.')->group(function (): void {
        Route::get('/', [CustomerController::class, 'index'])->middleware('permission:customers.view,admin')->name('index');
        Route::get('/{customer}', [CustomerController::class, 'show'])->middleware('permission:customers.view,admin')->name('show');
        Route::post('/{customer}/status', [CustomerController::class, 'updateStatus'])->middleware('permission:customers.manage,admin')->name('status');
        Route::post('/{customer}/notes', [CustomerController::class, 'updateNotes'])->middleware('permission:customers.manage,admin')->name('notes');
    });

    // Reviews
    Route::prefix('reviews')->name('reviews.')->middleware('permission:reviews.moderate,admin')->group(function (): void {
        Route::get('/', [ReviewController::class, 'index'])->name('index');
        Route::post('/{review}/moderate', [ReviewController::class, 'moderate'])->name('moderate');
        Route::delete('/{review}', [ReviewController::class, 'destroy'])->name('destroy');
    });

    // Reports
    Route::prefix('reports')->name('reports.')->group(function (): void {
        Route::get('/', [ReportController::class, 'index'])->middleware('permission:reports.view,admin')->name('index');
        Route::get('/export', [ReportController::class, 'export'])->middleware('permission:reports.export,admin')->name('export');
    });

    // Banners (storefront hero slider & promo banners)
    Route::prefix('banners')->name('banners.')->middleware('permission:banners.manage,admin')->group(function (): void {
        Route::get('/', [BannerController::class, 'index'])->name('index');
        Route::get('/create', [BannerController::class, 'create'])->name('create');
        Route::post('/', [BannerController::class, 'store'])->name('store');
        Route::get('/{banner}/edit', [BannerController::class, 'edit'])->name('edit');
        Route::put('/{banner}', [BannerController::class, 'update'])->name('update');
        Route::delete('/{banner}', [BannerController::class, 'destroy'])->name('destroy');
    });

    // Website CMS (Header, Footer, Homepage & About sections)
    Route::prefix('cms')->name('cms.')->middleware('permission:pages.manage,admin')->group(function (): void {
        Route::get('/header', [CmsController::class, 'header'])->name('header');
        Route::put('/header', [CmsController::class, 'updateHeader'])->name('header.update');
        Route::get('/footer', [CmsController::class, 'footer'])->name('footer');
        Route::put('/footer', [CmsController::class, 'updateFooter'])->name('footer.update');
        Route::get('/homepage', [CmsController::class, 'homepage'])->name('homepage');
        Route::put('/homepage', [CmsController::class, 'updateHomepage'])->name('homepage.update');
    });

    // Coupons
    Route::prefix('coupons')->name('coupons.')->middleware('permission:coupons.manage,admin')->group(function (): void {
        Route::get('/', [CouponController::class, 'index'])->name('index');
        Route::get('/create', [CouponController::class, 'create'])->name('create');
        Route::post('/', [CouponController::class, 'store'])->name('store');
        Route::get('/{coupon}/edit', [CouponController::class, 'edit'])->name('edit');
        Route::put('/{coupon}', [CouponController::class, 'update'])->name('update');
        Route::delete('/{coupon}', [CouponController::class, 'destroy'])->name('destroy');
    });

    // Payments
    Route::prefix('payments')->name('payments.')->group(function (): void {
        Route::get('/', [PaymentController::class, 'index'])->middleware('permission:payments.view,admin')->name('index');
        Route::post('/{payment}/verify', [PaymentController::class, 'verify'])->middleware('permission:payments.manage,admin')->name('verify');
        Route::post('/{payment}/fail', [PaymentController::class, 'fail'])->middleware('permission:payments.manage,admin')->name('fail');
        Route::post('/{payment}/refund', [PaymentController::class, 'refund'])->middleware('permission:payments.manage,admin')->name('refund');
    });

    // Couriers
    Route::prefix('couriers')->name('couriers.')->group(function (): void {
        Route::get('/', [CourierController::class, 'index'])->middleware('permission:couriers.view,admin')->name('index');
        Route::put('/{courier}', [CourierController::class, 'update'])->middleware('permission:couriers.manage,admin')->name('update');
    });

    // System
    Route::get('/roles', [RoleController::class, 'index'])
        ->middleware('permission:roles.view,admin')
        ->name('roles.index');
    Route::put('/roles/{role}', [RoleController::class, 'update'])
        ->middleware('permission:roles.manage,admin')
        ->name('roles.update');

    Route::get('/settings', [SettingController::class, 'index'])
        ->middleware('permission:settings.view,admin')
        ->name('settings.index');
    Route::put('/settings', [SettingController::class, 'update'])
        ->middleware('permission:settings.edit,admin')
        ->name('settings.update');

    Route::get('/activity-logs', [ActivityLogController::class, 'index'])
        ->middleware('permission:activity_logs.view,admin')
        ->name('activity-logs.index');
});
