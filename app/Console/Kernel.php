<?php

namespace App\Console;

use App\Console\Commands\Logcommand;
use App\Console\Commands\LogHrcommand;
use App\Console\Commands\SendAppointmentReminderEmail;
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
        Commands\AppointmentReminder::class,
        SendAppointmentReminderEmail::class,
        Logcommand::class,
        LogHrcommand::class,
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        //$schedule->command("log:command")->everyMinute();
        //$schedule->command("loghr:command")->hourly();
        if (config("app.env") == "production") {
            $schedule
                ->command("backup:clean")
                ->daily()
                ->at("01:00");
            $schedule
                ->command("backup:run")
                ->daily()
                ->at("01:30");

            $schedule->command("appointment:reminder")->daily();
            $schedule->command(SendAppointmentReminderEmail::class)->hourly();
        }
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__ . "/Commands");

        require base_path("routes/console.php");
    }
}
