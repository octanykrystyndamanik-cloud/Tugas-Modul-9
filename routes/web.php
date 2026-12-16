<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClinicalController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PharmacyController;
use App\Http\Controllers\QueueController;
use App\Http\Controllers\TtvController;
use App\Http\Controllers\VisitController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Http\Request;

if (config('app.env') === 'production' || isset($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
    URL::forceScheme('https');
}

Route::get('/', fn () => redirect()->route('login'));
Route::post('/clarity/consent', function (Request $request) {
    $request->session()->put('clarity_consent', true);

    return redirect()->back();
})->name('clarity.consent');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.process');

Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/lupa-password', [AuthController::class, 'showforgotpassword'])->name('password.request');
Route::post('/lupa-password', [AuthController::class, 'sendResetLink'])->name('password.email');

Route::middleware('receptionist')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/antrean', [QueueController::class, 'index'])->name('queue.index');

    // Data Pasien (termasuk fitur edit dari Kak Matt)
    Route::get('/pasien', [PatientController::class, 'index'])->name('patients.index');
    Route::get('/pasien/baru', [PatientController::class, 'create'])->name('patients.create');
    Route::post('/pasien/detail', [PatientController::class, 'detail'])->name('patients.detail');
    Route::post('/pasien/dari-kunjungan', [PatientController::class, 'lookupFromVisit'])->name('patients.lookupFromVisit');
    Route::put('/patients/update', [PatientController::class, 'updateFromDetail'])->name('patients.updateFromDetail');
    Route::post('/pasien', [PatientController::class, 'store'])->name('patients.store');
    Route::put('/patients/{patient}', [PatientController::class, 'update'])->name('patients.update');

    // Kunjungan & Transisi Status Antrean
    Route::get('/kunjungan/baru', [VisitController::class, 'create'])->name('visits.create');
    Route::post('/kunjungan/pilih-pasien', [VisitController::class, 'selectPatient'])->name('visits.selectPatient');
    Route::post('/kunjungan', [VisitController::class, 'store'])->name('visits.store');
    Route::get('/kunjungan/{visit}', [VisitController::class, 'show'])->name('visits.show');
    Route::post('/kunjungan/{visit}/check-in', [VisitController::class, 'checkIn'])->name('visits.checkin');
    Route::post('/kunjungan/{visit}/mulai-periksa', [VisitController::class, 'startExam'])->name('visits.startExam');
    Route::patch('/kunjungan/{visit}/selesai', [VisitController::class, 'complete'])->name('visits.complete');
    Route::patch('/kunjungan/{visit}/batal', [VisitController::class, 'cancel'])->name('visits.cancel');
    Route::post('/kunjungan/aksi', [VisitController::class, 'transition'])->name('visits.transition');

    // Perawat: Input Tanda Vital
    Route::get('/ttv', [TtvController::class, 'index'])->name('ttv.index');
    Route::post('/ttv/pilih-kunjungan', [TtvController::class, 'selectVisit'])->name('ttv.select');
    Route::post('/ttv', [TtvController::class, 'store'])->name('ttv.store');

    // Dokter & Perawat: Pemeriksaan, Anamnesis & Riwayat Medis
    Route::get('/pemeriksaan', [ClinicalController::class, 'exam'])->name('exam.index');
    Route::post('/pemeriksaan/pilih-kunjungan', [ClinicalController::class, 'selectVisit'])->name('exam.select');
    Route::post('/pemeriksaan', [ClinicalController::class, 'storeExam'])->name('exam.store');
    Route::get('/riwayat', [ClinicalController::class, 'history'])->name('history.index');

    // Apoteker & Dokter: E-Resep, Stok Obat & Laporan Harian
    Route::get('/resep', [PharmacyController::class, 'rxIndex'])->name('rx.index');
    Route::patch('/resep/{prescription}/status', [PharmacyController::class, 'updateRxStatus'])->name('rx.status');
    Route::get('/stok', [PharmacyController::class, 'stockIndex'])->name('stock.index');
    Route::post('/stok/tambah', [PharmacyController::class, 'restock'])->name('stock.restock');
    Route::post('/stok/obat-baru', [PharmacyController::class, 'storeMedicine'])->name('stock.store');
    Route::get('/laporan-harian', [PharmacyController::class, 'reports'])->name('reports.index');

    Route::view('/profil-pengaturan', 'settings.index')->name('settings.index');
});
