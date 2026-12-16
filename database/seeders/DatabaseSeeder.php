<?php

namespace Database\Seeders;

use App\Models\ClinicNotification;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $receptionist = User::create([
            'name' => 'Sari Wulandari',
            'email' => 'resepsionis@kliniksihat.id',
            'password' => Hash::make('Sehat2026'),
            'role' => 'resepsionis',
        ]);

        foreach ([
            ['name' => 'Umum'], ['name' => 'Gigi'], ['name' => 'Anak']
        ] as $department) Department::create($department);

        $general = Department::where('name', 'Umum')->first();
        $dental = Department::where('name', 'Gigi')->first();
        $child = Department::where('name', 'Anak')->first();

        $doctors = [
            [$general->id, 'dr. Andika Pratama'],
            [$dental->id, 'drg. Bima Aditya'],
            [$child->id, 'dr. Maya Sari'],
        ];
        foreach ($doctors as [$departmentId, $name]) Doctor::create(['department_id' => $departmentId, 'name' => $name]);

        $patientData = [
            ['Rizky Pratama', '2626262226262266', 28, 'Laki-laki', 'O', '081234567801', 'Bandung', 'Umum', null],
            ['Siti Nurhaliza', '3273012201990002', 34, 'Perempuan', 'A', '081234567802', 'Bandung', 'Umum', 'Alergi Penisilin'],
            ['Budi Santoso', '3273012301850003', 41, 'Laki-laki', 'B', '081234567803', 'Bandung', 'Umum', null],
            ['Dewi Lestari', '3273012406200004', 6, 'Perempuan', 'O', '081234567804', 'Bandung', 'Umum', 'Alergi Amoxicillin'],
            ['Agus Setiawan', '3273012501740005', 52, 'Laki-laki', 'AB', '081234567805', 'Bandung', 'Umum', 'Alergi Sulfa'],
            ['Maya Putri', '3273012604010006', 25, 'Perempuan', 'A', '081234567806', 'Bandung', 'BPJS', null],
            ['Hendra Wijaya', '3273012701890007', 37, 'Laki-laki', 'B', '081234567807', 'Bandung', 'Umum', null],
            ['Nur Aini', '3273012805230008', 3, 'Perempuan', 'O', '081234567808', 'Bandung', 'Umum', null],
            ['Lina Marlina', '3273012908810009', 45, 'Perempuan', 'A', '081234567809', 'Bandung', 'Asuransi', null],
            ['Joko Santoso', '3273013001900010', 36, 'Laki-laki', 'O', '081234567810', 'Bandung', 'Umum', null],
            ['Eka Wulandari', '3273013101950011', 31, 'Perempuan', 'B', '081234567811', 'Bandung', 'Umum', null],
        ];

        $patients = [];
        foreach ($patientData as $i => $data) {
            $patients[$data[0]] = Patient::create([
                'medical_record_number' => 'RM-' . str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT),
                'name' => $data[0], 'nik' => $data[1], 'age' => $data[2], 'gender' => $data[3],
                'blood_type' => $data[4], 'phone' => $data[5], 'address' => $data[6], 'guarantor' => $data[7], 'drug_allergy' => $data[8],
            ]);
        }

        $today = Carbon::today();
        $visits = [
            ['Rizky Pratama', $general->id, 1, '08:10', 'Diperiksa', false],
            ['Siti Nurhaliza', $general->id, 1, '08:25', 'Siap diperiksa', false],
            ['Budi Santoso', $dental->id, 2, '08:40', 'Menunggu TTV', false],
            ['Dewi Lestari', $child->id, 3, '08:55', 'Menunggu TTV', false],
            ['Agus Setiawan', $general->id, 1, '09:10', 'Menunggu TTV', false],
            ['Maya Putri', $general->id, 1, '09:25', 'Siap diperiksa', false],
            ['Hendra Wijaya', $dental->id, 2, '09:40', 'Belum hadir', false],
            ['Nur Aini', $child->id, 3, '09:50', 'Belum hadir', false],
            ['Lina Marlina', $general->id, 1, '07:50', 'Selesai', false],
            ['Joko Santoso', $general->id, 1, '07:30', 'Selesai', false],
            ['Eka Wulandari', $general->id, 1, '10:30', 'Belum hadir', false],
        ];

        foreach ($visits as $index => [$patientName, $departmentId, $doctorNo, $time, $status, $priority]) {
            $doctor = Doctor::where('department_id', $departmentId)->where('id', $doctorNo)->first();
            if (!$doctor) $doctor = Doctor::where('department_id', $departmentId)->first();
            Visit::create([
                'patient_id' => $patients[$patientName]->id,
                'department_id' => $departmentId,
                'doctor_id' => $doctor->id,
                'visit_date' => $today,
                'schedule' => $time,
                'complaint' => 'Keluhan umum',
                'checked_in' => in_array($status, ['Diperiksa', 'Siap diperiksa', 'Menunggu TTV', 'Selesai']),
                'priority' => $priority,
                'status' => $status,
                'queue_number' => $index + 1,
                'checked_in_at' => in_array($status, ['Diperiksa', 'Siap diperiksa', 'Menunggu TTV', 'Selesai']) ? now() : null,
            ]);
        }

        ClinicNotification::create(['title' => 'Nama mirip terdeteksi', 'message' => 'Nama mirip: Budi Santoso dan Budi Setiawan. Periksa NIK sebelum membuat kunjungan agar data tidak tertukar.']);
        ClinicNotification::create(['title' => 'Pra-registrasi baru', 'message' => 'Eka Wulandari melakukan pra-registrasi untuk poli Umum pukul 10:30.']);
        ClinicNotification::create(['title' => 'Pra-registrasi baru', 'message' => 'Doni Saputra melakukan pra-registrasi untuk poli Gigi pukul 11:00.']);
    }
}
