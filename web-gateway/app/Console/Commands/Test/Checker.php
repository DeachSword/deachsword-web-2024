<?php
namespace App\Console\Commands\Test;

use App\Jobs\d4dj\SyncEventRankings;
use App\Jobs\SINoALICE\FetchAllEndingUserData;
use App\Jobs\SINoALICE\FetchEndingData;
use App\Models\D4DJ\D4Helpers;
use App\Models\D4DJ\EventRanking;
use App\Models\pjsk\ProjectSekai;
use Illuminate\Console\Command;
use PhpMqtt\Client\Facades\MQTT;

class Checker extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test-checker:run';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '測試用檢查者';

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        // print('test');
        self::TestMQTT();
    }

    public function TestSOAEnding()
    {
        FetchEndingData::dispatch('jp');
    }

    public function TestSOAEndingUserData()
    {
        FetchAllEndingUserData::dispatch('jp');
    }

    public function TestMQTT()
    {
        $mqtt = MQTT::connection();
        $mqtt->publish("gw-web/DearSakura", json_encode([
            'to' => "1282258181053218846",
            'text' => "test",
            "color" => hexdec("719561"),
            "sub_id" => -1,
        ]));
        $mqtt->disconnect();
    }
}
