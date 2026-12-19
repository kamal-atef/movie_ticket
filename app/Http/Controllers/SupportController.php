<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\SupportReply;
use App\Models\SupportTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SupportController extends Controller
{
    public function form(): View
    {
        return view('support.form', ['branches' => Branch::where('active', true)->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'subject' => ['required', 'string', 'min:4', 'max:180'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);
        $branchId = $data['branch_id'] ?? $request->user()->branch_id;
        $ticket = SupportTicket::create([
            'customer_id' => $request->user()->id,
            'branch_id' => $branchId,
            'subject' => $data['subject'],
            'message' => $data['message'],
            'status' => 'open',
        ]);

        return redirect()->route('support.ticket', $ticket)->with('success', __('messages.support_sent'));
    }

    public function index(Request $request): View
    {
        $actor = $request->user();
        $query = SupportTicket::with(['customer', 'branch', 'assignee'])
            ->orderByDesc('updated_at');

        if ($actor->role === 'manager') {
            $query->where('branch_id', $actor->branch_id);
        } elseif (!in_array($actor->role, ['admin', 'customer_service'], true)) {
            $query->where('customer_id', $actor->id);
        }

        return view('support.index', ['tickets' => $query->paginate(25)->withQueryString()]);
    }

    public function show(Request $request, SupportTicket $ticket): View
    {
        $this->authorizeTicket($request, $ticket);
        $ticket->load(['customer', 'branch', 'assignee', 'replies.user']);

        return view('support.show', compact('ticket'));
    }

    public function reply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $this->authorizeTicket($request, $ticket);
        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:5000'],
            'status' => ['nullable', 'in:open,in_progress,waiting_customer,resolved,closed'],
        ]);
        $actor = $request->user();
        $isAgent = in_array($actor->role, ['admin', 'manager', 'customer_service'], true);

        DB::transaction(function () use ($ticket, $actor, $data, $isAgent): void {
            SupportReply::create([
                'ticket_id' => $ticket->id,
                'user_id' => $actor->id,
                'body' => $data['body'],
                'created_at' => now(),
            ]);
            $ticket->status = $isAgent ? ($data['status'] ?? 'waiting_customer') : 'open';
            if ($actor->role === 'customer_service' && !$ticket->assigned_to) {
                $ticket->assigned_to = $actor->id;
            }
            $ticket->save();
        });

        return back()->with('success', __('messages.reply_sent'));
    }

    private function authorizeTicket(Request $request, SupportTicket $ticket): void
    {
        $actor = $request->user();
        $canSeeAll = in_array($actor->role, ['admin', 'customer_service'], true);
        $canSeeBranch = $actor->role === 'manager' && $ticket->branch_id !== null && $ticket->branch_id === $actor->branch_id;
        $ownsTicket = $ticket->customer_id === $actor->id;
        abort_unless($canSeeAll || $canSeeBranch || $ownsTicket, 403);
    }
}
