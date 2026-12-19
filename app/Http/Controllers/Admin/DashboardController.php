<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Movie;
use App\Models\Payment;
use App\Models\User;
use App\Models\{AuditLog, Auditorium, BookingSeat, BranchHour, Seat, Showtime, StaffShift, StaffWeeklySchedule, SupportTicket};
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $periods = [];
        foreach (['Today' => now()->startOfDay(), 'This week' => now()->startOfWeek(), 'This month' => now()->startOfMonth(), 'This year' => now()->startOfYear()] as $label => $start) {
            $periods[$label] = Payment::whereIn('status', ['paid', 'cash_collected'])->where('updated_at', '>=', $start)->sum('amount');
        }
        $counts = ['branches' => Branch::count(), 'staff' => User::whereIn('role', ['cashier', 'usher', 'manager', 'customer_service'])->count(), 'movies' => Movie::count(), 'tickets' => BookingSeat::count(), 'support' => SupportTicket::whereIn('status', ['open', 'in_progress'])->count()];
        $trashModels = [Branch::class, BranchHour::class, User::class, Auditorium::class, Seat::class, Movie::class, Showtime::class, Booking::class, BookingSeat::class, Payment::class, StaffShift::class, StaffWeeklySchedule::class, AuditLog::class];
        $counts['trash'] = array_sum(array_map(fn (string $model) => $model::onlyTrashed()->count(), $trashModels));
        $recent = Booking::with(['customer', 'showtime.movie', 'showtime.auditorium.branch'])->latest('created_at')->limit(8)->get();
        return view('admin.dashboard', compact('periods', 'counts', 'recent'));
    }
}
