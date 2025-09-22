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

        // PJSK
        Commands\PJSK\CheckSystemVersion::class,
        Commands\PJSK\UpdateRankMatchSeasonRanking::class,
        Commands\PJSK\UpdateEventRanking::class,
        Commands\PJSK\UpdateEventRankingRealTime::class,
        Commands\PJSK\UpdatePools::class,

        // SINoALICE
        Commands\SINoALICE\GvgRefreshEventInfoStats::class,
        Commands\SINoALICE\GvgUpdateGuildEventData::class,

        // Gamer
        Commands\Gamer\FetchMajSoulPosts::class,

        // ensemble
        Commands\ensemble\TestUpdateRanking::class,
        Commands\ensemble\UpdateRanking::class,

        //Test
        Commands\Test\TestCmd::class,
        Commands\Test\Checker::class,
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('pjsk:check-system-version')
            ->everyThirtyMinutes()
            ->withoutOverlapping()
            ->onOneServer();

        $schedule->command('d4dj-gvg:refresh-event-info-stats')
            ->hourly()
            ->withoutOverlapping()
            ->onOneServer();


        $schedule->command('pjsk:update-event-ranking')
            ->everyThirtyMinutes()
            ->withoutOverlapping()
            ->onOneServer();

        $schedule->command('pjsk:update-rank-match-season-ranking')
            ->everyThirtyMinutes()
            ->withoutOverlapping()
            ->onOneServer();

        $schedule->command('gamer:fetch-maj-soul-posts')
            ->everyThirtyMinutes()
            ->withoutOverlapping()
            ->onOneServer();

        $schedule->command('ensemble:update-ranking')
            ->hourly()
            ->withoutOverlapping()
            ->onOneServer();

        $schedule->command('pjsk:update-pools')
            ->everyFiveMinutes()
            ->withoutOverlapping()
            ->onOneServer();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        // $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
