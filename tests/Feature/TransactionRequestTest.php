<?php

namespace Tests\Feature;

use App\Models\DailyStockSummary;
use App\Models\StockBalance;
use App\Models\TransactionRequest;
use App\Services\StockService;
use App\Support\BusinessDay;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TransactionRequestTest extends TestCase
{
    public function test_pic_requests_delete_and_owner_approves_recalculates_stock(): void
    {
        $branch = $this->branch();
        $pic = $this->user('pic', $branch);
        $owner = $this->user('owner');
        $item = $this->item($branch, 'Tepung', 40);

        $tx = app(StockService::class)->post($pic, $branch->id, [
            'type' => 'out', 'transacted_at' => BusinessDay::now(), 'counterparty_name' => 'Andi', 'receiver_name' => 'Dapur',
            'items' => [['item_id' => $item->id, 'quantity' => 15]],
        ]);

        // PIC mengajukan hapus.
        $this->actingAs($pic)->post(route('requests.delete.store', $tx), ['reason' => 'Salah catat transaksi'])
            ->assertRedirect(route('transactions.show', $tx));

        $req = TransactionRequest::withoutGlobalScopes()->firstOrFail();
        $this->assertSame('pending', $req->status);

        // Owner melihat notifikasi badge (1) dan menyetujui.
        $this->actingAs($owner)->get('/')->assertOk()->assertSee('Notifikasi permintaan izin (1)');
        $this->actingAs($owner)->post(route('requests.approve', $req))->assertRedirect(route('requests.show', $req));

        $this->assertDatabaseMissing('stock_transactions', ['id' => $tx->id]);
        $this->assertEquals(40, StockBalance::withoutGlobalScopes()->where('item_id', $item->id)->value('quantity'));

        $summary = DailyStockSummary::withoutGlobalScopes()->where('item_id', $item->id)->first();
        $this->assertEquals([0, 0, 40], [(float) $summary->total_out, $summary->count_out, (float) $summary->closing_qty]);
        $this->assertSame('approved', $req->fresh()->status);
        $this->assertReconciliationClean();
    }

    public function test_pic_requests_edit_and_owner_approves_updates_transaction_and_recalculates(): void
    {
        $branch = $this->branch();
        $pic = $this->user('pic', $branch);
        $owner = $this->user('owner');
        $a = $this->item($branch, 'Daging', 50);
        $b = $this->item($branch, 'Garam', 20);

        $tx = app(StockService::class)->post($pic, $branch->id, [
            'type' => 'out', 'transacted_at' => BusinessDay::now(), 'counterparty_name' => 'Budi', 'receiver_name' => 'Dapur',
            'items' => [['item_id' => $a->id, 'quantity' => 10]],
        ]);

        $this->actingAs($pic)->post(route('requests.edit.store', $tx), [
            'counterparty_name' => 'Budi Baru',
            'receiver_name' => 'Dapur 2',
            'notes' => 'Revisi jumlah',
            'reason' => 'Salah input jumlah daging dan lupa garam',
            'items' => [
                ['item_id' => $a->id, 'quantity' => 6],
                ['item_id' => $b->id, 'quantity' => 4],
            ],
        ])->assertRedirect(route('transactions.show', $tx));

        $req = TransactionRequest::withoutGlobalScopes()->firstOrFail();
        $this->actingAs($owner)->post(route('requests.approve', $req))->assertRedirect(route('requests.show', $req));

        $tx->refresh();
        $this->assertSame('Budi Baru', $tx->counterparty_name);
        $this->assertEquals(44, StockBalance::withoutGlobalScopes()->where('item_id', $a->id)->value('quantity'));
        $this->assertEquals(16, StockBalance::withoutGlobalScopes()->where('item_id', $b->id)->value('quantity'));
        $this->assertReconciliationClean();
    }

    public function test_owner_rejection_leaves_transaction_and_stock_unchanged(): void
    {
        $branch = $this->branch();
        $pic = $this->user('pic', $branch);
        $owner = $this->user('owner');
        $item = $this->item($branch, 'Tepung', 40);

        $tx = app(StockService::class)->post($pic, $branch->id, [
            'type' => 'out', 'transacted_at' => BusinessDay::now(), 'counterparty_name' => 'A', 'receiver_name' => 'B',
            'items' => [['item_id' => $item->id, 'quantity' => 10]],
        ]);

        $this->actingAs($pic)->post(route('requests.delete.store', $tx), ['reason' => 'Mau hapus']);
        $req = TransactionRequest::withoutGlobalScopes()->firstOrFail();

        $this->actingAs($owner)->post(route('requests.reject', $req), ['reason' => 'Data sudah benar'])->assertRedirect();

        $this->assertSame('rejected', $req->fresh()->status);
        $this->assertDatabaseHas('stock_transactions', ['id' => $tx->id]);
        $this->assertEquals(30, StockBalance::withoutGlobalScopes()->where('item_id', $item->id)->value('quantity'));
    }

    public function test_approve_delete_is_blocked_if_it_would_cause_negative_stock(): void
    {
        $branch = $this->branch();
        $pic = $this->user('pic', $branch);
        $owner = $this->user('owner');
        $item = $this->item($branch, 'Tepung', 0);

        $in = app(StockService::class)->post($pic, $branch->id, [
            'type' => 'in', 'transacted_at' => BusinessDay::now(), 'counterparty_name' => 'S', 'receiver_name' => 'G',
            'items' => [['item_id' => $item->id, 'quantity' => 10]],
        ]);
        app(StockService::class)->post($pic, $branch->id, [
            'type' => 'out', 'transacted_at' => BusinessDay::now(), 'counterparty_name' => 'D', 'receiver_name' => 'D',
            'items' => [['item_id' => $item->id, 'quantity' => 8]],
        ]);

        $this->actingAs($pic)->post(route('requests.delete.store', $in), ['reason' => 'Hapus barang masuk']);
        $req = TransactionRequest::withoutGlobalScopes()->firstOrFail();

        $this->actingAs($owner)->post(route('requests.approve', $req))->assertSessionHas('error');

        $this->assertSame('pending', $req->fresh()->status);
        $this->assertDatabaseHas('stock_transactions', ['id' => $in->id]);
        $this->assertEquals(2, StockBalance::withoutGlobalScopes()->where('item_id', $item->id)->value('quantity'));
    }

    public function test_non_owner_cannot_approve_or_reject(): void
    {
        $branch = $this->branch();
        $pic = $this->user('pic', $branch);
        $admin = $this->user('admin', $branch, ['manage_stock']);
        $item = $this->item($branch, 'Tepung', 20);

        $tx = app(StockService::class)->post($pic, $branch->id, [
            'type' => 'out', 'transacted_at' => BusinessDay::now(), 'counterparty_name' => 'A', 'receiver_name' => 'B',
            'items' => [['item_id' => $item->id, 'quantity' => 5]],
        ]);

        $this->actingAs($pic)->post(route('requests.delete.store', $tx), ['reason' => 'Salah catat']);
        $req = TransactionRequest::withoutGlobalScopes()->firstOrFail();

        $this->actingAs($pic)->post(route('requests.approve', $req))->assertForbidden();
        $this->actingAs($admin)->post(route('requests.approve', $req))->assertForbidden();
        $this->actingAs($admin)->get(route('requests.index'))->assertForbidden();
    }

    private function assertReconciliationClean(): void
    {
        $balanceMismatch = DB::select('SELECT b.item_id FROM stock_balances b LEFT JOIN stock_movements m ON m.branch_id=b.branch_id AND m.item_id=b.item_id GROUP BY b.branch_id,b.item_id,b.quantity HAVING b.quantity <> COALESCE(SUM(m.quantity_change),0)');
        $formulaMismatch = DB::select('SELECT id FROM daily_stock_summaries WHERE closing_qty <> opening_qty + total_in - total_out + total_adjustment');

        $this->assertSame([], $balanceMismatch);
        $this->assertSame([], $formulaMismatch);
    }
}
