<?php
namespace App\Http\Controllers;

use App\Models\MedicalRecord;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Visit;
use App\Models\VitalSign;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ClinicalController extends Controller
{
    public function exam(Request $request)
    {
        $role = session('user_role', 'dokter');
        $today = Carbon::today();
        $statuses = $role === 'perawat'
            ? ['Menunggu TTV', 'Siap diperiksa']
            : ['Diperiksa', 'Siap diperiksa', 'Menunggu TTV'];

        $visits = Visit::with(['patient', 'department', 'doctor', 'vitalSign', 'medicalRecord'])
            ->whereDate('visit_date', $today)
            ->whereIn('status', $statuses)
            ->orderByRaw("CASE status WHEN 'Diperiksa' THEN 0 WHEN 'Siap diperiksa' THEN 1 WHEN 'Menunggu TTV' THEN 2 ELSE 3 END")
            ->orderBy('queue_number')
            ->get();

        $selectedVisitId = $request->integer('visit_id')
            ?: $request->session()->pull('selected_exam_visit_id')
            ?: ($visits->first()?->id);
        $medicines = Medicine::orderBy('name')->get();

        return view('clinical.exam', [
            'title' => ($role === 'perawat' ? 'Anamnesis Awal' : 'Pemeriksaan') . ' - Klinik Sehat',
            'visits' => $visits,
            'medicines' => $medicines,
            'selectedVisitId' => $selectedVisitId,
        ]);
    }

    public function selectVisit(Request $request)
    {
        $data = $request->validate([
            'visit_id' => 'required|exists:visits,id',
        ]);

        $request->session()->put('selected_exam_visit_id', (int) $data['visit_id']);

        return redirect()->route('exam.index');
    }

    public function storeExam(Request $request)
    {
        $role = session('user_role', 'dokter');

        if ($role === 'perawat') {
            $data = $request->validate([
                'visit_id' => 'required|exists:visits,id',
                'keluhan' => 'required|string|max:1000',
                'riwayat_penyakit' => 'nullable|array',
                'confirm_allergy' => 'accepted',
            ], [
                'visit_id.required' => 'Pilih pasien terlebih dahulu.',
                'keluhan.required' => 'Keluhan utama wajib diisi.',
                'confirm_allergy.accepted' => 'Konfirmasi alergi obat wajib dicentang.',
            ]);

            $visit = Visit::with('patient')->findOrFail($data['visit_id']);
            $historyText = !empty($data['riwayat_penyakit'])
                ? implode(', ', $data['riwayat_penyakit'])
                : null;

            VitalSign::updateOrCreate(
                ['visit_id' => $visit->id],
                [
                    'nurse_id' => session('user_id'),
                    'complaint' => trim($data['keluhan']),
                    'medical_history' => $historyText,
                    'allergy_confirmed' => true,
                ]
            );

            $visit->update(['complaint' => trim($data['keluhan'])]);

            session()->put('selected_ttv_visit_id', $visit->id);

            return redirect()
                ->route('ttv.index')
                ->with('success', 'Anamnesis awal berhasil disimpan.');
        }

        $data = $request->validate([
            'visit_id' => 'required|exists:visits,id',
            'keluhan' => 'required|string|max:1000',
            'pemeriksaan_fisik' => 'nullable|string|max:1000',
            'diagnosis' => 'required|string|max:255',
            'tindakan' => 'nullable|string|max:500',
            'resep' => 'nullable|string|max:1000',
            'rx_medicine_id' => 'nullable|exists:medicines,id',
            'rx_rule' => 'nullable|string|max:80',
            'rx_qty' => 'nullable|integer|min:1|max:500',
        ], [
            'visit_id.required' => 'Pilih pasien terlebih dahulu.',
            'keluhan.required' => 'Keluhan utama wajib diisi.',
            'diagnosis.required' => 'Diagnosis utama / ICD wajib diisi.',
        ]);

        $visit = Visit::with(['patient', 'department', 'doctor', 'vitalSign'])->findOrFail($data['visit_id']);
        $hasRx = false;

        DB::transaction(function () use ($data, $visit, &$hasRx) {
            $ttvSummary = '-';
            if ($visit->vitalSign) {
                $parts = array_filter([
                    $visit->vitalSign->blood_pressure ? 'TD ' . $visit->vitalSign->blood_pressure : null,
                    $visit->vitalSign->pulse ? 'Nadi ' . $visit->vitalSign->pulse : null,
                    $visit->vitalSign->temperature ? $visit->vitalSign->temperature . '°C' : null,
                ]);
                if (!empty($parts)) {
                    $ttvSummary = implode(' · ', $parts);
                }
            }

            $parsedItems = $this->buildRxItems($data);
            $hasRx = count($parsedItems) > 0;

            $rxSummary = $hasRx
                ? collect($parsedItems)->map(fn ($i) => "{$i['medicine_name']} ({$i['rule']}, {$i['quantity']} tab)")->implode(', ')
                : ($data['resep'] ? trim($data['resep']) : '-');

            $lastId = (int) (MedicalRecord::max('id') ?? 0);
            $recordCode = 'KJ-' . str_pad((string) (434 + $lastId), 6, '0', STR_PAD_LEFT);
            while (MedicalRecord::where('record_code', $recordCode)->exists()) {
                $lastId++;
                $recordCode = 'KJ-' . str_pad((string) (434 + $lastId), 6, '0', STR_PAD_LEFT);
            }

            $record = MedicalRecord::create([
                'record_code' => $recordCode,
                'visit_id' => $visit->id,
                'patient_id' => $visit->patient_id,
                'doctor_id' => $visit->doctor_id,
                'department_name' => $visit->department?->name ?? 'Umum',
                'complaint' => trim($data['keluhan']),
                'physical_exam' => $data['pemeriksaan_fisik'] ? trim($data['pemeriksaan_fisik']) : '-',
                'diagnosis' => trim($data['diagnosis']),
                'action_education' => $data['tindakan'] ? trim($data['tindakan']) : '-',
                'ttv_summary' => $ttvSummary,
                'rx_summary' => $rxSummary,
                'examined_at' => now(),
            ]);

            if ($hasRx) {
                $lastRxId = (int) (Prescription::max('id') ?? 0);
                $rxCode = 'RX-' . str_pad((string) (456 + $lastRxId), 4, '0', STR_PAD_LEFT);
                while (Prescription::where('code', $rxCode)->exists()) {
                    $lastRxId++;
                    $rxCode = 'RX-' . str_pad((string) (456 + $lastRxId), 4, '0', STR_PAD_LEFT);
                }

                $prescription = Prescription::create([
                    'code' => $rxCode,
                    'visit_id' => $visit->id,
                    'medical_record_id' => $record->id,
                    'patient_id' => $visit->patient_id,
                    'doctor_id' => $visit->doctor_id,
                    'status' => 'Menunggu',
                    'notes' => $data['tindakan'] ? trim($data['tindakan']) : null,
                ]);

                foreach ($parsedItems as $item) {
                    PrescriptionItem::create([
                        'prescription_id' => $prescription->id,
                        'medicine_id' => $item['medicine_id'],
                        'medicine_name' => $item['medicine_name'],
                        'dose' => $item['dose'],
                        'rule' => $item['rule'],
                        'quantity' => $item['quantity'],
                    ]);
                }
            }

            $visit->update([
                'complaint' => trim($data['keluhan']),
                'status' => 'Selesai',
            ]);
        });

        $msg = 'Rekam medis berhasil disimpan'
            . ($hasRx ? ' & e-resep terkirim ke Apoteker.' : '.');

        return redirect()->route('history.index')->with('success', $msg);
    }

    public function history(Request $request)
    {
        $records = MedicalRecord::with(['patient', 'doctor', 'visit', 'prescription.items'])
            ->latest('examined_at')
            ->latest('id')
            ->get();

        $patients = Patient::orderBy('name')->get();

        return view('clinical.history', [
            'title' => 'Riwayat Medis - Klinik Sehat',
            'records' => $records,
            'patients' => $patients,
        ]);
    }

    private function buildRxItems(array $data): array
    {
        $items = [];
        $allMeds = Medicine::all();

        // 1. Jika dokter memilih obat dari dropdown cepat
        if (!empty($data['rx_medicine_id'])) {
            $med = $allMeds->firstWhere('id', (int) $data['rx_medicine_id']);
            if ($med) {
                $items[] = [
                    'medicine_id' => $med->id,
                    'medicine_name' => $med->name,
                    'dose' => '1 ' . $med->unit,
                    'rule' => trim($data['rx_rule'] ?? '') ?: '3x/hari',
                    'quantity' => max(1, (int) ($data['rx_qty'] ?? 10)),
                ];
            }
        }

        // 2. Jika dokter juga mengetik e-resep teks bebas (dipisah koma di luar kurung)
        $rawText = trim($data['resep'] ?? '');
        if ($rawText !== '') {
            $chunks = preg_split('/,(?![^(]*\))/', $rawText);
            foreach ($chunks as $chunk) {
                $chunk = trim($chunk);
                if ($chunk === '') {
                    continue;
                }

                $name = $chunk;
                $rule = '3x/hari';
                $qty = 10;

                if (preg_match('/^([^(]+)\(([^)]+)\)/', $chunk, $m)) {
                    $name = trim($m[1]);
                    $detail = trim($m[2]);
                    if (preg_match('/(\d+\s*x\s*\d+|\d+x\/hari)/i', $detail, $rm)) {
                        $rule = trim($rm[1]);
                    }
                    if (preg_match('/(\d+)\s*(tab|kap|kapsul|btl|botol|sachet|pcs)?/i', preg_replace('/\d+\s*x\s*\d+/i', '', $detail), $qm)) {
                        $qty = max(1, (int) $qm[1]);
                    }
                }

                $matched = $allMeds->first(function ($med) use ($name) {
                    return stripos($med->name, $name) !== false || stripos($name, $med->name) !== false;
                });

                $items[] = [
                    'medicine_id' => $matched?->id,
                    'medicine_name' => $matched?->name ?? $name,
                    'dose' => '1 ' . ($matched?->unit ?? 'tab'),
                    'rule' => $rule,
                    'quantity' => $qty,
                ];
            }
        }

        return $items;
    }
}
