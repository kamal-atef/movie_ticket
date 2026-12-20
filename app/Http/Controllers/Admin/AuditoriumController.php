<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Auditorium;
use App\Models\Branch;
use App\Models\Seat;
use App\Support\RecordsAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
class AuditoriumController extends Controller
{
    use RecordsAudit;
    public function index(): View
    {
        return view('admin.auditoriums.index', ['branches' => Branch::where('active', true)->orderBy('name')->get(), 'auditoriums' => Auditorium::with('branch')->withCount(['seats' => fn($q) => $q->where('active', true)])->orderBy('name')->paginate(20)]);
    }
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['branch_id' => ['required', 'exists:branches,id'], 'name' => ['required', 'string', 'max:100'], 'screen_type' => ['required', 'in:standard,imax,4dx,vip'], 'rows' => ['required', 'integer', 'min:1', 'max:26'], 'seats_per_row' => ['required', 'integer', 'min:1', 'max:30']]);
        $hall = DB::transaction(function () use ($data) {
            $hall = Auditorium::create(['branch_id' => $data['branch_id'], 'name' => $data['name'], 'screen_type' => $data['screen_type'], 'total_rows' => $data['rows'], 'seats_per_row' => $data['seats_per_row'], 'active' => true]);
            for ($row = 0; $row < $data['rows']; $row++) {
                for ($n = 1; $n <= $data['seats_per_row']; $n++) {
                    Seat::create(['auditorium_id' => $hall->id, 'row_label' => chr(65 + $row), 'seat_number' => $n, 'seat_type' => $data['screen_type'] === 'vip' ? 'premium' : 'standard', 'active' => true]);
                }
            }return $hall;
        });
        $this->recordAudit($request->user(), 'auditorium.create', 'auditorium', (int) $hall->id);
        return back()->with('success', __('Auditorium saved.'));
    }
    public function toggle(Request $request, Auditorium $auditorium): RedirectResponse
    {
        $auditorium->active = !$auditorium->active;
        $auditorium->save();
        $this->recordAudit($request->user(), 'auditorium.toggle', 'auditorium', (int) $auditorium->id);
        return back()->with('success', __('Auditorium saved.'));
    }
}
