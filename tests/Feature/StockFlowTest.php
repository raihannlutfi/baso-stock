<?php

namespace Tests\Feature;

use App\Exceptions\BusinessRuleException;
use App\Models\DailyStockSummary;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Services\DailySummaryService;
use App\Services\StockService;
use App\Support\BusinessDay;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StockFlowTest extends TestCase
{
    private function record(string $type, $branch, $actor, array $lines, ?string $at = null)
    {
        return app(StockService::class)->post($actor, $branch->id, [
            'type' => $type, 'transacted_at' => $at ? \Carbon\CarbonImmutable::parse($at) : BusinessDay::now(),
            'counterparty_name' => 'Budi', 'receiver_name' => 'Sari', 'notes' => 'uji',
            'items' => array_map(fn ($l) => ['item_id' => $l[0]->id, 'quantity' => $l[1]], $lines),
        ]);
    }

    private function today(int $branchId, int $itemId): DailyStockSummary
    {
        return DailyStockSummary::withoutGlobalScopes()->where(['branch_id' => $branchId, 'item_id' => $itemId])
            ->where('summary_date', BusinessDay::today()->toDateString())->firstOrFail();
    }

    public function test_default_opening_is_100_and_marked_default(): void
    {
        $branch = $this->branch();
        $item = $this->item($branch, 'Garam', null);

        $this->assertEquals(100, StockBalance::withoutGlobalScopes()->where('item_id', $item->id)->value('quantity'));
        $this->assertSame('default', $this->today($branch->id, $item->id)->opening_source);
    }

    public function test_in_then_out_updates_balance_summary_and_before_after(): void
    {
        $branch = $this->branch();
        $pic = $this->user('pic', $branch);
        $item = $this->item($branch, 'Tepung', 40);

        $in = $this->record('in', $branch, $pic, [[$item, 20]]);
        $move = StockMovement::withoutGlobalScopes()->where('stock_transaction_item_id', $in->items[0]->id)->first();
        $this->assertEquals([40, 60], [(float) $move->balance_before, (float) $move->balance_after]);

        $this->record('out', $branch, $pic, [[$item, 5]]);
        $this->record('out', $branch, $pic, [[$item, 10]]);

        $s = $this->today($branch->id, $item->id);
        $this->assertEquals([20, 1, 15, 2, 45], [(float) $s->total_in, $s->count_in, (float) $s->total_out, $s->count_out, (float) $s->closing_qty]);
        $this->assertSame($in->recorded_by, $pic->id);
    }

    public function test_negative_stock_rejected_and_multi_item_is_atomic(): void
    {
        $branch = $this->branch();
        $pic = $this->user('pic', $branch);
        $a = $this->item($branch, 'A', 10);
        $b = $this->item($branch, 'B', 1);

        try {
            $this->record('out', $branch, $pic, [[$a, 5], [$b, 3]]);
            $this->fail('Seharusnya ditolak');
        } catch (BusinessRuleException) {
        }

        $this->assertEquals(10, StockBalance::withoutGlobalScopes()->where('item_id', $a->id)->value('quantity'));
        $this->assertDatabaseCount('stock_transactions', 0);
        $this->assertEquals(0, $this->today($branch->id, $a->id)->count_out);
    }

    public function test_date_validation_and_decimal_rule(): void
    {
        $branch = $this->branch();
        $pic = $this->user('pic', $branch);
        $item = $this->item($branch, 'Telur', 10);

        $this->expectException(BusinessRuleException::class);
        $this->record('in', $branch, $pic, [[$item, 1]], BusinessDay::today()->subDay()->toDateTimeString());
    }

    public function test_fraction_rejected_for_non_decimal_item(): void
    {
        $branch = $this->branch();
        $item = $this->item($branch, 'Telur', 10);

        $this->expectException(BusinessRuleException::class);
        $this->record('in', $branch, $this->user('pic', $branch), [[$item, 1.5]]);
    }

    public function test_void_restores_stock_and_reduces_counts(): void
    {
        $branch = $this->branch();
        $owner = $this->user('owner');
        $item = $this->item($branch, 'Tepung', 40);
        $tx = $this->record('out', $branch, $this->user('pic', $branch), [[$item, 15]]);

        app(StockService::class)->void($owner, $tx, 'salah input');

        $s = $this->today($branch->id, $item->id);
        $this->assertEquals([0, 40], [$s->count_out, (float) $s->closing_qty]);
        $this->assertSame('void', $tx->fresh()->status);
        $this->assertEquals(40, StockBalance::withoutGlobalScopes()->where('item_id', $item->id)->value('quantity'));
    }

    public function test_void_rejected_when_it_would_make_stock_negative(): void
    {
        $branch = $this->branch();
        $pic = $this->user('pic', $branch);
        $item = $this->item($branch, 'Tepung', 0);
        $in = $this->record('in', $branch, $pic, [[$item, 10]]);
        $this->record('out', $branch, $pic, [[$item, 8]]);

        $this->expectException(BusinessRuleException::class);
        app(StockService::class)->void($this->user('owner'), $in, 'batal');
    }

    public function test_new_day_carries_closing_and_closed_day_cannot_change(): void
    {
        $branch = $this->branch();
        $item = $this->item($branch, 'Tepung', 40);
        $this->record('out', $branch, $this->user('pic', $branch), [[$item, 10]]);
        $yesterday = $this->today($branch->id, $item->id);

        $this->travel(2)->days();
        DB::transaction(fn () => app(DailySummaryService::class)->ensureForBalance(
            StockBalance::withoutGlobalScopes()->lockForUpdate()->where('item_id', $item->id)->first()
        ));

        $newToday = $this->today($branch->id, $item->id);
        $this->assertEquals(30, (float) $newToday->opening_qty);
        $this->assertSame('carried', $newToday->opening_source);
        $this->assertSame(3, DailyStockSummary::withoutGlobalScopes()->where('item_id', $item->id)->count());

        $this->expectException(BusinessRuleException::class);
        $yesterday->fresh()->update(['total_in' => 5]);
    }

    public function test_set_opening_rules(): void
    {
        $branch = $this->branch();
        $owner = $this->user('owner');
        $item = $this->item($branch, 'Tepung', 40);
        $stock = app(StockService::class);

        $stock->setOpeningForToday($owner, $branch->id, $item->id, 50, 'hitung fisik');
        $s = $this->today($branch->id, $item->id);
        $this->assertEquals([50, 50, 'manual'], [(float) $s->opening_qty, (float) $s->closing_qty, $s->opening_source]);

        $this->record('in', $branch, $this->user('pic', $branch), [[$item, 1]]);
        $this->expectException(BusinessRuleException::class);
        $stock->setOpeningForToday($owner, $branch->id, $item->id, 10, 'koreksi lagi');
    }

    public function test_adjustment_updates_summary(): void
    {
        $branch = $this->branch();
        $item = $this->item($branch, 'Tepung', 40);

        app(StockService::class)->adjust($this->user('owner'), $branch->id, $item->id, 35, 'hitung fisik');

        $s = $this->today($branch->id, $item->id);
        $this->assertEquals([-5, 1, 35], [(float) $s->total_adjustment, $s->count_adjustment, (float) $s->closing_qty]);
    }

    public function test_reconciliation_queries_are_empty_after_activity(): void
    {
        $branch = $this->branch();
        $pic = $this->user('pic', $branch);
        $item = $this->item($branch, 'Tepung', 40);
        $this->record('in', $branch, $pic, [[$item, 20]]);
        $tx = $this->record('out', $branch, $pic, [[$item, 7]]);
        app(StockService::class)->void($this->user('owner'), $tx, 'salah catat');
        app(StockService::class)->adjust($this->user('owner'), $branch->id, $item->id, 55, 'hitung');

        $balanceMismatch = DB::select('SELECT b.item_id FROM stock_balances b LEFT JOIN stock_movements m ON m.branch_id=b.branch_id AND m.item_id=b.item_id GROUP BY b.branch_id,b.item_id,b.quantity HAVING b.quantity <> COALESCE(SUM(m.quantity_change),0)');
        $formulaMismatch = DB::select('SELECT id FROM daily_stock_summaries WHERE closing_qty <> opening_qty + total_in - total_out + total_adjustment');

        $this->assertSame([], $balanceMismatch);
        $this->assertSame([], $formulaMismatch);
    }

    public function test_ledger_is_append_only(): void
    {
        $branch = $this->branch();
        $this->item($branch, 'Tepung', 40);

        $this->expectException(\LogicException::class);
        StockMovement::withoutGlobalScopes()->first()->update(['quantity_change' => 1]);
    }
}
