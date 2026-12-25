<?php

namespace App\Console\Commands;

use App\Services\MerchantSchedule;
use Illuminate\Console\Command;

class RunCron extends Command
{
    protected $signature = 'cron:run {task : hdfc, daily, minute, upi, payouts, or sbi}';

    protected $description = 'Run one of the merchant panel scheduled jobs';

    public function handle(MerchantSchedule $schedule): int
    {
        $result = match ($this->argument('task')) {
            'hdfc' => $schedule->hdfcSessions(),
            'daily' => $schedule->daily(),
            'minute' => $schedule->minute(),
            'upi' => $schedule->upiIds(),
            'payouts' => $schedule->payouts(),
            'sbi' => $schedule->sbiSessions(),
            default => null,
        };
        if ($result === null) {
            $this->error('Unknown task. Use hdfc, daily, minute, upi, payouts, or sbi.');
            return self::FAILURE;
        }
        foreach ($result as $key => $value) {
            $this->line($key.': '.$value);
        }

        return self::SUCCESS;
    }
}
