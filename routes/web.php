<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\Customer;
use App\Http\Controllers\Eo;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public catalog
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/explore', [ProductController::class, 'index'])->name('explore');
Route::get('/tickets/{product}', [ProductController::class, 'show'])->name('products.show');

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
});

// Lupa kata sandi, untuk semua peran.
Route::controller(App\Http\Controllers\Auth\PasswordResetController::class)->group(function () {
    Route::get('/forgot-password', 'request')->name('password.request');
    Route::post('/forgot-password', 'email')->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', 'edit')->name('password.reset');
    Route::post('/reset-password', 'update')->middleware('throttle:5,1')->name('password.update');
});

Route::get('/admin', [AuthController::class, 'showAdminLogin'])->name('admin.login');
Route::post('/admin', [AuthController::class, 'adminLogin'])->middleware('throttle:10,1')->name('admin.authenticate');

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Static pages
|--------------------------------------------------------------------------
*/
Route::view('/syarat-ketentuan', 'pages.terms')->name('pages.terms');
Route::view('/kebijakan-refund', 'pages.refund')->name('pages.refund');
Route::view('/faq', 'pages.faq')->name('pages.faq');
Route::view('/support', 'pages.support')->name('pages.support');

/*
|--------------------------------------------------------------------------
| Payment gateway callback (server-to-server, no session or CSRF token)
|--------------------------------------------------------------------------
*/
Route::post('/payment/midtrans/notification', [PaymentController::class, 'midtransNotification'])
    ->name('payment.midtrans.notification')
    ->withoutMiddleware([ValidateCsrfToken::class]);

/*
|--------------------------------------------------------------------------
| Customer checkout (no cart — pick tickets on the product page, go straight here)
|--------------------------------------------------------------------------
*/
Route::get('/checkout', [CheckoutController::class, 'review'])->name('checkout.review');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:checkout')->name('checkout.store');
Route::get('/checkout/confirmation/{orderNumber}', [CheckoutController::class, 'confirmation'])
    ->name('checkout.confirmation');
Route::post('/checkout/{orderNumber}/pay', [PaymentController::class, 'payGuest'])
    ->middleware('throttle:10,1')
    ->name('checkout.pay');
Route::get('/payment/success', [PaymentController::class, 'returned'])->name('payment.return');
Route::get('/payment/cancel', [PaymentController::class, 'cancelled'])->name('payment.cancel');

Route::middleware(['auth', EnsureRole::class.':customer'])->group(function () {
    Route::get('/orders', [Customer\OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{orderNumber}', [Customer\OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{orderNumber}/cancel', [Customer\OrderController::class, 'cancel'])->name('orders.cancel');

    Route::post('/orders/{orderNumber}/pay', [PaymentController::class, 'pay'])->name('orders.pay');
    Route::get('/profile', [Customer\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [Customer\ProfileController::class, 'update'])->name('profile.update');
});

/*
|--------------------------------------------------------------------------
| Admin
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->middleware(['auth', EnsureRole::class.':admin'])->group(function () {
    Route::get('/dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');

    Route::resource('categories', Admin\CategoryController::class)->except('show');
    Route::resource('products', Admin\ProductController::class)->except('show');

    Route::post('products/{product}/ticket-types', [Admin\TicketTypeController::class, 'store'])->name('ticket-types.store');
    Route::get('ticket-types/{ticketType}/edit', [Admin\TicketTypeController::class, 'edit'])->name('ticket-types.edit');
    Route::put('ticket-types/{ticketType}', [Admin\TicketTypeController::class, 'update'])->name('ticket-types.update');
    Route::delete('ticket-types/{ticketType}', [Admin\TicketTypeController::class, 'destroy'])->name('ticket-types.destroy');
    Route::patch('ticket-types/{ticketType}/sold-out', [Admin\TicketTypeController::class, 'toggleSoldOut'])->name('ticket-types.sold-out');

    Route::get('banners', [Admin\BannerController::class, 'index'])->name('banners.index');
    Route::post('banners', [Admin\BannerController::class, 'store'])->name('banners.store');
    Route::get('banners/{banner}/edit', [Admin\BannerController::class, 'edit'])->name('banners.edit');
    Route::put('banners/{banner}', [Admin\BannerController::class, 'update'])->name('banners.update');
    Route::patch('banners/{banner}/toggle', [Admin\BannerController::class, 'toggle'])->name('banners.toggle');
    Route::delete('banners/{banner}', [Admin\BannerController::class, 'destroy'])->name('banners.destroy');

    Route::get('payments', [Admin\PaymentController::class, 'index'])->name('payments.index');
    Route::get('payments/export', [Admin\PaymentController::class, 'export'])->name('payments.export');
    Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/export', [Admin\OrderController::class, 'export'])->name('orders.export');
    Route::get('orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
    Route::post('orders/{order}/resend', [Admin\OrderController::class, 'resend'])->name('orders.resend');
    Route::post('orders/{order}/refund', [Admin\OrderController::class, 'refund'])->name('orders.refund');

    Route::get('products/{product}/email', [Admin\ProductEmailController::class, 'edit'])->name('products.email.edit');
    Route::put('products/{product}/email', [Admin\ProductEmailController::class, 'update'])->name('products.email.update');
    Route::post('products/{product}/email/reset', [Admin\ProductEmailController::class, 'reset'])->name('products.email.reset');
    Route::get('products/{product}/email/preview', [Admin\ProductEmailController::class, 'preview'])->name('products.email.preview');

    Route::get('email', [Admin\EmailSettingController::class, 'edit'])->name('email.edit');
    Route::put('email', [Admin\EmailSettingController::class, 'update'])->name('email.update');
    Route::post('email/reset', [Admin\EmailSettingController::class, 'reset'])->name('email.reset');
    Route::get('email/preview', [Admin\EmailSettingController::class, 'preview'])->name('email.preview');
    Route::get('withdrawals', [Admin\WithdrawalController::class, 'index'])->name('withdrawals.index');
    Route::post('withdrawals/{withdrawal}/approve', [Admin\WithdrawalController::class, 'approve'])->name('withdrawals.approve');
    Route::post('withdrawals/{withdrawal}/reject', [Admin\WithdrawalController::class, 'reject'])->name('withdrawals.reject');
    Route::post('withdrawals/{withdrawal}/complete', [Admin\WithdrawalController::class, 'complete'])->name('withdrawals.complete');

    Route::get('account', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('account', [AccountController::class, 'update'])->name('account.update');
    Route::resource('accounts', Admin\AccountController::class)->except(['show', 'destroy']);

    Route::resource('eo-accounts', Admin\EoAccountController::class)->except(['show', 'destroy']);
    Route::get('fees', [Admin\PlatformFeeController::class, 'edit'])->name('fees.edit');
    Route::put('fees', [Admin\PlatformFeeController::class, 'update'])->name('fees.update');
    Route::post('eo-accounts/{eoAccount}/fee-settlements', [Admin\FeeSettlementController::class, 'store'])->name('eo-accounts.fees.store');

    // Platform admin scan (platform-owned + any EO tickets).
    Route::get('scan', [Eo\ScanController::class, 'index'])->name('scan.index');
    Route::get('scan/manifest', [Eo\ScanController::class, 'manifest'])->middleware('throttle:30,1')->name('scan.manifest');
    Route::post('scan/sync', [Eo\ScanController::class, 'sync'])->middleware('throttle:30,1')->name('scan.sync');
    Route::post('scan/check', [Eo\ScanController::class, 'check'])->middleware('throttle:240,1')->name('scan.check');
});

/*
|--------------------------------------------------------------------------
| Event Organizer workspace (staff share the prefix; manager-only routes
| are nested under EnsureRole:eo).
|--------------------------------------------------------------------------
*/
Route::prefix('eo')->name('eo.')->middleware(['auth', EnsureRole::class.':eo,eo_staff'])->group(function () {
    Route::get('/dashboard', [Eo\DashboardController::class, 'index'])->name('dashboard');
    Route::get('account', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('account', [AccountController::class, 'update'])->name('account.update');

    // Field operations: EO manager and gate staff.
    Route::get('scan', [Eo\ScanController::class, 'index'])->name('scan.index');
    Route::get('scan/manifest', [Eo\ScanController::class, 'manifest'])->middleware('throttle:30,1')->name('scan.manifest');
    Route::post('scan/sync', [Eo\ScanController::class, 'sync'])->middleware('throttle:30,1')->name('scan.sync');
    Route::post('scan/check', [Eo\ScanController::class, 'check'])->middleware('throttle:240,1')->name('scan.check');

    Route::get('upgrade', [Eo\UpgradeController::class, 'index'])->name('upgrade.index');
    Route::get('upgrade/{ticket}', [Eo\UpgradeController::class, 'show'])->name('upgrade.show');
    Route::post('upgrade/{ticket}', [Eo\UpgradeController::class, 'store'])->middleware('throttle:60,1')->name('upgrade.store');

    Route::get('ots', [Eo\OtsController::class, 'index'])->name('ots.index');
    Route::post('ots', [Eo\OtsController::class, 'store'])->middleware('throttle:60,1')->name('ots.store');
    Route::get('ots/{order}/receipt', [Eo\OtsController::class, 'receipt'])->name('ots.receipt');
    Route::post('ots/{order}/email', [Eo\OtsController::class, 'email'])->middleware('throttle:10,1')->name('ots.email');

    // Manager-only (EO). Field staff never reach these.
    Route::middleware(EnsureRole::class.':eo')->group(function () {
        Route::get('print-template', [Eo\PrintTemplateController::class, 'edit'])->name('print-template.edit');
        Route::put('print-template', [Eo\PrintTemplateController::class, 'update'])->name('print-template.update');
        Route::resource('categories', Eo\CategoryController::class)->except('show');
        Route::resource('products', Eo\ProductController::class)->except('show');

        Route::resource('staff', Eo\StaffController::class)->except(['show', 'destroy']);

        Route::get('orders/export', [Eo\OrderController::class, 'export'])->name('orders.export');
        Route::get('orders', [Eo\OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [Eo\OrderController::class, 'show'])->name('orders.show');
        Route::get('payments', [Eo\PaymentController::class, 'index'])->name('payments.index');
        Route::get('payments/export', [Eo\PaymentController::class, 'export'])->name('payments.export');
        Route::post('withdrawals', [Eo\WithdrawalController::class, 'store'])
            ->middleware('throttle:5,1')
            ->name('withdrawals.store');

        Route::post('products/{product}/ticket-types', [Eo\TicketTypeController::class, 'store'])->name('ticket-types.store');
        Route::get('ticket-types/{ticketType}/edit', [Eo\TicketTypeController::class, 'edit'])->name('ticket-types.edit');
        Route::put('ticket-types/{ticketType}', [Eo\TicketTypeController::class, 'update'])->name('ticket-types.update');
        Route::delete('ticket-types/{ticketType}', [Eo\TicketTypeController::class, 'destroy'])->name('ticket-types.destroy');
        Route::patch('ticket-types/{ticketType}/sold-out', [Eo\TicketTypeController::class, 'toggleSoldOut'])->name('ticket-types.sold-out');
    });
});

/*
|--------------------------------------------------------------------------
| Ticket officer
|--------------------------------------------------------------------------
*/
Route::prefix('officer')->name('officer.')->middleware(['auth', EnsureRole::class.':officer'])->group(function () {
    Route::get('/scan', [Eo\ScanController::class, 'index'])->name('scan.index');
    Route::get('/scan/manifest', [Eo\ScanController::class, 'manifest'])->middleware('throttle:30,1')->name('scan.manifest');
    Route::post('/scan/sync', [Eo\ScanController::class, 'sync'])->middleware('throttle:30,1')->name('scan.sync');
    Route::post('/scan/check', [Eo\ScanController::class, 'check'])->middleware('throttle:240,1')->name('scan.check');
});
