<?php

namespace App\Notifications;

use App\Models\Order;
use App\Models\Setting;
use App\Support\Fmt;
use App\Support\Status;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Satu notifikasi untuk seluruh perubahan penting pada pesanan,
 * dibedakan oleh kunci peristiwa agar mudah ditambah.
 */
class OrderUpdate extends Notification
{
    public const DIBUAT = 'dibuat';
    public const LUNAS = 'lunas';
    public const DITOLAK = 'ditolak';
    public const TAHAP = 'tahap';
    public const ONLINE = 'online';
    public const ADMIN_BARU = 'admin_baru';

    public function __construct(
        public readonly Order $order,
        public readonly string $event,
        public readonly string $extra = '',
    ) {}

    /** @return array<int,string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $o = $this->order;
        $site = Setting::get('name', 'UMKMGo');
        $mail = (new MailMessage)->greeting('Halo, '.($notifiable->name ?: 'Pelanggan').'.');

        return match ($this->event) {
            self::DIBUAT => $mail
                ->subject("[{$site}] Pesanan {$o->code} menunggu pembayaran")
                ->line("Pesanan {$o->code} untuk {$o->label()} sudah kami terima.")
                ->line('Total yang harus dibayar: '.Fmt::rp($o->total()).'.')
                ->line('Mohon selesaikan pembayaran sebelum '.Fmt::dt($o->pay_deadline).'.')
                ->action('Bayar sekarang', route('orders.payment', $o))
                ->line('Tiga digit terakhir adalah kode unik, jadi mohon transfer tepat sampai angka terakhir.'),

            self::LUNAS => $mail
                ->subject("[{$site}] Pembayaran pesanan {$o->code} diterima")
                ->line('Pembayaran '.Fmt::rp($o->total())." untuk pesanan {$o->code} sudah kami terima.")
                ->line($o->package_id
                    ? 'Tim kami akan menghubungi Anda lewat WhatsApp untuk menjadwalkan konsultasi.'
                    : 'Layanan tambahan Anda sudah diterapkan.')
                ->action('Lihat pesanan', route('orders.show', $o)),

            self::DITOLAK => $mail
                ->subject("[{$site}] Bukti pembayaran {$o->code} perlu diperbaiki")
                ->line("Bukti pembayaran untuk pesanan {$o->code} belum bisa kami terima.")
                ->line('Alasan: '.$this->extra)
                ->action('Unggah ulang bukti', route('orders.payment', $o)),

            self::ONLINE => $mail
                ->subject("[{$site}] Website {$o->business_name} sudah online")
                ->line("Selamat! Website untuk {$o->business_name} sudah tayang.")
                ->line($o->domain ? 'Alamat: '.$o->domain : '')
                ->action('Lihat detail pesanan', route('orders.show', $o))
                ->line('Terima kasih sudah mempercayakan digitalisasi usaha Anda kepada kami.'),

            self::ADMIN_BARU => $mail
                ->subject("[{$site}] Pesanan baru {$o->code}")
                ->line("Pesanan baru masuk dari {$o->business_name}.")
                ->line('Nilai: '.Fmt::rp($o->total()).' · Metode: '.$o->payment_method.'.')
                ->action('Buka di panel admin', route('admin.orders.show', $o)),

            default => $mail
                ->subject("[{$site}] Pesanan {$o->code}: ".$this->stageLabel())
                ->line("Pesanan {$o->code} kini berada di tahap {$this->stageLabel()}.")
                ->line($this->extra)
                ->action('Lihat progres', route('orders.show', $o)),
        };
    }

    private function stageLabel(): string
    {
        $i = Status::STAGE_INDEX[$this->order->status] ?? -1;
        return $i >= 0 ? Status::STAGES[$i]['label'] : $this->order->status;
    }
}
