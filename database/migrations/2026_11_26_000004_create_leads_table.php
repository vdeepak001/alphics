<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id('lead_id');
            $table->string('lead_number')->unique();
            $table->date('lead_date');
            $table->string('student_phone_no');
            $table->string('student_name');
            $table->string('contact_person')->nullable();
            $table->string('course_interested')->nullable();
            $table->string('email_id')->nullable();
            $table->string('status')->default('open');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
