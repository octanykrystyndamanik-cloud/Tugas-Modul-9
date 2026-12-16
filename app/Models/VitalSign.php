<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VitalSign extends Model
{
    protected $fillable = [
        'visit_id',
        'nurse_id',
        'blood_pressure',
        'pulse',
        'temperature',
        'weight_height',
        'complaint',
        'medical_history',
        'allergy_confirmed',
    ];

    protected $casts = [
        'allergy_confirmed' => 'boolean',
    ];

    public function visit()
    {
        return $this->belongsTo(Visit::class);
    }

    public function nurse()
    {
        return $this->belongsTo(User::class, 'nurse_id');
    }
}