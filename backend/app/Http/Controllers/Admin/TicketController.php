<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Support\Status;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $f = array_key_exists($request->query('status'), Status::TICKET) ? $request->query('status') : 'semua';
        $query = Ticket::with(['user', 'order'])->latest('updated_at');
        if ($f !== 'semua') {
            $query->where('status', $f);
        }
        $counts = Ticket::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        return view('admin.tickets.index', ['tickets' => $query->get(), 'filter' => $f, 'counts' => $counts, 'all' => $counts->sum()]);
    }

    public function show(Ticket $ticket)
    {
        return view('support.ticket-show', ['ticket' => $ticket->load(['messages', 'order', 'user']), 'admin' => true]);
    }

    public function reply(Request $request, Ticket $ticket)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:3000']], ['body.required' => 'Tulis balasan terlebih dahulu.']);
        $ticket->messages()->create(['user_id' => $request->user()->id, 'sender' => 'tim', 'body' => $data['body']]);
        if ($ticket->status === 'terbuka') {
            $ticket->status = 'diproses';
        }
        $ticket->touch();
        $ticket->save();
        return back()->with('ok', 'Balasan terkirim.');
    }

    public function status(Request $request, Ticket $ticket)
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Status::TICKET))]]);
        $ticket->update($data);
        return back()->with('ok', "Status {$ticket->code}: ".Status::TICKET[$data['status']]['label'].'.');
    }
}
