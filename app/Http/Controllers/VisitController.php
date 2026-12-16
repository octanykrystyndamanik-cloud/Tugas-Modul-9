<?php
namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Patient;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class VisitController extends Controller
{
    public function create(Request $request)
    {
        $patients = Patient::orderBy('name')->get();
        $departments = Department::with('doctors')->orderBy('name')->get();
        $selected = $request->integer('patient');
        $sessionSelection = $request->session()->pull('selected_visit_patient_id');
        $selected = $selected ?: (int) $sessionSelection;

        return view('visits.create', compact('patients', 'departments', 'selected'));
    }

    public function selectPatient(Request $request)
    {
        $data = $request->validate([
            'patient_id' => 'required|exists:patients,id',
        ]);

        $request->session()->put('selected_visit_patient_id', (int) $data['patient_id']);

        return redirect()->route('visits.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'department_id' => 'required|exists:departments,id',
            'doctor_id' => 'required|exists:doctors,id',
            'schedule' => 'required|date_format:H:i',
            'complaint' => 'nullable|string|max:500',
        ]);

        $today = Carbon::today();
        $last = Visit::whereDate('visit_date', $today)->max('queue_number') ?? 0;

        $data['visit_date'] = $today;
        $data['checked_in'] = $request->boolean('checked_in');
        $data['priority'] = $request->boolean('priority');
        $data['status'] = $data['checked_in'] ? 'Menunggu TTV' : 'Belum hadir';
        $data['queue_number'] = $last + 1;
        $data['checked_in_at'] = $data['checked_in'] ? now() : null;

        Visit::create($data);

        return redirect()->route('queue.index')->with('success', 'Kunjungan berhasil didaftarkan dan masuk ke antrean hari ini.');
    }

    public function checkIn(Visit $visit)
    {
        $visit->update([
            'checked_in' => true,
            'checked_in_at' => now(),
            'status' => 'Menunggu TTV',
        ]);

        return back()->with('success', 'Pasien berhasil check-in dan masuk antrean TTV.');
    }

    public function startExam(Visit $visit)
    {
        if (in_array($visit->status, ['Siap diperiksa', 'Dipanggil', 'Menunggu TTV'])) {
            $visit->update(['status' => 'Diperiksa']);
        }

        session()->put('selected_exam_visit_id', $visit->id);

        return redirect()->route('exam.index')->with('success', 'Pemeriksaan dimulai.');
    }

    public function transition(Request $request)
    {
        $data = $request->validate([
            'visit_id' => 'required|exists:visits,id',
            'action' => 'required|in:checkin,start_exam,complete,cancel',
        ]);
        $visit = Visit::findOrFail($data['visit_id']);

        return match ($data['action']) {
            'checkin' => $this->checkIn($visit),
            'start_exam' => $this->startExam($visit),
            'complete' => $this->complete($visit),
            'cancel' => $this->cancel($visit),
        };
    }

    public function complete(Visit $visit)
    {
        $visit->update(['status' => 'Selesai']);

        return back()->with('success', 'Kunjungan ditandai selesai.');
    }

    public function cancel(Visit $visit)
    {
        $visit->update(['status' => 'Batal']);

        return back()->with('success', 'Antrean dibatalkan.');
    }

    public function show(Visit $visit)
    {
        $visit->load(['patient', 'department', 'doctor', 'vitalSign', 'medicalRecord']);

        return view('visits.show', compact('visit'));
    }
}
