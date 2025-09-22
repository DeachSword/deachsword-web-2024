<?php

namespace App\Jobs\d4dj;

use App\Jobs\PushDC;
use App\Models\D4DJ\D4Helpers;
use App\Models\D4DJ\D4Model;
use App\Models\D4DJ\RaidEventRanking;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class UpdateRaidRankingData implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 1;
    public $maxTries = 1;
    public $timeout = 3000;

    private $eventId;
    private $region;
    private $regionType;
    private $RaidBossMaster;
    private $curr_raid_bosses;
    protected $is_fin;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($eventId, $region, $RaidBossMaster, $curr_raid_bosses, $is_fin = false)
    {
        $this->eventId = $eventId;
        $this->region = $region;
        $this->regionType = D4Helpers::GetRegionType($region);
        $this->RaidBossMaster = $RaidBossMaster;
        $this->curr_raid_bosses = $curr_raid_bosses;
        $this->is_fin = $is_fin;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $base_seq = 1;
        $max_seq = 1;
        if (isset($this->curr_raid_bosses["TotalDefeatCount"])) {
            $max_seq = $this->curr_raid_bosses["TotalDefeatCount"];
        }

        $db = D4Helpers::GetData4MySQL("raid_event_rankings");
        $db2 = D4Helpers::GetData4MySQL("raid_boss_hp_bonus_users");
        $qurey = [
            'eventId' => $this->eventId,
            'region' => $this->regionType,
        ];

        // V2的獲取方式
        // 同時有多隻BOSS存在
        foreach ($this->RaidBossMaster as $raidboss) {
            $base_seq = 1;
            $bossId = $raidboss['AggregationPrimaryKey'];
            $qurey_id = [
                'eventId' => $this->eventId,
                'region' => $this->regionType,
                'bossId' => $bossId,
            ];
            $db = D4Helpers::GetData4MySQL("raid_event_rankings");
            $VALID_SEQS = [];
            $ALL_VALID_SEQS = [];
            $MIN_SEQ = 1;
            $MAX_SEQ = -1;
            $MAX_SEQ2 = -1;
            $MISS_SEQ = [];
            foreach ($db->where($qurey_id)->groupBy("seq")->pluck('seq') as $vSeq) {
                $VALID_SEQS[] = $vSeq;
            }
            $db = D4Helpers::GetData4MySQL("raid_event_rankings");
            foreach ($db->where([
                'eventId' => $this->eventId,
                'region' => $this->regionType,
            ])->groupBy("seq")->pluck('seq') as $vSeq) {
                $ALL_VALID_SEQS[] = $vSeq;
            }
            if ($ALL_VALID_SEQS) {
                $MAX_SEQ2 = max($ALL_VALID_SEQS);
                // use array_diff to get the missing SEQ
                $MISS_SEQ = array_values(array_diff(range(1, $MAX_SEQ2), $ALL_VALID_SEQS));
                if ($MISS_SEQ) {
                    // PushDC::dispatchNow("[ JOB ] UpdateRaidRankingData V3\n缺少的SEQ: " . json_encode($MISS_SEQ) . "\n");
                }
            }
            if ($VALID_SEQS) {
                $MIN_SEQ = min($VALID_SEQS);
                $MAX_SEQ = max($VALID_SEQS);
            }
            $IS_MAX = false;
            $FAILED_COUNT = 0;
            $MAX_FAILED_COUNT = 15;
            $END_TIME = null;
            if (!$this->is_fin) {
                // 如果未結束, 則不從頭到尾
                if ($MAX_SEQ >= 1) {
                    $base_seq = $MAX_SEQ;
                }
            } else {
                $EVENT_DATA = D4Helpers::GetEventData($this->eventId, $this->region);
                if ($EVENT_DATA != null) {
                    $END_TIME = Carbon::createFromTimestamp($EVENT_DATA['resultAnnouncementDate']);
                }

            }

            while (!$IS_MAX) {
                if ($FAILED_COUNT >= $MAX_FAILED_COUNT) {
                    break;
                }
                if ($base_seq <= $MAX_SEQ2) {
                    if (!in_array($base_seq, $VALID_SEQS)) {
                        if (!in_array($base_seq, $MISS_SEQ)) {
                            $base_seq++;
                            continue;
                        }
                    }
                } else {
                    if ($base_seq > $max_seq) {
                        if (!$this->is_fin) {
                            $IS_MAX = true;
                            break;
                        }
                        // ?
                    }
                }

                $normal_datas = RaidEventRanking::where([
                    'eventId' => $this->eventId,
                    'region' => $this->regionType,
                ])->get();

                if ($END_TIME != null) {
                    $ALL_VALID_SEQS = [];
                    $filteredRecords = $normal_datas->filter(function ($normal_datas) use ($END_TIME) {
                        return $normal_datas->updateTime < $END_TIME;
                    });

                    foreach ($filteredRecords as $vSeq) {
                        if (!in_array($vSeq->seq, $ALL_VALID_SEQS)) {
                            $ALL_VALID_SEQS[] = $vSeq->seq;
                        }
                    }
                    if ($ALL_VALID_SEQS) {
                        $MIN_SEQ = min($ALL_VALID_SEQS);
                        $MAX_SEQ2 = max($ALL_VALID_SEQS);
                        if ($MIN_SEQ == $base_seq) {
                            $base_seq = rand($MIN_SEQ, $MAX_SEQ2);
                        } else {
                            $base_seq = $MIN_SEQ;
                        }
                    }
                }

                $normal_datas = $normal_datas->keyBy(function ($item) {
                    return $item['eventId'] . '-' . $item['bossId'] . '-' . $item['seq'] . '-' . $item['rank'];
                });

                $new_rankings = D4Model::GetRaidEventRankingData($this->region, $bossId, $base_seq, 60 * 60 * 2);

                if (isset($new_rankings['count'])) {
                    if ($new_rankings['count'] == 0) {
                        $base_seq++;
                        $FAILED_COUNT++;
                        continue;
                    }
                    if ($this->is_fin && $base_seq > $max_seq) {
                        // PushDC::dispatchNow("[ JOB ] UpdateRaidRankingData V3\n已獲取到資料: {$base_seq}/{$max_seq}({$bossId})\n");
                        // $IS_MAX = true;
                        // break;
                    }
                    $seq = $base_seq;
                    foreach ($new_rankings['data'] as $value) {
                        $BOSS_ID = $value['bossId'];
                        $SEQ = $value['seq'];
                        $RES = $value['res'];
                        $RankingInfo = $RES[0];
                        $HpBonusUsers = $RES[1];
                        foreach (array_merge($RankingInfo[1], $RankingInfo[2]) as $rank) {
                            $qurey_rk = [
                                'eventId' => $this->eventId,
                                'region' => $this->regionType,
                                'bossId' => $BOSS_ID,
                                'seq' => $SEQ,
                                'userId' => $rank[2][0],
                            ];
                            $qurey_rk2 = [
                                'point' => $rank[0],
                                'rank' => $rank[1],
                                'updateTime' => \Carbon\Carbon::now("Asia/Taipei"),
                            ];
                            $qurey_fin = array_merge($qurey_rk, $qurey_rk2);
                            $db = new RaidEventRanking;
                            $uniKey = $this->eventId . '-' . $BOSS_ID . '-' . $SEQ . '-' . $rank[1];
                            if (!isset($normal_datas[$uniKey])) {
                                $db->insert($qurey_fin);
                            } else {
                                $db->where($qurey_rk)->update($qurey_fin);
                            }
                        }
                        foreach ($HpBonusUsers as $HpBonusUser) {
                            $qurey_rk = [
                                'eventId' => $this->eventId,
                                'region' => $this->regionType,
                                'bossId' => $bossId,
                                'seq' => $seq,
                                'userId' => $HpBonusUser[1][0],
                            ];
                            $qurey_rk2 = [
                                'HpBonusId' => $HpBonusUser[0],
                                'ReachingTime' => \Carbon\Carbon::createFromTimestamp($HpBonusUser[2], "Asia/Taipei"),
                                'updateTime' => \Carbon\Carbon::now("Asia/Taipei"),
                            ];
                            $qurey_fin = array_merge($qurey_rk, $qurey_rk2);
                            $db2 = D4Helpers::GetData4MySQL("raid_boss_hp_bonus_users");
                            if (!$db2->where($qurey_rk)->exists()) {
                                $db2->insert($qurey_fin);
                            } else {
                                $db2->where($qurey_rk)->update($qurey_fin);
                            }
                        }
                        $seq++;
                    }
                    $base_seq++;
                } else {
                    $IS_MAX = true;
                    break; // 退出查詢
                }
            }
        }
        return;

        // V1的獲取方式
        foreach ($this->RaidBossMaster as $raidboss) {
            $bossId = $raidboss['AggregationPrimaryKey'];
            $new_rankings = D4Model::GetRaidEventRankingData($this->region, $bossId, $base_seq, 60 * 10);
            if (isset($new_rankings['count'])) {
                $seq = $base_seq;
                foreach ($new_rankings['data'] as $value) {
                    if ($seq > $max_seq) {
                        if (!$this->is_fin) {
                            break;
                        }
                        PushDC::dispatchSync("[ JOB ] UpdateRaidRankingData\n由於已是成績上傳時間外, 故讀取最後一波敵人討伐紀錄: { $seq }\n");
                    }
                    $BOSS_ID = $value['bossId'];
                    $SEQ = $value['seq'];
                    $RES = $value['res'];
                    $RankingInfo = $RES[0];
                    $HpBonusUsers = $RES[1];
                    foreach (array_merge($RankingInfo[1], $RankingInfo[2]) as $rank) {
                        $qurey_rk = [
                            'eventId' => $this->eventId,
                            'region' => $this->regionType,
                            'bossId' => $BOSS_ID,
                            'seq' => $SEQ,
                            'userId' => $rank[2][0],
                        ];
                        $qurey_rk2 = [
                            'point' => $rank[0],
                            'rank' => $rank[1],
                            'updateTime' => \Carbon\Carbon::now("Asia/Taipei"),
                        ];
                        $qurey_fin = array_merge($qurey_rk, $qurey_rk2);
                        $db = D4Helpers::GetData4MySQL("raid_event_rankings");
                        if (!$db->where($qurey_rk)->exists()) {
                            $db->insert($qurey_fin);
                        } else {
                            $db->where($qurey_rk)->update($qurey_fin);
                        }
                    }
                    foreach ($HpBonusUsers as $HpBonusUser) {
                        $qurey_rk = [
                            'eventId' => $this->eventId,
                            'region' => $this->regionType,
                            'bossId' => $bossId,
                            'seq' => $seq,
                            'userId' => $HpBonusUser[1][0],
                        ];
                        $qurey_rk2 = [
                            'HpBonusId' => $HpBonusUser[0],
                            'ReachingTime' => \Carbon\Carbon::createFromTimestamp($HpBonusUser[2], "Asia/Taipei"),
                            'updateTime' => \Carbon\Carbon::now("Asia/Taipei"),
                        ];
                        $qurey_fin = array_merge($qurey_rk, $qurey_rk2);
                        $db2 = D4Helpers::GetData4MySQL("raid_boss_hp_bonus_users");
                        if (!$db2->where($qurey_rk)->exists()) {
                            $db2->insert($qurey_fin);
                        } else {
                            $db2->where($qurey_rk)->update($qurey_fin);
                        }
                    }
                    $seq++;
                }
                $base_seq = $seq;
            } else {
                break; // 退出查詢
            }
        }
    }
}
