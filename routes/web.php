<?php

use App\Http\Controllers\{CashController, CustomOrderController, SettingController, PosController, ProductController, ProfileController, PurchaseController, ReportController, UserController};
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('pos.index'));
Route::get('/dashboard', fn () => redirect()->route('pos.index'))->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Kasir, admin, super admin
    Route::middleware('role:kasir,admin,superadmin')->group(function () {
        Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
        Route::get('/pos/search', [PosController::class, 'search'])->name('pos.search');
        Route::get('/pos/scan', [PosController::class, 'scan'])->name('pos.scan');
        Route::post('/pos/checkout', [PosController::class, 'checkout'])->name('pos.checkout');
        Route::get('/pos/receipt/{sale}', [PosController::class, 'receipt'])->name('pos.receipt');
        Route::get('/pos/pending', [PosController::class, 'pending'])->name('pos.pending');
        Route::get('/pos/recent', [PosController::class, 'recent'])->name('pos.recent');
        Route::get('/pos/sales/{sale}/receipt-data', [PosController::class, 'receiptJson'])->name('pos.receiptJson');
        Route::post('/pos/sales/{sale}/confirm', [PosController::class, 'confirm'])->name('pos.confirm');
        Route::post('/pos/sales/{sale}/cancel-pending', [PosController::class, 'cancelPending'])->name('pos.cancelPending');
        Route::get('/pos/test-print', [PosController::class, 'testPrint'])->name('pos.test');
        Route::get('/printer', fn () => view('printer.index'))->name('printer.index');
        Route::get('/price-list', fn () => view('pricelist.index', ['list' => config('pricelist')]))->name('pricelist.index');
        // Stok Barang bisa dilihat semua role (kasir hanya melihat, tanpa harga beli)
        Route::get('/stock', [ProductController::class, 'index'])->name('stock.index');

        Route::get('/orders', [CustomOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/create', [CustomOrderController::class, 'create'])->name('orders.create');
        Route::post('/orders', [CustomOrderController::class, 'store'])->name('orders.store');
        Route::get('/orders/{order}', [CustomOrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/pay', [CustomOrderController::class, 'pay'])->name('orders.pay');
        Route::patch('/orders/{order}/status', [CustomOrderController::class, 'status'])->name('orders.status');
        Route::get('/orders/{order}/invoice', [CustomOrderController::class, 'invoice'])->name('orders.invoice');
        Route::get('/orders/{order}/invoice/download', [CustomOrderController::class, 'download'])->name('orders.download');
        Route::get('/orders/{order}/slip', [CustomOrderController::class, 'slip'])->name('orders.slip');
        Route::get('/orders/{order}/slip-data', [CustomOrderController::class, 'slipData'])->name('orders.slipData');
    });

    // Admin & super admin
    Route::middleware('role:admin,superadmin')->group(function () {
        Route::delete('/orders/{order}', [CustomOrderController::class, 'destroy'])->name('orders.destroy');

        Route::get('/stock/labels', [ProductController::class, 'labels'])->name('stock.labels');
        Route::post('/products/{product}/variants', [ProductController::class, 'storeVariant'])->name('variants.store');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::put('/products/{product}', [ProductController::class, 'updateProduct'])->name('products.update');
        Route::put('/variants/{variant}', [ProductController::class, 'updateVariant'])->name('variants.update');
        Route::resource('purchases', PurchaseController::class)->only(['index', 'create', 'store', 'show']);
        Route::post('/purchases/{purchase}/validate', [PurchaseController::class, 'validatePurchase'])->name('purchases.validate');
        Route::post('/purchases/{purchase}/cancel', [PurchaseController::class, 'cancel'])->name('purchases.cancel');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/cash', [CashController::class, 'index'])->name('cash.index');
        Route::post('/sales/{sale}/void', [CashController::class, 'void'])->name('sales.void');
        Route::get('/settings/payment', [SettingController::class, 'payment'])->name('settings.payment');
        Route::post('/settings/payment', [SettingController::class, 'savePayment'])->name('settings.payment.save');
        Route::delete('/products/{product}', [ProductController::class, 'destroyProduct'])->name('products.destroy');
        Route::delete('/variants/{variant}', [ProductController::class, 'destroyVariant'])->name('variants.destroy');
    });

    // Super admin
    Route::middleware('role:superadmin')->group(function () {
        Route::resource('users', UserController::class)->except(['show']);
    });
});

require __DIR__.'/auth.php';