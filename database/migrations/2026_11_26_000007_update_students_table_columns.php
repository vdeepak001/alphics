<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('students', 'id') && ! Schema::hasColumn('students', 'student_id')) {
            Schema::table('students', function (Blueprint $table) {
                $table->renameColumn('id', 'student_id');
            });
        }

        Schema::table('students', function (Blueprint $table) {
            if (! Schema::hasColumn('students', 'student_name')) {
                $table->string('student_name')->nullable()->after('student_phone_no');
            }
            if (! Schema::hasColumn('students', 'student_class')) {
                $table->string('student_class')->nullable()->after('student_name');
            }
            if (! Schema::hasColumn('students', 'student_school')) {
                $table->string('student_school')->nullable()->after('student_class');
            }
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $columns = array_filter(['student_name', 'student_class', 'student_school'], fn ($col) => Schema::hasColumn('students', $col));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });

        if (Schema::hasColumn('students', 'student_id') && ! Schema::hasColumn('students', 'id')) {
            Schema::table('students', function (Blueprint $table) {
                $table->renameColumn('student_id', 'id');
            });
        }
    }
};
