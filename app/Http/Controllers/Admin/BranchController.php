<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\BranchHour;
use App\Support\RecordsAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
class BranchController extends Controller
{
    use RecordsAudit;
    public function index(): View
    {
        return view('admin.branches.index', ['branches' => Branch::withCount(['auditoriums', 'staff'])->orderBy('name')->paginate(20)]);
    }
    public function create(): View
    {
        return view('admin.branches.form', ['branch' => new Branch(), 'hours' => collect()]);
    }
    public function edit(Branch $branch): View
    {
        return view('admin.branches.form', ['branch' => $branch, 'hours' => $branch->hours()->get()->keyBy('weekday')]);
    }
    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new Branch());
    }
    public function update(Request $request, Branch $branch): RedirectResponse
    {
        return $this->save($request, $branch);
    }
    private function save(Request $request, Branch $branch): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:140'], 'code' => ['required', 'regex:/^[A-Z0-9-]{2,30}$/', 'max:30', 'unique:branches,code,' . $branch->id], 'address' => ['required', 'string', 'max:255'], 'phone' => ['nullable', 'string', 'max:30'], 'ticket_price' => ['required', 'numeric', 'min:1', 'max:999999'], 'active' => ['nullable', 'boolean'], 'hours' => ['required', 'array'], 'hours.*.closed' => ['nullable', 'boolean'], 'hours.*.opens_at' => ['nullable', 'date_format:H:i'], 'hours.*.closes_at' => ['nullable', 'date_format:H:i']]);
        DB::transaction(function () use ($data, $branch, $request) {
            $branch->fill(['name' => $data['name'], 'code' => strtoupper($data['code']), 'address' => $data['address'], 'phone' => $data['phone'] ?? null, 'ticket_price' => $data['ticket_price'], 'active' => $branch->exists ? ($request->boolean('active')) : true]);
            $branch->save();
            for ($day = 0; $day < 7; $day++) {
                $item = $data['hours'][$day] ?? [];
                $closed = !empty($item['closed']);
                $hour = BranchHour::withTrashed()->firstOrNew(['branch_id' => $branch->id, 'weekday' => $day]);
                if ($hour->trashed())
                    $hour->restore();
                $hour->fill(['is_closed' => $closed, 'opens_at' => $closed ? null : ($item['opens_at'] ?? '12:00'), 'closes_at' => $closed ? null : ($item['closes_at'] ?? '00:30')]);
                $hour->save();
            }
            $this->recordAudit($request->user(), $branch->wasRecentlyCreated ? 'branch.create' : 'branch.update', 'branch', (int) $branch->id);
        });
        return redirect()->route('admin.branches.index')->with('success', __('Branch saved.'));
    }
    public function toggle(Request $request, Branch $branch): RedirectResponse
    {
        $branch->active = !$branch->active;
        $branch->save();
        $this->recordAudit($request->user(), 'branch.toggle', 'branch', (int) $branch->id, ['active' => $branch->active]);
        return back()->with('success', __('Branch saved.'));
    }
}
