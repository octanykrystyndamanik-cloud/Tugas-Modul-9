<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->string('medical_record_number')->unique();
            $table->string('nik', 16)->unique();
            $table->string('name');
            $table->unsignedTinyInteger('age');
            $table->enum('gender', ['Laki-laki', 'Perempuan']);
            $table->enum('blood_type', ['A', 'B', 'AB', 'O'])->nullable();
            $table->string('phone', 20)->nullable();
            $table->text('address')->nullable();
            $table->enum('guarantor', ['Umum', 'BPJS', 'Asuransi'])->default('Umum');
            $table->string('drug_allergy')->nullable();
            $table->string('emergency_contact')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('patients'); }
};
