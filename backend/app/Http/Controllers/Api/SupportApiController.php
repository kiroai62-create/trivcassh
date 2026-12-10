<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupportApiController extends Controller
{
    use ApiResponses;

    private function ticket(SupportTicket $t, bool $withMessages = false): array
    {
        $out = [
            'id' => $t->id, 'ticket_number' => $t->ticket_number, 'subject' => $t->subject, 'category' => $t->category,
            'status' => $t->status, 'last_reply_at' => $t->last_reply_at?->toIso8601String(), 'created_at' => $t->created_at?->toIso8601String(),
        ];
        if ($withMessages) {
            $out['messages'] = $t->messages->map(fn ($m) => [
                'id' => $m->id, 'body' => $m->body, 'is_staff' => (bool) $m->is_staff, 'created_at' => $m->created_at?->toIso8601String(),
            ])->values();
        }

        return $out;
    }

    public function index(Request $request): JsonResponse
    {
        return $this->paginated($request->user()->supportTickets()->latest()->paginate(20), fn ($t) => $this->ticket($t));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:160'],
            'category' => ['nullable', 'string', 'max:40'],
            'message' => ['required', 'string', 'max:5000'],
        ]);
        $ticket = $request->user()->supportTickets()->create([
            'subject' => $data['subject'], 'category' => $data['category'] ?? 'general', 'priority' => 'normal',
            'status' => 'open', 'last_reply_at' => now(),
        ]);
        $ticket->messages()->create(['user_id' => $request->user()->id, 'is_staff' => false, 'body' => $data['message']]);

        return $this->ok($this->ticket($ticket->load('messages'), true), 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $ticket = $request->user()->supportTickets()->with('messages')->findOrFail($id);

        return $this->ok($this->ticket($ticket, true));
    }

    public function reply(Request $request, int $id): JsonResponse
    {
        $ticket = $request->user()->supportTickets()->findOrFail($id);
        $data = $request->validate(['message' => ['required', 'string', 'max:5000']]);
        $m = $ticket->messages()->create(['user_id' => $request->user()->id, 'is_staff' => false, 'body' => $data['message']]);
        $ticket->update(['status' => 'pending', 'last_reply_at' => now()]);

        return $this->ok(['id' => $m->id, 'body' => $m->body, 'is_staff' => false, 'created_at' => $m->created_at?->toIso8601String()], 201);
    }
}
