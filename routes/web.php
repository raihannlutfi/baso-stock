<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\BranchSwitchController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DistributorController;
use App\Http\Controllers\ItemBranchController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StockCorrectionController;
use App\Http\Controllers\StockTransactionController;
use App\Http\Controllers\TransactionRequestController;
use App\Http\Controllers\UserActionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [SessionController::class, 'create'])->name('login');
    Route::post('/masuk', [SessionController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [SessionController::class, 'destroy'])->name('logout');
    Route::get('/ganti-password', [SessionController::class, 'editPassword'])->name('password.edit');
    Route::put('/ganti-password', [SessionController::class, 'updatePassword'])->name('password.update');

    Route::get('/', DashboardController::class)->name('dashboard');
    Route::post('/cabang-aktif', BranchSwitchController::class)->name('branch.switch');

    Route::get('/barang', [ItemController::class, 'index'])->name('items.index');
    Route::middleware('can:manage-items')->group(function () {
        Route::get('/barang/baru', [ItemController::class, 'create'])->name('items.create');
        Route::post('/barang', [ItemController::class, 'store'])->name('items.store');
        Route::get('/barang/{item}/ubah', [ItemController::class, 'edit'])->name('items.edit');
        Route::put('/barang/{item}', [ItemController::class, 'update'])->name('items.update');
        Route::patch('/barang/{item}/status', [ItemController::class, 'toggle'])->name('items.toggle');
        Route::get('/barang/{item}/cabang', [ItemBranchController::class, 'edit'])->name('items.branch.edit');
        Route::post('/barang/{item}/cabang', [ItemBranchController::class, 'store'])->name('items.branch.store');
        Route::put('/barang/{item}/cabang', [ItemBranchController::class, 'update'])->name('items.branch.update');
    });

    Route::get('/transaksi', [StockTransactionController::class, 'index'])->name('transactions.index');
    Route::middleware('can:record-transactions')->group(function () {
        Route::get('/transaksi/{type}/baru', [StockTransactionController::class, 'create'])
            ->whereIn('type', ['in', 'out'])->name('transactions.create');
        Route::post('/transaksi', [StockTransactionController::class, 'store'])->name('transactions.store');
    });
    Route::get('/transaksi/{transaction}', [StockTransactionController::class, 'show'])->name('transactions.show');
    Route::post('/transaksi/{transaction}/batal', [StockTransactionController::class, 'void'])
        ->middleware('can:manage-stock')->name('transactions.void');

    Route::middleware('can:request-transaction-change')->group(function () {
        Route::get('/transaksi/{transaction}/ajukan-edit', [TransactionRequestController::class, 'createEdit'])->name('requests.edit.create');
        Route::post('/transaksi/{transaction}/ajukan-edit', [TransactionRequestController::class, 'storeEdit'])->name('requests.edit.store');
        Route::post('/transaksi/{transaction}/ajukan-hapus', [TransactionRequestController::class, 'storeDelete'])->name('requests.delete.store');
    });

    Route::middleware('can:view-transaction-requests')->prefix('permintaan-izin')->group(function () {
        Route::get('/', [TransactionRequestController::class, 'index'])->name('requests.index');
        Route::get('/{transactionRequest}', [TransactionRequestController::class, 'show'])->name('requests.show');
        Route::post('/{transactionRequest}/setujui', [TransactionRequestController::class, 'approve'])
            ->middleware('can:review-transaction-requests')->name('requests.approve');
        Route::post('/{transactionRequest}/tolak', [TransactionRequestController::class, 'reject'])
            ->middleware('can:review-transaction-requests')->name('requests.reject');
    });

    Route::middleware('can:manage-stock')->prefix('stok')->group(function () {
        Route::get('/penyesuaian', [StockCorrectionController::class, 'adjustment'])->name('stock.adjustment.create');
        Route::post('/penyesuaian', [StockCorrectionController::class, 'storeAdjustment'])->name('stock.adjustment.store');
        Route::get('/stok-awal', [StockCorrectionController::class, 'opening'])->name('stock.opening.create');
        Route::post('/stok-awal', [StockCorrectionController::class, 'storeOpening'])->name('stock.opening.store');
    });

    Route::prefix('laporan')->group(function () {
        Route::get('/harian', [ReportController::class, 'daily'])->name('reports.daily');
        Route::get('/harian/unduh', [ReportController::class, 'dailyDownload'])->middleware('can:export-reports')->name('reports.daily.download');

        Route::middleware('can:view-stock-report')->group(function () {
            Route::get('/stok', [ReportController::class, 'stock'])->name('reports.stock');
            Route::get('/stok/unduh', [ReportController::class, 'stockDownload'])->middleware('can:export-reports')->name('reports.stock.download');
        });

        Route::middleware('can:view-mutation-report')->group(function () {
            Route::get('/mutasi', [ReportController::class, 'mutation'])->name('reports.mutation');
            Route::get('/mutasi/unduh', [ReportController::class, 'mutationDownload'])->middleware('can:export-reports')->name('reports.mutation.download');
        });
    });

    Route::middleware('can:manage-users')->group(function () {
        Route::get('/pengguna', [UserController::class, 'index'])->name('users.index');
        Route::get('/pengguna/baru', [UserController::class, 'create'])->name('users.create');
        Route::post('/pengguna', [UserController::class, 'store'])->name('users.store');
        Route::get('/pengguna/{user}/ubah', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/pengguna/{user}', [UserController::class, 'update'])->name('users.update');

        Route::patch('/pengguna/{user}/status', [UserActionController::class, 'toggle'])->name('users.toggle');
        Route::post('/pengguna/{user}/reset-password', [UserActionController::class, 'resetPassword'])->name('users.reset');
        Route::post('/pengguna/{user}/buka-kunci', [UserActionController::class, 'unlock'])->name('users.unlock');
        Route::post('/pengguna/{user}/paksa-keluar', [UserActionController::class, 'forceLogout'])->name('users.force-logout');
        Route::put('/pengguna/{user}/izin', [UserActionController::class, 'permissions'])->name('users.permissions');
    });

    Route::get('/log', [ActivityLogController::class, 'index'])->middleware('can:view-logs')->name('logs.index');

    Route::middleware('can:manage-branches')->group(function () {
        Route::get('/cabang', [BranchController::class, 'index'])->name('branches.index');
        Route::get('/cabang/baru', [BranchController::class, 'create'])->name('branches.create');
        Route::post('/cabang', [BranchController::class, 'store'])->name('branches.store');
        Route::get('/cabang/{branch}/ubah', [BranchController::class, 'edit'])->name('branches.edit');
        Route::put('/cabang/{branch}', [BranchController::class, 'update'])->name('branches.update');
    });

    Route::middleware('can:manage-distributors')->group(function () {
        Route::get('/distributor', [DistributorController::class, 'index'])->name('distributors.index');
        Route::get('/distributor/baru', [DistributorController::class, 'create'])->name('distributors.create');
        Route::post('/distributor', [DistributorController::class, 'store'])->name('distributors.store');
        Route::get('/distributor/{distributor}', [DistributorController::class, 'show'])->name('distributors.show');
        Route::get('/distributor/{distributor}/ubah', [DistributorController::class, 'edit'])->name('distributors.edit');
        Route::put('/distributor/{distributor}', [DistributorController::class, 'update'])->name('distributors.update');
    });
});
