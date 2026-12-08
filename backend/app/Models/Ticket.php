<?php

namespace App\Models;

use App\Support\Status;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    protected $fillable = ['code', 'user_id', 'order_id', 'category', 'title', 'status', 'created_at', 'updated_at'];

    public const CATEGORIES = ['Kendala teknis', 'Perubahan konten', 'Pertanyaan tagihan', 'Lainnya'];

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(TicketMessage::class)->orderBy('created_at')->orderBy('id');
    }

    public static function nextCode(): string
    {
        $last = static::query()->orderByDesc('code')->value('code');
        $n = $last ? ((int) substr($last, 4)) + 1 : 1;
        return 'TKT-'.str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }

    public function statusInfo(): array
    {
        return Status::TICKET[$this->status] ?? ['label' => $this->status, 'cls' => 'b-mute', 'icon' => 'info'];
    }
}
