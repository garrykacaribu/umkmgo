<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TicketController extends Controller
{
    private function own(Request $request, Ticket $ticket): Ticket
    {
        abort_unless($ticket->user_id === $request->user()->id, 404);
        return $ticket->load(['messages', 'order']);
    }

    public function create(Request $request)
    {
        $orders = $request->user()->orders()->where('status', '!=', 'dibatalkan')->latest()->get();
        return view('support.ticket-create', ['orders' => $orders, 'selected' => $request->query('pesanan')]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'category' => ['required', Rule::in(Ticket::CATEGORIES)],
            'order_id' => ['required', Rule::exists('orders', 'id')->where('user_id', $user->id)],
            'title' => ['required', 'string', 'min:8', 'max:150'],
            'body' => ['required', 'string', 'min:20', 'max:3000'],
            'file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf,zip', 'max:10240'],
        ], [
            'title.min' => 'Tulis judul minimal 8 karakter agar mudah dikenali.',
            'body.min' => 'Jelaskan minimal 20 karakter: halaman mana dan apa yang perlu diubah.',
        ], ['category' => 'kategori', 'order_id' => 'pesanan terkait', 'title' => 'judul', 'body' => 'detail permintaan']);

        $ticket = DB::transaction(function () use ($data, $user, $request) {
            $ticket = Ticket::create([
                'code' => Ticket::nextCode(), 'user_id' => $user->id, 'order_id' => $data['order_id'],
                'category' => $data['category'], 'title' => $data['title'], 'status' => 'terbuka',
            ]);
            $file = $request->file('file');
            $ticket->messages()->create([
                'user_id' => $user->id, 'sender' => 'pelanggan', 'body' => $data['body'],
                'file_path' => $file?->store("tickets/{$ticket->id}", 'local'), 'file_name' => $file?->getClientOriginalName(),
            ]);
            return $ticket;
        });

        return redirect()->route('tickets.show', $ticket)->with('ok', "Tiket {$ticket->code} dibuat. Balasan tim muncul di halaman ini.");
    }

    public function show(Request $request, Ticket $ticket)
    {
        return view('support.ticket-show', ['ticket' => $this->own($request, $ticket), 'admin' => false]);
    }

    public function reply(Request $request, Ticket $ticket)
    {
        $ticket = $this->own($request, $ticket);
        $data = $request->validate(['body' => ['required', 'string', 'max:3000']], ['body.required' => 'Tulis balasan terlebih dahulu.']);
        $ticket->messages()->create(['user_id' => $request->user()->id, 'sender' => 'pelanggan', 'body' => $data['body']]);
        $ticket->status = $ticket->status === 'selesai' ? 'terbuka' : $ticket->status;
        $ticket->touch();
        $ticket->save();
        return back()->with('ok', 'Balasan terkirim.');
    }

    public function close(Request $request, Ticket $ticket)
    {
        $ticket = $this->own($request, $ticket);
        $ticket->update(['status' => 'selesai']);
        return back()->with('ok', "Tiket {$ticket->code} ditandai selesai.");
    }
}
