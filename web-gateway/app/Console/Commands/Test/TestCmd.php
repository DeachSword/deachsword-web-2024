<?php
namespace App\Console\Commands\Test;

use App\Jobs\FetchInternalApi;
use App\Jobs\SINoALICE\FetchAllEndingUserData;
use App\Jobs\SINoALICE\FetchEndingData;
use App\Models\D4DJ\D4Helpers;
use App\Models\D4DJ\D4Model;
use App\Models\pjsk\ContestEnemy;
use App\Models\pjsk\ContestWave;
use App\Models\pjsk\PackFormatters\SekaiPackHelper;
use App\Models\pjsk\PjskMstCache;
use App\Models\pjsk\ProjectSekai;
use App\Models\pjsk\SekaiHelper;
use App\Models\Rollout;
use App\Models\Subscription;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use PhpMqtt\Client\Facades\MQTT;

class TestCmd extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test-cmd:run';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '測試用';

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $bondsHonors = ProjectSekai::getMasterData('bondsHonors')->keyBy('id');
        print_r($bondsHonors->count());
    }
}
