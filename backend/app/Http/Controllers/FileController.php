<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderLog;
use App\Models\TicketMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** File privat hanya bisa diunduh pemiliknya atau admin. */
class FileController extends Controller
{
    private function allow(Request $request, int $ownerId): void
    {
        $u = $request->user();
        abort_unless($u->isAdmin() || $u->id === $ownerId, 404);
    }

    private function send(?string $path, ?string $name)
    {
        abort_unless($path && Storage::disk('local')->exists($path), 404);
        return Storage::disk('local')->download($path, $name ?: basename($path));
    }

    public function proof(Request $request, Order $order)
    {
        $this->allow($request, $order->user_id);
        return $this->send($order->proof_path, $order->proof_name);
    }

    public function log(Request $request, OrderLog $log)
    {
        $this->allow($request, $log->order->user_id);
        return $this->send($log->file_path, $log->file_name);
    }

    public function ticket(Request $request, TicketMessage $message)
    {
        $this->allow($request, $message->ticket->user_id);
        return $this->send($message->file_path, $message->file_name);
    }
}
