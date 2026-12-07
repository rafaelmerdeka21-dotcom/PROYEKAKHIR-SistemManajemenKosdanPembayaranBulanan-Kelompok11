<?php

use App\Http\Controllers\CleaningReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PerluDitagihController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegisteredResidentController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ResidentPortalController;
use App\Http\Controllers\ResidentReportController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StaffReportController;
use App\Http\Controllers\TenancyController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes (Modul 2, 3, 5, 6)
|--------------------------------------------------------------------------
*/

Route::view('/', 'landing')->name('home');

Route::get('/undangan-petugas/{token}', [StaffController::class, 'acceptForm'])->name('staff.invite.accept');
Route::post('/undangan-petugas/{token}', [StaffController::class, 'accept'])->name('staff.invite.store');

Route::middleware(['auth', 'account.active', 'role:resident'])->group(function (): void {
    Route::get('/penghuni/dashboard', [ResidentPortalController::class, 'showDashboard'])->name('resident.account');
    Route::get('/penghuni/{section}', [ResidentPortalController::class, 'showSection'])
        ->where('section', 'tagihan|pembayaran|laporan|profil')
        ->name('resident.section');
    Route::redirect('/akun-penghuni', '/penghuni/dashboard')->name('resident.account.legacy');
    Route::redirect('/penghuni/dashboard/bukti', '/penghuni/pembayaran');
    Route::post('/penghuni/dashboard/bukti', [ResidentPortalController::class, 'uploadAccountProof'])
        ->middleware('throttle:10,1')
        ->name('resident.account.proofs.store');
    Route::post('/penghuni/dashboard/laporan', [ResidentPortalController::class, 'storeReport'])
        ->middleware('throttle:10,1')
        ->name('resident.reports.store');
    Route::put('/penghuni/profil', [ResidentPortalController::class, 'updateProfile'])
        ->name('resident.profile.update');
});

Route::middleware(['auth', 'account.active', 'role:owner,staff'])->group(function () {
    // 1. Status Bayar / Dashboard (FR-8)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/akun', fn () => view('profile.account'))->name('account');

    Route::get('/kebersihan/{cleaningReport}/foto', [CleaningReportController::class, 'showPhoto'])
        ->name('cleaning.photo.show');

    // Fitur khusus Petugas: Kebersihan mingguan & Lapor petugas
    Route::middleware('role:staff')->group(function (): void {
        Route::get('/petugas/kebersihan', [CleaningReportController::class, 'staffIndex'])->name('staff.cleaning.index');
        Route::post('/petugas/kebersihan', [CleaningReportController::class, 'staffStore'])
            ->middleware('throttle:10,1')
            ->name('staff.cleaning.store');
        Route::get('/petugas/laporan', [StaffReportController::class, 'staffIndex'])->name('staff.reports.index');
        Route::post('/petugas/laporan', [StaffReportController::class, 'staffStore'])
            ->middleware('throttle:10,1')
            ->name('staff.reports.store');
    });

    // Profil pemilik (Breeze + KosKu)
    Route::middleware(['role:owner', 'can:kelola-kos'])->group(function (): void {
        Route::get('/laporan-penghuni', [ResidentReportController::class, 'index'])->name('resident-reports.index');
        Route::post('/laporan-penghuni/{report}/respon', [ResidentReportController::class, 'reply'])->name('resident-reports.reply');
        Route::get('/laporan-kebersihan', [CleaningReportController::class, 'ownerIndex'])->name('owner.cleaning.index');
        Route::get('/laporan-petugas', [StaffReportController::class, 'ownerIndex'])->name('owner.staff-reports.index');
        Route::post('/laporan-petugas/{report}/respon', [StaffReportController::class, 'reply'])->name('owner.staff-reports.reply');
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::get('/profil', [ProfileController::class, 'edit'])->name('profile');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    });

    // Tagihan and payment data are readable by assigned staff; only owners can manage invoices.
    Route::get('/tagihan/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::post('/pembayaran', [PaymentController::class, 'store'])->name('payments.store');
    Route::post('/pembayaran/{payment}/konfirmasi', [PaymentController::class, 'confirm'])->name('payments.confirm');
    Route::get('/pembayaran/{payment}/bukti/{proof}', [ResidentPortalController::class, 'showProof'])->name('payments.proofs.show');

    Route::middleware(['role:owner', 'can:kelola-kos'])->group(function (): void {
        Route::get('/pengaturan/petugas', [StaffController::class, 'index'])->name('staff.index');
        Route::post('/pengaturan/petugas/undang', [StaffController::class, 'invite'])->name('staff.invite');
        Route::put('/pengaturan/petugas/{staff}/penugasan', [StaffController::class, 'updateAssignments'])->name('staff.assignments.update');
        Route::put('/pengaturan/petugas/{staff}/password', [StaffController::class, 'resetPassword'])->name('staff.password.update');
        Route::post('/pengaturan/petugas/{staff}/nonaktifkan', [StaffController::class, 'deactivate'])->name('staff.deactivate');
        Route::post('/pengaturan/petugas/{staff}/aktifkan', [StaffController::class, 'activate'])->name('staff.activate');
        Route::delete('/pengaturan/petugas/undangan/{invitation}', [StaffController::class, 'revokeInvitation'])->name('staff.invitation.revoke');

        // 2. Perlu Ditagih (FR-7)
        Route::get('/perlu-ditagih', [PerluDitagihController::class, 'index'])->name('perlu_ditagih.index');
        Route::get('/perlu-ditagih/{invoice}/tagih', [PerluDitagihController::class, 'sendReminder'])->name('perlu_ditagih.send');
        Route::post('/perlu-ditagih/{invoice}/tandai', [PerluDitagihController::class, 'markHandled'])->name('perlu_ditagih.mark');

        // 3. Detail Tagihan & Pembayaran (FR-4, FR-5, FR-6)
        Route::delete('/tagihan/{invoice}/items/{item}', [InvoiceController::class, 'removeItem'])->name('invoices.items.destroy');
        Route::post('/tagihan/{invoice}/items/{item}/waive', [InvoiceController::class, 'waivePenalty'])->name('invoices.items.waive');
        Route::post('/tagihan/{invoice}/void', [InvoiceController::class, 'voidInvoice'])->name('invoices.void');
        Route::get('/tagihan/{invoice}/wa/{type}', [InvoiceController::class, 'sendWhatsApp'])->name('invoices.whatsapp');
        Route::get('/tagihan/{invoice}/pembayaran/{payment}/wa-konfirmasi', [InvoiceController::class, 'sendPaymentConfirmation'])
            ->name('invoices.payments.whatsapp');

        // Payments (FR-6)
        Route::post('/pembayaran/{payment}/cancel', [PaymentController::class, 'cancel'])->name('payments.cancel');

        // 4. Kamar & Hunian (FR-2, FR-3, FR-9)
        Route::get('/penghuni-terdaftar', [RegisteredResidentController::class, 'index'])->name('owner.residents.index');
        Route::get('/kamar', [RoomController::class, 'index'])->name('rooms.index');
        Route::post('/kamar', [RoomController::class, 'store'])->name('rooms.store');
        Route::put('/kamar/{room}', [RoomController::class, 'update'])->name('rooms.update');
        Route::delete('/kamar/{room}', [RoomController::class, 'destroy'])->name('rooms.destroy');

        // Hunian (Tenancy)
        Route::get('/kamar/{room}/masuk', [TenancyController::class, 'createCheckIn'])->name('tenancies.create');
        Route::post('/kamar/{room}/masuk', [TenancyController::class, 'storeCheckIn'])->name('tenancies.store');
        Route::get('/hunian/{tenancy}', [TenancyController::class, 'show'])->name('tenancies.show');
        Route::post('/hunian/{tenancy}/akun-penghuni', [TenancyController::class, 'linkResidentAccount'])
            ->name('tenancies.resident-account.link');
        Route::post('/hunian/{tenancy}/keluar', [TenancyController::class, 'checkOut'])->name('tenancies.checkout');
        Route::post('/hunian/{tenancy}/pindah', [TenancyController::class, 'moveRoom'])->name('tenancies.move');
        Route::post('/hunian/{tenancy}/deposit', [TenancyController::class, 'settleDeposit'])->name('tenancies.deposit.settle');

        // 5. Laporan Pemasukan (FR-10)
        Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/laporan/ekspor-csv', [ReportController::class, 'exportCsv'])->name('reports.export_csv');
        Route::get('/laporan/cetak-pdf', [ReportController::class, 'printPdf'])->name('reports.print');

        // 6. Pengaturan (FR-1, FR-2, FR-4, FR-5, FR-7)
        Route::get('/pengaturan', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/pengaturan/properti/{property}', [SettingController::class, 'updateProperty'])->name('settings.property.update');
        Route::get('/pengaturan/template-pesan', [SettingController::class, 'templates'])->name('settings.templates');
        Route::post('/pengaturan/template-pesan', [SettingController::class, 'updateTemplates'])->name('settings.templates.update');
    });
});

// Modul 5: Breeze Authentication Routes
require __DIR__.'/auth.php';
