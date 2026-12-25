<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SupportController extends Controller
{
    public function index(Request $request)
    {
        $tickets = DB::table('support_tickets');
        if (! $request->user()->isAdmin()) $tickets->where('user_id', $request->user()->id);
        return view('support.index', ['tickets' => $tickets->latest('id')->paginate(20)]);
    }
    public function store(Request $request)
    {
        $data = $request->validate(['subject' => ['required', 'string', 'max:255'], 'message' => ['required', 'string', 'max:5000']]);
        $id = DB::transaction(function () use ($request, $data) {
            $id = DB::table('support_tickets')->insertGetId(['user_id' => $request->user()->id, 'subject' => $data['subject'], 'status' => 'Open', 'created_at' => now()]);
            DB::table('ticket_replies')->insert(['ticket_id' => $id, 'sender' => $request->user()->isAdmin() ? 'Admin' : 'User', 'message' => $data['message'], 'created_at' => now()]);
            return $id;
        });
        return redirect()->route('support.show', $id);
    }
    private function ticket(Request $request, int $id)
    {
        $ticket = DB::table('support_tickets')->find($id);
        abort_unless($ticket && ($request->user()->isAdmin() || $ticket->user_id === $request->user()->id), 404);
        return $ticket;
    }
    public function show(Request $request, int $id)
    {
        return view('support.show', ['ticket' => $this->ticket($request, $id), 'replies' => DB::table('ticket_replies')->where('ticket_id', $id)->orderBy('id')->get()]);
    }
    public function reply(Request $request, int $id)
    {
        $ticket = $this->ticket($request, $id);
        abort_if($ticket->status === 'Closed', 422, 'This ticket is closed.');
        $data = $request->validate(['message' => ['required', 'string', 'max:5000']]);
        DB::table('ticket_replies')->insert(['ticket_id' => $id, 'sender' => $request->user()->isAdmin() ? 'Admin' : 'User', 'message' => $data['message'], 'created_at' => now()]);
        return back()->with('success', 'Reply sent.');
    }
    public function status(Request $request, int $id)
    {
        $this->ticket($request, $id);
        $data = $request->validate(['status' => ['required', Rule::in(['Open', 'Closed'])]]);
        DB::table('support_tickets')->where('id', $id)->update($data);
        return back()->with('success', 'Ticket updated.');
    }
}
