<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        \App\Console\Commands\SetupInitialApplication::class,
        \App\Console\Commands\AutoCreateAnalysisRequests::class,
    ];

    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('production:auto-analysis-requests')->everyMinute()->withoutOverlapping();
        // Insurance installment PVs on their due date; hourly so a missed run is caught the same day
        $schedule->command('insurance:generate-due-vouchers')->hourly()->withoutOverlapping();
        // in background: a long backup must not delay the other commands
        $schedule->command('backup:run')->everyMinute()->withoutOverlapping(180)->runInBackground();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}