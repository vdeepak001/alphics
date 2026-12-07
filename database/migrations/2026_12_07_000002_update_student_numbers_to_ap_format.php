<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('students')
            ->select('student_id', 'student_number')
            ->orderBy('student_id')
            ->get()
            ->each(function ($student): void {
                $leadNumber = DB::table('course_assigned')
                    ->join('leads', 'course_assigned.lead_id', '=', 'leads.lead_id')
                    ->where('course_assigned.student_id', $student->student_id)
                    ->whereNotNull('course_assigned.lead_id')
                    ->value('leads.lead_number');

                $newNumber = $leadNumber ?: ('AP'.(10000 + (int) $student->student_id));

                if ($student->student_number !== $newNumber) {
                    DB::table('students')
                        ->where('student_id', $student->student_id)
                        ->update(['student_number' => $newNumber]);
                }
            });
    }

    public function down(): void
    {
        // No-op: student numbers converted to AP format.
    }
};
