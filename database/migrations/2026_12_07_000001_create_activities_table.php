<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->id('activity_id');
            $table->foreignId('student_id')->constrained('students', 'student_id')->cascadeOnDelete();
            $table->foreignId('course_assigned_id')->nullable()->constrained('course_assigned', 'course_assigned_id')->nullOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('admin_users', 'admin_user_id')->nullOnDelete();
            $table->date('activity_date');
            $table->text('activity_details')->nullable();
            $table->string('status', 50)->default('booked');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activities');
    }
};
