<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            if (! Schema::hasColumn('leads', 'student_class')) {
                $table->string('student_class')->nullable()->after('student_name');
            }
            if (! Schema::hasColumn('leads', 'student_school')) {
                $table->string('student_school')->nullable()->after('student_class');
            }
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $columns = array_filter(['student_class', 'student_school'], fn ($col) => Schema::hasColumn('leads', $col));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
