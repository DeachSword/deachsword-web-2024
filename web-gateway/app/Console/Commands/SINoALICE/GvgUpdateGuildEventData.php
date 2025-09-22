<?php
namespace App\Console\Commands\SINoALICE;

use App\Jobs\SINoALICE\UpdateNowGuildEvent;
use Illuminate\Console\Command;

class GvgUpdateGuildEventData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sinoalice-gvg:update-guild-event-data';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '刷新活動的狀態, 包含了開始與結束的時間';

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
    }
}