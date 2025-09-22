<?php

namespace App\Jobs\d4dj;

use App\Jobs\PushDC;
use App\Models\D4DJ\D4Helpers;
use App\Models\D4DJ\D4Model;
use App\Models\D4DJ\EventRanking;
use App\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use PhpMqtt\Client\Facades\MQTT;

class UpdateEventRankings implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 1;
    public $maxTries = 1;
    public $timeout = 60 * 20;
    public $failOnTimeout = false;

    private $eventId;
    private $region;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($region)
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
        $region = $this->region;
        if (true) {
            $dir_patch = '';
            if ($region != 'tw') {
                $dir_patch = "_{$region}";
            }
            $curr_event = D4Helpers::GetCurrEventData($region);

            if ($curr_event != null) {
                $event_id = $curr_event['id'];
                $event_type = $curr_event['type'];
                $is_rave = $event_type == 7;
                try {
                    [$rankings, $updateTime] = D4Model::GetEventRanking($event_id, true, $region, $is_rave);
                } catch (\Throwable$th) {
                    return;
                }
                $db_datas = EventRanking::where([
                    'eventId' => $event_id,
                    'region' => D4Helpers::GetRegionType($region),
                ])->get();
                $normal_datas = $db_datas->keyBy(function ($item) {
                    return $item['region'] . '-' . $item['eventId'] . '-' . $item['aggregation_id'] . '-' . $item['number'] . '-' . $item['rank'];
                });
                $old_datas = $db_datas->map(function ($item, $key) {
                    return $item->replicate()->fill([
                        'created_at' => $item->created_at,
                        'updated_at' => $item->updated_at,
                    ]);
                });
                $old_data_cache = $old_datas->keyBy(function ($item) {
                    return $item['region'] . '-' . $item['eventId'] . '-' . $item['aggregation_id'] . '-' . $item['number'] . '-' . $item['rank'];
                });
                $old_data_by_uid = $old_datas->keyBy('user_id');
                $SUBS = Subscription::where([
                    'otype' => 7,
                ])->get()->groupBy('otarget');
                $LOST_RANKINGS = [];
                $aggregation_bases = collect(D4Helpers::GetEventAggregationBase($event_id, $region))->map(function ($item, $key) {
                    return D4Helpers::GetSerializationData('event_aggregation_base', $item);
                })->keyBy('id');
                foreach ($rankings as $_EventAggregationBaseKeyId => $_EventRankingData) {
                    if ($_EventAggregationBaseKeyId == "_keys") {
                        continue;
                    }
                    $FixedEventAggregationBaseKeyId = $_EventAggregationBaseKeyId;
                    $FixedEventAggregationBaseKeyVal = 0;
                    if (strstr($FixedEventAggregationBaseKeyId, '_')) {
                        $event_split = explode('_', $FixedEventAggregationBaseKeyId);
                        $FixedEventAggregationBaseKeyId = (int) $event_split[0];
                        $FixedEventAggregationBaseKeyVal = (int) $event_split[1];
                    } else {
                        $FixedEventAggregationBaseKeyId = (int) $_EventAggregationBaseKeyId;
                    }
                    foreach ($_EventRankingData[1] as $_EventRank) {
                        $EventRank = D4Helpers::GetSerializationData('event_rank', $_EventRank);

                        $unit_key = D4Helpers::GetRegionType($region) . "-{$event_id}-{$FixedEventAggregationBaseKeyId}-{$FixedEventAggregationBaseKeyVal}-" . $EventRank['rank'];
                        $old_ranking = null;
                        if (isset($normal_datas[$unit_key])) {
                            $ranking = $normal_datas[$unit_key];
                            if (isset($old_data_cache[$unit_key])) {
                                $old_ranking = $old_data_cache[$unit_key];
                            }
                        } else {
                            $ranking = new EventRanking;
                        }
                        $ranking->eventId = $event_id;
                        $ranking->aggregation_id = $FixedEventAggregationBaseKeyId;
                        $ranking->number = $FixedEventAggregationBaseKeyVal;
                        $ranking->region = D4Helpers::GetRegionType($region);
                        $ranking->point = $EventRank['point'];
                        $ranking->rank = $EventRank['rank'];
                        $ranking->user_id = $EventRank['user_profile']['id'];
                        $ranking->user_profile = $EventRank['user_profile'];
                        $ranking->save();

                        $SUB_UNIT_KEY = D4Helpers::GetRegionType($region) . '-' . $EventRank['user_profile']['id'];

                        $locale = $region == 'tw' ? 'zh-tw' : ($region == 'jp' ? 'ja-jp' : 'en');

                        $_SUB_NAME = "{$EventRank['user_profile']['nickname']} | " . __("discord.d4dj.event_ranking.update.title", [], $locale) . " #{$event_id}";
                        $_SUB_URL = base_url() . "/db/pjsk/event/{$event_id}/ranking";
                        $_SUB_TEXT = "◆";
                        $_SUB_ICON = D4Helpers::IssueCardIconUrlByProfileCard($ranking->user_profile['profile_card'], $region);
                        $_SUB_THUMBNAIL = null;
                        $_SUB_IMAGE = base_url() . "/db/d4dj/images/4{$region}/ab/event_banner/{$event_id}.png";

                        if ($old_ranking == null) {
                            $_SUB_TEXT = "◆ " . __("discord.d4dj.event_ranking.update.first_time.title", [], $locale);
                            $_SUB_TEXT .= "\n◆ " . __("discord.d4dj.event_ranking.update.first_time.rank", ["rank" => "`#{$ranking->rank}`"], $locale);
                            $_SUB_TEXT .= "\n◆ " . __("discord.d4dj.event_ranking.update.first_time.point", ["point" => "`" . number_format($ranking->point) . "`"], $locale);
                        } else {
                            if ($old_ranking->user_id == $ranking->user_id) {
                                $_SUB_TEXT = "◆ " . __("discord.d4dj.event_ranking.update.stay.title", [], $locale);
                                $_SUB_TEXT .= "\n◆ " . __("discord.d4dj.event_ranking.update.stay.rank", ["rank" => "`#{$ranking->rank}`"], $locale);
                            } else {
                                $_SUB_TEXT = "◆ " . __("discord.d4dj.event_ranking.update.new.title", [], $locale);
                                $LOST_RANKINGS[] = [$ranking->aggregation_id, $ranking->number, $old_ranking->user_id];
                                $old_user_profile = collect($old_ranking->user_profile);
                                if (isset($old_data_by_uid[$ranking->user_id])) {
                                    $rank_diff = -($ranking->rank - $old_data_by_uid[$ranking->user_id]->rank);
                                    $_SUB_TEXT .= "\n◆ " . __("discord.d4dj.event_ranking.update.new.rank_form_old.rank", ["old_rank" => "`#{$old_data_by_uid[$ranking->user_id]->rank}`", "rank" => "`#{$ranking->rank}`", "diff" => "`" . ($rank_diff >= 0 ? '+' . $rank_diff : $rank_diff) . "`"], $locale);
                                    if ($rank_diff > 0) {
                                        $_SUB_TEXT .= "\n◆ " . __("discord.d4dj.event_ranking.update.new.rank_form_old.up.rank_changed", ["username" => "`{$old_user_profile->get('nickname', 'nil')}`", "rank" => "`#{$ranking->rank}`"], $locale);
                                    } else {
                                        $_SUB_TEXT .= "\n◆ " . __("discord.d4dj.event_ranking.update.new.rank_form_old.down.rank_changed", ["old_rank" => "`#{$old_data_by_uid[$ranking->user_id]->rank}`", "rank" => "`#{$ranking->rank}`"], $locale);
                                        // $_SUB_TEXT .= "\n◆ 加油! 因為不加油的話你甚至也會失去 `#{$ranking->rank}` 唷!!";
                                    }
                                } else {
                                    $_SUB_TEXT .= "\n◆ " . __("discord.d4dj.event_ranking.update.new.rank", ["rank" => "`#{$ranking->rank}`"], $locale);
                                    $_SUB_TEXT .= "\n◆ " . __("discord.d4dj.event_ranking.update.new.rank_changed", ["username" => "`{$old_user_profile->get('nickname', 'nil')}`", "rank" => "`#{$ranking->rank}`"], $locale);
                                }
                            }
                            $_SUB_TEXT .= "\n◆ " . __("discord.d4dj.event_ranking.update.point", ["point" => "`" . number_format($ranking->point) . "`"], $locale);
                            $pt_diff = $ranking->point - $old_ranking->point;
                            if ($pt_diff > 0) {
                                $_SUB_TEXT .= "\n◆ " . __("discord.d4dj.event_ranking.update.point_changed", ["start_time" => "<t:{$old_ranking->updated_at->getTimestamp()}:R>", "end_time" => "<t:{$ranking->updated_at->getTimestamp()}:R>", "point" => "`" . number_format($pt_diff) . "`"], $locale);
                            } else {
                                // 不發送 push?
                                continue;
                                // $_SUB_TEXT .= "\n◆ 在 <t:{$old_ranking->updated_at->getTimestamp()}:R> 你總共有 `".number_format($old_ranking->point)."` 積分, 你很努力了!";
                            }
                        }

                        if (isset($aggregation_bases[$ranking->aggregation_id])) {
                            $aggregation_base_name = $aggregation_bases[$ranking->aggregation_id]['point_type_name'];
                            if ($ranking->number != 0) {
                                $aggregation_base_name .= " [D{$ranking->number}]";
                            }
                            $_SUB_TEXT = "## {$aggregation_base_name}\n{$_SUB_TEXT}";
                        } else {
                            $_SUB_TEXT = "## {$ranking->aggregation_id}\n{$_SUB_TEXT}";
                        }

                        // MQTT PUSH
                        $mqtt = MQTT::connection();
                        $mqtt->publish("gw-web/DearSakura", json_encode([
                            'name' => $_SUB_NAME,
                            'to' => "1233521224261304432",
                            'text' => $_SUB_TEXT,
                            'icon_url' => $_SUB_ICON,
                            "footer" => [
                                "text" => "Track • Event Ranking | D4DJ " . strtoupper($region),
                                "icon_url" => base_url() . "/db/d4dj/images/4tw/ab/card_icon/40220012.png",
                            ],
                            "color" => hexdec("DC9D00"),
                            "author_url" => base_url() . "/db/d4dj/{$region}/player/u/{$ranking->user_id}",
                            "thumbnail" => ["url" => $_SUB_THUMBNAIL],
                            "image" => ["url" => $_SUB_IMAGE],
                            "public_only" => true,
                        ]));
                        if (isset($SUBS[$SUB_UNIT_KEY])) {
                            foreach ($SUBS[$SUB_UNIT_KEY] as $_SUB_DATA) {
                                $mqtt->publish("gw-web/DearSakura", json_encode([
                                    'name' => $_SUB_NAME,
                                    'to' => $_SUB_DATA->ofrom,
                                    'text' => $_SUB_TEXT,
                                    'icon_url' => $_SUB_ICON,
                                    "footer" => [
                                        "text" => "Track • Event Ranking | D4DJ " . strtoupper($region),
                                        "icon_url" => base_url() . "/db/d4dj/images/4tw/ab/card_icon/40220012.png",
                                    ],
                                    "color" => hexdec("DC9D00"),
                                    "author_url" => base_url() . "/db/d4dj/{$region}/player/u/{$ranking->user_id}",
                                    "thumbnail" => ["url" => $_SUB_THUMBNAIL],
                                    "image" => ["url" => $_SUB_IMAGE],
                                    "sub_id" => $_SUB_DATA->id,
                                ]));
                                sleep(1);
                            }
                        }
                        $mqtt->disconnect();
                        sleep(5);
                    }
                }

                if ($LOST_RANKINGS) {
                    foreach ($LOST_RANKINGS as $RK_INFO) {
                        [$aggregation_id, $aggregation_number, $uid] = $RK_INFO;
                        if ($normal_datas->where([
                            'aggregation_id' => $aggregation_id,
                            'number' => $aggregation_number,
                        ])->where('user_id', $uid)->count() <= 0) {
                            $ranking = $old_data_by_uid[$uid];
                            $user_profile = collect($ranking->user_profile);
                            $_SUB_NAME = "[DEVKIT] {$user_profile->get('nickname', 'nil')} | 活動排名更新 #{$event_id}";
                            $_SUB_TEXT = "◆ 此時, `#{$ranking->rank}` 已然成為過去...";
                            $_SUB_TEXT .= "\n◆ 此刻, 你早已失去夢想 成為了荷包蛋...";
                            $_SUB_ICON = D4Helpers::IssueCardIconUrlByProfileCard($ranking->user_profile['profile_card'], $region);
                            $_SUB_THUMBNAIL = null;
                            $_SUB_IMAGE = base_url() . "/db/d4dj/images/4{$region}/ab/event_banner/{$event_id}.png";
                            $SUB_UNIT_KEY = D4Helpers::GetRegionType($region) . '-' . $uid;

                            if (isset($aggregation_bases[$aggregation_id])) {
                                $aggregation_base_name = $aggregation_bases[$aggregation_id]['point_type_name'];
                                if ($ranking->number != 0) {
                                    $aggregation_base_name .= " [D{$aggregation_number}]";
                                }
                                $_SUB_TEXT = "## {$aggregation_base_name}\n{$_SUB_TEXT}";
                            }

                            // MQTT PUSH
                            $mqtt = MQTT::connection();
                            if (isset($SUBS[$SUB_UNIT_KEY])) {
                                foreach ($SUBS[$SUB_UNIT_KEY] as $_SUB_DATA) {
                                    $mqtt->publish("gw-web/DearSakura", json_encode([
                                        'name' => $_SUB_NAME,
                                        'to' => $_SUB_DATA->ofrom,
                                        'text' => $_SUB_TEXT,
                                        'icon_url' => $_SUB_ICON,
                                        "footer" => [
                                            "text" => "Track • Event Ranking | D4DJ " . strtoupper($region),
                                            "icon_url" => base_url() . "/db/d4dj/images/4tw/ab/card_icon/40220012.png",
                                        ],
                                        "color" => hexdec("DC9D00"),
                                        "author_url" => base_url() . "/db/d4dj/{$region}/player/u/{$ranking->user_id}",
                                        "thumbnail" => ["url" => $_SUB_THUMBNAIL],
                                        "image" => ["url" => $_SUB_IMAGE],
                                        "sub_id" => $_SUB_DATA->id,
                                    ]));
                                    sleep(1);
                                }
                            }
                            $mqtt->disconnect();
                            sleep(5);
                        }
                    }
                }
            } else {
                PushDC::dispatchSync("[D4DJ][UpdateEventRankings] 活動ID為空: {$region}");
            }
        }
    }

    public function failed(\Throwable$exception)
    {
        PushDC::dispatch("[ JOB ] D4DJ UpdateEventRankings Error!\n" . $exception);
    }
}
