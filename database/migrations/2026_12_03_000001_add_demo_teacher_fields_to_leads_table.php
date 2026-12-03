<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            if (! Schema::hasColumn('leads', 'demo_teacher_name')) {
                $table->string('demo_teacher_name')->nullable()->after('class_to_time');
            }
            if (! Schema::hasColumn('leads', 'demo_taken_at')) {
                $table->timestamp('demo_taken_at')->nullable()->after('demo_teacher_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $columns = array_filter(['demo_teacher_name', 'demo_taken_at'], fn ($col) => Schema::hasColumn('leads', $col));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
