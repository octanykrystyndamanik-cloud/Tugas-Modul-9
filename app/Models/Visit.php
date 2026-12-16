<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Visit extends Model
{
    protected $fillable = [
        'patient_id',
        'department_id',
        'doctor_id',
        'visit_date',
        'schedule',
        'complaint',
        'checked_in',
        'priority',
        'status',
        'queue_number',
        'checked_in_at',
    ];

    protected $casts = [
        'visit_date' => 'date',
        'checked_in' => 'boolean',
        'priority' => 'boolean',
        'checked_in_at' => 'datetime',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function vitalSign()
    {
        return $this->hasOne(VitalSign::class);
    }

    public function medicalRecord()
    {
        return $this->hasOne(MedicalRecord::class);
    }

    public function prescriptions()
    {
        return $this->hasMany(Prescription::class);
    }
}