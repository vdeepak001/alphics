<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('leads')
            ->where('lead_number', 'like', 'LD-%')
            ->get(['lead_id', 'lead_number'])
            ->each(function ($lead): void {
                DB::table('leads')
                    ->where('lead_id', $lead->lead_id)
                    ->update(['lead_number' => str_replace('LD-', 'AP', $lead->lead_number)]);
            });
    }

    public function down(): void
    {
        DB::table('leads')
            ->where('lead_number', 'like', 'AP%')
            ->get(['lead_id', 'lead_number'])
            ->each(function ($lead): void {
                DB::table('leads')
                    ->where('lead_id', $lead->lead_id)
                    ->update(['lead_number' => preg_replace('/^AP/', 'LD-', $lead->lead_number)]);
            });
    }
};
