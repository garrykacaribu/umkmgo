<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Ticket;
use App\Support\Fmt;
use App\Support\Status;

class DashboardController extends Controller
{
    public function index()
    {
        $counts = Order::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $paidThisMonth = Order::whereNotNull('paid_at')
            ->whereBetween('paid_at', [now('Asia/Jakarta')->startOfMonth()->utc(), now('Asia/Jakarta')->endOfMonth()->utc()])
            ->get()->sum(fn ($o) => $o->total());

        $todo = collect()
            ->merge(Order::where('status', 'verifikasi')->get()->map(fn ($o) => ['icon' => 'shield', 'title' => "Verifikasi pembayaran {$o->code}", 'sub' => $o->business_name.' · '.Fmt::rp($o->total()), 'url' => route('admin.orders.show', $o)]))
            ->merge(Ticket::where('status', 'terbuka')->get()->map(fn ($t) => ['icon' => 'msg', 'title' => "Tiket baru {$t->code}", 'sub' => $t->title, 'url' => route('admin.tickets.show', $t)]))
            ->merge(Order::where('status', 'menunggu_bayar')->get()->map(fn ($o) => ['icon' => 'clock', 'title' => "Menunggu bayar {$o->code}", 'sub' => 'Batas '.Fmt::dt($o->pay_deadline), 'url' => route('admin.orders.show', $o)]))
            ->take(6);

        return view('admin.dashboard', [
            'counts' => $counts,
            'working' => $counts->only(Status::ACTIVE)->sum(),
            'openTickets' => Ticket::where('status', 'terbuka')->count(),
            'paidThisMonth' => $paidThisMonth,
            'latest' => Order::with(['package', 'user'])->latest()->take(6)->get(),
            'todo' => $todo,
        ]);
    }
}
