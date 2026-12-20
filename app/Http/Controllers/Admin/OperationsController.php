<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{AuditLog, Movie, Showtime, Auditorium, Branch, User, Booking, Payment, StaffWeeklySchedule};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Hash};
use Illuminate\Validation\Rule;

class OperationsController extends Controller
{
    public function movies()
    {
        return view('admin.movies', ['movies' => Movie::orderByDesc('id')->paginate(15)]);
    }
    public function editMovie(Movie $movie)
    {
        return view('admin.movie-form', compact('movie'));
    }
    public function saveMovie(Request $r, ?Movie $movie = null)
    {
        $data = $r->validate(['title' => 'required|string|max:180', 'title_ar' => 'nullable|string|max:180', 'synopsis' => 'required|string', 'synopsis_ar' => 'nullable|string', 'genre' => 'required|string|max:80', 'language' => 'required|string|max:60', 'rating' => 'nullable|string|max:20', 'duration_minutes' => 'required|integer|min:1|max:500', 'release_date' => 'nullable|date', 'trailer_url' => 'nullable|url|max:500', 'poster' => 'nullable|image|max:5120']);
        if ($r->hasFile('poster')) {
            $name = $r->file('poster')->hashName('posters');
            $r->file('poster')->move(public_path('uploads/posters'), basename($name));
            $data['poster_path'] = 'uploads/posters/' . basename($name);
        }
        $data['active'] = $r->boolean('active');
        $movie ? $movie->update($data) : $movie = Movie::create($data);
        AuditLog::create(['actor_id' => $r->user()->id, 'action' => 'movie.saved', 'entity_type' => 'movie', 'entity_id' => $movie->id, 'details' => []]);
        return redirect()->route('admin.movies.index')->with('success', __('messages.saved'));
    }
    public function toggleMovie(Request $r, Movie $movie)
    {
        $movie->update(['active' => !$movie->active]);
        return back()->with('success', __('messages.saved'));
    }
    public function showtimes()
    {
        return view('admin.showtimes', ['showtimes' => Showtime::with(['movie', 'auditorium.branch'])->orderByDesc('starts_at')->paginate(20), 'movies' => Movie::where('active', 1)->get(), 'auditoriums' => Auditorium::with('branch')->where('active', 1)->get()]);
    }
    public function saveShowtime(Request $r)
    {
        $d = $r->validate(['movie_id' => 'required|exists:movies,id', 'auditorium_id' => 'required|exists:auditoriums,id', 'starts_at' => 'required|date|after:now', 'ticket_price' => 'required|numeric|min:0']);
        $movie = Movie::findOrFail($d['movie_id']);
        $hall = Auditorium::with('branch.hours')->findOrFail($d['auditorium_id']);
        $start = \Carbon\Carbon::parse($d['starts_at']);
        $end = $start->copy()->addMinutes($movie->duration_minutes + 20);
        $day = (int) $start->dayOfWeek;
        $hours = $hall->branch->hours->firstWhere('weekday', $day);
        if (!$hours || $hours->is_closed)
            return back()->withErrors(['starts_at' => __('messages.branch_closed')])->withInput();
        $opens = \Carbon\Carbon::parse($start->toDateString() . ' ' . $hours->opens_at);
        $closes = \Carbon\Carbon::parse($start->toDateString() . ' ' . $hours->closes_at);
        if ($closes->lessThanOrEqualTo($opens))
            $closes->addDay();
        if ($start->lt($opens) || $end->gt($closes))
            return back()->withErrors(['starts_at' => __('messages.outside_hours')])->withInput();
        $collision = Showtime::where('auditorium_id', $hall->id)->where('status', 'scheduled')->where('starts_at', '<', $end)->where('ends_at', '>', $start)->exists();
        if ($collision)
            return back()->withErrors(['starts_at' => __('messages.overlap')])->withInput();
        $show = Showtime::create(['movie_id' => $movie->id, 'auditorium_id' => $hall->id, 'starts_at' => $start, 'ends_at' => $end, 'ticket_price' => $d['ticket_price'], 'status' => 'scheduled']);
        AuditLog::create(['actor_id' => $r->user()->id, 'action' => 'showtime.created', 'entity_type' => 'showtime', 'entity_id' => $show->id, 'details' => []]);
        return back()->with('success', __('messages.saved'));
    }
    public function cancelShowtime(Request $r, Showtime $showtime)
    {
        if ($showtime->bookings()->whereIn('status', ['confirmed', 'pending_payment'])->exists())
            return back()->withErrors(['showtime' => __('messages.bookings_exist')]);
        $showtime->update(['status' => 'cancelled']);
        return back()->with('success', __('messages.saved'));
    }
    public function staff()
    {
        return view('admin.staff', ['staff' => User::whereIn('role', ['manager', 'cashier', 'usher', 'customer_service'])->with('branch')->orderBy('full_name')->paginate(20), 'branches' => Branch::where('active', 1)->get()]);
    }
    public function saveStaff(Request $r)
    {
        $d = $r->validate(['id' => 'nullable|exists:users,id', 'full_name' => 'required|string|max:120', 'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($r->id)], 'phone' => 'nullable|string|max:30', 'role' => 'required|in:manager,cashier,usher,customer_service', 'branch_id' => 'required_unless:role,customer_service|nullable|exists:branches,id', 'monthly_salary' => 'required|numeric|min:0', 'password' => 'nullable|string|min:8']);
        $staff = isset($d['id']) ? User::findOrFail($d['id']) : new User();
        unset($d['id'], $d['password']);
        $staff->fill($d);
        if ($r->filled('password'))
            $staff->password_hash = Hash::make($r->password);
        if (!$staff->exists && !$r->filled('password'))
            return back()->withErrors(['password' => __('messages.password_required')])->withInput();
        $staff->save();
        return back()->with('success', __('messages.saved'));
    }
    public function toggleStaff(Request $r, User $user)
    {
        abort_if($user->role === 'admin', 403);
        $user->update(['active' => !$user->active]);
        return back()->with('success', __('messages.saved'));
    }
    public function schedule(Request $r)
    {
        $actor = $r->user();
        $branchId = $actor->role === 'manager' ? $actor->branch_id : $r->integer('branch_id');
        if ($actor->role === 'manager')
            abort_unless($branchId, 403);
        $staff = User::whereIn('role', ['manager', 'cashier', 'usher', 'customer_service'])->where('active', 1)->when($branchId, fn($q) => $q->where('branch_id', $branchId))->with('weeklySchedules')->orderBy('full_name')->get();
        return view('staff.schedule', ['staff' => $staff, 'branches' => $actor->role === 'admin' ? Branch::where('active', 1)->get() : collect(), 'selectedBranch' => $branchId]);
    }
    public function saveSchedule(Request $r)
    {
        $actor = $r->user();
        $d = $r->validate(['user_id' => 'required|exists:users,id', 'salary' => 'required|numeric|min:0', 'days' => 'array', 'days.*.enabled' => 'nullable|boolean', 'days.*.starts_at' => 'nullable|date_format:H:i', 'days.*.ends_at' => 'nullable|date_format:H:i']);
        $employee = User::whereIn('role', ['manager', 'cashier', 'usher', 'customer_service'])->findOrFail($d['user_id']);
        abort_if($actor->role === 'manager' && $employee->branch_id !== $actor->branch_id, 403);
        DB::transaction(function () use ($employee, $d, $actor) {
            $employee->update(['monthly_salary' => $d['salary']]);
            for ($day = 0; $day < 7; $day++) {
                $slot = $d['days'][$day] ?? [];
                if (empty($slot['enabled'])) {
                    StaffWeeklySchedule::where('user_id', $employee->id)->where('weekday', $day)->delete();
                    continue;
                }if (empty($slot['starts_at']) || empty($slot['ends_at']) || $slot['starts_at'] >= $slot['ends_at'])
                    throw \Illuminate\Validation\ValidationException::withMessages(["days.$day.starts_at" => __('messages.invalid_shift')]);
                $schedule = StaffWeeklySchedule::withTrashed()->firstOrNew(['user_id' => $employee->id, 'weekday' => $day]);
                if ($schedule->trashed())
                    $schedule->restore();
                $schedule->fill(['starts_at' => $slot['starts_at'], 'ends_at' => $slot['ends_at']]);
                $schedule->save();
            }AuditLog::create(['actor_id' => $actor->id, 'action' => 'staff.schedule_updated', 'entity_type' => 'user', 'entity_id' => $employee->id, 'details' => []]);
        });
        return back()->with('success', __('messages.saved'));
    }
    public function bookings()
    {
        return view('admin.bookings', ['bookings' => Booking::with(['customer', 'showtime.movie', 'showtime.auditorium.branch'])->latest('created_at')->paginate(25)]);
    }
    public function reports(Request $r)
    {
        $period = $r->input('period', 'day');
        $start = match ($period) { 'week' => now()->startOfWeek(), 'month' => now()->startOfMonth(), 'year' => now()->startOfYear(), default => now()->startOfDay()};
        $end = match ($period) { 'week' => now()->endOfWeek(), 'month' => now()->endOfMonth(), 'year' => now()->endOfYear(), default => now()->endOfDay()};
        $branch = $r->integer('branch_id');
        $query = Booking::with('showtime.auditorium.branch')->whereBetween('created_at', [$start, $end])->whereIn('status', ['confirmed', 'checked_in']);
        if ($branch)
            $query->whereHas('showtime.auditorium', fn($q) => $q->where('branch_id', $branch));
        $bookings = $query->orderByDesc('created_at')->paginate(30)->withQueryString();
        $payments = Payment::with('booking.showtime.auditorium.branch')->whereBetween('updated_at', [$start, $end])->whereIn('status', ['paid', 'cash_collected'])->get()->filter(fn($p) => !$branch || $p->booking?->showtime?->auditorium?->branch_id === $branch);
        $shifts = DB::table('staff_shifts as ss')->join('users as u', 'u.id', '=', 'ss.user_id')->join('branches as br', 'br.id', '=', 'ss.branch_id')->whereBetween('ss.starts_at', [$start, $end])->when($branch, fn($q) => $q->where('ss.branch_id', $branch))->select('ss.*', 'u.full_name', 'br.name as branch_name')->orderByDesc('ss.starts_at')->get();
        $checkins = DB::table('audit_logs as l')->join('bookings as b', 'b.id', '=', 'l.entity_id')->join('showtimes as st', 'st.id', '=', 'b.showtime_id')->join('auditoriums as a', 'a.id', '=', 'st.auditorium_id')->join('users as u', 'u.id', '=', 'l.actor_id')->where('l.action', 'usher.checkin')->whereBetween('l.created_at', [$start, $end])->when($branch, fn($q) => $q->where('a.branch_id', $branch))->select('l.created_at', 'b.booking_ref', 'u.full_name')->orderByDesc('l.created_at')->limit(100)->get();
        return view('admin.reports', ['bookings' => $bookings, 'branches' => Branch::all(), 'period' => $period, 'revenue' => $payments->sum('amount'), 'card' => $payments->where('provider', 'paymob')->sum('amount'), 'cash' => $payments->whereIn('status', ['cash_collected'])->sum('amount'), 'count' => $payments->count(), 'shifts' => $shifts, 'checkins' => $checkins]);
    }
}
