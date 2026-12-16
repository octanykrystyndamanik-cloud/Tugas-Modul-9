<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained()->restrictOnDelete();
            $table->date('visit_date');
            $table->time('schedule');
            $table->text('complaint')->nullable();
            $table->boolean('checked_in')->default(false);
            $table->boolean('priority')->default(false);
            $table->enum('status', ['Belum hadir', 'Menunggu TTV', 'Siap diperiksa', 'Diperiksa', 'Selesai', 'Batal'])->default('Belum hadir');
            $table->unsignedInteger('queue_number')->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamps();
            $table->index(['visit_date', 'status']);
        });
    }
    public function down(): void { Schema::dropIfExists('visits'); }
};
