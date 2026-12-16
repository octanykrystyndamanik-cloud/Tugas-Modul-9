<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Patient extends Model
{
    protected $fillable = [
        'nik',
        'name',
        'age',
        'gender',
        'blood_type',
        'phone',
        'address',
        'guarantor',
        'drug_allergy',
        'emergency_contact',
        'medical_record_number',
    ];

    public function visits()
    {
        return $this->hasMany(Visit::class);
    }

    public function medicalRecords()
    {
        return $this->hasMany(MedicalRecord::class);
    }

    public function prescriptions()
    {
        return $this->hasMany(Prescription::class);
    }
}