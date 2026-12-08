<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('machine_plan_settings as plans')
            ->join('production_machines as machines', 'machines.plant_id', '=', 'plans.plant_id')
            ->whereNull('plans.deleted_at')
            ->whereNull('machines.deleted_at')
            ->where('machines.status', 'active')
            ->where('machines.is_required', true)
            ->select('plans.*', 'machines.id as required_machine_id')
            ->orderBy('plans.id')
            ->orderBy('machines.id')
            ->get()
            ->each(function ($row) {
                $exists = DB::table('production_voucher_machine_times')
                    ->where('machine_plan_setting_id', $row->id)
                    ->where('production_machine_id', $row->required_machine_id)
                    ->exists();
                if ($exists) {
                    return;
                }

                $plant = DB::table('plants')->where('id', $row->plant_id)->first();
                $start = $plant?->shift_start_time ?: '09:00:00';
                $end = $plant?->shift_end_time ?: '21:00:00';
                $startSeconds = strtotime($start);
                $endSeconds = strtotime($end);
                $durationMinutes = (int) (($endSeconds - $startSeconds + 86400) % 86400 / 60);
                $jobOrderIds = $row->job_order_ids
                    ? json_decode($row->job_order_ids, true)
                    : ($row->job_order_id ? [(int) $row->job_order_id] : []);

                DB::table('production_voucher_machine_times')->insert([
                    'company_id' => $row->company_id,
                    'machine_plan_setting_id' => $row->id,
                    'production_voucher_id' => $row->production_voucher_id,
                    'production_machine_id' => $row->required_machine_id,
                    'job_order_ids' => $jobOrderIds ? json_encode(array_values(array_map('intval', $jobOrderIds))) : null,
                    'start_time' => $start,
                    'end_time' => $end,
                    'duration_minutes' => $durationMinutes,
                    'hours' => round($durationMinutes / 60, 2),
                    'is_enabled' => true,
                    'remarks' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
    }

    public function down(): void
    {
        // Keep the generated rows: users may have edited them after this data repair.
    }
};