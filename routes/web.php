<?php

use App\Http\Controllers\AdminOrderController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TicketRegistrationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    if (! empty($request->attributes->get('supabase_user')['is_admin'])) {
        return redirect()->route('admin.orders.index');
    }

    return view('tickets');
})->name('home');

Route::get('/tickets', function (Request $request) {
    if (! empty($request->attributes->get('supabase_user')['is_admin'])) {
        return redirect()->route('admin.orders.index');
    }

    return view('tickets');
})->name('tickets');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::get('/auth/callback', [AuthController::class, 'callback'])->name('auth.callback');
Route::get('/auth/csrf', [AuthController::class, 'csrfToken'])->name('auth.csrf');
Route::post('/auth/session', [AuthController::class, 'syncSession'])
    ->middleware('throttle:20,1')
    ->name('auth.session');
Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

Route::middleware('supabase.auth')->group(function () {
    Route::post('/tickets', [TicketRegistrationController::class, 'store'])
        ->middleware('throttle:15,1')
        ->name('ticket.send');

    Route::get('/my-orders', [TicketRegistrationController::class, 'myOrders'])
        ->name('orders.index');

    Route::get('/registration/success/{registration:public_id}', [TicketRegistrationController::class, 'success'])
        ->whereUuid('registration')
        ->name('registration.success');
});

Route::middleware('supabase.admin')
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::patch('/orders/{registration}/accept', [AdminOrderController::class, 'accept'])
            ->whereNumber('registration')
            ->name('orders.accept');
        Route::patch('/orders/{registration}/reject', [AdminOrderController::class, 'reject'])
            ->whereNumber('registration')
            ->name('orders.reject');
    });
