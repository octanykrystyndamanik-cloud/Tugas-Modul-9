<?php
namespace App\Http\Controllers;

use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PatientController extends Controller
{
    /**
     * Menampilkan halaman tambah pasien.
     */
    public function create()
    {
        return view('patients.create');
    }


    /**
     * Menyimpan data pasien baru.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'nik' => 'required|digits:16|unique:patients,nik',
            'name' => 'required|string|max:100',
            'age' => 'required|integer|min:0|max:120',
            'gender' => 'required|in:Laki-laki,Perempuan',
            'blood_type' => 'nullable|in:A,B,AB,O',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'guarantor' => 'required|in:Umum,BPJS,Asuransi',
            'drug_allergy' => 'nullable|string|max:150',
            'emergency_contact' => 'nullable|string|max:150',
        ], [
            'nik.required' => 'NIK wajib diisi.',
            'nik.unique' => 'NIK sudah terdaftar.',
            'nik.digits' => 'NIK harus 16 digit.',
            'name.required' => 'Nama lengkap wajib diisi.',
        ]);

        // Membuat nomor rekam medis otomatis
        $lastPatient = Patient::latest('id')->first();

        $nextNumber = $lastPatient
            ? $lastPatient->id + 1
            : 1;

        $data['medical_record_number'] =
            'RM-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);

        // Menyimpan pasien
        $patient = Patient::create($data);

        // Jika memilih Simpan dan Buat Kunjungan
        if ($request->boolean('create_visit')) {
            $request->session()->put('selected_visit_patient_id', $patient->id);

            return redirect()
                ->route('visits.create')
                ->with(
                    'success',
                    'Pasien berhasil disimpan. Silakan buat kunjungan.'
                );
        }

        // Jika hanya memilih Simpan
        return redirect()
            ->route('dashboard')
            ->with(
                'success',
                'Pasien berhasil disimpan.'
            );
    }


    /**
     * Menampilkan daftar pasien.
     */
    public function index(Request $request)
    {
        $q = $request->get('q') ?? $request->session()->pull('patient_lookup_q');

        $patients = Patient::when($q, function ($query) use ($q) {
            $query->where(function ($search) use ($q) {
                $search->where('name', 'like', "%{$q}%")
                    ->orWhere('nik', 'like', "%{$q}%")
                    ->orWhere(
                        'medical_record_number',
                        'like',
                        "%{$q}%"
                    );
            });
        })
        ->latest()
        ->paginate(15)
        ->withQueryString();

        return view('patients.index', compact('patients', 'q'));
    }

    /**
     * Return one patient from the current filtered page without embedding
     * patient details or identifiers in row attributes or the page URL.
     */
    public function detail(Request $request)
    {
        $data = $request->validate([
            'row_index' => 'required|integer|min:0|max:14',
            'page' => 'nullable|integer|min:1',
            'q' => 'nullable|string|max:255',
        ]);

        $page = (int) ($data['page'] ?? 1);
        $q = $data['q'] ?? null;

        $patient = Patient::when($q, function ($query) use ($q) {
            $query->where(function ($search) use ($q) {
                $search->where('name', 'like', "%{$q}%")
                    ->orWhere('nik', 'like', "%{$q}%")
                    ->orWhere('medical_record_number', 'like', "%{$q}%");
            });
        })
            ->latest()
            ->skip((($page - 1) * 15) + (int) $data['row_index'])
            ->firstOrFail();

        return response()->json([
            'patient' => $patient->only([
                'id',
                'name',
                'medical_record_number',
                'nik',
                'age',
                'gender',
                'blood_type',
                'phone',
                'address',
                'emergency_contact',
                'drug_allergy',
                'guarantor',
            ]),
        ]);
    }

    public function lookupFromVisit(Request $request)
    {
        $data = $request->validate([
            'patient_id' => 'required|exists:patients,id',
        ]);

        $patient = Patient::findOrFail($data['patient_id']);
        $request->session()->put('patient_lookup_q', $patient->medical_record_number);

        return redirect()->route('patients.index');
    }

    public function updateFromDetail(Request $request)
    {
        $data = $request->validate([
            'patient_id' => 'required|exists:patients,id',
        ]);

        return $this->update($request, Patient::findOrFail($data['patient_id']));
    }


    /**
     * Memperbarui data pasien.
     */
    public function update(Request $request, Patient $patient)
    {
        // Validasi data pasien
        $data = $request->validate([
            'nik' => [
                'required',
                'digits:16',
                Rule::unique('patients', 'nik')
                    ->ignore($patient->id),
            ],

            'name' => 'required|string|max:100',
            'age' => 'required|integer|min:0|max:120',
            'gender' => 'required|in:Laki-laki,Perempuan',
            'blood_type' => 'nullable|in:A,B,AB,O',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'guarantor' => 'required|in:Umum,BPJS,Asuransi',
            'drug_allergy' => 'nullable|string|max:150',
            'emergency_contact' => 'nullable|string|max:150',
        ], [
            'nik.required' => 'NIK wajib diisi.',
            'nik.unique' => 'NIK sudah digunakan pasien lain.',
            'nik.digits' => 'NIK harus 16 digit.',
            'name.required' => 'Nama lengkap wajib diisi.',
        ]);

        // Memperbarui database
        $patient->update($data);

        // Mengambil data terbaru
        $patient->refresh();

        // Jika permintaan berasal dari JavaScript
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Data pasien berhasil diperbarui.',
                'patient' => $patient,
            ]);
        }

        // Jika menggunakan form biasa
        return back()->with(
            'success',
            'Data pasien berhasil diperbarui.'
        );
    }
}
