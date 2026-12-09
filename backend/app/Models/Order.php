<?php

namespace App\Models;

use App\Support\Fmt;
use App\Support\Status;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'code', 'user_id', 'package_id', 'business_name', 'need', 'social', 'domain', 'subtotal', 'unique_code',
        'payment_method', 'midtrans_order_id', 'midtrans_status', 'midtrans_type', 'pay_attempt',
        'status', 'pay_deadline', 'proof_path', 'proof_name', 'logo_path', 'pic', 'eta',
        'revisions_left', 'materials', 'maint_months', 'maint_until', 'paid_at', 'konsultasi_at', 'pengerjaan_at',
        'uji_coba_at', 'online_at', 'created_at', 'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'materials' => 'array',
            'pay_deadline' => 'datetime',
            'maint_until' => 'datetime',
            'paid_at' => 'datetime',
            'konsultasi_at' => 'datetime',
            'pengerjaan_at' => 'datetime',
            'uji_coba_at' => 'datetime',
            'online_at' => 'datetime',
            'eta' => 'date',
            'subtotal' => 'integer',
            'unique_code' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    // ---------- relations ----------
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(OrderLog::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    // ---------- helpers ----------
    public static function nextCode(): string
    {
        $prefix = 'UMG-'.now('Asia/Jakarta')->format('ym').'-';
        $last = static::query()->where('code', 'like', $prefix.'%')->orderByDesc('code')->value('code');
        $n = $last ? ((int) substr($last, -3)) + 1 : 1;
        return $prefix.str_pad((string) $n, 3, '0', STR_PAD_LEFT);
    }

    public function total(): int
    {
        return $this->subtotal + $this->unique_code;
    }

    public function label(): string
    {
        return $this->package ? 'Paket '.$this->package->name : 'Layanan tambahan';
    }

    public function statusInfo(): array
    {
        // Pesanan yang lunas otomatis lewat gateway tidak perlu "verifikasi" lagi,
        // yang tersisa hanya penjadwalan oleh tim.
        if ($this->status === 'verifikasi' && $this->paid_at) {
            return ['label' => 'Lunas · Menunggu Jadwal', 'cls' => 'b-info', 'icon' => 'check-circle'];
        }
        return Status::ORDER[$this->status] ?? ['label' => $this->status, 'cls' => 'b-mute', 'icon' => 'info'];
    }

    /** Dibayar otomatis lewat payment gateway, bukan transfer manual. */
    public function paidByGateway(): bool
    {
        return $this->paid_at !== null && $this->midtrans_order_id !== null;
    }

    public function stageIndex(): int
    {
        return Status::STAGE_INDEX[$this->status] ?? -1;
    }

    public function progress(): array
    {
        $i = $this->stageIndex();
        if ($i < 0) {
            return ['pct' => 0, 'text' => 'Pesanan dibatalkan', 'ok' => false];
        }
        if ($this->status === 'online') {
            return ['pct' => 100, 'text' => 'Selesai · website online', 'ok' => true];
        }
        $label = Status::STAGES[$i]['label'].($this->status === 'verifikasi' ? ' (verifikasi)' : '');
        return ['pct' => (int) round($i / 4 * 100) + ($this->status === 'verifikasi' ? 6 : 0), 'text' => 'Tahap '.($i + 1).' dari 5: '.$label, 'ok' => false];
    }

    public function materialList(): array
    {
        return array_merge(array_fill_keys(array_keys(Status::MATERIALS), false), $this->materials ?? []);
    }

    public function missingMaterials(): array
    {
        return array_keys(array_filter($this->materialList(), fn ($v) => ! $v));
    }

    public function maintActive(): bool
    {
        return $this->maint_until !== null && $this->maint_until->isFuture();
    }

    public function slug(): string
    {
        return strtolower(preg_replace('/[^a-z0-9]/i', '', explode('.', $this->domain ?: $this->business_name)[0]));
    }

    public function log(string $actor, string $message, ?string $path = null, ?string $name = null): OrderLog
    {
        return $this->logs()->create(['actor' => $actor, 'message' => $message, 'file_path' => $path, 'file_name' => $name]);
    }

    /** Website dinyatakan online & masa perawatan mulai dihitung. */
    public function markOnline(): void
    {
        $this->status = 'online';
        $this->online_at = now();
        if ($this->maint_months > 0 && ! $this->maint_until) {
            $this->maint_until = now()->addDays(30 * $this->maint_months);
        }
        $this->save();
    }

    /**
     * Dana sudah masuk lewat Midtrans. Aman dipanggil berulang karena Midtrans
     * mengirim notifikasi yang sama lebih dari sekali.
     */
    public function settleByGateway(string $type): bool
    {
        if ($this->paid_at !== null) {
            $this->forceFill(['midtrans_status' => 'settlement', 'midtrans_type' => $type])->save();
            return false;
        }

        $this->forceFill([
            'paid_at' => now(),
            'midtrans_status' => 'settlement',
            'midtrans_type' => $type,
            'payment_method' => 'online',
        ])->save();

        $this->log('sistem', 'Pembayaran '.Fmt::rp($this->total()).' lunas otomatis lewat Midtrans ('.$type.').');
        $this->applyLinkedItems();

        if ($this->package_id) {
            // Tim masih perlu menetapkan penanggung jawab dan estimasi online.
            $this->forceFill(['status' => 'verifikasi'])->save();
        } else {
            $this->markOnline();
        }

        return true;
    }

    /** Transaksi gateway kedaluwarsa, ditolak, atau dibatalkan. */
    public function failGateway(string $type, string $reason): void
    {
        if ($this->paid_at !== null) {
            return;
        }
        $this->forceFill([
            'midtrans_status' => $reason ?: 'failure',
            'midtrans_type' => $type,
            'midtrans_order_id' => null,
        ])->save();
        $this->log('sistem', 'Pembayaran online tidak selesai ('.($reason ?: 'gagal').'). Silakan coba lagi atau transfer manual.');
    }

    /** Terapkan item yang ditujukan ke pesanan lain (perpanjang perawatan / upgrade) setelah lunas. */
    public function applyLinkedItems(): void
    {
        foreach ($this->items()->whereNotNull('target_order_id')->get() as $item) {
            $target = $item->targetOrder;
            if (! $target) {
                continue;
            }
            if ($item->kind === 'upgrade' && $item->package_id) {
                $target->package_id = $item->package_id;
                $target->save();
                $target->log('sistem', "Paket di-upgrade menjadi {$item->package->name} (pesanan {$this->code}).");
            } elseif ($item->kind === 'addon' && $item->addon && $item->addon->isMonthly()) {
                $base = $target->maintActive() ? $target->maint_until : now();
                $target->maint_until = $base->copy()->addDays(30 * $item->qty);
                $target->save();
                $target->log('sistem', "Perawatan ditambah {$item->qty} bulan (pesanan {$this->code}).");
            } else {
                $target->log('sistem', "Layanan {$item->name} ditambahkan (pesanan {$this->code}).");
            }
        }
    }
}
