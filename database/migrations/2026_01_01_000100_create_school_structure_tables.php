<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * សាលា ឆ្នាំសិក្សា គ្រូ ថ្នាក់រៀន
 * Schools, academic years, teachers, classrooms.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schools', function (Blueprint $t) {
            $t->id();
            $t->string('name');                       // សាលាបឋមសិក្សាព្រៃអារ
            $t->string('code', 50)->unique();
            $t->string('department_name')->nullable(); // មន្ទីរអប់រំ យុវជន និងកីឡា ខេត្ត...
            $t->string('office_name')->nullable();     // ការិយាល័យអប់រំនៃរដ្ឋបាលស្រុក...
            $t->string('province')->nullable();
            $t->string('district')->nullable();
            $t->string('commune')->nullable();
            $t->string('village')->nullable();
            $t->string('address')->nullable();
            $t->string('phone', 50)->nullable();
            $t->string('principal_name')->nullable();
            $t->string('principal_title')->default('នាយកសាលា');
            $t->string('logo')->nullable();
            $t->string('status', 20)->default('active');
            $t->timestamps();
        });

        Schema::table('users', function (Blueprint $t) {
            $t->foreign('school_id')->references('id')->on('schools')->nullOnDelete();
        });

        Schema::create('academic_years', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->string('name', 50);                    // ២០២៥-២០២៦
            $t->date('start_date');
            $t->date('end_date');
            $t->boolean('is_current')->default(false);
            $t->boolean('is_archived')->default(false);
            // ខែដែលរាប់ក្នុងឆមាសនីមួយៗ (ដូចសន្លឹក កំណត់ខែក្នុងឆមាស)
            $t->json('semester1_months')->nullable();  // e.g. ["12","1","2"]
            $t->json('semester2_months')->nullable();
            $t->timestamps();
            $t->unique(['school_id', 'name']);
        });

        Schema::create('teachers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $t->string('teacher_code', 50);
            $t->string('full_name');
            $t->string('gender', 10);                  // ប្រុស | ស្រី
            $t->date('date_of_birth')->nullable();
            $t->string('phone', 50)->nullable();
            $t->string('address')->nullable();
            $t->string('qualification')->nullable();
            $t->string('position')->nullable();
            $t->string('employment_type')->nullable();  // ក្របខ័ណ្ឌ/កិច្ចសន្យា/កិច្ចព្រមព្រៀង
            $t->string('employment_status', 20)->default('active');
            $t->timestamps();
            $t->unique(['school_id', 'teacher_code']);
        });

        Schema::create('classrooms', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('grade_level');    // 1..6
            $t->string('section', 20);                 // ក ខ គ
            $t->string('room_name')->nullable();       // បន្ទប់
            $t->foreignId('homeroom_teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            // ចំនួនពេលក្នុង១ថ្ងៃ សម្រាប់អវត្តមាន (1 ឬ 2)
            $t->unsignedTinyInteger('sessions_per_day')->default(1);
            $t->timestamps();
            $t->unique(['academic_year_id', 'grade_level', 'section']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('classrooms');
        Schema::dropIfExists('teachers');
        Schema::dropIfExists('academic_years');
        Schema::table('users', fn (Blueprint $t) => $t->dropForeign(['school_id']));
        Schema::dropIfExists('schools');
    }
};
