<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\{AuditLog, Auditorium, Booking, Branch, BranchHour, Movie, Payment, Seat, Showtime, StaffWeeklySchedule, User};
use App\Support\RecordsAudit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Hash};
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ManagementController extends Controller
{
    use RecordsAudit;

    public function dashboard(): JsonResponse
    {
        return response()->json(['data' => [
            'movies' => Movie::count(), 'active_movies' => Movie::where('active', true)->count(),
            'branches' => Branch::count(), 'active_branches' => Branch::where('active', true)->count(),
            'staff' => User::whereIn('role', ['manager', 'cashier', 'usher', 'customer_service'])->where('active', true)->count(),
            'customers' => User::where('role', 'customer')->count(), 'bookings' => Booking::count(),
            'open_support_tickets' => \App\Models\SupportTicket::whereIn('status', ['open', 'in_progress', 'waiting_customer'])->count(),
        ]]);
    }

    public function branches(Request $request): JsonResponse
    {
        return response()->json(Branch::withCount(['auditoriums', 'staff', 'reviews'])->withAvg('reviews', 'rating')->orderBy('name')->paginate(30));
    }

    public function saveBranch(Request $request, ?Branch $branch = null): JsonResponse
    {
        $branch ??= new Branch();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:140'], 'code' => ['required', 'regex:/^[A-Z0-9-]{2,30}$/', 'max:30', Rule::unique('branches', 'code')->ignore($branch->id)],
            'address' => ['required', 'string', 'max:255'], 'phone' => ['nullable', 'string', 'max:30'],
            'ticket_price' => ['required', 'numeric', 'min:1', 'max:999999'], 'active' => ['sometimes', 'boolean'],
            'hours' => ['required', 'array'], 'hours.*.closed' => ['nullable', 'boolean'],
            'hours.*.opens_at' => ['nullable', 'date_format:H:i'], 'hours.*.closes_at' => ['nullable', 'date_format:H:i'],
        ]);
        DB::transaction(function () use ($data, $request, $branch): void {
            $branch->fill(['name' => $data['name'], 'code' => strtoupper($data['code']), 'address' => $data['address'], 'phone' => $data['phone'] ?? null, 'ticket_price' => $data['ticket_price'], 'active' => $data['active'] ?? ($branch->exists ? $branch->active : true)])->save();
            for ($day = 0; $day < 7; $day++) {
                $item = $data['hours'][$day] ?? [];
                $closed = !empty($item['closed']);
                $hour = BranchHour::withTrashed()->firstOrNew(['branch_id' => $branch->id, 'weekday' => $day]);
                if ($hour->trashed()) $hour->restore();
                $hour->fill(['is_closed' => $closed, 'opens_at' => $closed ? null : ($item['opens_at'] ?? '12:00'), 'closes_at' => $closed ? null : ($item['closes_at'] ?? '00:30')])->save();
            }
            $this->recordAudit($request->user(), $branch->wasRecentlyCreated ? 'branch.create' : 'branch.update', 'branch', (int) $branch->id, ['channel' => 'api']);
        });
        return response()->json(['data' => $branch->load('hours')], $branch->wasRecentlyCreated ? 201 : 200);
    }

    public function toggleBranch(Request $request, Branch $branch): JsonResponse
    {
        $branch->update(['active' => !$branch->active]);
        $this->recordAudit($request->user(), 'branch.toggle', 'branch', (int) $branch->id, ['active' => $branch->active, 'channel' => 'api']);
        return response()->json(['data' => ['id' => $branch->id, 'active' => $branch->active]]);
    }

    public function movies(Request $request): JsonResponse
    {
        $query = Movie::withAvg('reviews', 'rating')->withCount('reviews')->orderByDesc('id');
        if ($request->filled('active')) $query->where('active', $request->boolean('active'));
        return response()->json($query->paginate(30));
    }

    public function saveMovie(Request $request, ?Movie $movie = null): JsonResponse
    {
        $movie ??= new Movie();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'], 'title_ar' => ['nullable', 'string', 'max:180'],
            'synopsis' => ['required', 'string'], 'synopsis_ar' => ['nullable', 'string'],
            'genre' => ['required', 'string', 'max:80'], 'language' => ['required', 'string', 'max:60'],
            'rating' => ['nullable', 'string', 'max:20'], 'duration_minutes' => ['required', 'integer', 'min:1', 'max:500'],
            'release_date' => ['nullable', 'date'], 'trailer_url' => ['nullable', 'url', 'max:500'],
            'poster_url' => ['nullable', 'url', 'max:500'], 'active' => ['sometimes', 'boolean'],
        ]);
        if (array_key_exists('poster_url', $data)) { $data['poster_path'] = $data['poster_url']; unset($data['poster_url']); }
        if (array_key_exists('active', $data)) $data['active'] = $request->boolean('active');
        $movie->fill($data)->save();
        $this->recordAudit($request->user(), $movie->wasRecentlyCreated ? 'movie.create' : 'movie.update', 'movie', (int) $movie->id, ['channel' => 'api']);
        return response()->json(['data' => $movie], $movie->wasRecentlyCreated ? 201 : 200);
    }

    public function toggleMovie(Request $request, Movie $movie): JsonResponse
    {
        $movie->update(['active' => !$movie->active]);
        $this->recordAudit($request->user(), 'movie.toggle', 'movie', (int) $movie->id, ['active' => $movie->active, 'channel' => 'api']);
        return response()->json(['data' => ['id' => $movie->id, 'active' => $movie->active]]);
    }

    public function auditoriums(): JsonResponse
    {
        return response()->json(Auditorium::with('branch')->withCount(['seats' => fn ($q) => $q->where('active', true)])->orderBy('name')->paginate(30));
    }

    public function createAuditorium(Request $request): JsonResponse
    {
        $data = $request->validate(['branch_id' => ['required', 'exists:branches,id'], 'name' => ['required', 'string', 'max:100'], 'screen_type' => ['required', 'in:standard,imax,4dx,vip'], 'rows' => ['required', 'integer', 'min:1', 'max:26'], 'seats_per_row' => ['required', 'integer', 'min:1', 'max:30']]);
        abort_unless(Branch::whereKey($data['branch_id'])->where('active', true)->exists(), 422);
        $hall = DB::transaction(function () use ($data): Auditorium {
            $hall = Auditorium::create(['branch_id' => $data['branch_id'], 'name' => $data['name'], 'screen_type' => $data['screen_type'], 'total_rows' => $data['rows'], 'seats_per_row' => $data['seats_per_row'], 'active' => true]);
            for ($row = 0; $row < $data['rows']; $row++) for ($number = 1; $number <= $data['seats_per_row']; $number++) {
                Seat::create(['auditorium_id' => $hall->id, 'row_label' => chr(65 + $row), 'seat_number' => $number, 'seat_type' => $data['screen_type'] === 'vip' ? 'premium' : 'standard', 'active' => true]);
            }
            return $hall;
        });
        $this->recordAudit($request->user(), 'auditorium.create', 'auditorium', (int) $hall->id, ['channel' => 'api']);
        return response()->json(['data' => $hall->load('branch')->loadCount('seats')], 201);
    }

    public function toggleAuditorium(Request $request, Auditorium $auditorium): JsonResponse
    {
        $auditorium->update(['active' => !$auditorium->active]);
        $this->recordAudit($request->user(), 'auditorium.toggle', 'auditorium', (int) $auditorium->id, ['active' => $auditorium->active, 'channel' => 'api']);
        return response()->json(['data' => ['id' => $auditorium->id, 'active' => $auditorium->active]]);
    }

    public function showtimes(Request $request): JsonResponse
    {
        $query = Showtime::with(['movie', 'auditorium.branch'])->orderByDesc('starts_at');
        if ($request->filled('status')) $query->where('status', $request->string('status')->toString());
        if ($request->filled('branch_id')) $query->whereHas('auditorium', fn ($q) => $q->where('branch_id', $request->integer('branch_id')));
        if ($request->filled('movie_id')) $query->where('movie_id', $request->integer('movie_id'));
        return response()->json($query->paginate(30));
    }

    public function createShowtime(Request $request): JsonResponse
    {
        $data = $request->validate(['movie_id' => ['required', 'exists:movies,id'], 'auditorium_id' => ['required', 'exists:auditoriums,id'], 'starts_at' => ['required', 'date', 'after:now'], 'ticket_price' => ['required', 'numeric', 'min:0']]);
        $movie = Movie::where('active', true)->findOrFail($data['movie_id']);
        $hall = Auditorium::with('branch.hours')->where('active', true)->findOrFail($data['auditorium_id']);
        abort_unless($hall->branch?->active, 422);
        $start = \Carbon\Carbon::parse($data['starts_at']);
        $end = $start->copy()->addMinutes($movie->duration_minutes + 20);
        $hours = $hall->branch->hours->firstWhere('weekday', (int) $start->dayOfWeek);
        abort_unless($hours && !$hours->is_closed, 422, 'The branch is closed at this time.');
        $opens = \Carbon\Carbon::parse($start->toDateString() . ' ' . $hours->opens_at);
        $closes = \Carbon\Carbon::parse($start->toDateString() . ' ' . $hours->closes_at);
        if ($closes->lessThanOrEqualTo($opens)) $closes->addDay();
        abort_unless($start->gte($opens) && $end->lte($closes), 422, 'Showtime must be within branch opening hours.');
        abort_if(Showtime::where('auditorium_id', $hall->id)->where('status', 'scheduled')->where('starts_at', '<', $end)->where('ends_at', '>', $start)->exists(), 409, 'This hall already has an overlapping showtime.');
        $show = Showtime::create(['movie_id' => $movie->id, 'auditorium_id' => $hall->id, 'starts_at' => $start, 'ends_at' => $end, 'ticket_price' => $data['ticket_price'], 'status' => 'scheduled']);
        $this->recordAudit($request->user(), 'showtime.create', 'showtime', (int) $show->id, ['channel' => 'api']);
        return response()->json(['data' => $show->load(['movie', 'auditorium.branch'])], 201);
    }

    public function cancelShowtime(Request $request, Showtime $showtime): JsonResponse
    {
        abort_if($showtime->bookings()->whereIn('status', ['confirmed', 'pending_payment'])->exists(), 409, 'Bookings exist for this showtime.');
        $showtime->update(['status' => 'cancelled']);
        $this->recordAudit($request->user(), 'showtime.cancel', 'showtime', (int) $showtime->id, ['channel' => 'api']);
        return response()->json(['data' => ['id' => $showtime->id, 'status' => $showtime->status]]);
    }

    public function staff(): JsonResponse
    {
        return response()->json(User::whereIn('role', ['manager', 'cashier', 'usher', 'customer_service'])->with('branch:id,name')->orderBy('full_name')->paginate(30));
    }

    public function saveStaff(Request $request, ?User $user = null): JsonResponse
    {
        $user ??= new User();
        abort_if($user->exists && $user->role === 'admin', 403);
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'], 'role' => ['required', 'in:manager,cashier,usher,customer_service'],
            'branch_id' => ['required_unless:role,customer_service', 'nullable', 'exists:branches,id'],
            'monthly_salary' => ['required', 'numeric', 'min:0'], 'password' => [$user->exists ? 'nullable' : 'required', 'string', 'min:8'], 'active' => ['sometimes', 'boolean'],
        ]);
        $user->fill(collect($data)->except('password')->all());
        if (!empty($data['password'])) $user->password_hash = Hash::make($data['password']);
        if (array_key_exists('active', $data)) $user->active = $request->boolean('active'); else if (!$user->exists) $user->active = true;
        $user->save();
        $this->recordAudit($request->user(), $user->wasRecentlyCreated ? 'staff.create' : 'staff.update', 'user', (int) $user->id, ['role' => $user->role, 'channel' => 'api']);
        return response()->json(['data' => $user->load('branch:id,name')], $user->wasRecentlyCreated ? 201 : 200);
    }

    public function toggleStaff(Request $request, User $user): JsonResponse
    {
        abort_if($user->role === 'admin', 403);
        $user->update(['active' => !$user->active]);
        $this->recordAudit($request->user(), 'staff.toggle', 'user', (int) $user->id, ['active' => $user->active, 'channel' => 'api']);
        return response()->json(['data' => ['id' => $user->id, 'active' => $user->active]]);
    }

    public function schedules(Request $request): JsonResponse
    {
        $actor = $request->user();
        $branchId = $actor->role === 'manager' ? $actor->branch_id : $request->integer('branch_id');
        abort_if($actor->role === 'manager' && !$branchId, 403);
        $staff = User::whereIn('role', ['manager', 'cashier', 'usher', 'customer_service'])->where('active', true)->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->with('weeklySchedules')->orderBy('full_name')->paginate(50);
        return response()->json($staff);
    }

    public function saveSchedule(Request $request, User $user): JsonResponse
    {
        $actor = $request->user();
        abort_unless(in_array($user->role, ['manager', 'cashier', 'usher', 'customer_service'], true), 422);
        abort_if($actor->role === 'manager' && (int) $user->branch_id !== (int) $actor->branch_id, 403);
        $data = $request->validate(['salary' => ['required', 'numeric', 'min:0'], 'days' => ['required', 'array'], 'days.*.enabled' => ['nullable', 'boolean'], 'days.*.starts_at' => ['nullable', 'date_format:H:i'], 'days.*.ends_at' => ['nullable', 'date_format:H:i']]);
        DB::transaction(function () use ($data, $user): void {
            $user->update(['monthly_salary' => $data['salary']]);
            for ($day = 0; $day < 7; $day++) {
                $slot = $data['days'][$day] ?? [];
                $existing = StaffWeeklySchedule::withTrashed()->firstOrNew(['user_id' => $user->id, 'weekday' => $day]);
                if (empty($slot['enabled'])) { if ($existing->exists && !$existing->trashed()) $existing->delete(); continue; }
                if (empty($slot['starts_at']) || empty($slot['ends_at']) || $slot['starts_at'] >= $slot['ends_at']) throw ValidationException::withMessages(["days.$day.starts_at" => 'Enter a valid start and end time.']);
                if ($existing->trashed()) $existing->restore();
                $existing->fill(['starts_at' => $slot['starts_at'], 'ends_at' => $slot['ends_at']])->save();
            }
        });
        $this->recordAudit($actor, 'staff.schedule_updated', 'user', (int) $user->id, ['channel' => 'api']);
        return response()->json(['data' => $user->fresh()->load('weeklySchedules')]);
    }

    public function bookings(): JsonResponse
    {
        return response()->json(Booking::with(['customer:id,full_name,email', 'showtime.movie', 'showtime.auditorium.branch', 'seats.seat', 'payments'])->latest('created_at')->paginate(30));
    }

    public function reports(Request $request): JsonResponse
    {
        $data = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from'], 'branch_id' => ['nullable', 'integer', 'exists:branches,id']]);
        $from = isset($data['from']) ? \Carbon\Carbon::parse($data['from'])->startOfDay() : now()->startOfMonth();
        $to = isset($data['to']) ? \Carbon\Carbon::parse($data['to'])->endOfDay() : now()->endOfDay();
        $query = Booking::with(['showtime.movie', 'showtime.auditorium.branch'])->whereBetween('created_at', [$from, $to]);
        if (!empty($data['branch_id'])) $query->whereHas('showtime.auditorium', fn ($q) => $q->where('branch_id', $data['branch_id']));
        $bookings = $query->latest('created_at')->get();
        $paid = Payment::whereIn('status', ['paid', 'cash_collected'])->whereBetween('updated_at', [$from, $to])->whereHas('booking.showtime.auditorium', fn ($q) => $q->when($data['branch_id'] ?? null, fn ($inner, $id) => $inner->where('branch_id', $id)))->get();
        return response()->json(['data' => ['from' => $from, 'to' => $to, 'booking_count' => $bookings->count(), 'revenue_egp' => (float) $paid->sum('amount'), 'card_revenue_egp' => (float) $paid->where('provider', 'paymob')->sum('amount'), 'cash_revenue_egp' => (float) $paid->where('status', 'cash_collected')->sum('amount'), 'bookings' => $bookings]]);
    }
}
