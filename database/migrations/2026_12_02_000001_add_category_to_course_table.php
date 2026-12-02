<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course', function (Blueprint $table) {
            if (! Schema::hasColumn('course', 'category')) {
                $table->string('category')->default('Kids')->after('course_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('course', function (Blueprint $table) {
            if (Schema::hasColumn('course', 'category')) {
                $table->dropColumn('category');
            }
        });
    }
};
