<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\SupportReply;
use App\Models\SupportTicket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupportController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $actor = $request->user();
        $query = SupportTicket::with(['customer:id,full_name', 'branch:id,name', 'assignee:id,full_name'])->withCount('replies')->orderByDesc('updated_at');
        if ($actor->role === 'manager') $query->where('branch_id', $actor->branch_id);
        elseif (!in_array($actor->role, ['admin', 'customer_service'], true)) $query->where('customer_id', $actor->id);
        return response()->json($query->paginate(20));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'subject' => ['required', 'string', 'min:4', 'max:180'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);
        if (!empty($data['branch_id'])) abort_unless(Branch::whereKey($data['branch_id'])->where('active', true)->exists(), 422);
        $ticket = SupportTicket::create([
            'customer_id' => $request->user()->id, 'branch_id' => $data['branch_id'] ?? $request->user()->branch_id,
            'subject' => $data['subject'], 'message' => $data['message'], 'status' => 'open',
        ]);
        return response()->json(['data' => $ticket->load(['customer:id,full_name', 'branch:id,name'])], 201);
    }

    public function show(Request $request, SupportTicket $ticket): JsonResponse
    {
        $this->authorizeTicket($request, $ticket);
        $ticket->load(['customer:id,full_name', 'branch:id,name', 'assignee:id,full_name', 'replies.user:id,full_name']);
        return response()->json(['data' => $ticket]);
    }

    public function reply(Request $request, SupportTicket $ticket): JsonResponse
    {
        $this->authorizeTicket($request, $ticket);
        $data = $request->validate(['body' => ['required', 'string', 'min:2', 'max:5000'], 'status' => ['nullable', 'in:open,in_progress,waiting_customer,resolved,closed']]);
        $actor = $request->user();
        $agent = in_array($actor->role, ['admin', 'manager', 'customer_service'], true);
        $reply = DB::transaction(function () use ($ticket, $actor, $data, $agent) {
            $row = SupportReply::create(['ticket_id' => $ticket->id, 'user_id' => $actor->id, 'body' => $data['body'], 'created_at' => now()]);
            $ticket->status = $agent ? ($data['status'] ?? 'waiting_customer') : 'open';
            if ($actor->role === 'customer_service' && !$ticket->assigned_to) $ticket->assigned_to = $actor->id;
            $ticket->save();
            return $row;
        });
        $reply->load('user:id,full_name');
        return response()->json(['data' => ['id' => $reply->id, 'body' => $reply->body, 'user' => $reply->user->full_name, 'created_at' => $reply->created_at], 'ticket_status' => $ticket->status], 201);
    }

    private function authorizeTicket(Request $request, SupportTicket $ticket): void
    {
        $actor = $request->user();
        $all = in_array($actor->role, ['admin', 'customer_service'], true);
        $branch = $actor->role === 'manager' && $ticket->branch_id && (int) $ticket->branch_id === (int) $actor->branch_id;
        abort_unless($all || $branch || (int) $ticket->customer_id === (int) $actor->id, 403);
    }
}
