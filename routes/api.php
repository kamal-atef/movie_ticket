<?php

use App\Http\Controllers\Api\V1\{AuthController, BookingCancellationController, BookingController, CatalogController, ManagementController, ReviewController, StaffController, SupportController, TrashController};
use App\Http\Controllers\PaymobController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('/health', fn() => response()->json(['status' => 'ok', 'version' => 'v1']))->name('health');

    Route::prefix('auth')->name('auth.')->group(function (): void {
        Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login');
    });

    Route::get('/movies', [CatalogController::class, 'movies'])->name('movies.index');
    Route::get('/movies/{movie}', [CatalogController::class, 'movie'])->name('movies.show');
    Route::get('/branches', [CatalogController::class, 'branches'])->name('branches.index');
    Route::get('/branches/{branch}', [CatalogController::class, 'branch'])->name('branches.show');
    Route::get('/showtimes', [CatalogController::class, 'showtimes'])->name('showtimes.index');
    Route::get('/showtimes/{showtime}', [CatalogController::class, 'showtime'])->name('showtimes.show');
    Route::post('/payments/paymob/callback', [PaymobController::class, 'callback'])->name('payments.paymob.callback');

    Route::middleware(['api.token', 'throttle:120,1'])->group(function (): void {
        Route::get('/me', [AuthController::class, 'me'])->name('me');
        Route::patch('/me', [AuthController::class, 'updateProfile'])->name('me.update');
        Route::put('/me/password', [AuthController::class, 'changePassword'])->name('me.password');
        Route::get('/auth/tokens', [AuthController::class, 'tokens'])->name('auth.tokens');
        Route::delete('/auth/tokens/{token}', [AuthController::class, 'revoke'])->whereNumber('token')->name('auth.tokens.revoke');
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

        Route::middleware('role:customer')->group(function (): void {
            Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
            Route::post('/showtimes/{showtime}/bookings', [BookingController::class, 'store'])->name('bookings.store');
            Route::get('/bookings/{ref}', [BookingController::class, 'show'])->name('bookings.show');
            Route::get('/invoices/{ref}', [BookingController::class, 'show'])->name('invoices.show');
            Route::get('/invoices/{ref}/pdf', [BookingController::class, 'invoicePdf'])->name('invoices.pdf');
            Route::post('/bookings/{ref}/cancellation-requests', [BookingCancellationController::class, 'store'])->name('bookings.cancellations.store');
            Route::post('/movies/{movie}/reaction', [ReviewController::class, 'react'])->name('movies.reaction');
            Route::post('/movies/{movie}/reviews', [ReviewController::class, 'movie'])->name('movies.reviews.store');
            Route::post('/branches/{branch}/reviews', [ReviewController::class, 'branch'])->name('branches.reviews.store');
            Route::post('/reviews/{review}/like', [ReviewController::class, 'toggleLike'])->name('reviews.like');
        });

        Route::middleware('role:customer,admin,manager,customer_service,cashier,usher')->group(function (): void {
            Route::post('/support/tickets', [SupportController::class, 'store'])->name('support.store');
            Route::get('/support/tickets', [SupportController::class, 'index'])->name('support.index');
            Route::get('/support/tickets/{ticket}', [SupportController::class, 'show'])->name('support.show');
            Route::post('/support/tickets/{ticket}/replies', [SupportController::class, 'reply'])->name('support.reply');
        });

        Route::middleware('role:admin,manager,customer_service')->group(function (): void {
            Route::post('/reviews/{review}/replies', [ReviewController::class, 'reply'])->name('reviews.reply');
            Route::delete('/reviews/{review}', [ReviewController::class, 'delete'])->name('reviews.delete');
        });

        Route::middleware('role:admin,customer_service')->prefix('support')->name('support.')->group(function (): void {
            Route::get('/cancellations', [BookingCancellationController::class, 'index'])->name('cancellations.index');
            Route::post('/cancellations/{cancellation}/approve', [BookingCancellationController::class, 'approve'])->name('cancellations.approve');
            Route::post('/cancellations/{cancellation}/reject', [BookingCancellationController::class, 'reject'])->name('cancellations.reject');
            Route::post('/cancellations/{cancellation}/confirm-refund', [BookingCancellationController::class, 'confirmRefund'])->name('cancellations.confirm-refund');
        });

        Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function (): void {
            Route::get('/dashboard', [ManagementController::class, 'dashboard'])->name('dashboard');
            Route::get('/branches', [ManagementController::class, 'branches'])->name('branches.index');
            Route::post('/branches', [ManagementController::class, 'saveBranch'])->name('branches.store');
            Route::put('/branches/{branch}', [ManagementController::class, 'saveBranch'])->name('branches.update');
            Route::patch('/branches/{branch}/toggle', [ManagementController::class, 'toggleBranch'])->name('branches.toggle');
            Route::get('/movies', [ManagementController::class, 'movies'])->name('movies.index');
            Route::post('/movies', [ManagementController::class, 'saveMovie'])->name('movies.store');
            Route::put('/movies/{movie}', [ManagementController::class, 'saveMovie'])->name('movies.update');
            Route::patch('/movies/{movie}/toggle', [ManagementController::class, 'toggleMovie'])->name('movies.toggle');
            Route::get('/auditoriums', [ManagementController::class, 'auditoriums'])->name('auditoriums.index');
            Route::post('/auditoriums', [ManagementController::class, 'createAuditorium'])->name('auditoriums.store');
            Route::patch('/auditoriums/{auditorium}/toggle', [ManagementController::class, 'toggleAuditorium'])->name('auditoriums.toggle');
            Route::get('/showtimes', [ManagementController::class, 'showtimes'])->name('showtimes.index');
            Route::post('/showtimes', [ManagementController::class, 'createShowtime'])->name('showtimes.store');
            Route::patch('/showtimes/{showtime}/cancel', [ManagementController::class, 'cancelShowtime'])->name('showtimes.cancel');
            Route::get('/staff', [ManagementController::class, 'staff'])->name('staff.index');
            Route::post('/staff', [ManagementController::class, 'saveStaff'])->name('staff.store');
            Route::put('/staff/{user}', [ManagementController::class, 'saveStaff'])->name('staff.update');
            Route::patch('/staff/{user}/toggle', [ManagementController::class, 'toggleStaff'])->name('staff.toggle');
            Route::get('/schedules', [ManagementController::class, 'schedules'])->name('schedules.index');
            Route::put('/staff/{user}/schedule', [ManagementController::class, 'saveSchedule'])->name('schedules.update');
            Route::get('/bookings', [ManagementController::class, 'bookings'])->name('bookings.index');
            Route::get('/reports', [ManagementController::class, 'reports'])->name('reports');
            Route::get('/trash', [TrashController::class, 'index'])->name('trash.index');
            Route::delete('/trash/{type}/{id}', [TrashController::class, 'delete'])->name('trash.delete');
            Route::post('/trash/{type}/{id}/restore', [TrashController::class, 'restore'])->name('trash.restore');
            Route::delete('/trash/{type}/{id}/force', [TrashController::class, 'forceDelete'])->name('trash.force');
        });

        Route::prefix('manager')->name('manager.')->middleware('role:manager')->group(function (): void {
            Route::get('/schedules', [ManagementController::class, 'schedules'])->name('schedules.index');
            Route::put('/staff/{user}/schedule', [ManagementController::class, 'saveSchedule'])->name('schedules.update');
        });

        Route::prefix('staff')->name('staff.')->middleware('role:manager,cashier,usher,customer_service')->group(function (): void {
            Route::get('/schedule', [StaffController::class, 'schedule'])->name('schedule');
        });
        Route::prefix('cashier')->name('cashier.')->middleware('role:cashier')->group(function (): void {
            Route::get('/', [StaffController::class, 'cashier'])->name('index');
            Route::post('/shift', [StaffController::class, 'shift'])->name('shift');
            Route::post('/bookings/{booking}/collect', [StaffController::class, 'collect'])->name('collect');
            Route::post('/sales', [StaffController::class, 'walkIn'])->name('sales.store');
        });
        Route::prefix('usher')->name('usher.')->middleware('role:usher')->group(function (): void {
            Route::get('/bookings', [StaffController::class, 'usher'])->name('bookings.index');
            Route::post('/bookings/{booking}/checkin', [StaffController::class, 'checkin'])->name('checkin');
        });
    });
});
