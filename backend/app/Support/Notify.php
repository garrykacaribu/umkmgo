<?php

namespace App\Support;

use App\Models\Order;
use App\Models\User;
use App\Notifications\OrderUpdate;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Pengiriman email yang tidak boleh menggagalkan alur utama.
 * Di hosting gratis, SMTP eksternal kadang menolak koneksi; pesanan pelanggan
 * tetap harus tersimpan walaupun emailnya gagal terkirim.
 */
class Notify
{
    /** Kirim ke pemilik pesanan. */
    public static function customer(Order $order, string $event, string $extra = ''): void
    {
        self::send($order->user, new OrderUpdate($order, $event, $extra));
    }

    /** Kirim ke seluruh akun admin. */
    public static function admins(Order $order, string $event = OrderUpdate::ADMIN_BARU): void
    {
        foreach (User::where('role', 'admin')->get() as $admin) {
            self::send($admin, new OrderUpdate($order, $event));
        }
    }

    private static function send(?User $user, OrderUpdate $notification): void
    {
        if (! $user || ! $user->email) {
            return;
        }

        try {
            $user->notify($notification);
        } catch (Throwable $e) {
            Log::warning('Email notifikasi gagal dikirim.', [
                'user' => $user->email,
                'event' => $notification->event,
                'order' => $notification->order->code,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
