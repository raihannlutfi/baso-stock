<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\StockService;
use App\Support\BusinessDay;
use Tests\TestCase;

class AccessTest extends TestCase
{
    public function test_login_locks_after_five_failures_and_unlock_works(): void
    {
        $user = $this->user('pic', $this->branch(), extra: ['username' => 'budi']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/masuk', ['username' => 'budi', 'password' => 'salah'])->assertSessionHasErrors('username');
        }

        $this->assertTrue($user->fresh()->isLocked());
        $this->post('/masuk', ['username' => 'budi', 'password' => 'password-123'])->assertSessionHasErrors('username');
        $this->assertGuest();

        $boss = $this->user('admin', $this->branch());
        $this->actingAs($boss)->post(route('users.unlock', $user))->assertRedirect();
        auth()->logout();

        $this->post('/masuk', ['username' => 'budi', 'password' => 'password-123'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_inactive_account_cannot_login(): void
    {
        $this->user('pic', $this->branch(), extra: ['username' => 'off', 'is_active' => false]);

        $this->post('/masuk', ['username' => 'off', 'password' => 'password-123'])->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_temporary_password_forces_change(): void
    {
        $user = $this->user('pic', $this->branch(), extra: ['must_change_password' => true]);

        $this->actingAs($user)->get('/')->assertRedirect(route('password.edit'));
        $this->actingAs($user)->put(route('password.update'), [
            'current_password' => 'password-123', 'password' => 'baru-12345', 'password_confirmation' => 'baru-12345',
        ])->assertRedirect(route('dashboard'));
        $this->assertFalse($user->fresh()->must_change_password);
    }

    public function test_pic_cannot_open_restricted_urls_but_can_download_accessible_reports(): void
    {
        $pic = $this->user('pic', $this->branch());

        foreach (['/barang/baru', '/pengguna', '/log', '/cabang', '/laporan/mutasi', '/laporan/mutasi/unduh', '/stok/penyesuaian'] as $url) {
            $this->actingAs($pic)->get($url)->assertForbidden();
        }

        $this->actingAs($pic)->get('/laporan/harian')->assertOk()->assertSee('Unduh PDF');
        $this->actingAs($pic)->get('/laporan/stok')->assertOk()->assertSee('Unduh PDF');
        $this->actingAs($pic)->get('/laporan/harian/unduh')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($pic)->get('/laporan/stok/unduh')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($pic)->get('/transaksi/in/baru')->assertOk();
    }

    public function test_admin_without_permissions_manages_pic_but_not_stock_or_reports(): void
    {
        $branch = $this->branch();
        $admin = $this->user('admin', $branch);

        $this->actingAs($admin)->get('/pengguna')->assertOk();
        $this->actingAs($admin)->get('/laporan/stok')->assertForbidden();
        $this->actingAs($admin)->get('/laporan/mutasi')->assertForbidden();
        $this->actingAs($admin)->get('/stok/penyesuaian')->assertForbidden();
        $this->actingAs($admin)->get('/transaksi/in/baru')->assertForbidden();
        $this->actingAs($admin)->get('/laporan/harian')->assertOk()->assertSee('Unduh PDF');
        $this->actingAs($admin)->get('/laporan/harian/unduh')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($admin)->get('/cabang')->assertForbidden();
    }

    public function test_admin_can_download_reports_matching_view_access(): void
    {
        $branch = $this->branch();
        $withoutView = $this->user('admin', $branch);
        $withView = $this->user('admin', $branch, ['view_reports']);

        $this->actingAs($withoutView)->get('/laporan/stok/unduh')->assertForbidden();
        $this->actingAs($withoutView)->get('/laporan/mutasi/unduh')->assertForbidden();

        foreach (['/laporan/harian/unduh', '/laporan/stok/unduh', '/laporan/mutasi/unduh'] as $url) {
            $this->actingAs($withView)->get($url)->assertOk()->assertHeader('content-type', 'application/pdf');
        }
    }

    public function test_owner_cannot_record_transactions_and_admin_cannot_manage_admins(): void
    {
        $owner = $this->user('owner');
        $admin = $this->user('admin', $this->branch());
        $other = $this->user('admin', $this->branch());

        $this->actingAs($owner)->get('/transaksi/in/baru')->assertForbidden();
        $this->actingAs($admin)->get(route('users.edit', $other))->assertForbidden();
        $this->actingAs($admin)->get(route('users.edit', $owner))->assertForbidden();
    }

    public function test_branch_scope_hides_other_branch_data(): void
    {
        $a = $this->branch('AAA');
        $b = $this->branch('BBB');
        $picA = $this->user('pic', $a);
        $itemB = $this->item($b, 'Rahasia B', 5);

        $tx = app(StockService::class)->post($this->user('pic', $b), $b->id, [
            'type' => 'in', 'transacted_at' => BusinessDay::now(), 'counterparty_name' => 'x', 'receiver_name' => 'y',
            'items' => [['item_id' => $itemB->id, 'quantity' => 1]],
        ]);

        $this->actingAs($picA)->get(route('transactions.show', $tx))->assertNotFound();
        $this->actingAs($picA)->get('/transaksi')->assertDontSee($tx->transaction_no);
        $this->actingAs($picA)->post(route('transactions.void', $tx), ['reason' => 'coba coba'])->assertNotFound();
    }

    public function test_force_logout_deletes_sessions(): void
    {
        $branch = $this->branch();
        $pic = $this->user('pic', $branch);
        \DB::table('sessions')->insert(['id' => 's1', 'user_id' => $pic->id, 'payload' => '', 'last_activity' => time()]);

        $this->actingAs($this->user('admin', $branch))->post(route('users.force-logout', $pic))->assertRedirect();

        $this->assertDatabaseMissing('sessions', ['user_id' => $pic->id]);
    }

    public function test_pic_records_transaction_through_http_with_own_identity(): void
    {
        $branch = $this->branch();
        $pic = $this->user('pic', $branch);
        $item = $this->item($branch, 'Tepung', 40);

        $this->actingAs($pic)->post('/transaksi', [
            'type' => 'out', 'transacted_at' => BusinessDay::now()->format('Y-m-d\TH:i'),
            'counterparty_name' => 'Andi', 'receiver_name' => 'Dapur', 'notes' => 'produksi',
            'items' => [['item_id' => $item->id, 'quantity' => 5]],
        ])->assertRedirect();

        $this->assertDatabaseHas('stock_transactions', ['recorded_by' => $pic->id, 'type' => 'out', 'branch_id' => $branch->id]);
        $this->actingAs($pic)->get('/laporan/harian')->assertOk()->assertSee('Tepung');
        $this->actingAs($pic)->get('/')->assertOk();
    }

    public function test_owner_can_download_all_pdf_reports_in_all_branches_and_single_branch_mode(): void
    {
        $branch = $this->branch();
        $owner = $this->user('owner');
        $item = $this->item($branch, 'Daging', 50);

        app(StockService::class)->post($this->user('pic', $branch), $branch->id, [
            'type' => 'in', 'transacted_at' => BusinessDay::now(), 'counterparty_name' => 'Supplier', 'receiver_name' => 'Gudang',
            'items' => [['item_id' => $item->id, 'quantity' => 10]],
        ]);

        // Mode Semua Cabang (default Owner)
        $this->actingAs($owner)->get('/laporan/harian')->assertOk()->assertSee('Unduh PDF')->assertSee('Daging');
        foreach (['/laporan/harian/unduh', '/laporan/stok/unduh', '/laporan/mutasi/unduh'] as $url) {
            $this->actingAs($owner)->get($url)->assertOk()->assertHeader('content-type', 'application/pdf');
        }

        // Mode satu cabang
        $this->actingAs($owner)->post('/cabang-aktif', ['branch' => (string) $branch->id])->assertRedirect();
        foreach (['/laporan/harian/unduh', '/laporan/stok/unduh', '/laporan/mutasi/unduh'] as $url) {
            $this->actingAs($owner)->get($url)->assertOk()->assertHeader('content-type', 'application/pdf');
        }
    }

    public function test_out_transaction_allows_empty_notes(): void
    {
        $branch = $this->branch();
        $pic = $this->user('pic', $branch);
        $item = $this->item($branch, 'Tepung', 20);

        $this->actingAs($pic)->post('/transaksi', [
            'type' => 'out', 'transacted_at' => BusinessDay::now()->format('Y-m-d\TH:i'),
            'counterparty_name' => 'Andi', 'receiver_name' => 'Dapur', 'notes' => '',
            'items' => [['item_id' => $item->id, 'quantity' => 2]],
        ])->assertRedirect();

        $this->assertDatabaseHas('stock_transactions', ['recorded_by' => $pic->id, 'type' => 'out', 'notes' => null]);
    }

    public function test_distributor_is_owner_only_and_clickable_from_items(): void
    {
        $branch = $this->branch();
        $owner = $this->user('owner');
        $admin = $this->user('admin', $branch, ['manage_items']);
        $pic = $this->user('pic', $branch);
        $item = $this->item($branch, 'Daging Sapi', 30);

        $this->actingAs($owner)->post('/distributor', [
            'name' => 'PT Sumber Daging', 'location' => 'Solo', 'contact' => '08123456789',
        ])->assertRedirect(route('distributors.index'));

        $distributor = \App\Models\Distributor::where('name', 'PT Sumber Daging')->firstOrFail();
        $item->update(['distributor_id' => $distributor->id]);

        // Owner wajib memilih distributor saat menambah barang baru.
        $this->actingAs($owner)->post('/barang', [
            'name' => 'Gula Pasir', 'category_id' => $item->category_id, 'unit_id' => $item->unit_id,
        ])->assertSessionHasErrors('distributor_id');

        $this->actingAs($owner)->post('/barang', [
            'name' => 'Gula Pasir', 'category_id' => $item->category_id, 'unit_id' => $item->unit_id, 'distributor_id' => $distributor->id,
        ])->assertRedirect();

        // Owner dapat melihat kolom distributor di barang dan membuka detail distributor.
        $this->actingAs($owner)->get('/barang')->assertOk()->assertSee('Distributor')->assertSee('PT Sumber Daging');
        $this->actingAs($owner)->get(route('distributors.show', $distributor))
            ->assertOk()->assertSee('PT Sumber Daging')->assertSee('Solo')->assertSee('08123456789')->assertSee('Daging Sapi');

        // Admin dan PIC tidak dapat mengakses /distributor dan tidak melihat kolom distributor di /barang.
        foreach ([$admin, $pic] as $nonOwner) {
            $this->actingAs($nonOwner)->get('/distributor')->assertForbidden();
            $this->actingAs($nonOwner)->get(route('distributors.show', $distributor))->assertForbidden();
            $this->actingAs($nonOwner)->get('/barang')->assertOk()->assertDontSee('PT Sumber Daging');
        }
    }

    public function test_pic_pdf_only_includes_items_with_transactions_on_that_day(): void
    {
        $branch = $this->branch();
        $pic = $this->user('pic', $branch);
        $involved = $this->item($branch, 'Tepung Terlibat', 40);
        $idle = $this->item($branch, 'Garam Tidak Bergerak', 30);

        app(StockService::class)->post($pic, $branch->id, [
            'type' => 'out', 'transacted_at' => BusinessDay::now(), 'counterparty_name' => 'A', 'receiver_name' => 'B',
            'items' => [['item_id' => $involved->id, 'quantity' => 5]],
        ]);

        // Pastikan HTML view PDF untuk PIC hanya memuat barang yang terlibat transaksi hari itu.
        $captured = [];
        \Barryvdh\DomPDF\Facade\Pdf::shouldReceive('loadView')
            ->twice()
            ->andReturnUsing(function (string $view, array $data) use (&$captured) {
                $captured[$view] = view($view, $data)->render();
                $mock = \Mockery::mock(\Barryvdh\DomPDF\PDF::class);
                $mock->shouldReceive('setPaper')->andReturnSelf();
                $mock->shouldReceive('download')->andReturn(response('%PDF-1.4', 200, ['Content-Type' => 'application/pdf']));

                return $mock;
            });

        $this->actingAs($pic)->get('/laporan/harian/unduh')->assertOk();
        $this->actingAs($pic)->get('/laporan/stok/unduh')->assertOk();

        $this->assertStringContainsString('Tepung Terlibat', $captured['reports.pdf.daily']);
        $this->assertStringNotContainsString('Garam Tidak Bergerak', $captured['reports.pdf.daily']);
        $this->assertStringContainsString('Tepung Terlibat', $captured['reports.pdf.stock']);
        $this->assertStringNotContainsString('Garam Tidak Bergerak', $captured['reports.pdf.stock']);
    }
}
