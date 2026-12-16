<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicalRecord extends Model
{
    protected $fillable = [
        'record_code',
        'visit_id',
        'patient_id',
        'doctor_id',
        'department_name',
        'complaint',
        'physical_exam',
        'diagnosis',
        'action_education',
        'ttv_summary',
        'rx_summary',
        'examined_at',
    ];

    protected $casts = [
        'examined_at' => 'datetime',
    ];

    public function visit()
    {
        return $this->belongsTo(Visit::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function prescription()
    {
        return $this->hasOne(Prescription::class);
    }
}