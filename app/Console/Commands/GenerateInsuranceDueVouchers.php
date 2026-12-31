<?php

namespace App\Console\Commands;

use App\Services\Finance\InsuranceVoucherService;
use Illuminate\Console\Command;

// Pending payment vouchers of insurance installments, made on their due date
class GenerateInsuranceDueVouchers extends Command
{
    protected $signature = 'insurance:generate-due-vouchers';

    protected $description = 'Create pending payment vouchers for insurance policy installments due up to today.';

    public function handle(InsuranceVoucherService $service): int
    {
        $created = $service->generateDue();

        $this->info('[' . now()->toDateTimeString() . '] Insurance vouchers created: ' . count($created));
        foreach ($created as $no) {
            $this->line(" - $no");
        }

        return self::SUCCESS;
    }
}
