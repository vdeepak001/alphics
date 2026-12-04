<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('leads')
            ->select('lead_id', 'lead_number')
            ->orderBy('lead_id')
            ->get()
            ->each(function ($lead): void {
                DB::table('leads')
                    ->where('lead_id', $lead->lead_id)
                    ->update(['lead_number' => 'AP'.(10000 + (int) $lead->lead_id)]);
            });
    }

    public function down(): void
    {
        DB::table('leads')
            ->select('lead_id', 'lead_number')
            ->orderBy('lead_id')
            ->get()
            ->each(function ($lead): void {
                DB::table('leads')
                    ->where('lead_id', $lead->lead_id)
                    ->update(['lead_number' => 'AP'.str_pad((string) $lead->lead_id, 4, '0', STR_PAD_LEFT)]);
            });
    }
};
