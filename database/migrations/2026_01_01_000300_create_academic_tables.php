<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * មុខវិជ្ជា ពិន្ទុ អវត្តមាន ការកំណត់ ផែនការ និងកំណត់ហេតុសកម្មភាព
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subjects', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            // monthly = តារាងមុខវិជ្ជាសម្រាប់ខែ, semester = សម្រាប់ឆមាស
            $t->string('usage', 20)->index();
            $t->string('group_name')->nullable();      // ភាសាខ្មែរ / គណិតវិទ្យា ...
            $t->string('name');                        // សមត្ថភាពស្តាប់ ...
            $t->decimal('max_score', 6, 2)->default(10);
            $t->decimal('coefficient', 5, 2)->default(1); // មេគុណ
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('classroom_subject_teacher', function (Blueprint $t) {
            $t->id();
            $t->foreignId('classroom_id')->constrained()->cascadeOnDelete();
            $t->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $t->foreignId('teacher_id')->constrained()->cascadeOnDelete();
            $t->unique(['classroom_id', 'subject_id']);
        });

        // period_type: month | semester ; period: '11','12','1'..'10','4_5' ឬ '1','2'
        Schema::create('scores', function (Blueprint $t) {
            $t->id();
            $t->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $t->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $t->string('period_type', 10);
            $t->string('period', 10);
            $t->decimal('score', 6, 2);
            $t->foreignId('entered_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['enrollment_id', 'subject_id', 'period_type', 'period'], 'scores_unique');
            $t->index(['period_type', 'period']);
        });

        // ថ្ងៃឈប់សម្រាក (ក្រៅពីថ្ងៃអាទិត្យ ដែលរាប់ស្វ័យប្រវត្តិ)
        Schema::create('holidays', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->string('name')->nullable();
            $t->unique(['school_id', 'date']);
        });

        // code: P=ច្បាប់ A=ឥតច្បាប់ L=យឺត ; 2 sessions: P.P A.A P.A A.P (ដូច Excel)
        Schema::create('attendances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->string('code', 10);
            $t->string('note')->nullable();
            $t->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['enrollment_id', 'date']);
            $t->index('date');
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('key', 100);
            $t->json('value')->nullable();
            $t->timestamps();
            $t->unique(['school_id', 'key']);
        });

        // ផែនការបង្រៀន: one_year | three_year | quarterly | monthly | student_plan
        Schema::create('teaching_plans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('classroom_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('plan_type', 30)->index();
            $t->string('title');
            $t->string('period_label')->nullable();
            $t->longText('content')->nullable();
            $t->string('status', 20)->default('draft'); // draft | submitted | approved
            $t->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedBigInteger('school_id')->nullable()->index();
            $t->string('action', 50);
            $t->string('description');
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['activity_logs', 'teaching_plans', 'settings', 'attendances', 'holidays', 'scores', 'classroom_subject_teacher', 'subjects'] as $tb) {
            Schema::dropIfExists($tb);
        }
    }
};
