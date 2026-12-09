<?php

use App\Http\Controllers\Admin\CompanyProfileController;
use App\Http\Controllers\Admin\InvoiceChangeReviewController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\InvoiceChangeRequestController;
use App\Http\Controllers\InvoiceController;
use App\Models\Invoice;
use App\Models\InvoiceChangeRequest;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login')->name('login.store');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:6,1')->name('password.update');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/', function () {
        $user = request()->user();
        $invoices = Invoice::query()
            ->when(! $user->isAdmin(), fn ($query) => $query->where('created_by', $user->id));

        return view('dashboard', [
            'draftCount' => (clone $invoices)->where('status', 'draft')->count(),
            'issuedCount' => (clone $invoices)->whereIn('status', ['issued', 'correction_pending', 'cancellation_pending'])->count(),
            'pendingRequestCount' => $user->isAdmin()
                ? InvoiceChangeRequest::query()->where('status', 'pending')->count()
                : 0,
            'staffCount' => $user->isAdmin() ? User::query()->where('role', 'staff')->count() : null,
        ]);
    })->name('dashboard');

    Route::resource('customers', CustomerController::class)->only(['index', 'create', 'store', 'edit', 'update']);
    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
    Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store');
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::get('/invoices/{invoice}/edit', [InvoiceController::class, 'edit'])->name('invoices.edit');
    Route::put('/invoices/{invoice}', [InvoiceController::class, 'update'])->name('invoices.update');
    Route::post('/invoices/{invoice}/issue', [InvoiceController::class, 'issue'])->name('invoices.issue');
    Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
    Route::post('/invoices/{invoice}/change-requests', [InvoiceChangeRequestController::class, 'store'])->name('invoices.change-requests.store');

    Route::prefix('admin')->name('admin.')->middleware('admin')->group(function (): void {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::get('/company', [CompanyProfileController::class, 'edit'])->name('company.edit');
        Route::put('/company', [CompanyProfileController::class, 'update'])->name('company.update');
        Route::get('/change-requests', [InvoiceChangeReviewController::class, 'index'])->name('change-requests.index');
        Route::put('/change-requests/{changeRequest}', [InvoiceChangeReviewController::class, 'update'])->name('change-requests.update');
    });
});
