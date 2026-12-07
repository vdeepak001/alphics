<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_assigned', function (Blueprint $table) {
            $table->id('course_assigned_id');
            $table->foreignId('student_id')->constrained('students', 'student_id')->cascadeOnDelete();
            $table->foreignId('course_id')->nullable()->constrained('course', 'course_id')->nullOnDelete();
            $table->string('course_name');
            $table->foreignId('teacher_id')->nullable()->constrained('admin_users', 'admin_user_id')->nullOnDelete();
            $table->string('teacher_name')->nullable();
            $table->foreignId('lead_id')->nullable()->constrained('leads', 'lead_id')->nullOnDelete();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->text('feedbacks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_assigned');
    }
};
