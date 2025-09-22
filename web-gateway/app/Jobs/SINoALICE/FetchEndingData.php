<?php

namespace App\Jobs\SINoALICE;

use App\Jobs\PushDC;
use App\Models\SINoALICE\AliceModel;
use App\Models\SINoALICE\EndingClearPlayer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class FetchEndingData implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private $region;
    private $mstTables;
    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(string $region)
    {
        $this->region = $region;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {

        $pageNo = 1;
        $maxPageNo = 1204;
        $clearPlayerCount = 0;

        $lastClearNumber = EndingClearPlayer::max('clearNumber');
        $pageNo = floor($lastClearNumber / 20);

        while (true) {
            $ending_user_data = AliceModel::reqApi($this->region, "get_ending_user_data_list/{$pageNo}");
            if ($ending_user_data) {
                $ending_user_data = json_decode($ending_user_data, true);
                if (isset($ending_user_data['payload'])) {
                    $ending_user_data = $ending_user_data['payload'];
                    if (isset($ending_user_data['clearPlayerList'])) {
                        if ($ending_user_data['clearPlayerList']) {
                            foreach ($ending_user_data['clearPlayerList'] as $ud) {
                                $state = EndingClearPlayer::where([
                                    "userId" => $ud['userId'],
                                    "playerId" => $ud['playerId'],
                                    "userName" => $ud['userName'],
                                    "guildName" => $ud['guildName'],
                                    "clearNumber" => $ud['clearNumber'],
                                    "bestLevel" => $ud['bestLevel'],
                                    "bestTotalPower" => $ud['bestTotalPower'],
                                    "characterMstId" => $ud['characterMstId'],
                                    "multipleCharacterMstId" => $ud['multipleCharacterMstId'],
                                ]);
                                $state = $state->exists();
                                if (!$state) {
                                    $table = new EndingClearPlayer;
                                    $table->userId = $ud['userId'];
                                    $table->playerId = $ud['playerId'];
                                    $table->userName = $ud['userName'];
                                    $table->guildName = $ud['guildName'];
                                    $table->clearNumber = $ud['clearNumber'];
                                    $table->bestLevel = $ud['bestLevel'];
                                    $table->bestTotalPower = $ud['bestTotalPower'];
                                    $table->characterMstId = $ud['characterMstId'];
                                    $table->multipleCharacterMstId = $ud['multipleCharacterMstId'];
                                    $table->save();
                                }
                                $clearPlayerCount++;
                            }
                        } else {
                            // 最後一頁
                            break;
                        }
                        $pageNo++;
                    } else {
                        PushDC::dispatchSync("[FetchEndingData] 無效資料: ```json\n" . json_encode($ending_user_data) . "\n```");
                        break;
                    }
                } else {
                    PushDC::dispatchSync("[FetchEndingData] 無效資料: ```json\n" . json_encode($ending_user_data) . "\n```");
                    break;
                }

            } else {
                PushDC::dispatchSync("[FetchEndingData] 無法獲取資料!");
                break;
            }
        }
    }
}
