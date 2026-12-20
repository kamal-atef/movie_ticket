<?php

namespace Database\Seeders;

use App\Models\Auditorium;
use App\Models\Branch;
use App\Models\BranchHour;
use App\Models\Movie;
use App\Models\Seat;
use App\Models\Showtime;
use App\Models\StaffWeeklySchedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DemoCinemaSeeder extends Seeder
{
    public function run(): void
    {
        $password = (string) env('DEMO_CINEMA_PASSWORD');
        if (strlen($password) < 12) {
            throw new RuntimeException('Set DEMO_CINEMA_PASSWORD to a private password with at least 12 characters before seeding demo staff.');
        }

        DB::transaction(function () use ($password): void {
            $branch = Branch::withTrashed()->firstOrNew(['code' => 'DEMO-CAI-01']);
            if ($branch->trashed())
                $branch->restore();
            $branch->fill([
                'name' => 'CineStar Downtown (Demo)',
                'code' => 'DEMO-CAI-01',
                'address' => 'Tahrir Square, Downtown Cairo',
                'phone' => '+20 2 5550 2026',
                'timezone' => 'Africa/Cairo',
                'ticket_price' => 150,
                'active' => true,
            ])->save();

            for ($day = 0; $day < 7; $day++) {
                $hours = BranchHour::withTrashed()->firstOrNew(['branch_id' => $branch->id, 'weekday' => $day]);
                if ($hours->trashed())
                    $hours->restore();
                $hours->fill(['opens_at' => '09:00', 'closes_at' => '23:59', 'is_closed' => false])->save();
            }

            $halls = [];
            $hallPrices = [];
            foreach ([['Hall 1', 'standard', 150], ['Hall 2', 'imax', 220], ['Hall 3', '4dx', 250], ['VIP Hall', 'vip', 300]] as [$name, $type, $price]) {
                $hall = Auditorium::withTrashed()->firstOrNew(['branch_id' => $branch->id, 'name' => $name]);
                if ($hall->trashed())
                    $hall->restore();
                $hall->fill(['screen_type' => $type, 'total_rows' => 6, 'seats_per_row' => 10, 'active' => true])->save();
                $hallPrices[$hall->id] = $price;
                $halls[] = $hall;

                for ($row = 0; $row < 6; $row++) {
                    for ($number = 1; $number <= 10; $number++) {
                        $seat = Seat::withTrashed()->firstOrNew(['auditorium_id' => $hall->id, 'row_label' => chr(65 + $row), 'seat_number' => $number]);
                        if ($seat->trashed())
                            $seat->restore();
                        $seat->fill(['seat_type' => $type === 'vip' ? 'premium' : 'standard', 'active' => true])->save();
                    }
                }
            }

            $staffRows = [
                ['name' => 'Demo Branch Manager', 'email' => 'demo.manager@cinestar.local', 'role' => 'manager', 'salary' => 18000, 'days' => [0, 1, 2, 3, 4], 'starts' => '09:00', 'ends' => '17:00'],
                ['name' => 'Demo Cashier · Day', 'email' => 'demo.cashier.day@cinestar.local', 'role' => 'cashier', 'salary' => 8500, 'days' => [0, 1, 2, 3, 4, 5], 'starts' => '09:00', 'ends' => '17:00'],
                ['name' => 'Demo Cashier · Evening', 'email' => 'demo.cashier.evening@cinestar.local', 'role' => 'cashier', 'salary' => 9500, 'days' => [0, 1, 2, 3, 4, 5], 'starts' => '16:00', 'ends' => '23:59'],
                ['name' => 'Demo Usher · Day', 'email' => 'demo.usher.day@cinestar.local', 'role' => 'usher', 'salary' => 7000, 'days' => [0, 1, 2, 3, 4, 5], 'starts' => '09:00', 'ends' => '17:00'],
                ['name' => 'Demo Usher · Evening', 'email' => 'demo.usher.evening@cinestar.local', 'role' => 'usher', 'salary' => 8000, 'days' => [0, 1, 2, 3, 4, 5], 'starts' => '16:00', 'ends' => '23:59'],
                ['name' => 'Demo Customer Service Agent', 'email' => 'demo.support@cinestar.local', 'role' => 'customer_service', 'salary' => 10000, 'days' => [0, 1, 2, 3, 4], 'starts' => '09:00', 'ends' => '17:00', 'branch_id' => null],
            ];
            $staff = [];
            foreach ($staffRows as $row) {
                $user = User::withTrashed()->firstOrNew(['email' => $row['email']]);
                $isNew = !$user->exists;
                if ($user->trashed())
                    $user->restore();
                $user->fill([
                    'full_name' => $row['name'],
                    'email' => $row['email'],
                    'role' => $row['role'],
                    'branch_id' => array_key_exists('branch_id', $row) ? $row['branch_id'] : $branch->id,
                    'phone' => '+20 10 5550 ' . str_pad((string) count($staff), 4, '0', STR_PAD_LEFT),
                    'monthly_salary' => $row['salary'],
                    'active' => true,
                ]);
                if ($isNew)
                    $user->password_hash = Hash::make($password);
                $user->save();
                $staff[] = [$user, $row];

                for ($weekday = 0; $weekday < 7; $weekday++) {
                    $key = ['user_id' => $user->id, 'weekday' => $weekday];
                    $schedule = StaffWeeklySchedule::withTrashed()->firstOrNew($key);
                    if ($schedule->trashed())
                        $schedule->restore();
                    if (in_array($weekday, $row['days'], true)) {
                        $schedule->fill(['starts_at' => $row['starts'], 'ends_at' => $row['ends']])->save();
                    } elseif ($schedule->exists) {
                        $schedule->delete();
                    }
                }
            }

            $movies = Movie::where('active', true)->orderBy('id')->get();
            if ($movies->isEmpty()) {
                throw new RuntimeException('Seed the ten movies before running the demo cinema seeder.');
            }

            // Publish every active movie daily, staggered from morning to late evening, for the next week.
            for ($offset = 1; $offset <= 7; $offset++) {
                $date = Carbon::today()->addDays($offset);
                $available = [];
                foreach ($halls as $hall)
                    $available[$hall->id] = $date->copy()->setTime(9, 0);

                foreach ($movies as $index => $movie) {
                    $target = $date->copy()->setTime(9, 0)->addMinutes((int) round((11 * 60) * $index / max(1, $movies->count() - 1)));
                    $ready = array_filter($available, fn(Carbon $time) => $time->lte($target));
                    $hallId = array_key_first($ready ?: $available);
                    foreach (($ready ?: $available) as $candidateId => $candidateTime) {
                        if ($candidateTime->lt(($ready ?: $available)[$hallId]))
                            $hallId = $candidateId;
                    }
                    $hall = collect($halls)->firstWhere('id', $hallId);
                    $start = $available[$hallId]->gt($target) ? $available[$hallId]->copy() : $target->copy();
                    $end = $start->copy()->addMinutes((int) $movie->duration_minutes + 20);
                    $showtime = Showtime::withTrashed()
                        ->where('movie_id', $movie->id)
                        ->where('auditorium_id', $hall->id)
                        ->where('starts_at', $start->format('Y-m-d H:i:s'))
                        ->first() ?? new Showtime();
                    if ($showtime->trashed())
                        $showtime->restore();
                    $showtime->fill([
                        'movie_id' => $movie->id,
                        'auditorium_id' => $hall->id,
                        'starts_at' => $start,
                        'ends_at' => $end,
                        'ticket_price' => $hallPrices[$hall->id],
                        'status' => 'scheduled',
                    ])->save();
                    $available[$hallId] = $end;
                }
            }
        });
    }
}
