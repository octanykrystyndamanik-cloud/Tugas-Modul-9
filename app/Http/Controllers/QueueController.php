<?php
namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class QueueController extends Controller
{
    public function index(Request $request)
    {
        $today = Carbon::today();
        $q = $request->get('q');
        $status = $request->get('status');
        $department = $request->get('department');

        $visits = Visit::with(['patient', 'department', 'doctor', 'vitalSign', 'medicalRecord'])
            ->whereDate('visit_date', $today)
            ->when($q, function ($query) use ($q) {
                $query->whereHas('patient', fn ($p) => $p
                    ->where('name', 'like', "%{$q}%")
                    ->orWhere('medical_record_number', 'like', "%{$q}%"));
            })
            ->when($status && $status !== 'Semua', fn ($query) => $query->where('status', $status))
            ->when($department && $department !== 'Semua', fn ($query) => $query->where('department_id', $department))
            ->orderBy('queue_number')
            ->get();

        $departments = Department::orderBy('name')->get();
        $all = Visit::whereDate('visit_date', $today)->get();

        $counts = [
            'Semua' => $all->count(),
            'Dipanggil' => $all->where('status', 'Dipanggil')->count(),
            'Diperiksa' => $all->where('status', 'Diperiksa')->count(),
            'Siap diperiksa' => $all->where('status', 'Siap diperiksa')->count(),
            'Menunggu TTV' => $all->where('status', 'Menunggu TTV')->count(),
            'Belum hadir' => $all->where('status', 'Belum hadir')->count(),
            'Selesai' => $all->where('status', 'Selesai')->count(),
            'Batal' => $all->where('status', 'Batal')->count(),
        ];

        return view('queue.index', compact('visits', 'departments', 'q', 'status', 'department', 'counts'));
    }
}