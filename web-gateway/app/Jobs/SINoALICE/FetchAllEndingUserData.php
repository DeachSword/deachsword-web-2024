<?php

namespace App\Jobs\SINoALICE;

use App\Jobs\PushDC;
use App\Models\SINoALICE\AliceModel;
use App\Models\SINoALICE\AliceProfile;
use App\Models\SINoALICE\EndingClearPlayer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class FetchAllEndingUserData implements ShouldQueue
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
        $failed_ids = [];
        $failed_data_ids = [];
        $playerIds = EndingClearPlayer::all(['userId'])->pluck('userId');
        if($playerIds){
            foreach ($playerIds as $playerId) {
                $state = AliceProfile::where([
                    "userId" => $playerId,
                ]);
                if ($state->exists()) {
                    continue;
                    // 跳過存在的紀錄
                }
                $profile_target_data = AliceModel::reqApi($this->region, "get_profile_target_data/{$playerId}");
                
                if($profile_target_data){
                    $profile_target_data = json_decode($profile_target_data, true);
                    if (isset($profile_target_data['userId'])) {
                        $c_keys = ['userId', 'userName', 'level', 'currentUserTitleMstId', 'userTitleDataList', 'currentJobMstId', 'currentCharacterMstId', 'playerId', 'comment', 'guildDataId', 'guildName', 'gvgWin', 'gvgLose', 'totalPower', 'attackTotalPower', 'defenceTotalPower', 'magicAttackTotalPower', 'magicDefenceTotalPower', 'questSpReductionLevel', 'gvgSpReductionLevel', 'maxHp', 'appealWeaponCardMstId', 'appealNightmareCardMstId', 'baseCharacterMstId', 'bestTotalPower'];
                        $state = AliceProfile::where([
                            "userId" => $profile_target_data['userId'],
                        ]);
                        if ($state->exists()) {
                            $table = $state->first();
                            $needUpdate = false;
                            foreach ($c_keys as $ckey) {
                                if($table->{$ckey} != $profile_target_data[$ckey]){
                                    $needUpdate = true;
                                    break;
                                }
                            }
                            if(!$needUpdate){
                                continue;
                            }
                        }else{
                            $table = new AliceProfile;
                        }
                        $table->userId = $profile_target_data['userId'];
                        $table->userName = $profile_target_data['userName'];
                        $table->level = $profile_target_data['level'];
                        $table->currentUserTitleMstId = $profile_target_data['currentUserTitleMstId'];
                        $table->userTitleDataList = $profile_target_data['userTitleDataList'];
                        $table->currentJobMstId = $profile_target_data['currentJobMstId'];
                        $table->currentCharacterMstId = $profile_target_data['currentCharacterMstId'];
                        $table->playerId = $profile_target_data['playerId'];
                        $table->comment = $profile_target_data['comment'];
                        $table->guildDataId = $profile_target_data['guildDataId'];
                        $table->guildName = $profile_target_data['guildName'];
                        $table->gvgWin = $profile_target_data['gvgWin'];
                        $table->gvgLose = $profile_target_data['gvgLose'];
                        $table->totalPower = $profile_target_data['totalPower'];
                        $table->attackTotalPower = $profile_target_data['attackTotalPower'];
                        $table->defenceTotalPower = $profile_target_data['defenceTotalPower'];
                        $table->magicAttackTotalPower = $profile_target_data['magicAttackTotalPower'];
                        $table->magicDefenceTotalPower = $profile_target_data['magicDefenceTotalPower'];
                        $table->questSpReductionLevel = $profile_target_data['questSpReductionLevel'];
                        $table->gvgSpReductionLevel = $profile_target_data['gvgSpReductionLevel'];
                        $table->maxHp = $profile_target_data['maxHp'];
                        $table->appealWeaponCardMstId = $profile_target_data['appealWeaponCardMstId'];
                        $table->appealNightmareCardMstId = $profile_target_data['appealNightmareCardMstId'];
                        $table->baseCharacterMstId = $profile_target_data['baseCharacterMstId'];
                        $table->bestTotalPower = $profile_target_data['bestTotalPower'];
                        $table->save();
                    } else {
                        $failed_data_ids[] = $playerId;
                    }
                } else {
                    $failed_ids[] = $playerId;
                }
            }
        }

        if($failed_ids || $failed_data_ids){
            PushDC::dispatchSync("[FetchAllEndingUserData] 無法獲取資料: ```json\n" . json_encode($failed_ids) . "\n```\n\n```json\n" . json_encode($failed_data_ids) . "\n```");
        }
    }
}
