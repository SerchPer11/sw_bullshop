<?php

use App\Http\Controllers\Bussiness\CheckOutController;
use App\Http\Controllers\Bussiness\CouponController;
use App\Http\Controllers\Bussiness\OrderTrackingController;
use App\Http\Controllers\Bussiness\PackageController;
use App\Http\Controllers\Bussiness\POSController;
use App\Http\Controllers\Bussiness\ProductController;
use App\Http\Controllers\Bussiness\WaitListController;
use App\Http\Controllers\Bussiness\WebhookController;
use App\Http\Controllers\Landing\CollectionController;
use App\Http\Controllers\Landing\LobbyController;
use App\Http\Controllers\Legal\LegalController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\Survey\PreRegisterController;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

// Public routes
Route::redirect('/lobby', '/', 301);
// LOBBY
Route::get('/', [LobbyController::class, 'index'])->name('lobby');
Route::get('/coleccion', [CollectionController::class, 'index'])->name('collection.index');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
// Route::get('/apartados', [PopupController::class, 'index'])->name('popups');
// packages
Route::get('/paquete/{slug}', [PackageController::class, 'show'])->name('package.show');
// products
Route::get('/producto/{slug}', [ProductController::class, 'show'])->name('product.show');

Route::middleware(['online.sales'])->group(function () {
    // CHECKOUT
    Route::get('/checkout', [CheckOutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckOutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
    Route::get('/checkout/success/{order_id}', [CheckOutController::class, 'success'])->middleware('throttle:20,1')->name('checkout.success');
    Route::get('/checkout/stripe/success', [CheckOutController::class, 'stripeSuccess'])->middleware('throttle:20,1')->name('checkout.stripe.success');
    Route::get('/checkout/stripe/cancel/{order_id}', [CheckOutController::class, 'stripeCancel'])->middleware('throttle:20,1')->name('checkout.stripe.cancel');

    // Cupons
    Route::post('/apply-coupon', [CouponController::class, 'applyCoupon'])->middleware('throttle:10,1')->name('apply.coupon');

    Route::get('/checkout/postal-code/{cp}', [CheckOutController::class, 'getAddress'])->name('postal-code.lookup')->middleware('throttle:20,1');
});

// Webhook STRIPE (CHECKOUT)
Route::post('/stripe/webhook', [WebhookController::class, 'handle']);

// Waitlist
Route::post('/waitlist', [WaitListController::class, 'store'])->middleware('throttle:10,1')->name('waitlist.store');

// Order tacking
Route::get('/track-order', [OrderTrackingController::class, 'index'])->name('order.track');
Route::post('/track-order', [OrderTrackingController::class, 'search'])->middleware('throttle:15,1')->name('order.search');
Route::get('/track-order/{orderNumber}', [OrderTrackingController::class, 'showCustomer'])
    ->middleware('signed')
    ->name('order.customer.show');
Route::get('/my-orders', [OrderTrackingController::class, 'index'])
    ->middleware('auth')
    ->name('order.my-orders');
// Surveys
Route::get('/encuesta', [PreRegisterController::class, 'create'])
    ->middleware('throttle:60,1') // Limita a 60 visitas por minuto
    ->name('survey.create');
Route::post('/encuesta/store', [PreRegisterController::class, 'store'])
    ->middleware('throttle:5,1') // Limita a 5 envíos por minuto
    ->name('preregistration.store');

Route::get('/ecard/descargar', function () {
    $files = File::files(public_path('Images/Ecards'));

    if (empty($files)) {
        abort(404, 'Las e-cards aún no están listas.');
    }

    $randomFile = $files[array_rand($files)];

    return redirect(asset('Images/Ecards/'.$randomFile->getFilename()));
})->name('ecard.download')
    ->middleware('throttle:5,1'); // Limita a 5 descargas por minuto

/*
Route::redirect('/', 'lobby', 301);

Route::fallback(function () {
    return redirect('/encuesta');
});
*/

// POLITICAS
Route::get('/legal/aviso-de-privacidad', [LegalController::class, 'privacy'])->name('legal.privacy');
Route::get('/legal/terminos-y-condiciones', [LegalController::class, 'terms'])->name('legal.terms');
Route::get('/legal/devoluciones', [LegalController::class, 'refunds'])->name('legal.refunds');
Route::get('/legal/envios', [LegalController::class, 'shipping'])->name('legal.shipping');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Staff order operations
    Route::get('/staff/orders', [OrderTrackingController::class, 'indexStaff'])->middleware('permission:order.staff.index')->name('order.staff.index');
    Route::get('/staff/orders/{orderNumber}', [OrderTrackingController::class, 'show'])->middleware('permission:order.staff.show')->name('order.staff.show');
    Route::patch('/staff/orders/{orderNumber}/payment', [OrderTrackingController::class, 'markPayment'])->middleware('permission:order.staff.update')->name('order.staff.payment');
    Route::patch('/staff/orders/{orderNumber}/delivery', [OrderTrackingController::class, 'markDelivery'])->middleware('permission:order.staff.update')->name('order.staff.delivery');
    Route::patch('/staff/orders/{orderNumber}/shipped', [OrderTrackingController::class, 'markShipped'])->middleware('permission:order.staff.update')->name('order.staff.shipped');
    Route::post('/staff/orders/{orderNumber}/returns', [OrderTrackingController::class, 'processReturn'])->middleware('permission:order.staff.return')->name('order.staff.return');
    Route::post('/staff/orders/{orderNumber}/returns/retry', [OrderTrackingController::class, 'retryReturn'])->middleware('permission:order.staff.return')->name('order.staff.return.retry');

    // Admin order cancellation and refund operations
    Route::post('/admin/orders/{order}/refund', [OrderTrackingController::class, 'refund'])->middleware('permission:order.staff.delete')->name('admin.orders.refund');
    Route::post('/admin/orders/{order}/cancel-cash', [OrderTrackingController::class, 'cancelCash'])->middleware('permission:order.staff.delete')->name('admin.orders.cancel-cash');

    // Mini Punto de Venta (POS) Pop-Up
    Route::get('/event/pos', [POSController::class, 'index'])->middleware('permission:event.pos.index')->name('event.pos.index');
    Route::post('/event/pos/checkout', [POSController::class, 'store'])->middleware('permission:event.pos.store')->name('event.pos.store');
});

require __DIR__.'/auth.php';
