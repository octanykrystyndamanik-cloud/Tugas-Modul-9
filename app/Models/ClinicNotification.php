<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ClinicNotification extends Model { protected $table='clinic_notifications'; protected $fillable=['title','message','is_read']; protected $casts=['is_read'=>'boolean']; }
