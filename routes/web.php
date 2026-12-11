<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DataRequestController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InformationController;
use App\Http\Controllers\MidtransWebhookController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\QuotaController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\ReportExportController;
use App\Http\Controllers\RpcController;
use App\Http\Controllers\StaffDashboardController;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/event', [EventController::class, 'index'])->name('events.index');
Route::get('/event/{slug}', [EventController::class, 'show'])->name('events.show');
Route::get('/api/event/{slug}/kuota', [QuotaController::class, 'show'])->middleware('throttle:120,1')->name('quota.show');
Route::get('/api/health', HealthController::class)->name('api.health');
Route::view('/faq', 'information', ['page' => 'faq'])->name('faq');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.store');
    Route::get('/staf/masuk', [AuthController::class, 'staffLoginForm'])->name('staff.login');
    Route::post('/staf/masuk', [AuthController::class, 'staffLogin'])->middleware('throttle:login')->name('staff.login.store');
    Route::get('/daftar', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:register')->name('register.store');
    Route::get('/lupa-kata-sandi', [AuthController::class, 'forgotForm'])->name('password.request');
    Route::post('/lupa-kata-sandi', [AuthController::class, 'sendResetLink'])->middleware('throttle:password-reset')->name('password.email');
    Route::get('/reset-kata-sandi/{token}', [AuthController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-kata-sandi', [AuthController::class, 'resetPassword'])->middleware('throttle:password-reset-submit')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
    Route::get('/email/verifikasi', [AuthController::class, 'verificationNotice'])->name('verification.notice');
    Route::get('/email/verifikasi/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();

        return redirect()->route('account.orders')->with('status', 'Email berhasil diverifikasi.');
    })->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verifikasi/ulang', [AuthController::class, 'resendVerification'])->middleware('throttle:3,60')->name('verification.send');

    Route::middleware('verified')->group(function () {
        Route::get('/staf/dashboard', [StaffDashboardController::class, 'index'])->middleware('role:rpc_staff')->name('staff.dashboard');
        Route::get('/staf/event/{event}/check-in', [StaffDashboardController::class, 'checkins'])->middleware('role:rpc_staff')->name('staff.checkins');
        Route::get('/akun/pesanan', [AccountController::class, 'orders'])->name('account.orders');
        Route::get('/akun/profil', [AccountController::class, 'profile'])->name('account.profile');
        Route::put('/akun/profil', [AccountController::class, 'updateProfile'])->middleware('throttle:10,1')->name('account.profile.update');
        Route::get('/akun/permintaan-data', [DataRequestController::class, 'index'])->name('account.data-requests');
        Route::post('/akun/permintaan-data', [DataRequestController::class, 'store'])->middleware('throttle:3,60')->name('account.data-requests.store');
        Route::get('/akun/tiket/{ticket}', [AccountController::class, 'ticket'])->name('account.ticket');
        Route::get('/akun/tiket/{ticket}/pdf', [AccountController::class, 'ticketPdf'])->name('account.ticket.pdf');
        Route::get('/akun/tiket/{ticket}/bib', [AccountController::class, 'bibPdf'])->name('account.ticket.bib');
        Route::middleware('role:runner')->group(function (): void {
            Route::get('/event/{eventSlug}/daftar/{category}', [RegistrationController::class, 'show'])->middleware('throttle:10,1')->name('registration.show');
            Route::post('/event/{eventSlug}/daftar/{category}', [RegistrationController::class, 'store'])->middleware('throttle:checkout')->name('registration.store');
        });
        Route::get('/pesanan/{orderCode}', [OrderController::class, 'show'])->name('orders.show');
        Route::post('/pesanan/{orderCode}/batal', [OrderController::class, 'cancel'])->middleware('throttle:5,1')->name('orders.cancel');
        Route::get('/rpc/scan', [RpcController::class, 'index'])->middleware('role:admin,rpc_staff')->name('rpc.scan');
        Route::post('/rpc/scan/cari', [RpcController::class, 'search'])->middleware(['role:admin,rpc_staff', 'throttle:rpc-scan'])->name('rpc.search');
        Route::post('/rpc/scan/{ticket}/klaim', [RpcController::class, 'claim'])->middleware(['role:admin,rpc_staff', 'throttle:rpc-scan'])->name('rpc.claim');
        Route::post('/rpc/scan/{ticket}/batalkan', [RpcController::class, 'revoke'])->middleware(['role:admin', 'throttle:20,1'])->name('rpc.revoke');
        Route::get('/admin/reports/export.xlsx', [ReportExportController::class, 'download'])->middleware('role:admin')->name('admin.reports.export');
    });
});

Route::post('/webhook/midtrans', [MidtransWebhookController::class, 'handle'])->middleware('throttle:300,1')->name('webhook.midtrans');
Route::get('/{page}', [InformationController::class, 'show'])->whereIn('page', ['tentang-kami', 'kontak', 'syarat-ketentuan', 'kebijakan-privasi'])->name('information');
