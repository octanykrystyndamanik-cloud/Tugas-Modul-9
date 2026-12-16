<?php
namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PharmacyController extends Controller
{
    public function rxIndex(Request $request)
    {
        $prescriptions = Prescription::with(['patient', 'doctor', 'items.medicine'])
            ->latest('id')
            ->get();

        return view('pharmacy.rx', [
            'title' => 'E-Resep - Klinik Sehat',
            'prescriptions' => $prescriptions,
        ]);
    }

    public function updateRxStatus(Request $request, Prescription $prescription)
    {
        $data = $request->validate([
            'status' => 'required|in:Menunggu,Disiapkan,Siap,Diserahkan,Dikembalikan',
        ]);

        $newStatus = $data['status'];
        $prescription->load('items.medicine', 'patient');

        try {
            DB::transaction(function () use ($prescription, $newStatus) {
                if ($newStatus === 'Diserahkan' && $prescription->status !== 'Diserahkan') {
                    foreach ($prescription->items as $item) {
                        if ($item->medicine_id) {
                            $med = Medicine::lockForUpdate()->find($item->medicine_id);
                            if ($med) {
                                if ($med->stock < $item->quantity) {
                                    throw new \RuntimeException("Stok {$med->name} tidak mencukupi (tersisa {$med->stock}, dibutuhkan {$item->quantity}).");
                                }
                                $med->decrement('stock', $item->quantity);
                            }
                        }
                    }
                    $prescription->dispensed_at = now();
                }

                $prescription->status = $newStatus;
                $prescription->save();
            });
        } catch (\RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Stok obat tidak mencukupi untuk menyerahkan resep.'], 422);
            }
            return back()->with('error', 'Stok obat tidak mencukupi untuk menyerahkan resep.');
        }

        $msg = 'Status resep berhasil diperbarui.';
        if ($newStatus === 'Diserahkan') {
            $msg .= ' Stok obat juga diperbarui.';
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'status' => $prescription->status,
            ]);
        }

        return back()->with('success', $msg);
    }

    public function stockIndex()
    {
        $medicines = Medicine::orderBy('name')->get();

        return view('pharmacy.stock', [
            'title' => 'Stok Obat - Klinik Sehat',
            'medicines' => $medicines,
        ]);
    }

    public function restock(Request $request)
    {
        $data = $request->validate([
            'medicine_id' => 'required|exists:medicines,id',
            'qty' => 'required|integer|min:1|max:10000',
        ], [
            'medicine_id.required' => 'Pilih obat terlebih dahulu.',
            'qty.required' => 'Jumlah tambah stok wajib diisi.',
            'qty.min' => 'Jumlah tambah minimal 1.',
        ]);

        $med = Medicine::findOrFail($data['medicine_id']);
        $med->increment('stock', (int) $data['qty']);
        $med->refresh();

        return back()->with('success', 'Stok obat berhasil diperbarui.');
    }

    public function storeMedicine(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150|unique:medicines,name',
            'unit' => 'required|string|max:30',
            'stock' => 'required|integer|min:0|max:100000',
            'min_stock' => 'required|integer|min:1|max:10000',
        ], [
            'name.unique' => 'Nama obat sudah ada di daftar stok.',
        ]);

        Medicine::create($data);

        return back()->with('success', 'Obat baru berhasil ditambahkan.');
    }

    public function reports()
    {
        $today = Carbon::today();

        // Data laporan Resepsionis
        $totalVisits = Visit::whereDate('visit_date', $today)->count();
        $doneVisits = Visit::whereDate('visit_date', $today)->where('status', 'Selesai')->count();
        $absentVisits = Visit::whereDate('visit_date', $today)->where('status', 'Belum hadir')->count();
        $totalPatients = Patient::count();

        // Data laporan Apoteker
        $rxTotal = Prescription::count();
        $rxDispensed = Prescription::where('status', 'Diserahkan')->count();
        $rxReturned = Prescription::where('status', 'Dikembalikan')->count();
        $lowStocks = Medicine::whereColumn('stock', '<=', 'min_stock')->orderBy('stock')->get();

        $medicineUsage = PrescriptionItem::select('medicine_name', DB::raw('SUM(quantity) as total_qty'))
            ->whereHas('prescription', fn ($q) => $q->where('status', 'Diserahkan'))
            ->groupBy('medicine_name')
            ->orderByDesc('total_qty')
            ->get();

        return view('reports.index', [
            'title' => 'Laporan Harian - Klinik Sehat',
            'totalVisits' => $totalVisits,
            'doneVisits' => $doneVisits,
            'absentVisits' => $absentVisits,
            'totalPatients' => $totalPatients,
            'rxTotal' => $rxTotal,
            'rxDispensed' => $rxDispensed,
            'rxReturned' => $rxReturned,
            'lowStocks' => $lowStocks,
            'medicineUsage' => $medicineUsage,
        ]);
    }
}
