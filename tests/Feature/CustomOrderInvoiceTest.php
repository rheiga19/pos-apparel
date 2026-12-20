<?php

namespace Tests\Feature;

use App\Models\CustomOrder;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomOrderInvoiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_unpaid_invoice_shows_configured_bank_account(): void
    {
        $cashier = User::factory()->create(['role' => 'kasir']);
        $order = $this->createOrder($cashier);
        $order->payments()->create([
            'user_id' => $cashier->id,
            'amount' => 25000,
            'type' => 'dp',
            'method' => 'transfer',
        ]);
        Setting::put('bank_name', 'BCA');
        Setting::put('bank_account', '1234567890');
        Setting::put('bank_holder', 'Nama Pemilik');

        $response = $this->actingAs($cashier)->get(route('orders.invoice', $order));

        $response->assertOk();
        $html = view('orders.invoice', [
            'order' => $order->load('payments', 'cashier'),
            'payment' => Setting::payment(),
        ])->render();

        $this->assertStringContainsString('1234567890', $html);
        $this->assertStringContainsString('BCA', $html);
        $this->assertStringContainsString('Nama Pemilik', $html);
    }

    public function test_paid_invoice_does_not_show_configured_bank_account(): void
    {
        $cashier = User::factory()->create(['role' => 'kasir']);
        $order = $this->createOrder($cashier);
        $order->payments()->create([
            'user_id' => $cashier->id,
            'amount' => 100000,
            'type' => 'pelunasan',
            'method' => 'transfer',
        ]);
        Setting::put('bank_account', '1234567890');

        $response = $this->actingAs($cashier)->get(route('orders.invoice', $order));

        $response->assertOk();
        $html = view('orders.invoice', [
            'order' => $order->load('payments', 'cashier'),
            'payment' => Setting::payment(),
        ])->render();

        $this->assertStringNotContainsString('1234567890', $html);
        $this->assertStringNotContainsString('Pembayaran transfer', $html);
    }

    private function createOrder(User $cashier): CustomOrder
    {
        return CustomOrder::create([
            'invoice' => 'INV-TEST-001',
            'user_id' => $cashier->id,
            'customer_name' => 'Pelanggan Contoh',
            'product' => 'Jersey',
            'print_type' => 'DTF',
            'sizes' => [],
            'qty' => 1,
            'price_per_pcs' => 100000,
            'total' => 100000,
            'status' => 'baru',
        ]);
    }
}
