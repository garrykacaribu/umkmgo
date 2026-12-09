<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const SERVER_KEY = 'SB-Mid-server-kunci-uji';

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('midtrans', [
            'enabled' => true,
            'production' => false,
            'server_key' => self::SERVER_KEY,
            'client_key' => 'SB-Mid-client-kunci-uji',
            'timeout' => 5,
        ]);
    }

    /** Pesanan contoh yang masih menunggu pembayaran. */
    private function pending(): Order
    {
        return Order::where('status', 'menunggu_bayar')->whereNotNull('package_id')->firstOrFail();
    }

    /** Pemilik pesanan tersebut. */
    private function owner(): User
    {
        return $this->pending()->user;
    }

    private function signature(string $orderId, string $statusCode, string $gross): string
    {
        return hash('sha512', $orderId.$statusCode.$gross.self::SERVER_KEY);
    }

    public function test_tombol_bayar_online_muncul_saat_midtrans_aktif(): void
    {
        $order = $this->pending();
        $this->actingAs($this->owner())->get("/pesanan/{$order->code}/bayar")
            ->assertOk()->assertSee('Bayar otomatis')->assertSee('Mode uji coba Midtrans');
    }

    public function test_tombol_bayar_online_hilang_saat_midtrans_mati(): void
    {
        config()->set('midtrans.enabled', false);
        $order = $this->pending();
        $this->actingAs($this->owner())->get("/pesanan/{$order->code}/bayar")
            ->assertOk()->assertDontSee('Bayar otomatis');
    }

    public function test_token_snap_dibuat_dengan_total_yang_benar(): void
    {
        Http::fake(['*snap/v1/transactions' => Http::response(['token' => 'token-uji-123'], 201)]);
        $order = $this->pending();

        $this->actingAs($this->owner())->post("/pesanan/{$order->code}/bayar-online")
            ->assertRedirect("/pesanan/{$order->code}/bayar")
            ->assertSessionHas('snap_token', 'token-uji-123');

        Http::assertSent(function ($request) use ($order) {
            $body = $request->data();
            $sumItems = array_sum(array_map(fn ($i) => $i['price'] * $i['quantity'], $body['item_details']));

            return $body['transaction_details']['order_id'] === $order->code.'-1'
                && $body['transaction_details']['gross_amount'] === $order->total()
                && $sumItems === $order->total();
        });

        $this->assertSame($order->code.'-1', $order->fresh()->midtrans_order_id);
    }

    public function test_pesanan_orang_lain_tidak_bisa_dibayar(): void
    {
        $order = $this->pending();
        $lain = User::where('role', 'customer')->where('id', '!=', $order->user_id)->firstOrFail();
        $this->actingAs($lain)->post("/pesanan/{$order->code}/bayar-online")->assertNotFound();
    }

    public function test_webhook_menolak_signature_palsu(): void
    {
        $order = $this->pending();
        $order->forceFill(['midtrans_order_id' => $order->code.'-1'])->save();

        $this->postJson('/midtrans/notifikasi', [
            'order_id' => $order->code.'-1',
            'status_code' => '200',
            'gross_amount' => (string) $order->total().'.00',
            'transaction_status' => 'settlement',
            'payment_type' => 'bank_transfer',
            'signature_key' => 'palsu',
        ])->assertForbidden();

        $this->assertNull($order->fresh()->paid_at);
        $this->assertSame('menunggu_bayar', $order->fresh()->status);
    }

    public function test_webhook_settlement_melunasi_pesanan(): void
    {
        $order = $this->pending();
        $order->forceFill(['midtrans_order_id' => $order->code.'-1'])->save();
        $gross = (string) $order->total().'.00';

        $this->postJson('/midtrans/notifikasi', [
            'order_id' => $order->code.'-1',
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'fraud_status' => 'accept',
            'signature_key' => $this->signature($order->code.'-1', '200', $gross),
        ])->assertOk();

        $fresh = $order->fresh();
        $this->assertNotNull($fresh->paid_at);
        $this->assertSame('qris', $fresh->midtrans_type);
        $this->assertSame('verifikasi', $fresh->status, 'Pesanan paket masih perlu dijadwalkan tim.');
        $this->assertTrue($fresh->paidByGateway());
        $this->assertStringContainsString('lunas otomatis', $fresh->logs()->first()->message);
    }

    public function test_webhook_ganda_tidak_melunasi_dua_kali(): void
    {
        $order = $this->pending();
        $order->forceFill(['midtrans_order_id' => $order->code.'-1'])->save();
        $gross = (string) $order->total().'.00';
        $body = [
            'order_id' => $order->code.'-1',
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'signature_key' => $this->signature($order->code.'-1', '200', $gross),
        ];

        $this->postJson('/midtrans/notifikasi', $body)->assertOk();
        $paidAt = $order->fresh()->paid_at;
        $logs = $order->fresh()->logs()->count();

        $this->postJson('/midtrans/notifikasi', $body)->assertOk();

        $this->assertEquals($paidAt, $order->fresh()->paid_at);
        $this->assertSame($logs, $order->fresh()->logs()->count(), 'Notifikasi ulang tidak boleh menambah catatan.');
    }

    public function test_webhook_expire_mengembalikan_pesanan_ke_menunggu_bayar(): void
    {
        $order = $this->pending();
        $order->forceFill(['midtrans_order_id' => $order->code.'-1'])->save();
        $gross = (string) $order->total().'.00';

        $this->postJson('/midtrans/notifikasi', [
            'order_id' => $order->code.'-1',
            'status_code' => '202',
            'gross_amount' => $gross,
            'transaction_status' => 'expire',
            'payment_type' => 'bank_transfer',
            'signature_key' => $this->signature($order->code.'-1', '202', $gross),
        ])->assertOk();

        $fresh = $order->fresh();
        $this->assertNull($fresh->paid_at);
        $this->assertSame('menunggu_bayar', $fresh->status);
        $this->assertNull($fresh->midtrans_order_id, 'ID transaksi dilepas agar pelanggan bisa mencoba lagi.');
    }

    public function test_webhook_pesanan_tak_dikenal_dijawab_404(): void
    {
        $gross = '100000.00';
        $this->postJson('/midtrans/notifikasi', [
            'order_id' => 'UMG-0000-999-1',
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'signature_key' => $this->signature('UMG-0000-999-1', '200', $gross),
        ])->assertNotFound();
    }

    public function test_admin_tidak_bisa_menolak_pesanan_yang_lunas_otomatis(): void
    {
        $order = $this->pending();
        $order->forceFill(['midtrans_order_id' => $order->code.'-1'])->save();
        $order->settleByGateway('qris');

        $admin = User::where('email', 'admin@umkmgo.id')->firstOrFail();
        $this->actingAs($admin)
            ->post("/admin/pesanan/{$order->code}/tolak", ['reason' => 'Alasan percobaan yang panjang.'])
            ->assertStatus(409);
    }
}
