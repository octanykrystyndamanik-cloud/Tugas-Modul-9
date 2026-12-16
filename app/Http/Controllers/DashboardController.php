<?php
namespace App\Http\Controllers;

use App\Models\ClinicNotification;
use App\Models\Medicine;
use App\Models\Prescription;
use App\Models\Visit;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();
        $todayVisits = Visit::with(['patient', 'department', 'doctor', 'vitalSign'])
            ->whereDate('visit_date', $today)
            ->orderBy('queue_number')
            ->get();

        // Statistik Resepsionis
        $stats = [
            'patients' => $todayVisits->count(),
            'waiting' => $todayVisits->whereIn('status', ['Menunggu TTV', 'Siap diperiksa'])->count(),
            'online' => $todayVisits->where('status', 'Belum hadir')->count(),
            'not_checked_in' => $todayVisits->where('status', 'Belum hadir')->count(),
            'done' => $todayVisits->where('status', 'Selesai')->count(),
        ];

        $registrations = collect([
            ['name' => 'Eka Wulandari', 'department' => 'Umum', 'time' => '10:30'],
            ['name' => 'Doni Saputra', 'department' => 'Gigi', 'time' => '11:00'],
        ]);

        $notifications = ClinicNotification::latest()->take(3)->get();

        // Data Perawat
        $nurseWaitingVisits = $todayVisits->where('status', 'Menunggu TTV')->values();
        $nurseReadyVisits = $todayVisits->where('status', 'Siap diperiksa')->values();
        $nurseStats = [
            'waiting' => $nurseWaitingVisits->count(),
            'ttv_done' => $todayVisits->filter(fn ($v) => $v->vitalSign !== null)->count(),
            'ready' => $nurseReadyVisits->count(),
            'total_today' => $todayVisits->count(),
            'not_checked_in' => $todayVisits->where('status', 'Belum hadir')->count(),
        ];

        // Data Dokter
        $doctorVisits = $todayVisits
            ->whereIn('status', ['Diperiksa', 'Siap diperiksa', 'Menunggu TTV', 'Selesai'])
            ->values();
        $nextPatient = $todayVisits->firstWhere('status', 'Siap diperiksa')
            ?? $todayVisits->firstWhere('status', 'Diperiksa');
        $allergyVisits = $todayVisits
            ->filter(fn ($v) => filled($v->patient?->drug_allergy))
            ->values();
        $allPrescriptions = Prescription::with(['patient', 'doctor', 'items.medicine'])
            ->latest('id')
            ->get();
        $doctorStats = [
            'total' => $todayVisits->count(),
            'waiting' => $todayVisits->whereIn('status', ['Menunggu TTV', 'Siap diperiksa'])->count(),
            'ready' => $todayVisits->where('status', 'Siap diperiksa')->count(),
            'done' => $todayVisits->where('status', 'Selesai')->count(),
            'rx_sent' => $allPrescriptions->count(),
            'rx_dispensed' => $allPrescriptions->where('status', 'Diserahkan')->count(),
        ];

        // Data Apoteker
        $lowStocks = Medicine::whereColumn('stock', '<=', 'min_stock')
            ->orderBy('stock')
            ->get();
        $pharmacyStats = [
            'waiting' => $allPrescriptions->where('status', 'Menunggu')->count(),
            'allergy_warn' => $allPrescriptions
                ->where('status', 'Menunggu')
                ->filter(fn ($rx) => filled($rx->patient?->drug_allergy))
                ->count(),
            'preparing' => $allPrescriptions->where('status', 'Disiapkan')->count(),
            'ready' => $allPrescriptions->where('status', 'Siap')->count(),
            'low_stock' => $lowStocks->count(),
        ];

        return view('dashboard.index', compact(
            'todayVisits',
            'stats',
            'registrations',
            'notifications',
            'nurseWaitingVisits',
            'nurseReadyVisits',
            'nurseStats',
            'doctorVisits',
            'nextPatient',
            'allergyVisits',
            'allPrescriptions',
            'doctorStats',
            'lowStocks',
            'pharmacyStats'
        ));
    }
}