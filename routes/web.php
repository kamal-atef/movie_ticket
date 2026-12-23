<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\{HomeController, MovieController, AuthController, BookingController, BookingCancellationController, AccountController, PaymobController, StaffController, BranchDirectoryController, ReviewController, SupportController};
use App\Http\Controllers\Admin\{DashboardController, BranchController, AuditoriumController, OperationsController, TrashController};

Route::get('/', HomeController::class)->name('home');
Route::get('/movies', [MovieController::class, 'index'])->name('movies.index');
Route::get('/movies/{movie}', [MovieController::class, 'show'])->name('movies.show');
Route::get('/branches', [BranchDirectoryController::class, 'index'])->name('branches.index');
Route::get('/branches/{branch}', [BranchDirectoryController::class, 'show'])->name('branches.show');
Route::get('/support', [SupportController::class, 'form'])->name('support.form');
Route::get('/support/tickets', [SupportController::class, 'index'])->middleware('auth')->name('support.tickets');
Route::get('/support/tickets/{ticket}', [SupportController::class, 'show'])->middleware('auth')->name('support.ticket');
Route::post('/support', [SupportController::class, 'store'])->middleware('auth')->name('support.store');
Route::post('/support/tickets/{ticket}/reply', [SupportController::class, 'reply'])->middleware('auth')->name('support.reply');
Route::post('/reviews/movies/{movie}', [ReviewController::class, 'storeMovie'])->middleware(['auth', 'role:customer'])->name('reviews.movie');
Route::post('/reviews/branches/{branch}', [ReviewController::class, 'storeBranch'])->middleware(['auth', 'role:customer'])->name('reviews.branch');
Route::middleware(['auth', 'role:customer'])->group(function () {
    Route::post('/movies/{movie}/reaction', [ReviewController::class, 'reactToMovie'])->name('movies.reaction');
    Route::post('/reviews/{review}/like', [ReviewController::class, 'toggleLike'])->name('reviews.like');
});
Route::middleware(['auth', 'role:admin,manager,customer_service'])->group(function () {
    Route::post('/reviews/{review}/replies', [ReviewController::class, 'reply'])->name('reviews.reply');
    Route::delete('/reviews/{review}', [ReviewController::class, 'delete'])->name('reviews.delete');
});
Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('auth.login');
Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('auth.register');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::post('/locale/{locale}', function (Request $r, string $locale) {
    abort_unless(in_array($locale, ['ar', 'en'], true), 404);
    $r->session()->put('locale', $locale);
    return back();
})->name('locale');
Route::post('/paymob/callback', [PaymobController::class, 'callback'])->name('paymob.callback');
Route::get('/payment/return/{ref}', [BookingController::class, 'paymentReturn'])->middleware('auth')->name('bookings.payment-return');
Route::middleware('auth')->group(function () {
    Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/account/password', [AccountController::class, 'updatePassword'])->name('account.password');
    Route::get('/showtimes/{showtime}/seats', [BookingController::class, 'showtimes'])->name('bookings.showtimes');
    Route::post('/showtimes/{showtime}/book', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/my-bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::post('/my-bookings/{booking}/cancellation', [BookingCancellationController::class, 'store'])->middleware('role:customer')->name('bookings.cancellation.store');
    Route::get('/invoices/{ref}', [BookingController::class, 'invoice'])->name('bookings.invoice');
    Route::get('/invoices/{ref}/pdf', [BookingController::class, 'pdf'])->name('bookings.pdf');
});
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/branches', [BranchController::class, 'index'])->name('branches.index');
    Route::get('/branches/create', [BranchController::class, 'create'])->name('branches.create');
    Route::post('/branches', [BranchController::class, 'store'])->name('branches.store');
    Route::get('/branches/{branch}/edit', [BranchController::class, 'edit'])->name('branches.edit');
    Route::put('/branches/{branch}', [BranchController::class, 'update'])->name('branches.update');
    Route::patch('/branches/{branch}/toggle', [BranchController::class, 'toggle'])->name('branches.toggle');
    Route::get('/auditoriums', [AuditoriumController::class, 'index'])->name('auditoriums.index');
    Route::post('/auditoriums', [AuditoriumController::class, 'store'])->name('auditoriums.store');
    Route::patch('/auditoriums/{auditorium}/toggle', [AuditoriumController::class, 'toggle'])->name('auditoriums.toggle');
    Route::get('/movies', [OperationsController::class, 'movies'])->name('movies.index');
    Route::post('/movies', [OperationsController::class, 'saveMovie'])->name('movies.store');
    Route::get('/movies/{movie}/edit', [OperationsController::class, 'editMovie'])->name('movies.edit');
    Route::put('/movies/{movie}', [OperationsController::class, 'saveMovie'])->name('movies.update');
    Route::patch('/movies/{movie}/toggle', [OperationsController::class, 'toggleMovie'])->name('movies.toggle');
    Route::get('/showtimes', [OperationsController::class, 'showtimes'])->name('showtimes.index');
    Route::post('/showtimes', [OperationsController::class, 'saveShowtime'])->name('showtimes.store');
    Route::patch('/showtimes/{showtime}/cancel', [OperationsController::class, 'cancelShowtime'])->name('showtimes.cancel');
    Route::get('/staff', [OperationsController::class, 'staff'])->name('staff.index');
    Route::post('/staff', [OperationsController::class, 'saveStaff'])->name('staff.store');
    Route::patch('/staff/{user}/toggle', [OperationsController::class, 'toggleStaff'])->name('staff.toggle');
    Route::get('/schedules', [OperationsController::class, 'schedule'])->name('schedules.index');
    Route::post('/schedules', [OperationsController::class, 'saveSchedule'])->name('schedules.store');
    Route::get('/bookings', [OperationsController::class, 'bookings'])->name('bookings.index');
    Route::get('/support', [SupportController::class, 'index'])->name('support');
    Route::get('/trash', [TrashController::class, 'index'])->name('trash.index');
    Route::delete('/trash/{type}/{id}', [TrashController::class, 'softDelete'])->name('trash.delete');
    Route::post('/trash/{type}/{id}/restore', [TrashController::class, 'restore'])->name('trash.restore');
    Route::delete('/trash/{type}/{id}/force', [TrashController::class, 'forceDelete'])->name('trash.force');
    Route::get('/reports', [OperationsController::class, 'reports'])->name('reports');
});
Route::middleware(['auth', 'role:manager'])->prefix('manager')->name('manager.')->group(function () {
    Route::get('/support', [SupportController::class, 'index'])->name('support');
    Route::get('/schedules', [OperationsController::class, 'schedule'])->name('schedules');
    Route::post('/schedules', [OperationsController::class, 'saveSchedule'])->name('schedules.save');
});
Route::middleware(['auth', 'role:customer_service'])->get('/support/desk', [SupportController::class, 'index'])->name('support.desk');
Route::middleware(['auth', 'role:admin,customer_service'])->prefix('support/cancellations')->name('support.cancellations.')->group(function () {
    Route::get('/', [BookingCancellationController::class, 'index'])->name('index');
    Route::post('/{cancellation}/approve', [BookingCancellationController::class, 'approve'])->name('approve');
    Route::post('/{cancellation}/reject', [BookingCancellationController::class, 'reject'])->name('reject');
    Route::post('/{cancellation}/confirm-refund', [BookingCancellationController::class, 'confirmRefund'])->name('confirm-refund');
});
Route::middleware(['auth', 'role:cashier'])->prefix('cashier')->name('cashier.')->group(function () {
    Route::get('/', [StaffController::class, 'cashier'])->name('index');
    Route::post('/shift', [StaffController::class, 'shift'])->name('shift');
    Route::post('/collect/{booking}', [StaffController::class, 'collect'])->name('collect');
    Route::post('/sale', [StaffController::class, 'sale'])->name('sale');
    Route::get('/invoices/{ref}', [StaffController::class, 'invoice'])->name('invoice');
    Route::get('/invoices/{ref}/pdf', [StaffController::class, 'invoicePdf'])->name('invoice.pdf');
});
Route::middleware(['auth', 'role:usher'])->prefix('usher')->name('usher.')->group(function () {
    Route::get('/', [StaffController::class, 'usher'])->name('index');
    Route::post('/checkin/{booking}', [StaffController::class, 'checkin'])->name('checkin');
});
Route::middleware(['auth', 'role:cashier,usher,manager'])->get('/my-schedule', [StaffController::class, 'schedule'])->name('staff.schedules');
