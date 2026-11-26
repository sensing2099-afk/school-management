<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * សិស្ស និងការចុះឈ្មោះចូលរៀនប្រចាំឆ្នាំ
 * A student exists once; each academic year he/she gets ONE enrollment row.
 * That is how records of different years never mix.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->string('student_code', 50);            // អត្តលេខ
            $t->string('last_name');                   // នាមត្រកូល
            $t->string('first_name');                  // នាមខ្លួន
            $t->string('latin_name')->nullable();
            $t->string('gender', 10);                  // ប្រុស | ស្រី
            $t->date('date_of_birth')->nullable();
            // ទីកន្លែងកំណើត
            $t->string('birth_village')->nullable();
            $t->string('birth_commune')->nullable();
            $t->string('birth_district')->nullable();
            $t->string('birth_province')->nullable();
            // អាសយដ្ឋានបច្ចុប្បន្ន
            $t->string('current_village')->nullable();
            $t->string('current_commune')->nullable();
            $t->string('current_district')->nullable();
            $t->string('current_province')->nullable();
            $t->string('phone', 50)->nullable();
            // ឪពុកម្ដាយ / អាណាព្យាបាល
            $t->string('father_name')->nullable();
            $t->string('father_job')->nullable();
            $t->string('father_phone', 50)->nullable();
            $t->string('mother_name')->nullable();
            $t->string('mother_job')->nullable();
            $t->string('mother_phone', 50)->nullable();
            $t->string('guardian_name')->nullable();
            $t->string('guardian_job')->nullable();
            $t->string('guardian_phone', 50)->nullable();
            $t->string('guardian_address')->nullable();
            $t->string('previous_school')->nullable();
            $t->string('ethnic_minority')->nullable();
            $t->string('disability')->nullable();
            $t->boolean('is_orphan')->default(false);
            $t->boolean('has_poor_card')->default(false);
            $t->decimal('height_cm', 5, 1)->nullable();
            $t->decimal('weight_kg', 5, 1)->nullable();
            $t->string('photo')->nullable();
            $t->date('enrollment_date')->nullable();
            // active | dropped | transferred | graduated | archived
            $t->string('status', 20)->default('active')->index();
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['school_id', 'student_code']);
            $t->index(['school_id', 'last_name', 'first_name']);
        });

        Schema::create('enrollments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $t->foreignId('classroom_id')->constrained()->cascadeOnDelete();
            // new | old | repeat | transfer_in
            $t->string('student_type', 20)->default('old');
            // studying | dropped | transferred_out
            $t->string('status', 20)->default('studying');
            // promoted | repeat | null (មិនទាន់សម្រេច)
            $t->string('final_result', 20)->nullable();
            $t->timestamps();
            $t->unique(['student_id', 'academic_year_id']); // one class per year
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollments');
        Schema::dropIfExists('students');
    }
};
