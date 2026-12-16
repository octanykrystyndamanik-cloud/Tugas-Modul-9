<?php
namespace App\Http\Controllers;

use App\Models\Visit;
use App\Models\VitalSign;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class TtvController extends Controller
{
    public function index(Request $request)
    {
        $today = Carbon::today();
        $visits = Visit::with(['patient', 'department', 'doctor', 'vitalSign'])
            ->whereDate('visit_date', $today)
            ->whereIn('status', ['Menunggu TTV', 'Siap diperiksa', 'Diperiksa'])
            ->orderByRaw("CASE status WHEN 'Menunggu TTV' THEN 0 WHEN 'Siap diperiksa' THEN 1 ELSE 2 END")
            ->orderBy('queue_number')
            ->get();

        $waitingCount = $visits->where('status', 'Menunggu TTV')->count();
        $doneCount = $visits->filter(fn ($v) => $v->vitalSign !== null || $v->status === 'Siap diperiksa')->count();
        $selectedVisitId = $request->integer('visit_id')
            ?: $request->session()->pull('selected_ttv_visit_id');

        return view('nurse.ttv', [
            'title' => 'Input Tanda Vital - Klinik Sehat',
            'visits' => $visits,
            'waitingCount' => $waitingCount,
            'doneCount' => $doneCount,
            'selectedVisitId' => $selectedVisitId,
        ]);
    }

    public function selectVisit(Request $request)
    {
        $data = $request->validate([
            'visit_id' => 'required|exists:visits,id',
        ]);

        $request->session()->put('selected_ttv_visit_id', (int) $data['visit_id']);

        return redirect()->route('ttv.index');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'visit_id' => 'required|exists:visits,id',
            'blood_pressure' => 'required|string|max:30',
            'pulse' => 'required|integer|min:30|max:220',
            'temperature' => 'required|numeric|min:34|max:43',
            'weight_height' => 'required|string|max:50',
        ], [
            'visit_id.required' => 'Pilih pasien terlebih dahulu.',
            'blood_pressure.required' => 'Tekanan darah wajib diisi.',
            'pulse.required' => 'Nadi wajib diisi.',
            'temperature.required' => 'Suhu tubuh wajib diisi.',
            'weight_height.required' => 'Berat / tinggi badan wajib diisi.',
        ]);

        $visit = Visit::with('patient')->findOrFail($data['visit_id']);

        VitalSign::updateOrCreate(
            ['visit_id' => $visit->id],
            [
                'nurse_id' => session('user_id'),
                'blood_pressure' => trim($data['blood_pressure']),
                'pulse' => (int) $data['pulse'],
                'temperature' => (float) $data['temperature'],
                'weight_height' => trim($data['weight_height']),
                'complaint' => $visit->complaint,
            ]
        );

        if (in_array($visit->status, ['Belum hadir', 'Menunggu TTV'])) {
            $visit->update([
                'checked_in' => true,
                'checked_in_at' => $visit->checked_in_at ?? now(),
                'status' => 'Siap diperiksa',
            ]);
        }

        return redirect()
            ->route('ttv.index')
            ->with('success', 'Tanda vital tersimpan. Status kunjungan siap diperiksa.');
    }
}
