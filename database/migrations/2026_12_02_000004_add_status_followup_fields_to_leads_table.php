<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            if (! Schema::hasColumn('leads', 'call_later_comment')) {
                $table->text('call_later_comment')->nullable()->after('status');
            }
            if (! Schema::hasColumn('leads', 'call_later_date')) {
                $table->date('call_later_date')->nullable()->after('call_later_comment');
            }
            if (! Schema::hasColumn('leads', 'not_interested_reason')) {
                $table->text('not_interested_reason')->nullable()->after('call_later_date');
            }
            if (! Schema::hasColumn('leads', 'demo_datetime')) {
                $table->dateTime('demo_datetime')->nullable()->after('not_interested_reason');
            }
            if (! Schema::hasColumn('leads', 'class_days')) {
                $table->json('class_days')->nullable()->after('demo_datetime');
            }
            if (! Schema::hasColumn('leads', 'class_from_time')) {
                $table->time('class_from_time')->nullable()->after('class_days');
            }
            if (! Schema::hasColumn('leads', 'class_to_time')) {
                $table->time('class_to_time')->nullable()->after('class_from_time');
            }
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $columns = array_filter([
                'call_later_comment',
                'call_later_date',
                'not_interested_reason',
                'demo_datetime',
                'class_days',
                'class_from_time',
                'class_to_time',
            ], fn ($col) => Schema::hasColumn('leads', $col));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
