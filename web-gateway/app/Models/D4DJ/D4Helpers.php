<?php

namespace App\Models\D4DJ;

use App\Jobs\PushDC;
use App\Models\EncV4;
use App\Models\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use MessagePack\MessagePack;

class D4Helpers extends Model
{

    public static function GenerateMemberTrendDivById($MemberTrendId)
    {
        $Region = request()->route('region');
        $res = '<!-- Rave角色趨勢表示 -->
        <div class="col">
            <img data-src="' . base_url() . '/db/d4dj/images/4' . $Region . '/ab/rave_trend_icon/' . $MemberTrendId . '.png' . '" class="lazy img-fluid" style="width:42px;">
        </div>';
        return $res;
    }

    public static function GenerateRaidBossDiv(array $RaidBoss, $type = "raid_room_banner")
    {
        $Region = request()->route('region');
        $character_id = $RaidBoss['AggregationPrimaryKey'];
        $res = '<!-- 突襲角色表示 -->
        <div class="col">
            <img data-src="' . base_url() . '/db/d4dj/images/4' . $Region . '/ab/' . $type . '/' . $character_id . '.png' . '" class="lazy img-fluid">
        </div>';
        return $res;
    }

    public static function GenerateRaidBossBigDivById($RaidBossId)
    {
        $Region = request()->route('region');
        $character_id = $RaidBossId;
        $res = '<!-- 突襲角色大型橫幅表示 -->
        <div class="col">
            <img data-src="' . base_url() . '/db/d4dj/images/4' . $Region . '/ab/raid_boss_result/' . $character_id . '.png' . '" class="lazy img-fluid">
        </div>';
        return $res;
    }

    public static function GenerateCharacterCard(array $character)
    {
        $Region = request()->route('region');
        $character_id = $character[0];
        $res = '<!-- 人物列表物件表示 -->
        <div class="card text-white bg-dark mx-0 mx-sm-1 h-100" style="width: auto;">
            <img data-src="' . base_url() . '/db/d4dj/images/4' . $Region . '/ab/chara_ficon/' . $character_id . '.png' . '" class="lazy img-fluid">
            <div class="card-body d-flex flex-column">
                <h5 class="card-title">' . $character[1] . '</h5>
                <p class="card-text text-end text-muted" style="flex-grow: 1;">
                ' . $character[6] . ' <br/>
                </p>
                <div id="characters-' . $character_id . '-favourite" class=""></div>
            </div>
        </div>';
        return $res;
    }

    public static function GenerateHonorDivById($HonorId)
    {
        $Region = request()->route('region');
        return '<!-- 稱號表示 -->
        <div class="card text-white bg-dark">
            <img data-src="' . base_url() . '/db/d4dj/images/4' . $Region . '/ab/honor/' . $HonorId . '.png' . '" class="lazy img-fluid" style="">
        </div>';
    }

    public static function GenerateMusicDivById($MusicId, $DsAudioPlayer = false)
    {
        [$music_master, $musics_table] = D4Model::GetMstV2("music_master");
        foreach ($music_master as $music) {
            $ser = D4Helpers::GetSerializationData('music_master', $music);
            if ($ser['id'] == $MusicId) {
                return self::GenerateMusicDiv($music, $DsAudioPlayer);
            }
        }
        return null;
    }

    public static function GenerateMusicDiv($MusicData, $DsAudioPlayer = false)
    {
        $ser = D4Helpers::GetSerializationData('music_master', $MusicData);
        $misic_id = $MusicData[0];
        $misic_name = $MusicData[1];
        $misic_unit = self::GetDJUnitTypeName($MusicData[8]);
        $StartDate = $MusicData[13];
        $EndDate = $MusicData[14];
        $isHidden = $MusicData[17];
        $nowTime = self::GetNowTime();
        $music_chart_div = '';
        foreach (self::GetMusicCharts($misic_id) as $chart) {
            $music_chart_div .= self::GetMusicChartName($chart);
        }
        $music_chart_div = '<!-- 音樂難度表示 -->
        <div class="align-self-end">
            ' . $music_chart_div . '
        </div>';
        $music_title_badge = '';
        $music_coming_time = '';
        $misic_name_col_size = 12;
        if ($isHidden) {
            $music_title_badge .= '<span class="badge rounded-pill bg-secondary">' . __('d4dj.music-div--hidden') . '</span>';
            $misic_name_col_size = 9;
        }
        if ($nowTime < $StartDate) {
            $music_title_badge .= '<span class="badge rounded-pill bg-danger">' . __('d4dj.music-div--not-yet') . '</span>';
            $sTime = date_create(date('Y/m/d H:i:s', $StartDate));
            $nTime = date_create(date('Y/m/d H:i:s', $nowTime));
            $diff = (array) date_diff($nTime, $sTime);
            $coming_time = '';
            if ($diff['days'] > 0) {
                $coming_time = __('d4dj.music-div--rc-time.day', [
                    'time' => $diff['days'],
                ]);
                $coming_time = __('d4dj.music-div--rc-time.com', [
                    'time' => $coming_time,
                ]);
            } else if ($diff['h'] > 0) {
                $coming_time = __('d4dj.music-div--rc-time.hr', [
                    'time' => $diff['h'],
                ]);
                $coming_time = __('d4dj.music-div--rc-time.com', [
                    'time' => $coming_time,
                ]);
            } else if ($diff['i'] > 0) {
                $coming_time = __('d4dj.music-div--rc-time.min', [
                    'time' => $diff['i'],
                ]);
                $coming_time = __('d4dj.music-div--rc-time.com', [
                    'time' => $coming_time,
                ]);
            } else {
                $coming_time = __('d4dj.music-div--rc-time.oth');
            }
            $music_coming_time = '<div class="">
            <div class="text-end p-2">
                <span data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-html="true" title="" data-bs-original-title="' . date('Y/m/d H:i:s', $StartDate) . '">
                    <i class="far fa-clock"></i> ' . $coming_time . '
                </span>
                </div>
            </div>';
            $misic_name_col_size = 9;
        }
        $audioPlayerClass = '';
        $audioPlayClass = '';
        $audioPlayProgressDiv = '';
        $audioData = '';
        if ($DsAudioPlayer && self::GetNowTime() >= $ser['startDate'] && self::GetNowTime() <= $ser['endDate']) {
            $audioPlayerClass = ' js-audio--player';
            $audioPlayClass = ' js-audio--play';
            $audioData = ' data-audio-url="' . base_url() . '/db/d4dj/images/4' . request()->route('region') . '/cri/preview/' . $misic_id . '.wav' . '"';
            $audioPlayProgressDiv = '<div class="music-div-container">
                <div class="circular-progress circular-progress--jacket">
                    <div class="music-div__play">
                        <span class="play-button"></span>
                    </div>
                    <div class="circular-progress__slice">
                        <div class="circular-progress__circle"></div>
                        <div class="circular-progress__circle circular-progress__circle--fill"></div>
                    </div>
                </div>
            </div>';
        }
        return '<!-- 音樂表示 -->
        <div class="card text-white bg-dark h-100' . $audioPlayerClass . '"' . $audioData . '>
            <div class="card-header col">
                <div class="row justify-content-between align-items-center h-100">
                    <div class="col-auto px-1">
                        ' . $misic_name . '
                    </div>
                    <div class="col-auto p-0 ms-auto">
                    ' . $music_title_badge . '
                    </div>
                </div>
            </div>
            <div class="' . $audioPlayClass . '">
                ' . self::IssueMusicJacket($misic_id) . '
                ' . $audioPlayProgressDiv . '
            </div>
            <div class="p-1 d-flex flex-column">
                ' . $music_chart_div . '
                ' . ($music_coming_time == '' ? '<div class="align-self-end pt-2">
                    <a class="btn btn-outline-primary" href="' . route('db.d4dj.web.music.detail', ['region' => request()->route('region'), 'musicId' => $misic_id]) . '">
                        ' . __('d4dj.music-div--goto-detail') . '
                    </a>
                </div>
                ' : $music_coming_time) . '
            </div>
        </div>';
    }

    public static function GenerateRewardIconDiv($RewardCategory, $RewardId, $RewardCount)
    {
        $Region = request()->route('region');
        $DisplayAmount = '<!-- 物品數量資訊 -->
        <div class="position-absolute bottom-0 end-0 rounded-circle" style="">
            <div class="bg-dark rounded px-2">
                x' . $RewardCount . '
            </div>
        </div>
        ';
        $img_url = null;
        $img_div = null;
        switch ($RewardCategory) {
            case 1:
                $img_url = base_url() . '/db/d4dj/images/4' . $Region . '/ab/stock_icon/' . $RewardId . '.png';
                break;
            case 2:
                $img_div = self::IssueCardIconByCardId($RewardId);
                $DisplayAmount = '';
                break;
            case 3:
                // ClubItem
                $img_div = self::IssueClubItemIconById($RewardId);
                break;
            case 5:
                $img_url = base_url() . '/db/d4dj/images/4' . $Region . '/ab/stamp/' . $RewardId . '.png';
                $DisplayAmount = '';
                break;
            case 6:
                $img_url = base_url() . '/db/d4dj/images/4' . $Region . '/ab/honor/' . $RewardId . '.png';
                $DisplayAmount = '';
                break;
            default:
                return '<!-- 報酬表示 -->
                <div class="card text-white bg-dark">
                    (未知: ' . $RewardCategory . ')
                </div>';
        }
        if (!empty($img_url)) {
            $img_div = '<img data-src="' . $img_url . '" class="lazy img-fluid" style="">';
        }
        return '<!-- 報酬表示 -->
        <div class="card text-white bg-dark">
            ' . $img_div . '
            ' . $DisplayAmount . '
        </div>';
    }

    public static function GenerateCardDiv(array $card, $hiddenLikeBtn = false, $forJs = true, $hiddenStatus = false)
    {
        $Region = request()->route('region');
        $card_ser_data = self::GetSerializationData('card_master', $card);
        $card_id = $card_ser_data['id'];
        $character_id = $card_ser_data['CharacterPrimaryKey'];
        $character_name = self::GetCharacterNameById($character_id);
        $card_name = $character_name . '[' . $card_ser_data['name'] . ']';
        $character_ability_data = $card_ser_data['maxParameters'];
        $StartDate = $card_ser_data['startDate'];
        $character_ability = self::GetCardAbilityByData($character_ability_data);
        $NowDate = self::GetNowTime();
        $coming_text = '';
        $like_btn = '';
        if ($NowDate < $StartDate) {
            $coming_text = '<div class="text-end">
                <span class="badge bg-danger" data-bs-toggle="tooltip" data-bs-placement="bottom" title="' . __('d4dj.card-div_not-yet_time', ['date' => date('Y/m/d H:i:s', $StartDate)]) . '">' . __('d4dj.card-div_not-yet') . '</span>
            </div>';
        }
        if (!$hiddenLikeBtn) {
            $like_btn = '
            <div id="cards-' . $card_id . '-favourite" class="btn btn-primary disabled">
                <span class="fas fa-heart"></span> <span name="favourite-count">0</span>
            </div>';
        }
        $_classId = "";
        $_className = "";
        if ($forJs) {
            $_className = "card-list--div ";
            $_classId = 'id="cards-' . $card_id . '-body"';
        }
        $statusDiv = '';
        if (!$hiddenStatus) {
            $statusDiv = '
            <div style="background-color: #ff6e6e;">' . __('d4dj.card-detail_ability-h') . ' <span class="card-list--div-body_info--a-h">' . $character_ability[0] . '</span></div>
            <div style="background-color: #3d5ab9;">' . __('d4dj.card-detail_ability-t') . ' <span class="card-list--div-body_info--a-t">' . $character_ability[1] . '</span></div>
            <div style="background-color: #a9a93a;">' . __('d4dj.card-detail_ability-p') . ' <span class="card-list--div-body_info--a-p">' . $character_ability[2] . '</span></div>
            <div style="background-color: #4f9bb5;">' . __('d4dj.card-detail_ability-a') . ' ' . array_sum($character_ability) . '</div>
            <div name="card-star" class="d-none">' . $card_ser_data['RarityPrimaryKey'] . '</div>
            <div name="card-type" class="d-none">' . $card_ser_data['AttributePrimaryKey'] . '</div>';
        }
        $res = '<!-- 成員列表物件表示 -->
        <div class="' . $_className . 'card text-white bg-dark mx-0 mx-sm-1 mb-3 h-100" style="width: auto;" ' . $_classId . '>
            ' . self::IssueCardIcon($card) . '
            <div class="col" style="padding: 0.5rem 1rem 0;">
                <h5 class="card-title h-100">' . $card_name . '</h5>
            </div>
            <div class="card-list--div-body_info card-body row gx-0 gx-md-4 pb-3 pb-md-1" style="flex: 0;padding-top: unset;">
                ' . $statusDiv . '
                ' . $like_btn . '
                ' . $coming_text . '
            </div>
        </div>';
        return $res;
    }

    public static function GenerateGachaDiv(array $gacha)
    {
        $Region = request()->route('region');
        if (isset($gacha['id'])) {
            $sdata = $gacha;
        } else {
            $sdata = self::GetSerializationData('gacha_master', $gacha);
        }
        $gacha_id = $sdata['id'];
        $gacha_name = $sdata['name'];
        $StartDate = $sdata['startDate'];
        $EndDate = $sdata['endDate'];
        $NowDate = self::GetNowTime();
        $coming_text = '';
        $time_text = '';
        if ($NowDate < $StartDate) {
            $coming_text = '<div class="text-end">
                <span class="badge bg-danger" data-bs-toggle="tooltip" data-bs-placement="bottom" title="預計於 ' . date('Y/m/d H:i:s', $StartDate) . ' 解放">暫未解放</span>
            </div>';
        } else {
            if ($NowDate > $EndDate) {
                $time_text = '<div class="text-end">
                    <span class="badge bg-light text-dark">已結束</span>
                </div>';
            } else if ($EndDate == 4117996800) {
                $time_text = '<div class="text-end">
                    <span class="badge bg-light text-dark">無期限</span>
                </div>';
            } else {
                $time_text = '<div class="text-end">
                    <span class="badge bg-primary" data-bs-toggle="tooltip" data-bs-placement="bottom" title="至 ' . date('Y/m/d H:i:s', $EndDate) . ' 為止">舉辦中</span>
                </div>';
            }
        }
        $res = '<!-- 轉蛋物件表示 -->
        <a href="' . route('db.d4dj.web.gachas.detail', ['region' => $Region, 'gachaId' => $gacha_id]) . '"
            class="a-wrap h-100">
            <div class="card text-white bg-dark mb-3 h-100" style="width: auto;">
                <img data-src="' . base_url() . '/db/d4dj/images/4' . $Region . '/ab/gacha_banner/' . $gacha_id . '.png' . '" class="lazy img-fluid w-100 p-2" style="">
                <div class="card-body d-flex flex-column">
                    <h5 class="card-title">' . $gacha_name . '</h5>
                    <p class="card-text text-end text-muted" style="flex-grow: 1;">
                    </p>
                    ' . $coming_text . '
                    ' . $time_text . '
                </div>
            </div>
        </a>';
        return $res;
    }

    public static function GenerateUserProfileBar(array $UserProfile)
    {
        $UserId = $UserProfile[0];
        $PlayerId = $UserProfile[1];
        $Nickname = $UserProfile[2];
        $Level = $UserProfile[3];
        $Honors = $UserProfile[4];
        $Comment = $UserProfile[5];
        $ProfileCard = $UserProfile[6];
        $HighScoreRating = $UserProfile[7];
        //$LastLoginAt = $UserProfile[9];
        $DisplayHonors = '';
        if (isset($Honors)) {
            foreach ($Honors as $honorId) {
                $DisplayHonors .= '<div class="col">' . self::GenerateHonorDivById($honorId) . '</div>';
            }
        }
        $DisplayHonors = '<!-- 用戶稱號表示 -->
        <div class="container">
            <div class="row g-0 row-cols-2 row-cols-sm-1 row-cols-lg-2 row-cols-xl-1">
                ' . $DisplayHonors . '
            </div>
        </div>';
        $res = '<!-- 用戶橫幅表示 -->
        <div class="player-detail--d4-player-info" style="
        flex-direction: row;
    ">
            <div class="player-detail--d4-player-info__item" style="
            width: 35%;">
                <div>
                ' . self::IssueCardIconByCardId($ProfileCard[0], $ProfileCard[1][0], $ProfileCard[2], $ProfileCard[3][0], $ProfileCard[4], $ProfileCard[7]) . '
                </div>
            </div>
            <div class="player-detail--d4-player-info__item" style="flex: 1.5;">
                <div style="text-transform: none;padding: 10px 0;margin: 0;display: flex;align-items: center;flex-wrap: wrap;">
                    <span style="
                    font-size: 1.5rem;
                    font-weight: 300;
                    margin-bottom: -10px;"><a href="' . route('db.d4dj.web.player.detail', [
            'region' => request()->route('region'),
            'userId' => $UserId,
        ]) . '">' . htmlentities($Nickname) . '</a></span>
                </div>
                <div style="
                font-size: 12px;
                display: grid;
                grid-template-columns: auto 1fr;
                grid-gap: 2px 10px;
                margin: 15px 0;">
                    <span>
                    ' . __('d4dj.player-detail--player-info.lv') . '
                    </span>
                    <strong>' . $Level[0] . '</strong>
                    <span>' . __('d4dj.player-detail--player-info.comment') . '
                    </span>
                    <pre class="text-dark" style="padding: 0 0 0 5px;margin: 0;">' . htmlentities($Comment) . '</pre>
                </div>


            </div>
        </div>';
        return $res;
    }

    public static function GetEventData($eventId, $region)
    {
        [$EventMsts, $EventMsts_table] = D4Model::GetMstV2("event_master", $region);
        foreach ($EventMsts as $event) {
            $serializeData = self::GetSerializationData('event_master', $event);
            if ($serializeData['id'] == $eventId) {
                return $serializeData;
            }
        }
        return null;
        $StartDate = $serializeData['startDate'];
        $ReceptionCloseDate = $serializeData['startDate'];
        $RankFixStartDate = $serializeData['rankFixStartDate'];
        $ResultAnnouncementDate = $serializeData['resultAnnouncementDate'];
        $EndDate = $serializeData['endDate'];

    }

    public static function GenerateEventBannerDiv(array $event, $showInfo = false)
    {
        $Region = request()->route('region');
        $nowTime = self::GetNowTime();
        $serializeData = self::GetSerializationData('event_master', $event);
        $event_id = $serializeData['id'];
        $event_name = $serializeData['name'];
        $EventType = $serializeData['type'];
        $StartDate = $serializeData['startDate'];
        $ReceptionCloseDate = $serializeData['startDate'];
        $RankFixStartDate = $serializeData['rankFixStartDate'];
        $ResultAnnouncementDate = $serializeData['resultAnnouncementDate'];
        $EndDate = $serializeData['endDate'];
        $IsD4FesStory = $serializeData['isD4FesStory'];
        $event_specific_bonus_master = self::GetEventSpecificBonus($event_id, $Region);
        $event_status = 0;
        if ($nowTime >= $StartDate) {
            if ($nowTime < $EndDate) {
                $event_status = 1;
            } else {
                $event_status = 2;
            }
        }
        $StartDate = date('Y/m/d H:i:s', $event[3]);
        $ReceptionCloseDate = date('Y/m/d H:i:s', $event[4]);
        $RankFixStartDate = date('Y/m/d H:i:s', $event[5]);
        $ResultAnnouncementDate = date('Y/m/d H:i:s', $event[6]);
        $EndDate = date('Y/m/d H:i:s', $event[7]);
        $DisplayEventStatusText = [
            '<span class="text-muted">' . __('d4dj.event-info--not-start-yet') . '</span>',
            '<span class="text-success">' . __('d4dj.event-info--start-now') . '</span>',
            '<span class="text-danger">' . __('d4dj.event-info--ended') . '</span>',
        ][$event_status];
        $DisplayEventDateMoreInfoText = '<!-- 活動時程詳細資訊表示 -->
        <strong class="">
            <span class="text-danger">' . __('d4dj.event-info--ranking-close-date') . ': ' . $ReceptionCloseDate . '</span><br/>
            ' . __('d4dj.event-info--ranking-final-display-date') . ': ' . $RankFixStartDate . '<br/>
            ' . __('d4dj.event-info--result-announcement-date') . ': ' . $ResultAnnouncementDate . '<br/>
        </strong>';
        $DisplayEventD4StoryInfoText = ($IsD4FesStory ? '<p class="card-text ps-3">' . __('d4dj.event-info--is-fes-story') . '</p>' : '');
        $DisplayEventInfoText = '<!-- 活動詳細資訊表示 -->
        <p class="card-text ps-3">
        ' . __('d4dj.event-info--event-start-date') . ': ' . $StartDate . '<br/>
            ' . ($event_status == 1 ? $DisplayEventDateMoreInfoText : '') . '
            ' . __('d4dj.event-info--event-close-date') . ': ' . $EndDate . '
            ' . ($IsD4FesStory ? "<br/>" . __('d4dj.event-info--is-fes-story') : '') . '
        </p>';
        $DisplayEventSpecificBonus = '';
        if ($event_specific_bonus_master != null) {
            $CharacterIds = $event_specific_bonus_master[1];
            $AttributeId = $event_specific_bonus_master[2];
            $CharacterMatchPointBonusValue = $event_specific_bonus_master[3];
            $AttributeMatchPointBonusValue = $event_specific_bonus_master[4];
            $AllMatchPointBonusValue = $event_specific_bonus_master[5];
            $CharacterMatchParameterBonusPrimaryKey = $event_specific_bonus_master[6];
            $AttributeMatchParameterBonusPrimaryKey = $event_specific_bonus_master[7];
            $AllMatchParameterBonusPrimaryKey = $event_specific_bonus_master[8];
            $EventPointParameterBonusId = $event_specific_bonus_master[9];
            $EventPointParameterBonusRate = $event_specific_bonus_master[10];
            $EventSpecificBonusCardsDiv = '';
            foreach ($CharacterIds as $cid) {
                foreach (self::GetCardDataByOptions($AttributeId, $cid) as $cdata) {
                    $EventSpecificBonusCardsDiv .= '<div class="col">' . self::IssueCardIcon($cdata) . '</div>';
                    if ($AttributeId == 0) {
                        break;
                    }

                }
            }
            $DisplayEventSpecificBonusRate = '';
            if ($AttributeMatchPointBonusValue > 0) {
                $card_type_name = self::GetCardTypeNameById($AttributeId);
                $cardTypeFrame = '<div class="col">
                    <img data-src="' . base_url() . '/db/d4dj/images/ab/_/CharaIcon_TypeIcon_' . $card_type_name . '.png' . '" class="lazy img-fluid" style="">
                </div>';
                $DisplayEventSpecificBonusRate .= '<div class="row g-0 row-cols-2">
                    <div class="col-8 col-sm-9 col-lg-6 col-xl-4">
                        <div class="row g-0 row-cols-4">' . $cardTypeFrame . '</div>
                    </div>
                    <div class="col-4 col-sm-3 my-auto">
                        +' . $AttributeMatchPointBonusValue . '%
                    </div>
                </div>';
            }
            if ($CharacterMatchPointBonusValue > 0) {
                $charaIcons = '';
                foreach ($CharacterIds as $cid) {
                    $charaName = self::GetCharacterNameById($cid);
                    $charaIcons .= '<div class="col" data-bs-toggle="tooltip" data-bs-placement="bottom" title="' . $charaName . '">
                        <img data-src="' . base_url() . '/db/d4dj/images/4' . request()->route('region') . '/ab/chara_icon/' . $cid . '.png' . '" class="lazy img-fluid" style="">
                    </div>';

                }
                $DisplayEventSpecificBonusRate .= '<div class="row g-0 row-cols-2">
                    <div class="col-8 col-sm-9 col-lg-6 col-xl-4">
                        <div class="row g-0 row-cols-4">' . $charaIcons . ' </div>
                    </div>
                    <div class="col-4 col-sm-3 my-auto">
                        +' . $CharacterMatchPointBonusValue . '%
                    </div>
                </div>';
            }
            if (!empty($DisplayEventSpecificBonusRate)) {
                $EventSpecificBonusCardsDiv = '';
                $DisplayEventSpecificBonus = '<!-- 活動特殊加成資訊表示 -->
                ' . $DisplayEventSpecificBonusRate . '
                <div class="row g-0 row-cols-6">
                    ' . $EventSpecificBonusCardsDiv . '
                </div>';
            }
        }
        $event_banner = '<img data-src="' . base_url() . '/db/d4dj/images/4' . request()->route('region') . '/ab/event_banner/' . $event_id . '.png' . '" class="lazy img-fluid" style="">';
        $res = '<!-- 活動Banner表示 -->
        <div class="card text-white bg-dark mx-0" style="width: auto;" id="cards-' . $event_id . '-body">
            ' . $event_banner . '
            <div class="card-body d-flex flex-column justify-content-between">
                <h5 class="card-title">' . $event_name . '
                ' . self::GetEventTypeName($EventType) . '</h5>
                ' . ($showInfo ? $DisplayEventInfoText : $DisplayEventD4StoryInfoText) . '
                ' . $DisplayEventSpecificBonus . '
                <p class="card-text text-end">
                ' . $DisplayEventStatusText . '
                </p>
            </div>
        </div>';
        return $res;
    }

    public static function GetCharacterNameById($character_id)
    {
        [$characters, $characters_table] = D4Model::GetMstV2("character_master");

        if (isset($characters[$character_id])) {
            return $characters[$character_id][1];
        }

        return "(未知)";
    }

    public static function GetEventCardDisplay($event_id, $region = null)
    {
        [$card_display_master, $card_display_master_table] = D4Model::GetMstV2("card_display_master", $region);
        foreach ($card_display_master as $cdm) {
            if ($cdm[1] == $event_id) {
                return $cdm;
            }
        }
        if (isset($card_display_master[$event_id])) {
            return $card_display_master[$event_id];
        }

        return null;
    }

    public static function GetCardAbilityByData($data, $level = 1)
    {
        $heart = floor($data[0] / 2);
        $technical = floor($data[1] / 2);
        $physical = floor($data[2] / 2);
        return [$heart, $technical, $physical];
    }

    public static function GetCardMaster($Region = null)
    {
        [$card_master, $card_master_table] = D4Model::GetMstV2("card_master", $Region);
        return $card_master;
    }

    public static function GetCardDataByOptions($matchAttribute = null, $matchCharacter = null)
    {
        $cards = self::GetCardMaster();
        $match = [];
        if ($cards) {
            foreach ($cards as $card) {
                $AttributePrimaryKey = $card[3];
                $CharacterPrimaryKey = $card[4];
                $SkillParameterPrimaryKey = $card[5];
                if ($matchAttribute != null && $matchAttribute != $AttributePrimaryKey) {
                    continue;
                }

                if ($matchCharacter != null && $matchCharacter != $CharacterPrimaryKey) {
                    continue;
                }

                $match[] = $card;
            }
        }
        return $match;
    }

    public static function GetCardDataById($cardId, $Region = null)
    {
        $cards = self::GetCardMaster($Region);

        if (isset($cards[$cardId])) {
            return $cards[$cardId];
        }
        return null;
    }

    public static function GetClubItemDataById($Id)
    {
        [$club_item_master, $club_item_master_table] = D4Model::GetMstV2("club_item_master");
        if (isset($club_item_master[$Id])) {
            return $club_item_master[$Id];
        }
        return null;
    }

    public static function IssueMusicJacket($music_id)
    {
        $Region = request()->route('region');
        $res = '<!-- 歌曲封面表示 -->
        <div class="card bg-dark border-dark" style="">
            <img data-src="' . base_url() . '/db/d4dj/images/4' . $Region . '/ab/music_jacket/' . $music_id . '.png' . '" class="lazy img-fluid" style="">
        </div>';
        return $res;
    }

    public static function GetCharaTransparentImageByCardId($cardId, $CardIllustType, $region = null)
    {
        if (empty($region)) {
            $region = request()->route('region');
        }
        $card_data = self::GetCardDataById($cardId, $region);
        $card_star = $card_data[1];
        if ($card_star >= 5) {
            $CardIllustType = 1;
        }

        $url = '<img data-src="' . base_url() . '/db/d4dj/images/4' . $region . '/ab/card_ticon/' . $cardId . '/' . $CardIllustType . '.png' . '" class="lazy img-fluid" style="position: absolute;right: 0%;width: 80%;bottom: 0;">';

        return $url;
    }

    public static function IssueEventBigBanner($event_id)
    {
        $Region = request()->route('region');
        $_titleLogo = '<img data-src="' . base_url() . '/db/d4dj/images/4' . $Region . '/ab/event_banner_logo/' . $event_id . '.png' . '" class="lazy img-fluid" style="position: absolute;left: 3%;width: 30%;top: 1%;">';
        $_cd = self::GetEventCardDisplay($event_id);
        $_character = '';
        $CardIllustType = null;
        if (!empty($_cd)) {
            $_character = self::GetCharaTransparentImageByCardId($_cd[2], $_cd[3]);
        }
        $res = '<!-- 活動資訊界面模擬表示(模擬啥呢你) -->
        <div class="card bg-dark border-dark" style="">
            <img data-src="' . base_url() . '/db/d4dj/images/4' . $Region . '/ab/event_banner_bg/' . $event_id . '.png' . '" class="lazy img-fluid" style="">
            <!-- 活動Logo表示 -->
            <div class="card-img-overlay" style="padding: 0px;">
                ' . $_titleLogo . '
            </div>
            <!-- 活動Character表示 -->
            <div class="card-img-overlay" style="padding: 0px;" data-type="' . $CardIllustType . '">
                ' . $_character . '
            </div>
        </div>';
        return $res;
    }

    public static function GetCurrEventData($region)
    {
        [$event_master, $event_master_table] = D4Model::GetMstV2("event_master", $region);
        foreach ($event_master as $_event) {
            $event = D4Helpers::GetSerializationData('event_master', $_event);
            if (self::GetNowTime($region) >= $event['startDate']) {
                if (self::GetNowTime($region) < $event['endDate']) {
                    return $event;
                }
            }
        }
    }

    public static function IssueLoginBonusBanner($bonus_ids)
    {
        $Region = request()->route('region');
        $carousel_uuid = 'carousel_' . md5(serialize($bonus_ids));
        $carousel_indicators_div = '';
        $carousel_inner_div = '';
        $slide_id = 0;
        foreach ($bonus_ids as $bid) {
            $_logo_URL = base_url() . '/db/d4dj/images/4' . $Region . '/ab/login_bonus/' . $bid . '.png';
            $_cd = self::GetLoginBonusById($bid);
            $carousel_indicators_div .= '<button type="button" data-bs-target="#' . $carousel_uuid . '" data-bs-slide-to="' . $slide_id . '" class="' . ($slide_id === 0 ? 'active' : '') . '" aria-current="true" aria-label="Slide 1"></button>';
            $carousel_inner_div .= '<div class="carousel-item' . ($slide_id === 0 ? ' active' : '') . '">
                <img src="' . $_logo_URL . '" class="d-block w-100">
                <div class="carousel-caption d-none d-md-block">
                    <h5 style="background-color: rgb(86 79 79 / 59%);padding: 1%;">' . $_cd[2] . '</h5>
                    <p></p>
                </div>
            </div>';
            $slide_id++;
        }
        $res = '<!-- 登入獎勵輪播 -->
        <div id="' . $carousel_uuid . '" class="carousel slide" data-bs-ride="carousel">
            <div class="carousel-indicators">
                ' . $carousel_indicators_div . '
            </div>
            <div class="carousel-inner">
                ' . $carousel_inner_div . '
            </div>
            <button class="carousel-control-prev" type="button" data-bs-target="#' . $carousel_uuid . '" data-bs-slide="prev">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Previous</span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#' . $carousel_uuid . '" data-bs-slide="next">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Next</span>
            </button>
            </div>';
        return $res;
    }

    public static function IssueCardIconUrlByProfileCard($ProfileCard, $Region)
    {
        $cardId = $ProfileCard[0];
        $level = $ProfileCard[1][0];
        $IllustType = $ProfileCard[4];

        $card_data = self::GetCardDataById($cardId, $Region);
        if ($card_data == null) {
            return base_url() . "/db/d4dj/images/4jp/ab/card_icon/10110001.png";
        }
        $card_id = $card_data[0];
        $card_star = $card_data[1];
        $card_name = $card_data[2];
        $card_type_name = self::GetCardTypeNameById($card_data[3]);
        $character_id = $card_data[4];
        $character_name = self::GetCharacterNameById($character_id);
        $card_name = $character_name . '/' . $card_name;
        $dj_unit_type_name = self::GetCharacterDJUnitNameById($character_id);
        $cardFrame = '<!-- 成員稀有度卡面 -->';
        $cardStarFrame = '';
        $cardTypeFrame = '';
        $cardDjUninFrame = '';
        $FixedRarityIconName = '';
        $FixedFrameName = $card_star;
        if ($card_star == 5) {
            // CP Star
            $IllustType = 1; // Fixed
            $card_star = 3;
            $FixedRarityIconName = 'Sp_';
            $FixedFrameName = 'Sp4';
        } else if ($card_star == 6) {
            // NV Star
            $IllustType = 1; // Fixed
            $card_star = 4;
            $FixedRarityIconName = 'Nv_';
            $FixedFrameName = 'Nv4';
        } else if ($card_star == 7) {
            // SP Star
            $IllustType = 1; // Fixed
            $card_star = 4;
            $FixedRarityIconName = 'Sp_';
            $FixedFrameName = 'Sp4';
        }
        return base_url() . '/db/d4dj/images/4' . $Region . '/ab/card_icon/' . $card_id . (!empty($IllustType) ? '/' . $IllustType : '') . '.png';
    }

    public static function IssueCardIconByCardId($cardId, $level = null, $LimitBreakCount = null, $SkillLevel = null, $IllustType = null, $StackCount = null)
    {
        $card = self::GetCardDataById($cardId);

        if ($card !== null) {
            return self::IssueCardIcon($card, $level, $LimitBreakCount, $SkillLevel, $IllustType, $StackCount);
        }
        return '(未知)';
    }

    public static function IssueClubItemIconById($Id, $level = null)
    {
        $ClubItem = self::GetClubItemDataById($Id);

        if ($ClubItem !== null) {
            return self::IssueClubItemIcon($ClubItem, $level);
        }
        return '(未知)';
    }

    public static function IssueClubItemIcon($ClubItem, $level = null)
    {
        $Region = request()->route('region');
        $id = $ClubItem[0];
        $name = $ClubItem[2];
        $Description = $ClubItem[3];
        $DetailId = $ClubItem[5];
        $DisplayLvInfo = '';
        $Detail = self::GetClubItemDetailByDetailId($DetailId, $level ?? 1);
        $DisplayDetailInfo = '';
        if (!empty($Detail)) {
            $TargetType = $Detail[2];
            $TargetId = $Detail[3];
            $EffectValue = $Detail[4];
            $DisplayTarget = '未知';
            if ($TargetType !== 0) {
                switch ($TargetType) {
                    case 1:
                        $DisplayTarget = self::GetDJUnitTypeName($TargetId) . '的成員全部';
                        break;
                    case 2:
                        $DisplayTarget = self::GetCardTypeNameById($TargetId) . '屬性的成員全部';
                        break;
                    case 4:
                        $DisplayTarget = self::GetCharacterNameById($TargetId) . '全部';
                        break;
                    case 5:
                        $DisplayTarget = '全部';
                        break;
                }
                $DisplayDetailInfo = '<div>
                    ' . $DisplayTarget . '的數值提升<span class="text-danger">' . $EffectValue . '%</span>
                </div>';
            }
        }
        if (!empty($level)) {

            $DisplayLvInfo = '<!-- 俱樂部道具Lv資訊 -->
            <div class="position-absolute bottom-0 end-0 rounded-circle" style="padding: 0 4% 4% 0;">
                <div class="bg-dark rounded px-1">
                    Lv.' . $level . '
                </div>
            </div>
            ';
        }
        $DisplayTooltip = htmlentities('
            ' . $name . ' <br />
            <span class="text-muted">' . $Description . '</span>
            ' . $DisplayDetailInfo . '
        ');
        $res = '<!-- 俱樂部道具Icon -->
        <div class="card bg-dark border-dark" style="" data-bs-toggle="tooltip" data-bs-placement="bottom" title="' . $DisplayTooltip . '" data-bs-html="true">
            <img data-src="' . base_url() . '/db/d4dj/images/4' . $Region . '/ab/clubitem_icon/' . $id . '.png' . '" class="lazy rounded img-fluid" style="margin: 1%;">
            ' . $DisplayLvInfo . '
        </div>';
        return $res;
    }

    public static function IssueCardIcon($card_data, $level = null, $LimitBreakCount = null, $SkillLevel = null, $IllustType = null, $StackCount = null, $IconType = 0, $needLink = true)
    {
        /**
         * IconType:
         *  - 0: Normal
         *  - 1: Big
         *  - 2: Chara
         **/
        $Region = request()->route('region');
        $card_id = $card_data[0];
        $card_star = $card_data[1];
        $card_name = $card_data[2];
        $card_type_name = self::GetCardTypeNameById($card_data[3]);
        $character_id = $card_data[4];
        $character_name = self::GetCharacterNameById($character_id);
        $card_name = $character_name . '/' . $card_name;
        $dj_unit_type_name = self::GetCharacterDJUnitNameById($character_id);
        $cardFrame = '<!-- 成員稀有度卡面 -->';
        $cardStarFrame = '';
        $cardTypeFrame = '';
        $cardDjUninFrame = '';
        $FixedRarityIconName = '';
        $FixedFrameName = $card_star;
        if ($card_star == 5) {
            // CP Star
            $IllustType = 1; // Fixed
            $card_star = 3;
            $FixedRarityIconName = 'Sp_';
            $FixedFrameName = 'Sp4';
        } else if ($card_star == 6) {
            // NV Star
            $IllustType = 1; // Fixed
            $card_star = 4;
            $FixedRarityIconName = 'Nv_';
            $FixedFrameName = 'Nv4';
        } else if ($card_star == 7) {
            // SP Star
            $IllustType = 1; // Fixed
            $card_star = 4;
            $FixedRarityIconName = 'Sp_';
            $FixedFrameName = 'Sp4';
        }
        $card_img_url = base_url() . '/db/d4dj/images/4' . $Region . '/ab/card_icon/' . $card_id . (!empty($IllustType) ? '/' . $IllustType : '') . '.png';
        $card_frame_name = 'CharaIcon';
        $card_star_width_base = 2;
        $card_star_width = 15;
        $card_star_height_base = 2;
        $card_star_height_diff = 14;
        $card_unit_type_width_base = 24;
        $card_unit_type_width = 1.5;
        $card_unit_type_height = 1;
        $card_ext_bg_width = 25;
        $card_ext_lv_width = 9;
        $card_ext_bg_offset = [1, 17];
        $card_ext_lv_offset = [62, 9, 22, 82];
        $card_ext_font_size = 1;
        $card_ext_div_offset = [4, 4];
        $LINK = route('db.d4dj.web.cards.detail', [
            'region' => $Region,
            'cardId' => $card_id,
        ]);
        $LINE_QUREY = [];
        switch ($IconType) {
            case 1:
                $card_img_url = base_url() . '/db/d4dj/images/4' . $Region . '/ab/card_bicon/' . $card_id . (!empty($IllustType) ? '/' . $IllustType : '') . '.png';
                $card_frame_name = 'CharaBigIcon';
                $card_star_height_diff = 11;
                $card_star_width_base = 1;
                $card_unit_type_width_base = 19;
                $card_ext_bg_width = 25;
                $card_ext_lv_width = 9;
                $card_ext_bg_offset = [1, 13];
                $card_ext_lv_offset = [88, 9, 21, 82];
                $card_ext_font_size = 1.2;
                $card_ext_div_offset = [3.2, 3.2];
                break;
            case 2:
                $card_img_url = base_url() . '/db/d4dj/images/4' . $Region . '/ab/card_chara/' . $card_id . (!empty($IllustType) ? '/' . $IllustType : '') . '.png';
                $card_frame_name = 'CharaCard';
                $card_star_height_diff = 13;
                $card_star_width_base = 1.5;
                $card_star_width = 9;
                $card_star_height_base = 3.5;
                $card_unit_type_width_base = 10;
                $card_unit_type_width = 1.45;
                $card_unit_type_height = 2.45;
                $card_ext_bg_width = 11;
                $card_ext_lv_width = 4;
                $card_ext_bg_offset = [0.5, 0.5];
                $card_ext_lv_offset = [58, 3.5, 2.5, 91.5];
                $card_ext_font_size = 1.5;
                $card_ext_div_offset = [11.5, 1.5];
                break;
        }
        if ($card_data[1] > 1) {
            $frame_lv = $card_star;
            if ($frame_lv > 4) {
                $frame_lv = 4;
            }

            $cardFrame = '<img data-src="' . base_url() . '/db/d4dj/images/ab/_/' . $card_frame_name . '_' . $FixedFrameName . '_Frame.png' . '" class="lazy img-fluid w-100 h-100" style="">';
        }
        if (empty($LimitBreakCount)) {
            $LimitBreakCount = 0;
        }
        for ($i = 0; $i < $card_star; $i++) {
            $base_pos = $card_star_height_base + $i * $card_star_height_diff;
            $RarityIconType = 'Normal';
            if ($LimitBreakCount - $i > 0) {
                $RarityIconType = 'Evolution';
            }
            $RarityIconType = $FixedRarityIconName . $RarityIconType;
            $cardStarFrame .= '<img data-src="' . base_url() . '/db/d4dj/images/ab/_/CharaIcon_RarityIcon_' . $RarityIconType . '.png' . '" class="card--div_card-img-rarity lazy img-fluid" style="width: ' . $card_star_width . '%;bottom: ' . $base_pos . '%;position: absolute;left: ' . $card_star_width_base . '%;" data-ds-seq="' . $i . '">';
        }
        $cardTypeFrame .= '<img data-src="' . base_url() . '/db/d4dj/images/ab/_/CharaIcon_TypeIcon_' . $card_type_name . '.png' . '" class="card--div_card-img-attr lazy img-fluid" style="position: absolute;right: ' . $card_unit_type_width . '%;width: ' . $card_unit_type_width_base . '%;top: ' . $card_unit_type_height . '%;">';
        if (!empty($dj_unit_type_name)) {
            $cardDjUninFrame .= '<img data-src="' . base_url() . '/db/d4dj/images/ab/_/CharaIcon_DjUnitIcon_' . $dj_unit_type_name . '.png' . '" class="card--div_card-img-djUnit lazy img-fluid" style="position: absolute;left: ' . $card_unit_type_width . '%;width: ' . $card_unit_type_width_base . '%;top: ' . $card_unit_type_height . '%;">';
        }
        $DisplayLvInfo = '';
        $DisplayLimitBreakInfo = '';
        if (!empty($level)) {
            $LINE_QUREY['l'] = $level;
            $LINE_QUREY['skl'] = !empty($SkillLevel) ? $SkillLevel : 1;
            $DisplayLvInfo = '<!-- 成員Lv資訊 -->
            <div class="position-absolute bottom-0 end-0 rounded-circle" style="
                padding: 0 ' . $card_ext_div_offset[0] . '% ' . $card_ext_div_offset[1] . '% 0;
                font-size: ' . $card_ext_font_size . 'rem;
            ">
                <div class="bg-dark rounded px-1">
                    Lv.<span class="card--div_card-display-lv">' . $level . (!empty($SkillLevel) ? '</span> / SLv.<span class="card--div_card-display-sk_lv">' . $SkillLevel : '') . '</span>
                </div>
            </div>
            ';
        }
        if (!empty($StackCount)) {
            $LINE_QUREY['ext'] = $StackCount;
            $ExTraining_Icon = '<img data-src="' . base_url() . '/db/d4dj/images/ab/_/ExTraining_CardIcon.png' . '" class="card--div_card-img-ext_bg lazy img-fluid position-absolute" style="
                width: ' . $card_ext_bg_width . '%;
                right: ' . $card_ext_bg_offset[0] . '%;
                bottom: ' . $card_ext_bg_offset[1] . '%;
            ">';
            $ExTraining_lv_Icon = '<img data-src="' . base_url() . '/db/d4dj/images/ab/_/ExTraining_CardIcon_' . $StackCount . '.png' . '" class="card--div_card-img-ext_lv lazy img-fluid position-absolute w-100 h-100" style="
                padding: ' . $card_ext_lv_offset[0] . '% ' . $card_ext_lv_offset[1] . '% ' . $card_ext_lv_offset[2] . '% ' . $card_ext_lv_offset[3] . '%;
            ">';
            $DisplayLimitBreakInfo = '<!-- 成員特訓資訊 -->
            <div class="card-img-overlay" style="padding: 0px;">
                ' . $ExTraining_Icon . '
                ' . $ExTraining_lv_Icon . '
            </div>
            ';
        }
        if ($LINE_QUREY) {
            $LINK = $LINK . '?' . http_build_query($LINE_QUREY);
        }
        $res = '<!-- 成員Icon -->
            ' . ($needLink ? ('<a href="' . $LINK . '" class="link-light">') : '') . '
            <div class="card card--div bg-dark border-dark" style="" data-bs-toggle="tooltip" data-bs-placement="bottom" title="' . $card_name . '">
                    <img data-src="' . $card_img_url . '" class="card--div_card-img lazy rounded img-fluid" style="margin: 1%;">
                    <!-- Common -->
                    <div class="card-img-overlay" style="padding: 0px;">
                        ' . $cardFrame . '
                        ' . $DisplayLvInfo . '
                        ' . $DisplayLimitBreakInfo . '
                    </div>
                    <!-- 成員星數卡面 -->
                    <div class="card-img-overlay" style="padding: 0px;">
                        ' . $cardStarFrame . '
                    </div>
                    <!-- 成員類型卡面 -->
                    <div class="card-img-overlay" style="padding: 0px;">
                        ' . $cardTypeFrame . '
                    </div>
                    <!-- 成員組合卡面 -->
                    <div class="card-img-overlay" style="padding: 0px;">
                        ' . $cardDjUninFrame . '
                    </div>
            </div>
        ' . ($needLink ? '</a>' : '');
        return $res;
    }

    public static function GetCardTypeNameById($type_id)
    {
        $card_types = [
            1 => 'Street',
            2 => 'Party',
            3 => 'Cute',
            4 => 'Cool',
            5 => 'Elegant',
        ];
        if (isset($card_types[$type_id])) {
            return $card_types[$type_id];
        }

        return '';
    }

    public static function GetMusicChartName($chart_data)
    {
        $Difficulty = $chart_data[2];
        $Level = $chart_data[3];
        $OverrideLevel = $chart_data[6];
        $ChartDifficulty = [
            'None',
            'Easy',
            'Normal',
            'Hard',
            'Expert',
        ];
        $event_types = [
            1 => 'bg-primary',
            2 => 'bg-success',
            3 => 'bg-warning',
            4 => 'bg-danger',
        ];
        if (!empty($OverrideLevel)) {
            $Level = $OverrideLevel;
        }
        if (isset($event_types[$Difficulty])) {
            return '<span class="badge rounded-pill ' . $event_types[$Difficulty] . ' mx-1" data-bs-toggle="tooltip" data-bs-placement="bottom" title="' . (isset($ChartDifficulty[$Difficulty]) ? $ChartDifficulty[$Difficulty] : '未知') . '">' . $Level . '</span>';
        }

        return '<span class="badge rounded-pill bg-dark mx-1">' . $Level . '</span>';
    }

    public static function GetEventTypeName($type)
    {
        $event_types = [
            1 => '<span class="badge rounded-pill bg-info">' . __('d4dj.event--type-bingo') . '</span>',
            2 => '<span class="badge rounded-pill bg-primary">' . __('d4dj.event--type-medley') . '</span>',
            3 => '<span class="badge rounded-pill bg-light text-dark">' . __('d4dj.event--type-poker') . '</span>',
            4 => '<span class="badge rounded-pill bg-danger">' . __('d4dj.event--type-raid') . '</span>',
            5 => '<span class="badge rounded-pill bg-success">' . __('d4dj.event--type-slot') . '</span>',
            6 => '<span class="badge rounded-pill bg-dark text-light border">' . __('d4dj.event--type-growth') . '</span>',
            7 => '<span class="badge rounded-pill bg-secondary" style="
            color: white;
            text-shadow: #bf371f 2px 2px 4px;
        ">' . __('d4dj.event--type-rave') . '</span>',
        ];
        if (isset($event_types[$type])) {
            return $event_types[$type];
        }
        PushDC::dispatch("[D4DJ] GetEventTypeName got unknower value: {$type}")->onQueue('LOG');
        return '<span class="badge rounded-pill bg-dark">未知</span>';
    }

    public static function GetCharacterDJUnitNameById($character_id)
    {
        [$characters, $characters_table] = D4Model::GetMstV2("character_master");
        $type_id = -1;
        if (isset($characters[$character_id])) {
            $type_id = $characters[$character_id][4];
        }
        return self::GetDJUnitTypeName($type_id);
    }

    public static function GetClubItemDetailByDetailId($id, $level = 1)
    {
        $unit = "{$id}_{$level}";
        return self::GetClubItemDetailByKey($unit);
    }

    public static function GetClubItemDetailByKey($id)
    {
        [$ClubItemDetailMaster, $ClubItemDetailMaster_table] = D4Model::GetMstV2("club_item_detail_master");
        if (isset($ClubItemDetailMaster[$id])) {
            return $ClubItemDetailMaster[$id];
        }
        return null;
    }

    public static function GetGachaTableRate($table_id)
    {
        [$gacha_table_rate_master, $gacha_table_rate_master_table] = D4Model::GetMstV2("gacha_table_rate_master");
        if (isset($gacha_table_rate_master[$table_id])) {
            return $gacha_table_rate_master[$table_id];
        }
        return null;
    }

    public static function GetMusicCharts($music_id)
    {
        [$ChartMaster, $ChartMaster_table] = D4Model::GetMstV2("chart_master");
        $charts = [];
        foreach ($ChartMaster as $chart) {
            if ($chart[1] === $music_id) {
                $charts[] = $chart;
            }
        }
        return $charts;
    }

    public static function GetMusicChartIdsV2($music_ids)
    {
        [$ChartMaster, $ChartMaster_table] = D4Model::GetMstV2("chart_master");
        $charts = [];
        foreach ($ChartMaster as $chart) {
            $ser = D4Helpers::GetSerializationData('chart_master', $chart);
            if (in_array($ser['MusicPrimaryKey'], $music_ids)) {
                if (!isset($charts[$ser['MusicPrimaryKey']])) {
                    $charts[$ser['MusicPrimaryKey']] = [];
                }
                $charts[$ser['MusicPrimaryKey']][] = $ser['id'];
            }
        }
        return $charts;
    }

    public static function GetLoginBonusById($id)
    {
        [$LoginBonusMaster, $ChartMaster_table] = D4Model::GetMstV2("login_bonus_master");
        foreach ($LoginBonusMaster as $chart) {
            if ($chart[0] === $id) {
                return $chart;
            }
        }
        return null;
    }

    public static function GetDJUnitTypeName($unit_id)
    {
        $DJUnit_TYPES = [
            1 => 'MMD',
            2 => 'PP',
            3 => 'PM',
            4 => 'HA',
            5 => 'LND',
            6 => 'LL',
        ];
        if (isset($DJUnit_TYPES[$unit_id])) {
            return $DJUnit_TYPES[$unit_id];
        }
        return '';
    }

    public static function GetEventSpecificBonus($event_id, $region = 'tw')
    {
        [$event_specific_bonus_master, $ChartMaster_table] = D4Model::GetMstV2("event_specific_bonus_master", $region);
        foreach ($event_specific_bonus_master as $value) {
            if ($value[0] == $event_id) {
                return $value;
            }
        }
        return null;
    }
    public static function GetGachaTablesV2($gacha_table_ids)
    {
        [$gacha_table_master, $ChartMaster_table] = D4Model::GetMstV2("gacha_table_master", request()->route('region'));
        $res = [];
        $cid = [];
        $cards = self::GetCardMaster();
        foreach ($gacha_table_master as $value) {
            if ($value[1] === 1) {
                continue;
            }

            if (in_array($value[2], $cid)) {
                continue;
            }

            if (in_array($value[1], $gacha_table_ids)) {

                if ($value[2] === 0) {
                    $_i = 1; // 星級
                    foreach ($gacha_table_ids as $TID) {
                        $_i++;
                        if ($TID == $value[1]) {
                            foreach ($cards as $card) {
                                $sdata = self::GetSerializationData('card_master', $card);
                                if (self::GetSerializationRarityPrimaryKey($sdata['RarityPrimaryKey']) == $_i) {

                                    if (self::GetNowTime() > $sdata['startDate'] && self::GetNowTime() < $sdata['endDate']) {
                                        /*$res[] = [
                                    1, $TID, $sdata['id'], $value[3],
                                    ];*/
                                    }
                                }
                            }
                        }
                    }
                } else {
                    $res[] = $value;
                    $cid[] = $value[2];
                }
            }
        }

        $_i = 2; // 星級
        foreach ($gacha_table_ids as $table_id) {
            if ($table_id === 1) {
                foreach ($cards as $card) {
                    $sdata = self::GetSerializationData('card_master', $card);
                    if (self::GetSerializationRarityPrimaryKey($sdata['RarityPrimaryKey']) == $_i) {
                        if (self::GetNowTime() > $sdata['startDate'] && self::GetNowTime() < $sdata['endDate']) {
                            $res[] = [
                                1, 1, $sdata['id'], 1,
                            ];
                        }

                    }
                }
            }
            $_i++;
        }
        return $res;
    }
    public static function GetGachaTableByRarity($tableId, $rarityId, $GachaCardAttribute, $StartDate = -1, $EndDate = -1, $otherCardDate = -1, $pickUpMultiplier = 1)
    {
        [$gacha_table_master, $ChartMaster_table] = D4Model::GetMstV2("gacha_table_master", request()->route('region'));
        $res = [];
        $cards = self::GetCardMaster();
        $gacha_cards = [];
        $st = 1546300800.0;
        $et = 4117996800.0;
        if ($StartDate != -1) {
            $st = $StartDate;
        }

        if ($EndDate != -1) {
            $et = $EndDate;
        }

        foreach ($gacha_table_master as $value) {
            if ($value[2] !== 0) {
                $gacha_cards[] = $value[2];
            }
        }
        $cacheCardIds = [];
        foreach ($gacha_table_master as $value) {
            if ($value[1] === $tableId) {
                if ($value[2] === 0) {
                    $res2 = [];
                    foreach ($cards as $card) {
                        $sdata = self::GetSerializationData('card_master', $card);
                        if (in_array($sdata['id'], $cacheCardIds)) {
                            continue;
                        }

                        if (self::GetSerializationRarityPrimaryKey($sdata['RarityPrimaryKey']) == $rarityId) {
                            if ($GachaCardAttribute&~$sdata['gachaCardAttribute']) {
                                continue;
                            }
                            if ($otherCardDate > 0) {
                                $st = $otherCardDate;
                            }

                            if ($sdata['startDate'] <= $st) {
                                $res2[] = [
                                    1, 1, $sdata['id'], $value[3],
                                ];
                            }
                        }
                    }
                    if ($value[3] > 1) {
                        foreach ($res2 as &$_res2) {
                            $_res2[3] = round($value[3] / count($res2), 5);
                        }
                    }
                    $res = array_merge($res, $res2);
                } else {
                    $res[] = $value;
                    $cacheCardIds[] = $value[2];
                }
            }
        }
        return $res;
    }

    public static function GetGachaTables($gacha_table_ids, $GachaCardAttribute, $StartDate = -1, $EndDate = -1, $otherCardDate = -1)
    {
        $res = [];
        $_i = 2; // 星級
        foreach ($gacha_table_ids as $tableId) {
            $res = array_merge($res, self::GetGachaTableByRarity($tableId, $_i, $GachaCardAttribute, $StartDate, $EndDate, $otherCardDate));
            $_i++;
        }
        return $res;

        [$gacha_table_master, $ChartMaster_table] = D4Model::GetMstV2("gacha_table_master", request()->route('region'));

        $res = [];
        $cid = [];
        $cards = self::GetCardMaster();
        $gacha_cards = [];
        foreach ($gacha_table_master as $value) {
            if ($value[2] !== 0 && $value[3] === 1) {
                $gacha_cards[] = $value[2];
            }
        }
        foreach ($gacha_table_master as $value) {

            if (in_array($value[2], $cid)) {
                continue;
            }

            if (in_array($value[1], $gacha_table_ids)) {

                if ($value[1] === 1) {
                    $_i = 2; // 星級
                    foreach ($gacha_table_ids as $table_id) {
                        if ($table_id === 1) {
                            foreach ($cards as $card) {
                                $sdata = self::GetSerializationData('card_master', $card);
                                if ($sdata['RarityPrimaryKey'] == $_i) {
                                    if (!in_array($sdata['id'], $gacha_cards)) {
                                        continue;
                                    }

                                    if ($sdata['startDate'] > 1635940799) {
                                        continue;
                                    }
                                    if (self::GetNowTime() > $sdata['startDate'] && self::GetNowTime() < $sdata['endDate']) {
                                        $res[] = [
                                            1, 1, $sdata['id'], 1,
                                        ];
                                    }

                                }
                            }
                        }
                        $_i++;
                    }
                } else if ($value[2] === 0) {
                    $_i = 2; // 星級
                    foreach ($gacha_table_ids as $TID) {
                        if ($TID == $value[1]) {
                            foreach ($cards as $card) {
                                $sdata = self::GetSerializationData('card_master', $card);
                                if (in_array($sdata['id'], $cid)) {
                                    continue;
                                }
                                if ($sdata['RarityPrimaryKey'] == $_i) {
                                    if (!in_array($sdata['id'], $gacha_cards)) {
                                        continue;
                                    }

                                    if (self::GetNowTime() > $sdata['startDate'] && self::GetNowTime() < $sdata['endDate']) {
                                        $res[] = [
                                            1, $TID, $sdata['id'], $value[3],
                                        ];
                                        $cid[] = $sdata['id'];
                                    }
                                }
                            }
                        }
                        $_i++;
                    }
                } else {
                    $res[] = $value;
                    $cid[] = $value[2];
                }
            }
        }
        return $res;
    }

    public static function GetEventAggregationBase($event_id, $region = 'tw')
    {
        [$event_aggregation_base, $event_aggregation_base_table] = D4Model::GetMstV2("event_aggregation_base_master", $region);
        $aggregations = [];
        foreach ($event_aggregation_base as $value) {
            if ($value[1] == $event_id) {
                $aggregations[] = $value;
            }
        }
        return $aggregations;
    }

    public static function GetSerializationRaidBossMasterByEventId($event_id)
    {
        [$raid_boss_master, $ChartMaster_table] = D4Model::GetMstV2("raid_boss_master");
        $aggregations = [];
        foreach ($raid_boss_master as $value) {
            $sdata = self::GetSerializationData('raid_boss_master', $value);
            if ($sdata['eventId'] == $event_id) {
                if ($sdata['roomId'] == 0) {
                    continue;
                }

                $aggregations[] = $sdata;
            }
        }
        usort($aggregations, function ($a, $b) {
            return $a['startDate'] - $b['startDate'];
        });
        return $aggregations;
    }

    public static function GetSkillMstById($skill_id)
    {
        [$skill_mst, $ChartMaster_table] = D4Model::GetMstV2("skill_master");
        foreach ($skill_mst as $value) {
            $skill_ser = self::GetSerializationData('skill_master', $value);
            if ($skill_ser['id'] == $skill_id) {
                return $value;
            }
        }
        return null;
    }

    public static function GetEventRankingReward($AggregationPrimaryKey)
    {
        [$event_ranking_reward_master, $ChartMaster_table] = D4Model::GetMstV2("event_ranking_reward_master");
        $event_ranking_reward = $event_ranking_reward_master;
        $ep_rewards = [];
        foreach ($event_ranking_reward as $value) {
            if ($value[1] == $AggregationPrimaryKey) {
                $ep_rewards[] = $value;
            }
        }
        return $ep_rewards;
    }

    public static function GetEventPointReward($AggregationPrimaryKey)
    {
        [$event_point_reward_master, $ChartMaster_table] = D4Model::GetMstV2("event_point_reward_master");
        $event_point_reward = $event_point_reward_master;
        $ep_rewards = [];
        foreach ($event_point_reward as $value) {
            if ($value[1] == $AggregationPrimaryKey) {
                $ep_rewards[] = $value;
            }
        }
        return $ep_rewards;
    }

    public static function GetData4MySQL($tableName)
    {
        $db = DB::connection('d4dj');
        $res = $db->table($tableName);
        return $res;
    }

    public static function AddViewCount($APP_NAME = null)
    {

        AddGlobalViewCount('www', request()->path(), $APP_NAME . " | D4DJ " . strtoupper(request()->route('region')) . " Database");
        return;
        $url = request()->url();
        $db = new ViewCount;
        $query_data = [
            'url' => $url,
        ];
        $query_data_app = [
            'appName' => substr($APP_NAME, 0, 50),
            'url' => $url,
        ];
        $have_record = $db->where($query_data)->exists();
        if (!$have_record) {
            $db->insert($query_data_app);
        }
        $db = ViewCount::where($query_data)->first();

        $blogKey = 'd4ss:vc2';
        $legyKey = '0d' . $db->Id;

        $ddd = session()->get($blogKey . '');
        $ddd = explode('+', $ddd);
        if (!in_array($legyKey, $ddd)) {
            $db->count += 1;
            // $db->appName = $APP_NAME;
            ViewCount::where($query_data)
                ->update([
                    'appName' => substr($APP_NAME, 0, 50),
                    'count' => $db->count,
                    'updatedTime' => \Carbon\Carbon::now("Asia/Taipei"),
                ]);
            $ddd[] = $legyKey;
            $ddd = join('+', $ddd);
            session()->put($blogKey, $ddd);
        }
        return $db->count;
    }

    public static function GetNowTime($region = null)
    {
        if ($region == null) {
            $region = request()->route('region');
        }
        $utcTime = Carbon::now('UTC');
        if ($region == 'tw') {
            return $utcTime->addHours(8)->timestamp;
        }
        if ($region == 'jp') {
            return $utcTime->addHours(9)->timestamp;
            // return $utc_t + (60 * 60 * 9);
        }
        return $utcTime->timestamp;
        // return $utc_t + (60 * 60 * 0);
    }

    public static function GetGachaDrawSerializationDatasById($id)
    {
        [$gacha_draw_master, $ChartMaster_table] = D4Model::GetMstV2("gacha_draw_master");
        $data = [];
        foreach ($gacha_draw_master as $v) {
            $ser = self::GetSerializationData('gacha_draw_master', $v);
            if ($ser['GachaPrimaryKey'] == $id) {
                $data[] = $ser;
            }
        }
        return $data;
    }

    public static function GetStockSerializationDataById($id)
    {
        [$stock_master, $ChartMaster_table] = D4Model::GetMstV2("stock_master");
        foreach ($stock_master as $v) {
            $ser = self::GetSerializationData('stock_master', $v);
            if ($ser['id'] == $id) {
                return $ser;
            }
        }
        return null;
    }

    public static function GetCardStory($cardId)
    {
        [$episode_master, $ChartMaster_table] = D4Model::GetMstV2("episode_master");
        foreach ($episode_master as $k => $v) {
            $ser = self::GetSerializationData('episode_master', $v);
            if ($ser['category'] == 3 && $ser['id'] == $cardId) {
                if (self::GetNowTime() > $ser['startDate']) {
                    return $v;
                }
            }
        }
        return null;
    }

    public static function GetEventStorys($eventId, $eventType = 0)
    {
        $storys = [];
        if ($eventType == 6) {
            if ($eventId != 84) {
                return $storys;
            }
            // not support
            [$episode_master, $ChartMaster_table] = D4Model::GetMstV2("growth_episode_master");
            return $storys;
            $i = 1;
            foreach ($episode_master as $k => $v) {
                $ser = self::GetSerializationData('growth_episode_master', $v);
                if ($ser['EventPrimaryKey'] == $eventId) {
                    $storys[] = [
                        'id' => $ser['id'],
                        'seq' => $i,
                        'data' => self::GetSerializationStoryByCategoryAndId(7, $ser['id']),
                    ];
                    $i++;
                }
            }
        } else {
            [$episode_master, $ChartMaster_table] = D4Model::GetMstV2("event_episode_master");
            foreach ($episode_master as $k => $v) {
                $ser = self::GetSerializationData('event_episode_master', $v);
                if ($ser['EventPrimaryKey'] == $eventId) {
                    $storys[] = [
                        'id' => $ser['id'],
                        'seq' => $ser['chapterNumber'],
                        'data' => self::GetSerializationStoryByCategoryAndId(2, $ser['id']),
                    ];
                }
            }
        }
        return $storys;
    }

    public static function GetSerializationStoryByCategoryAndId($category, $id, $enc = true)
    {
        $data = [
            'title' => null,
            'scene' => null,
            'charas' => [],
            'msgs' => [],
        ];
        $re_chara = '/［Live2Dキャラ作成DJK：(.*?)、キャラ名：(.*?)］/';
        $re_title = '/［タイトル：(.*?)］/';
        $re_scene = '/［サブタイトル：(.*?)］/';
        $re_msg_act = '/＠［(.*?)］/';
        $re_msg_sender = '/［話：(.*?)］\n/u';
        $re_msg_voice = '/［Live2Dキャラボイス：(.*?)］\n/';
        $re_msg_text = '/(\X*?)\n\n/';
        $re_msg = '/［話：(.*?)］\n(\X*?)\n\n/';
        $raw = D4Model::GetSceData($category, $id);
        if (!$raw) {
            return null;
        }

        $isLogin = auth()->check();

        $r = preg_match_all($re_chara, $raw, $matchs);
        if ($r) {
            $charas = isset($matchs[1]) ? $matchs[1] : [];
            $chara_assets = isset($matchs[2]) ? $matchs[2] : [];
            $i = 0;
            foreach ($charas as $chara) {
                $data['charas'][$chara] = isset($chara_assets[$i]) ? $chara_assets[$i] : null;
                $i++;
            }
        }
        $r = preg_match($re_title, $raw, $matchs);
        if ($r) {
            $title = isset($matchs[1]) ? $matchs[1] : null;
            $data['title'] = $title;
        }
        $r = preg_match($re_scene, $raw, $matchs);
        if ($r) {
            $scene = isset($matchs[1]) ? $matchs[1] : null;
            $data['scene'] = $scene;
        }
        $r = preg_match_all($re_msg_sender, $raw, $matchs, PREG_OFFSET_CAPTURE);
        if ($r) {
            $senders = isset($matchs[1]) ? $matchs[1] : [];
            // $text = isset($matchs[2]) ? $matchs[2] : [];
            $i = 0;
            $mi = count($senders);
            foreach ($senders as $sender) {
                $sender_name = $sender[0];
                $text_start = $sender[1] + strlen($sender_name) + 4;
                if (($i + 1) < $mi) {
                    $i2 = $i + 1;
                    $sender2 = $senders[$i2];
                    $text_end = $sender2[1] - 9;
                } else {
                    $text_end = strlen($raw);
                }
                $text = substr($raw, $text_start, ($text_end - $text_start));
                $text = preg_replace($re_msg_voice, '', $text);
                $msgs = [];
                if ($isLogin) {
                    $r2 = preg_match_all($re_msg_text, $text, $matchs2);
                    if ($r2) {
                        //$text_settings = isset($matchs2[1]) ? $matchs2[1] : [];
                        $text_lines = isset($matchs2[1]) ? $matchs2[1] : [];
                        foreach ($text_lines as $line) {
                            if (empty($line)) {
                                continue;
                            }

                            if (mb_substr(trim($line), 0, 1) == "［") {
                                continue;
                            }

                            $msgs[] = trim(preg_replace($re_msg_act, '', $line));
                        }
                    }
                }
                $data['msgs'][] = [
                    'sender' => $sender[0],
                    'lines' => $msgs,
                    /*'text' => $text,
                's' => $text_start,
                'e' => $text_end,*/
                ];
                $i++;
            }
        }
        if ($enc) {
            $buffs = [83, 56, 25, 41, 99, 11, 24, 85, 76, 21, 53, 58, 34, 47, 41, 91];
            $buffs[$category] = $id;
            $LEGY_KEY = pack('C*', ...$buffs);
            $data = [
                "code" => 0,
                "message" => null,
                "result" => $data,
            ];
            $packed = MessagePack::pack(
                $data
            );
            $method = "AES-128-CBC";
            $IV = random_bytes(16);
            $output = openssl_encrypt($packed, $method, $LEGY_KEY, OPENSSL_RAW_DATA, $IV);
            $data = base64_encode($IV . $output);
        }
        return $data;
    }

    public static function GetCharacterSerializationDataById($chara_id)
    {
        [$character_master, $ChartMaster_table] = D4Model::GetMstV2("character_master");
        $CharacterMaster = $character_master;
        foreach ($CharacterMaster as $chara) {
            $ser = D4Helpers::GetSerializationData('character_master', $chara);
            if ($ser['id'] === $chara_id) {
                return $ser;
            }
        }
        return null;
    }

    public static function GetChartSerializationDataById($chart_id, $Region = null)
    {
        [$ChartMaster, $ChartMaster_table] = D4Model::GetMstV2("chart_master", $Region);

        foreach ($ChartMaster as $chart) {
            $ser = D4Helpers::GetSerializationData('chart_master', $chart);
            if ($ser['id'] === $chart_id) {
                return $ser;
            }
        }
        return null;
    }

    public static function GetChartSerializationDataByIdV2($chart_ids)
    {
        [$ChartMaster, $ChartMaster_table] = D4Model::GetMstV2("chart_master");
        $res = [];
        foreach ($ChartMaster as $chart) {
            $ser = D4Helpers::GetSerializationData('chart_master', $chart);
            if (in_array($ser['id'], $chart_ids)) {
                $res[$ser['id']] = $ser;
            }
        }
        return $res;
    }

    public static function GetMusicSerializationDataById($MusicId, $Region = null)
    {
        [$music_master, $music_master_table] = D4Model::GetMstV2("music_master", $Region);
        foreach ($music_master as $music) {
            $ser = D4Helpers::GetSerializationData('music_master', $music);
            if ($ser['id'] == $MusicId) {
                return $ser;
            }
        }
        return null;
    }

    public static function GetMusicSerializationDataByIdV2($MusicIds)
    {
        [$music_master, $music_master_table] = D4Model::GetMstV2("music_master");
        $res = [];
        foreach ($music_master as $music) {
            $ser = D4Helpers::GetSerializationData('music_master', $music);
            if (in_array($ser['id'], $MusicIds)) {
                $res[$ser['id']] = $ser;
            }
        }
        return $res;
    }

    public static function GetSerializationData($name, $data)
    {
        $sdata = [];
        $Region = request()->route('region');
        switch ($name) {
            case "character_master":
                $sdata = [
                    'id' => $data[0],
                    'fullName' => $data[1],
                    'firstName' => $data[2],
                    'firstNameEnglish' => $data[3],
                    'UnitPrimaryKey' => $data[4],
                    'profileAnswers' => $data[5],
                    'fullNameEnglish' => $data[6],
                    'colorCode' => $data[7],
                ];
                break;
            case "attribute_master":
                $sdata = [
                    'id' => $data[0],
                    'name' => $data[1],
                ];
                break;
            case "unit_master":
                $sdata = [
                    'id' => $data[0],
                    'name' => $data[1],
                    'canTraining' => $data[2],
                    'summaries' => $data[3],
                    'mainColorCode' => $data[4],
                    'subColorCode' => $data[5],
                    'shortName' => $data[6],
                    'initDeckCharacterIds' => $data[7],
                ];
                break;
            case "rarity_master":
                $sdata = [
                    'id' => $data[0],
                    'maxLevels' => $data[1],
                    'maxLevelParameterRates' => $data[2],
                    'limitBreakBonuses' => $data[3],
                    'sealAmount' => $data[4],
                    'cardStackBonuses' => $data[5],
                    'name' => $data[6],
                ];
                break;
            case "episode_master":
                $sdata = [
                    'category' => $data[0],
                    'id' => $data[1],
                    'ConditionsPrimaryKey' => $data[2],
                    'title' => $data[3],
                    'summary' => $data[4],
                    'RewardsPrimaryKey' => $data[5],
                    'startDate' => $data[6],
                    'endDate' => $data[7],
                    'hasVoice' => $data[8],
                ];
                if ($Region == 'en' || $Region == 'jp') {
                    //$sdata['startDate'] = $data[8];
                    //$sdata['endDate'] = $data[9];
                }
                break;
            case "growth_episode_master":
                $sdata = [
                    'id' => $data[0],
                    'EventPrimaryKey' => $data[1],
                    'mapBlockCatgory' => $data[2],
                    // 'extraValue' => $data[3],
                ];
                break;
            case "exchange_master":
                $sdata = [
                    'id' => $data[0],
                    'name' => $data[1],
                    'isTabVisible' => $data[2],
                    'isPollingPlace' => $data[3],
                    'categoryName' => $data[4],
                    'order' => $data[5],
                    'isSecret' => $data[6],
                    'secretName' => $data[7],
                    'deliveryEffectId' => $data[8],
                    'deliveryDate' => $data[9],
                    'showPollingGauge' => $data[10],
                    'gaugeColorCodes' => $data[11],
                ];
                break;
            case "exchange_item_master":
                $sdata = [
                    'id' => $data[0],
                    'ExchangePrimaryKey' => $data[1],
                    'rewardCategory' => $data[2],
                    'rewardId' => $data[3],
                    'rewardAmount' => $data[4],
                    'exchangeCount' => $data[5],
                    'resetType' => $data[6],
                    'resetValue' => $data[7],
                    'recommend' => $data[8],
                    'startDate' => $data[9],
                    'endDate' => $data[10],
                ];
                break;
            case "login_bonus_master":
                $sdata = [
                    'id' => $data[0],
                    'type' => $data[1],
                    'title' => $data[2],
                    'order' => $data[3],
                    'loop' => $data[4],
                    'startDate' => $data[5],
                    'endDate' => $data[6],
                ];
                break;
            case "login_bonus_item_master":
                $sdata = [
                    'LoginBonusPrimaryKey' => $data[0],
                    'sequence' => $data[1],
                    'RewardsPrimaryKey' => $data[2],
                    'positions' => $data[3],
                ];
                break;
            case "reward_master":
                $sdata = [
                    'id' => $data[0],
                    'category' => $data[1],
                    'rewardId' => $data[2],
                    'amount' => $data[3],
                ];
                break;
            case 'event_episode_master':
                $sdata = [
                    'id' => $data[0],
                    'backgroundId' => $data[1],
                    'EventPrimaryKey' => $data[2],
                    'chapterNumber' => $data[3],
                ];
                if ($Region == 'en' || $Region == 'jp') {
                    //$sdata['startDate'] = $data[8];
                    //$sdata['endDate'] = $data[9];
                }
                break;
            case "gacha_summary_word_master":
                $sdata = [
                    'id' => $data[0],
                    'text' => $data[1],
                ];
                break;
            case "gacha_master":
                $GachaTypeName = $data[5];
                $SummaryPrimaryKey = $data[6];
                $originalString = self::GetGachaSummaryWordById($SummaryPrimaryKey);
                $PickUpCardsPrimaryKey = $data[4];
                $PickUpCards = [];
                $PickUpChars = [];
                $UnitName = null;
                if (!empty($GachaTypeName)) {
                    $originalString = str_replace("{GachaType}", $GachaTypeName, $originalString);
                }
                $RelationChars = [];
                foreach ($PickUpCardsPrimaryKey as $cardId) {
                    $_cardData = self::GetCardDataById($cardId);
                    continue;
                    if ($_cardData == null) {
                        continue;
                    }

                    $cardData = self::GetSerializationData('card_master', $_cardData);
                    $rarity = self::GetSerializationRarityPrimaryKey($cardData['RarityPrimaryKey']);
                    $chara = self::GetCharacterNameById($cardData['CharacterPrimaryKey']);
                    $UnitName = self::GetCharacterDJUnitNameById($cardData['CharacterPrimaryKey']);
                    if (!isset($PickUpCards[$rarity])) {
                        $PickUpCards[$rarity] = [];
                    }

                    if (!isset($PickUpChars[$rarity])) {
                        $PickUpChars[$rarity] = [];
                    }

                    $PickUpCards[$rarity][] = $cardData;
                    if (!in_array($chara, $PickUpChars[$rarity])) {
                        $PickUpChars[$rarity][] = $chara;
                    }

                    if ($cardData['RarityPrimaryKey'] == 6) {
                        if (!in_array($chara, $RelationChars)) {
                            $RelationChars[] = $chara;
                        }
                    }
                }
                if (!empty($UnitName)) {
                    $originalString = str_replace('{UnitName}', $UnitName, $originalString);
                }
                foreach ($PickUpChars as $rarity => $charas) {
                    $template2 = "{Rarity" . $rarity . "Char}";
                    $text = "★" . $rarity;
                    $chara_str = '';
                    foreach ($charas as $charaName) {
                        if (empty($chara_str)) {
                            $chara_str = $charaName;
                        } else {
                            $chara_str .= '和' . $charaName;
                        }
                    }
                    if (!empty($text . $chara_str)) {
                        $originalString = str_replace($template2, $text . $chara_str, $originalString);
                    }
                }
                if ($RelationChars) {
                    $RelationCharsStr = join("、", $RelationChars);
                    if (!empty($RelationCharsStr)) {
                        $originalString = str_replace('{RelationChars}', $RelationCharsStr, $originalString);
                    }
                }
                // Replace("{SubBonusValue}", value2);
                // Replace("{GachaName2}", value3);
                $sdata = [
                    'id' => $data[0],
                    'name' => $data[1],
                    'TableRatesPrimaryKey' => $data[2],
                    'tableIds' => $data[3],
                    'PickUpCardsPrimaryKey' => $data[4],
                    'gachaTypeName' => $GachaTypeName,
                    'summary' => $originalString,
                    'hasSpecificBg' => $data[7],
                    'startDate' => $data[8],
                    'endDate' => $data[9],
                    'gachaCardAttribute' => $data[15],
                    'category' => $data[17],
                ];
                if (isset($data[26])) {
                    $sdata['otherCardDate'] = $data[26];
                }

                break;
            case 'gacha_draw_master':
                $sdata = [
                    'id' => $data[0],
                    'GachaPrimaryKey' => $data[1],
                    'drawAmounts' => $data[2],
                    'StockPrimaryKey' => $data[3],
                    'stockAmount' => $data[4],
                    'drawLimit' => $data[5],
                    'isResetLimitEveryday' => $data[6],
                    'RouletteTargetsPrimaryKey' => $data[7],
                    'rouletteRates' => $data[8],
                ];
                break;
            case "card_master":
                $sdata = [
                    'id' => $data[0],
                    'RarityPrimaryKey' => $data[1],
                    'name' => $data[2],
                    'AttributePrimaryKey' => $data[3],
                    'CharacterPrimaryKey' => $data[4],
                    'SkillParameterPrimaryKey' => $data[5],
                    'skillName' => $data[6],
                    'PassiveSkillPrimaryKey' => $data[7],
                    'maxParameters' => $data[8],
                    'gachaMessage' => $data[9],
                    'clothCardId' => $data[10],
                    'debutOrder' => $data[11],
                    'cardIllustHeadDistanceY' => $data[12],
                    'cardIllustHeadDistanceX' => $data[13],
                    'startDate' => $data[14],
                    'endDate' => $data[15],
                    'gachaCardAttribute' => $data[16],
                ];
                break;
            case "skill_master":
                $sdata = [
                    'id' => $data[0],
                    'MinRecoveryValue' => $data[1],
                    'MaxRecoveryValue' => $data[2],
                    'ComboSupportCount' => $data[3],
                    'ScoreUpRate' => $data[4],
                    'MinSeconds' => $data[5],
                    'MaxSeconds' => $data[6],
                    'PerfectScoreUpRate' => $data[7],
                ];
                if (isset($data[8])) {
                    $charaName = [];
                    foreach ($data[8] as $v) {
                        $charaName[] = self::GetCharacterNameById($v);
                    }
                    $sdata['GroupBonusCharacterIds'] = $charaName;
                }
                if (isset($data[9])) {
                    $sdata['GroupBonusRates'] = $data[9];
                }

                break;
            case "event_master":
                $sdata = [
                    'id' => $data[0],
                    'name' => $data[1],
                    'type' => $data[2],
                    'startDate' => $data[3],
                    'receptionCloseDate' => $data[4],
                    'rankFixStartDate' => $data[5],
                    'resultAnnouncementDate' => $data[6],
                    'endDate' => $data[7],
                    'stockId' => $data[8],
                    'entryBonusStockAmount' => $data[9],
                    'stockAmountPerUse' => $data[10],
                    'episodeCharacters' => $data[11],
                    'storyUnlockDate' => $data[12],
                    'showExchangeButton' => $data[13],
                    'exchangeShopId' => $data[14],
                    'topPrefabPath' => $data[15],
                    'showMissionButton' => $data[16],
                    'BGMPath' => $data[17],
                    'episodeType' => $data[18],
                    'boxGachaId' => $data[19],
                ];
                $sdata['isD4FesStory'] = $sdata['episodeType'] != 0;
                break;
            case 'stock_master':
                $sdata = [
                    'id' => $data[0],
                    'name' => $data[1],
                    'category' => $data[2],
                    'ViewCategoryPrimaryKey' => $data[3],
                    'summary' => $data[4],
                    'attributeId' => $data[5],
                    'rarity' => $data[6],
                    'exp' => $data[7],
                    'buffCharacterId' => $data[8],
                    'recoveryAmount' => $data[9],
                    'consumeAmount' => $data[10],
                    'maxAmount' => $data[11],
                    'startDate' => $data[12],
                    'endDate' => $data[13],
                    'isAppropriateSales' => $data[14],
                ];
                break;
            case 'music_master':
                $sdata = [
                    'id' => $data[0],
                    'name' => $data[1],
                    'readName' => $data[2],
                    'lyrist' => $data[3],
                    'composer' => $data[4],
                    'arranger' => $data[5],
                    'specialUnitName' => $data[6],
                    'category' => $data[7],
                    'UnitPrimaryKey' => $data[8],
                    'defaultOrder' => $data[9],
                    'musicBpm' => $data[10],
                    'openKey' => $data[11],
                    'sectionTrend' => $data[12],
                    'startDate' => $data[13],
                    'endDate' => $data[14],
                    'hasMovie' => $data[15],
                    'PurchaseBonusesPrimaryKey' => $data[16],
                    'isHidden' => $data[17],
                    'excludeChallenge' => $data[18],
                    'canFairUse' => $data[19],
                    'unlockDate' => $data[20],

                ];
                $sdata['_unused'] = false;
                break;
            case 'chart_master':
                $sdata = [
                    'id' => $data[0],
                    'MusicPrimaryKey' => $data[1],
                    'difficulty' => $data[2],
                    'level' => $data[3],
                    'achieveId' => $data[4],
                    'trends' => $data[5],
                    'overrideLevel' => $data[6],
                    'DesignerPrimaryKey' => $data[7],
                ];
                if ($Region == 'en' || $Region == 'jp') {

                }
                break;
            case 'ClearInfo':
                $sdata = [
                    'Score' => $data[0],
                    'MaxCombo' => $data[1],
                    'ClearCount' => $data[2],
                    'SoloScore' => $data[3],
                    'ClearRank' => $data[4],
                    'TechnicalScore' => $data[5],

                    'ScoreRank' => $data[7], // D C B A S SS
                    'ComboRank' => $data[8], // D C B A S SS
                ];
                if ($Region == 'en' || $Region == 'jp') {

                }
                break;
            case 'raid_boss_master':
                $sdata = [
                    'AggregationPrimaryKey' => $data[0],
                    'roomId' => $data[1],
                    'eventId' => $data[2],
                    'name' => $data[3],
                    'hp' => $data[4],
                    'startDate' => $data[5],
                    'endDate' => $data[6],
                    'specificBonusCharacterIds' => $data[7],
                    'characterMatchParameterBonusPrimaryKey' => $data[8],
                    'useRandomUnitImage' => $data[9],
                ];
                if ($Region == 'en' || $Region == 'jp') {

                }
                break;
            case 'event_rave_shift_master':
                $sdata = [
                    'id' => $data[0],
                    'name' => $data[1],
                    'startDate' => $data[2],
                    'endDate' => $data[3],
                    'clubId' => $data[4],
                    'rankingRewardGroupId' => $data[5],
                ];
                if ($Region == 'en' || $Region == 'jp') {
                    // 4.15.0
                    $sdata = [
                        'id' => $data[0],
                        'EventPrimaryKey' => $data[1],
                        'name' => $data[2],
                        'startDate' => $data[3],
                        'endDate' => $data[4],
                        'clubId' => $data[5],
                        'rankingRewardGroupId' => $data[6],
                    ];
                }
                break;
            case 'event_rave_club_master':
                $sdata = [
                    'id' => $data[0],
                    'name' => $data[1],
                    'rankingRewardGroupId' => $data[2],
                ];
                break;
            case 'chart_note_count_master':
                $data = collect($data);
                $sdata = [
                    'chart_id' => $data->get(0),
                    'section' => $data->get(1),
                    'normal_count' => $data->get(2),
                    'simple_count' => $data->get(3),
                ];
                break;
            case 'event_rank':
                $data = collect($data);
                $sdata = [
                    'point' => $data->get(0),
                    'rank' => $data->get(1),
                    'user_profile' => self::GetSerializationData('user_profile', $data->get(2)),
                ];
                break;
            case 'level':
                $data = collect($data);
                $sdata = [
                    'value' => $data->get(0),
                    'exp' => $data->get(1),
                ];
                break;
            case 'user_profile':
                $data = collect($data);
                $sdata = [
                    'id' => $data->get(0),
                    'player_id' => $data->get(1),
                    'nickname' => $data->get(2),
                    'level' => self::GetSerializationData('level', $data->get(3)),
                    'honors' => $data->get(4, []),
                    'comment' => $data->get(5),
                    'profile_card' => $data->get(6),
                    'high_score_rating' => $data->get(7),
                    'last_login_at' => $data->get(8),
                ];
                break;
            case 'event_aggregation_base':
                $data = collect($data);
                $sdata = [
                    'id' => $data->get(0),
                    'EventPrimaryKey' => $data->get(1),
                    'aggregation_type' => $data->get(2),
                    'point_type_name' => $data->get(3),
                    'point_type_icon_name' => $data->get(4),
                    'event_point_reward_template_id' => $data->get(5),
                    'event_ranking_reward_template_id' => $data->get(6),
                ];
                break;

        }
        return $sdata;
    }

    public static function GenerateJsonData4Js($data_name, $params = null)
    {
        $DEBUG_TIME = microtime(true);
        $data = [];
        $Region = request()->route('region');
        $build_struct = fn($array, $is_key = false) => implode("\x01", array_map(function ($item) use ($is_key) {
            if ($is_key) {
                return $item;
            }

            if (is_string($item)) {
                return 's' . str_replace("\x01", "\\x01", $item);
            } elseif (is_integer($item)) {
                return 'i' . $item;
            } elseif (is_bool($item)) {
                return 'b' . ($item ? 'T' : 'F');
            } elseif (is_array($item)) {
                return 'l' . implode(',', $item);
            } elseif ($item == null) {
                return 'vNil';
            } else {
                return 'v' . $item;
            }
        }, $array));
        switch ($data_name) {
            case 'card-list':
                $cards = [];
                foreach ($params as $_card) {
                    $serializeData = self::GetSerializationData('card_master', $_card);
                    $is_fav = false;
                    $can_fav = false;
                    $fav_count = 0;
                    $db = self::GetData4MySQL('card_likes');
                    $query_data = [
                        'card_id' => $serializeData['id'],
                    ];
                    $fav_count = $db->where($query_data)->count();
                    if (auth()->check()) {
                        $can_fav = true;
                        $user = auth()->user();
                        $query_data = [
                            'account_id' => $user->accountId,
                            'card_id' => $serializeData['id'],
                        ];
                        $is_fav = $db->where($query_data)->exists();
                    }
                    $cards[] = [
                        'id' => $serializeData['id'],
                        'can_fav' => $can_fav,
                        'is_fav' => $is_fav,
                        'fav_count' => $fav_count,
                    ];
                }
                $data = [
                    'i18n' => [
                        'card_link2detail' => __('d4dj.card_link2detail'),
                        'card_filter-tool_settings-display' => __('d4dj.card_filter-tool_settings-display'),
                        'card_filter-tool_settings-filter' => __('d4dj.card_filter-tool_settings-filter'),
                        'card_filter-tool_filter_rarity' => __('d4dj.card_filter-tool_filter_rarity'),
                        'card_filter-tool_filter_rarity-1' => __('d4dj.card_filter-tool_filter_rarity-1'),
                        'card_filter-tool_filter_rarity-2' => __('d4dj.card_filter-tool_filter_rarity-2'),
                        'card_filter-tool_filter_rarity-3' => __('d4dj.card_filter-tool_filter_rarity-3'),
                        'card_filter-tool_filter_rarity-4' => __('d4dj.card_filter-tool_filter_rarity-4'),
                        'card_filter-tool_filter_rarity-cp' => __('d4dj.card_filter-tool_filter_rarity-cp'),
                        'card_filter-tool_filter_rarity-nv' => __('d4dj.card_filter-tool_filter_rarity-nv'),
                        'card_filter-tool_filter_rarity-sp' => __('d4dj.card_filter-tool_filter_rarity-sp'),
                        'card_filter-tool_filter_type' => __('d4dj.card_filter-tool_filter_type'),
                        'card_filter-tool_filter_djset' => __('d4dj.card_filter-tool_filter_djset'),
                        'card_filter-tool_filter_name' => __('d4dj.card_filter-tool_filter_name'),
                        'card_filter-tool_settings-sort' => __('d4dj.card_filter-tool_settings-sort'),
                        'card_filter-tool_sort_types' => __('d4dj.card_filter-tool_sort_types'),
                        'card_filter-tool_sort_type-0' => __('d4dj.card_filter-tool_sort_type-0'),
                        'card_filter-tool_sort_type-5' => __('d4dj.card_filter-tool_sort_type-5'),
                        'card_filter-tool_sort_type-43' => __('d4dj.card_filter-tool_sort_type-43'),
                        'card_filter-tool_sort_type-44' => __('d4dj.card_filter-tool_sort_type-44'),
                        'card_filter-tool_sort_type-45' => __('d4dj.card_filter-tool_sort_type-45'),
                        'card_filter-tool_sort_type-48' => __('d4dj.card_filter-tool_sort_type-48'),
                        'card_filter-tool_sort_type-101' => __('d4dj.card_filter-tool_sort_type-101'),
                        'card_filter-tool_sort_sorting' => __('d4dj.card_filter-tool_sort_sorting'),
                        'card_filter-tool_sort_sort-up' => __('d4dj.card_filter-tool_sort_sort-up'),
                        'card_filter-tool_sort_sort-down' => __('d4dj.card_filter-tool_sort_sort-down'),
                        'card_filter-tool_result-count' => __('d4dj.card_filter-tool_result-count'),
                    ],
                    'cards' => $cards,
                    'end_point' => [
                        'api.cards.fav' => route('db.d4dj.web.api.cards.fav', [
                            'region' => request()->route('region'),
                            'card_id' => ':cardId',
                        ]),
                        'cards.detail' => route('db.d4dj.web.cards.detail', [
                            'region' => request()->route('region'),
                            'cardId' => ':cardId',
                        ]),
                    ],
                ];
                break;
            case 'card-list-v2':
                [$cardmaster, $ChartMaster_table] = D4Model::GetMstV2("card_master");
                $cards = [];
                $characters = [];
                $raritys = [];
                $djUnits = [];
                $attributes = [];
                $NowDate = self::GetNowTime();
                [$rarity_master, $ChartMaster_table] = D4Model::GetMstV2("rarity_master");
                foreach ($rarity_master as $rarityKey => $_rarity) {
                    $rr = self::GetSerializationData('rarity_master', $_rarity);
                    $raritys[$rarityKey] = [
                        'brs' => $rr['limitBreakBonuses'],
                        'prs' => $rr['maxLevelParameterRates'],
                        'mls' => $rr['maxLevels'],
                        'nm' => $rr['name'],
                    ];
                }
                [$unit_master, $ChartMaster_table] = D4Model::GetMstV2("unit_master");
                foreach ($unit_master as $rarityKey => $_rarity) {
                    $rr = self::GetSerializationData('unit_master', $_rarity);
                    $djUnits[$rr['id']] = [
                        'na' => $rr['name'],
                        'sna' => $rr['shortName'],
                    ];
                }
                [$attribute_master, $ChartMaster_table] = D4Model::GetMstV2("attribute_master");
                foreach ($attribute_master as $rarityKey => $_rarity) {
                    $rr = self::GetSerializationData('attribute_master', $_rarity);
                    $attributes[$rr['id']] = [
                        'na' => $rr['name'],
                    ];
                }
                foreach ($cardmaster as $_card) {
                    $serializeData = self::GetSerializationData('card_master', $_card);
                    $is_fav = false;
                    $can_fav = false;
                    $fav_count = 0;
                    $query_data = [
                        'card_id' => $serializeData['id'],
                    ];
                    if (!in_array($serializeData['CharacterPrimaryKey'], $characters)) {
                        $rr = self::GetCharacterSerializationDataById($serializeData['CharacterPrimaryKey']);
                        $characters[$serializeData['CharacterPrimaryKey']] = [
                            'nm' => $rr['fullName'],
                            'du' => $rr['UnitPrimaryKey'],
                        ];
                    }
                    $cards[] = [
                        'id' => $serializeData['id'],
                        'ra' => $serializeData['RarityPrimaryKey'],
                        'na' => $serializeData['name'],
                        'at' => $serializeData['AttributePrimaryKey'],
                        'ch' => $serializeData['CharacterPrimaryKey'],
                        'sn' => $serializeData['skillName'],
                        'mp' => $serializeData['maxParameters'],
                        'st' => $serializeData['startDate'],
                        'et' => $serializeData['endDate'],
                        'ic' => self::IssueCardIcon($_card),

                        'fa' => $is_fav,
                        'fc' => $fav_count,
                    ];
                }
                $encData = [
                    'cards' => $cards,
                    'characters' => $characters,
                    'raritys' => $raritys,
                    'units' => $djUnits,
                    'attributes' => $attributes,
                    'server_time' => $NowDate,
                ];
                $encV4 = new EncV4();
                $data = [
                    'i18n' => [
                        'card_link2detail' => __('d4dj.card_link2detail'),
                        'card_filter-tool_settings-display' => __('d4dj.card_filter-tool_settings-display'),
                        'card_filter-tool_settings-filter' => __('d4dj.card_filter-tool_settings-filter'),
                        'card_filter-tool_filter_rarity' => __('d4dj.card_filter-tool_filter_rarity'),
                        'card_filter-tool_filter_rarity-1' => __('d4dj.card_filter-tool_filter_rarity-1'),
                        'card_filter-tool_filter_rarity-2' => __('d4dj.card_filter-tool_filter_rarity-2'),
                        'card_filter-tool_filter_rarity-3' => __('d4dj.card_filter-tool_filter_rarity-3'),
                        'card_filter-tool_filter_rarity-4' => __('d4dj.card_filter-tool_filter_rarity-4'),
                        'card_filter-tool_filter_rarity-cp' => __('d4dj.card_filter-tool_filter_rarity-cp'),
                        'card_filter-tool_filter_rarity-nv' => __('d4dj.card_filter-tool_filter_rarity-nv'),
                        'card_filter-tool_filter_rarity-sp' => __('d4dj.card_filter-tool_filter_rarity-sp'),
                        'card_filter-tool_filter_type' => __('d4dj.card_filter-tool_filter_type'),
                        'card_filter-tool_filter_djset' => __('d4dj.card_filter-tool_filter_djset'),
                        'card_filter-tool_filter_name' => __('d4dj.card_filter-tool_filter_name'),
                        'card_filter-tool_settings-sort' => __('d4dj.card_filter-tool_settings-sort'),
                        'card_filter-tool_sort_types' => __('d4dj.card_filter-tool_sort_types'),
                        'card_filter-tool_sort_type-0' => __('d4dj.card_filter-tool_sort_type-0'),
                        'card_filter-tool_sort_type-5' => __('d4dj.card_filter-tool_sort_type-5'),
                        'card_filter-tool_sort_type-43' => __('d4dj.card_filter-tool_sort_type-43'),
                        'card_filter-tool_sort_type-44' => __('d4dj.card_filter-tool_sort_type-44'),
                        'card_filter-tool_sort_type-45' => __('d4dj.card_filter-tool_sort_type-45'),
                        'card_filter-tool_sort_type-48' => __('d4dj.card_filter-tool_sort_type-48'),
                        'card_filter-tool_sort_type-101' => __('d4dj.card_filter-tool_sort_type-101'),
                        'card_filter-tool_sort_sorting' => __('d4dj.card_filter-tool_sort_sorting'),
                        'card_filter-tool_sort_sort-up' => __('d4dj.card_filter-tool_sort_sort-up'),
                        'card_filter-tool_sort_sort-down' => __('d4dj.card_filter-tool_sort_sort-down'),
                        'card_filter-tool_result-count' => __('d4dj.card_filter-tool_result-count'),
                        'card--skill-name' => __('d4dj.card--skill-name'),
                        'card-list--new-cards' => __('d4dj.card-list--new-cards'),
                        'card_filter-tool_settings-chara' => __('d4dj.card_filter-tool_settings-chara'),
                        'card_filter-tool_filter_chara' => __('d4dj.card_filter-tool_settings-chara'),
                        'card_filter-tool_filter_show-hidden' => __('d4dj.card_filter-tool_filter_show-hidden'),
                    ],
                    'ev4' => $encV4->enc($encData),
                    'end_point' => [
                        'api.cards.fav' => route('db.d4dj.web.api.cards.fav', [
                            'region' => request()->route('region'),
                            'card_id' => ':cardId',
                        ]),
                        'cards.detail' => route('db.d4dj.web.cards.detail', [
                            'region' => request()->route('region'),
                            'cardId' => ':cardId',
                        ]),
                    ],
                ];
                break;
            case 'card-detail':
                $serializeData = self::GetSerializationData('card_master', $params);
                $skill_mst = self::GetSkillMstById($serializeData['SkillParameterPrimaryKey']);
                $skill_ser = null;
                if ($skill_mst != null) {
                    $skill_ser = self::GetSerializationData('skill_master', $skill_mst);
                }
                $story_mst = self::GetCardStory($serializeData['id']);
                $is_fav = false;
                $can_fav = false;
                $fav_count = 0;
                $db = self::GetData4MySQL('card_likes');
                $story_data = null;
                $query_data = [
                    'card_id' => $serializeData['id'],
                ];
                $fav_count = $db->where($query_data)->count();
                if ($story_mst) {
                    $story_ser = self::GetSerializationData('episode_master', $story_mst);
                    $story_data = self::GetSerializationStoryByCategoryAndId($story_ser['category'], $story_ser['id']);
                }
                if (auth()->check()) {
                    $can_fav = true;
                    $user = auth()->user();
                    $query_data = [
                        'account_id' => $user->accountId,
                        'card_id' => $serializeData['id'],
                    ];
                    $is_fav = $db->where($query_data)->exists();
                }

                // 獲取途徑
                $GetWays = [];
                [$GachaMsts, $ChartMaster_table] = D4Model::GetMstV2("gacha_master");
                [$GachaTableMsts, $ChartMaster_table] = D4Model::GetMstV2("gacha_table_master");
                $GachaTableIds = [];
                $GachaTableIds2 = [];
                foreach ($GachaTableMsts as $_GachaTableMst) {
                    if ($_GachaTableMst[2] === 0) {
                        $GachaTableIds2[] = $_GachaTableMst[1];
                    } else if ($_GachaTableMst[2] == $serializeData['id']) {
                        $GachaTableIds[] = $_GachaTableMst[1];
                    }
                }
                $GetWays[] = [
                    'type' => 3,
                    'ids' => $GachaTableIds,
                ];
                $isCommGacha = false;
                foreach ($GachaMsts as $_GachaMst) {
                    $GachaMst = self::GetSerializationData('gacha_master', $_GachaMst);
                    $GachaRatitySeq = 1;
                    foreach ($GachaMst['tableIds'] as $_tableId) {
                        $GachaRatitySeq++;
                        if (in_array($_tableId, $GachaTableIds)) {
                            $GetWays[] = [
                                'type' => 7,
                                'id' => $GachaMst['id'],
                                'name' => $GachaMst['name'],
                                'img' => base_url() . '/db/d4dj/images/4' . $Region . '/ab/gacha_banner/' . $GachaMst['id'] . '.png',
                                'url' => route('db.d4dj.web.gachas.detail', ['region' => $Region, 'gachaId' => $GachaMst['id']]),
                            ];
                            break;
                        } else if (in_array($_tableId, $GachaTableIds2)) {
                            if (self::GetSerializationRarityPrimaryKey($serializeData['RarityPrimaryKey']) == $GachaRatitySeq) {
                                if (!($GachaMst['gachaCardAttribute']&~$serializeData['gachaCardAttribute'])) {

                                    $st = 1546300800.0;
                                    if ($GachaMst['otherCardDate'] > 0) {
                                        $st = $GachaMst['otherCardDate'];
                                    }
                                    if ($serializeData['startDate'] <= $st) {
                                        if (!$isCommGacha) {
                                            $GetWays[] = [
                                                'type' => 5,
                                                'id' => $GachaMst['id'],
                                                'name' => "常駐成員",
                                                'text' => '在大多數的轉蛋中均有機率獲得此成員',
                                            ];
                                            $isCommGacha = true;
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
                [$EventMsts, $ChartMaster_table] = D4Model::GetMstV2("event_master");
                [$EventPointRewardMsts, $ChartMaster_table] = D4Model::GetMstV2("event_point_reward_master");
                [$EventAggregationBaseMsts, $ChartMaster_table] = D4Model::GetMstV2("event_aggregation_base");
                $AggregationPrimaryKeys = [];
                foreach ($EventPointRewardMsts as $EventPointRewardMst) {
                    $AggregationPrimaryKey = $EventPointRewardMst[1];
                    if ($EventPointRewardMst[3] == 2) {
                        if ($EventPointRewardMst[4] == $serializeData['id']) {
                            $AggregationPrimaryKeys[$AggregationPrimaryKey] = $EventPointRewardMst[2];
                        }
                    }
                }
                $AggregationPrimaryKeys2 = array_keys($AggregationPrimaryKeys);
                foreach ($EventAggregationBaseMsts as $EventAggregationBaseMst) {
                    $EventPrimaryKey = $EventAggregationBaseMst[1];
                    if (in_array($EventAggregationBaseMst[0], $AggregationPrimaryKeys2)) {
                        $EventName = '未知活動';
                        foreach ($EventMsts as $EventMst) {
                            $EventName = $EventMst[1];
                            break;
                        }
                        $GetWays[] = [
                            'type' => 1,
                            'id' => $EventPrimaryKey,
                            'name' => $EventName,
                            'text' => '在活動中取得' . $AggregationPrimaryKeys[$EventAggregationBaseMst[0]] . $EventAggregationBaseMst[3],
                            'img' => base_url() . '/db/d4dj/images/4' . $Region . '/ab/event_banner/' . $EventPrimaryKey . '.png',
                            'url' => route('db.d4dj.web.event.rankings', ['region' => $Region, 'eventId' => $EventPrimaryKey]),
                        ];
                    }
                }
                [$RewardMsts, $ChartMaster_table] = D4Model::GetMstV2("reward_master");
                [$LoginBonusMsts, $ChartMaster_table] = D4Model::GetMstV2("login_bonus_master");
                [$LoginBonusItemMsts, $ChartMaster_table] = D4Model::GetMstV2("login_bonus_item_master");
                // EventLoginBonusItemMaster
                $RewardsPrimaryKeys = [];
                $LoginBonusPrimaryKeys = [];
                foreach ($RewardMsts as $_RewardMst) {
                    $RewardMst = self::GetSerializationData('reward_master', $_RewardMst);
                    if ($RewardMst['category'] == 2 && $RewardMst['rewardId'] == $serializeData['id']) {
                        $RewardsPrimaryKeys[] = $RewardMst['id'];
                    }
                }
                foreach ($LoginBonusItemMsts as $_LoginBonusItemMst) {
                    $LoginBonusItemMst = self::GetSerializationData('login_bonus_item_master', $_LoginBonusItemMst);
                    foreach ($LoginBonusItemMst['RewardsPrimaryKey'] as $RewardsPrimaryKey) {
                        if (in_array($RewardsPrimaryKey, $RewardsPrimaryKeys)) {
                            $LoginBonusPrimaryKeys[] = $LoginBonusItemMst['LoginBonusPrimaryKey'];
                        }
                    }
                }
                foreach ($LoginBonusMsts as $_LoginBonusMst) {
                    $LoginBonusMst = self::GetSerializationData('login_bonus_master', $_LoginBonusMst);
                    if (in_array($LoginBonusMst['id'], $LoginBonusPrimaryKeys)) {
                        $GetWays[] = [
                            'type' => 2,
                            'id' => $LoginBonusMst['id'],
                            'name' => $LoginBonusMst['title'],
                            'text' => '在指定期間內登入遊戲即可獲得',
                        ];
                    }
                }

                [$ExchangeItemMsts, $ChartMaster_table] = D4Model::GetMstV2("exchange_item_master");
                $ExchangePrimaryKeys = [];
                foreach ($ExchangeItemMsts as $_ExchangeItemMst) {
                    $ExchangeItemMst = self::GetSerializationData('exchange_item_master', $_ExchangeItemMst);
                    if ($ExchangeItemMst['rewardCategory'] == 2 && $ExchangeItemMst['rewardId'] == $serializeData['id']) {
                        $ExchangePrimaryKeys[$ExchangeItemMst['ExchangePrimaryKey']] = $ExchangeItemMst;
                    }
                }
                [$ExchangeMsts, $ChartMaster_table] = D4Model::GetMstV2("exchange_master");
                foreach ($ExchangeMsts as $_ExchangeMst) {
                    $ExchangeMst = self::GetSerializationData('exchange_master', $_ExchangeMst);
                    if (in_array($ExchangeMst['id'], array_keys($ExchangePrimaryKeys))) {
                        $ExchangeItemMst = $ExchangePrimaryKeys[$ExchangeMst['id']];
                        $STime = null;
                        $ETime = null;
                        if (isset($ExchangeItemMst['startDate'])) {
                            $STime = date('Y/m/d', $ExchangeItemMst['startDate']);
                        }
                        if (isset($ExchangeItemMst['endDate'])) {
                            $ETime = date('Y/m/d', $ExchangeItemMst['endDate']);
                        }
                        $GetWays[] = [
                            'type' => 2,
                            'id' => $ExchangeMst['id'],
                            'name' => $ExchangeMst['name'],
                            'text' => "於 {$STime} ~ {$ETime} 在 {$ExchangeMst['name']} 中兌換",
                            'img' => base_url() . '/db/d4dj/images/4' . $Region . '/ab/exchange_shop/' . $ExchangeMst['id'] . '.png',
                        ];
                    }
                }

                $data = [
                    'i18n' => [
                        'card-detail_ability' => __('d4dj.card-detail_ability'),
                        'card-detail_ability-val' => __('d4dj.card-detail_ability-val'),
                        'card-detail_ability-h' => __('d4dj.card-detail_ability-h'),
                        'card-detail_ability-t' => __('d4dj.card-detail_ability-t'),
                        'card-detail_ability-p' => __('d4dj.card-detail_ability-p'),
                        'card-detail_ability-a' => __('d4dj.card-detail_ability-a'),
                        'card-detail_ability-if-limit_break' => __('d4dj.card-detail_ability-if-limit_break'),
                        'card-detail_skill-recovery' => __('d4dj.card-detail_skill-recovery'),
                        'card-detail_skill-recovery_desc' => __('d4dj.card-detail_skill-recovery_desc'),
                        'card-detail_skill-seconds' => __('d4dj.card-detail_skill-seconds'),
                        'card-detail_skill-seconds_desc' => __('d4dj.card-detail_skill-seconds_desc'),
                        'card-detail_skill-score-1' => __('d4dj.card-detail_skill-score-1'),
                        'card-detail_skill-score-1_desc' => __('d4dj.card-detail_skill-score-1_desc'),
                        'card-detail_skill-score-2' => __('d4dj.card-detail_skill-score-2'),
                        'card-detail_skill-score-2_desc' => __('d4dj.card-detail_skill-score-2_desc'),
                        'card-detail_skill-combo' => __('d4dj.card-detail_skill-combo'),
                        'card-detail_skill-combo_desc' => __('d4dj.card-detail_skill-combo_desc'),
                        'card-detail_group-bonus' => __('d4dj.card-detail_skill-group-bonus'),
                        'card-detail_group-bonus_desc' => __('d4dj.card-detail_skill-group-bonus_desc'),
                        'card-detail_limit_break_label' => __('d4dj.card-detail_limit_break_label'),
                        'card-detail_btn-img-helper' => __('d4dj.card-detail_btn-img-helper'),
                        'card-detail_btn-img-helper_title' => __('d4dj.card-detail_btn-img-helper_title'),
                        'card-detail_btn-img-helper_desc' => __('d4dj.card-detail_btn-img-helper_desc'),
                        'card-detail_btn-card_story' => __('d4dj.card-detail_btn-card_story'),
                        'card-detail_story-precondition' => __('d4dj.card-detail_story-precondition'),
                    ],
                    'card_data' => [
                        'id' => $serializeData['id'],
                        'max_params' => $serializeData['maxParameters'],
                        'skill_name' => $serializeData['skillName'],
                        'skill_params' => $skill_ser,
                        'can_fav' => $can_fav,
                        'is_fav' => $is_fav,
                        'fav_count' => $fav_count,
                        'story_title' => isset($story_ser['title']) ? $story_ser['title'] : null,
                    ],
                    'story_data' => $story_data,
                    'end_point' => [
                        'api.cards.fav' => route('db.d4dj.web.api.cards.fav', [
                            'region' => request()->route('region'),
                            'card_id' => $serializeData['id'],
                        ]),
                    ],
                    'ways2get' => $GetWays,
                ];
                break;
            case 'characters-list':
                $favcount = [];
                $favourited = [];
                $canFavorite = false;
                if (auth()->check()) {
                    $canFavorite = true;
                    $user = auth()->user();
                    $db = self::GetData4MySQL('character_likes');
                    $query_data = [
                        'account_id' => $user->accountId,
                    ];
                    $_favs = $db->where($query_data)->pluck('character_id');
                    foreach ($_favs as $fav) {
                        $favourited[] = (string) $fav;
                    }
                }
                $total_favs = D4Helpers::GetData4MySQL('character_likes')
                    ->select('character_id', DB::raw('count(character_id) as total'))
                    ->groupBy('character_id')
                    ->get();
                foreach ($total_favs as $_val) {
                    $favcount[$_val->character_id] = $_val->total;
                }
                $data = [
                    'i18n' => [
                    ],
                    'chara_data' => [],
                    'fav_data' => [
                        'fav_count' => $favcount,
                        'fav_self' => $favourited,
                        'can_fav' => $canFavorite,
                    ],
                    'end_point' => [
                        'api.characters.fav' => route('db.d4dj.web.api.characters.fav', [
                            'region' => request()->route('region'),
                            'character_id' => ":charaId",
                        ]),
                    ],
                ];
                break;
            case 'event-rankings':
                $serializeData = self::GetSerializationData('event_master', $params);
                $story = null;
                $raid_rankings = null;
                if (self::GetNowTime() > $serializeData['startDate']) {
                    $story = self::GetEventStorys($serializeData['id'], $serializeData['type']);
                }
                $data = [
                    'i18n' => [
                    ],
                    'story_data' => $story,
                    'raid_rankings' => $raid_rankings,
                    'ext' => [
                        'is_growth' => $serializeData['type'] === 6,
                    ],
                    'end_point' => [
                    ],
                ];
                break;
            case 'gacha-detail':
                $serializeData = self::GetSerializationData('gacha_master', $params);
                $gacha_draw_opt = [];
                $stocks = [];
                $gacha_draws = self::GetGachaDrawSerializationDatasById($serializeData['id']);
                foreach ($gacha_draws as $gd) {
                    $gacha_draw_opt[] = [
                        'id' => $gd['id'],
                        'draw_amount' => array_sum($gd['drawAmounts']),
                        'stock_id' => $gd['StockPrimaryKey'],
                        'stock_amount' => $gd['stockAmount'],
                    ];
                    if (!isset($stocks[$gd['StockPrimaryKey']])) {
                        $stock = self::GetStockSerializationDataById($gd['StockPrimaryKey']);
                        $_stock = [
                            'id' => $gd['StockPrimaryKey'],
                            'name' => __('d4dj.gacha-detail_stock.unknown'),
                        ];
                        if ($stock != null) {
                            $_stock = [
                                'id' => $stock['id'],
                                'name' => $stock['name'],
                            ];
                        }
                        $stocks[$gd['StockPrimaryKey']] = $_stock;
                    }
                }
                $data = [
                    'i18n' => [
                        'gacha-detail_draw-title' => __('d4dj.gacha-detail_draw-title'),
                        'gacha-detail_draw-res_all-title' => __('d4dj.gacha-detail_draw-res_all-title'),
                        'gacha-detail_draw-labels_is-pickup' => __('d4dj.gacha-detail_draw-labels_is-pickup'),
                        'gacha-detail_draw-labels_is-not-pickup' => __('d4dj.gacha-detail_draw-labels_is-not-pickup'),
                        'gacha-detail_draw-chart_globals-title' => __('d4dj.gacha-detail_draw-chart_globals-title'),
                        'gacha-detail_draw-chart_pickup-title' => __('d4dj.gacha-detail_draw-chart_pickup-title'),
                        'card_filter-tool_filter_rarity-1' => __('d4dj.card_filter-tool_filter_rarity-1'),
                        'card_filter-tool_filter_rarity-2' => __('d4dj.card_filter-tool_filter_rarity-2'),
                        'card_filter-tool_filter_rarity-3' => __('d4dj.card_filter-tool_filter_rarity-3'),
                        'card_filter-tool_filter_rarity-4' => __('d4dj.card_filter-tool_filter_rarity-4'),
                        'card_filter-tool_filter_rarity-sp' => __('d4dj.card_filter-tool_filter_rarity-sp'),
                    ],
                    'gacha_data' => [
                        'id' => $serializeData['id'],
                        'name' => $serializeData['name'],
                        'draw_opt' => $gacha_draw_opt,
                    ],
                    'stock_data' => $stocks,
                    'end_point' => [
                        'api.gacha.exec' => route('db.d4dj.web.api.gacha.exec', [
                            'region' => request()->route('region'),
                            'gachaId' => ":gachaId",
                        ]),
                    ],
                ];
                break;
            case 'music-list-v2':
                [$music_master, $music_master_table] = D4Model::GetMstV2("music_master");
                [$chart_note_count_master, $chart_note_count_master_table] = D4Model::GetMstV2("chart_note_count_master");

                $musics = [];
                $music_struct = ['id', 'name', 'read_name', 'lyrist', 'composer', 'arranger', 'start_time', 'end_time', 'preview_url', 'bpm', 'is_hidden', 'category'];
                shuffle($music_struct);
                $clear_counts = [];
                $clear_count_struct = ['clear_rank', 'chart_id', 'diff_type', 'count'];
                shuffle($clear_count_struct);
                $charts = [];
                $chart_struct = ['id', 'mid', 'difficulty', 'level', 'level2'];
                shuffle($chart_struct);
                $chart_note_counts = [];
                $chart_note_count_struct = ['mid', 'count'];
                shuffle($chart_note_count_struct);
                $display_fields = [
                    $build_struct(['diffs', true, 0]),
                    $build_struct(['bpm', true, 0]),
                    $build_struct(['note_count', true, 0]),
                    $build_struct(['category', false, 0]),
                    $build_struct(['show_hidden', false, 1]),
                    $build_struct(['show_overtime', false, 1]),
                ];
                $display_field_struct = ['name', 'is_def', 'group'];
                $chart_difficulty_names = [
                    $build_struct([1, 'Easy']),
                    $build_struct([2, 'Normal']),
                    $build_struct([3, 'Hard']),
                    $build_struct([4, 'Expert']),
                ];
                $chart_difficulty_name_struct = ['difficulty', 'name'];

                foreach ($music_master as $_music) {
                    $ser = self::GetSerializationData('music_master', $_music);
                    if (self::GetNowTime() < $ser['startDate']) {
                        continue;
                    }
                    $music = [];
                    foreach ($music_struct as $struct_key) {
                        switch ($struct_key) {
                            case 'preview_url':
                                if (self::GetNowTime() < $ser['endDate']) {
                                    $music[] = base_url() . '/db/d4dj/images/4' . request()->route('region') . '/cri/preview/' . $ser['id'] . '.wav';
                                } else {
                                    $music[] = null;
                                }
                                break;
                            case 'read_name':
                                $music[] = $ser['readName'];
                                break;
                            case 'start_time':
                                $music[] = $ser['startDate'];
                                break;
                            case 'end_time':
                                $music[] = $ser['endDate'];
                                break;
                            case 'bpm':
                                $music[] = $ser['musicBpm'];
                                break;
                            case 'is_hidden':
                                $music[] = $ser['isHidden'];
                                break;
                            default:
                                $music[] = isset($ser[$struct_key]) ? $ser[$struct_key] : null;
                                break;
                        }
                    }
                    $musics[] = $build_struct($music);

                    foreach (self::GetMusicCharts($ser['id']) as $_c) {
                        $chart = [];
                        $serializeData2 = self::GetSerializationData('chart_master', $_c);
                        foreach ($chart_struct as $struct_key2) {
                            switch ($struct_key2) {
                                case 'level':
                                    $chart[] = !empty($serializeData2['overrideLevel']) ? $serializeData2['overrideLevel'] : $serializeData2['level'];
                                    break;
                                case 'mid':
                                    $chart[] = $ser['id'];
                                    break;
                                default:
                                    $chart[] = isset($serializeData2[$struct_key2]) ? $serializeData2[$struct_key2] : null;
                                    break;
                            }
                        }
                        $charts[] = $build_struct($chart);
                    }
                }

                if ($chart_note_count_master) {
                    $chart_note_count_master->each(function ($item, $key) use ($build_struct, $chart_note_count_struct, &$chart_note_counts) {
                        // 約0.04秒
                        $ser = self::GetSerializationData('chart_note_count_master', $item);
                        $chart_note_count = [];
                        foreach ($chart_note_count_struct as $struct_key) {
                            switch ($struct_key) {
                                case 'mid':
                                    $chart_note_count[] = $ser['chart_id'];
                                    break;
                                case 'count':
                                    $chart_note_count[] = $ser['normal_count'];
                                    break;
                                default:
                                    $chart_note_count[] = isset($ser[$struct_key]) ? $ser[$struct_key] : null;
                                    break;
                            }
                        }
                        $chart_note_counts[] = $build_struct($chart_note_count);
                    });
                }

                $data = [
                    'i18n' => [
                        'd4dj.music-list.new-music.title' => __('d4dj.music-list--new-musics'),
                        'd4dj.music-list.hardest-ap.title' => __('d4dj.music-list.hardest-ap.title'),
                        'd4dj.music-list.hardest-ap.no-data' => __('d4dj.music-list.hardest-ap.no-data'),

                        'd4dj.music-list.table-viewer.filter._' => __('d4dj.music-list.table-viewer.filter._'),
                        'd4dj.music-list.table-viewer.filter.diff' => __('d4dj.music-list.table-viewer.filter.diff'),
                        'd4dj.music-list.table-viewer.filter.name' => __('d4dj.music-list.table-viewer.filter.name'),
                        'd4dj.music-list.table-viewer.display._' => __('d4dj.music-list.table-viewer.display._'),
                        'd4dj.music-list.table-viewer.display.fields' => __('d4dj.music-list.table-viewer.display.fields'),
                        'd4dj.music-list.table-viewer.display.others' => __('d4dj.music-list.table-viewer.display.others'),
                        'd4dj.music-list.table-viewer.field._' => __('d4dj.music-list.table-viewer.field._'),
                        'd4dj.music-list.table-viewer.field.diffs' => __('d4dj.music-list.table-viewer.field.diffs'),
                        'd4dj.music-list.table-viewer.field.bpm' => __('d4dj.music-list.table-viewer.field.bpm'),
                        'd4dj.music-list.table-viewer.field.note_count' => __('d4dj.music-list.table-viewer.field.note_count'),
                        'd4dj.music-list.table-viewer.field.show_hidden' => __('d4dj.music-list.table-viewer.field.show_hidden'),
                        'd4dj.music-list.table-viewer.field.show_overtime' => __('d4dj.music-list.table-viewer.field.show_overtime'),
                        'd4dj.music-list.table-viewer.field.category' => __('d4dj.music-list.table-viewer.field.category'),

                        'd4dj.music-detail--chart-info.title' => __('d4dj.music-detail--chart-info.title'),
                        'd4dj.music-detail--chart-info.lyrist' => __('d4dj.music-detail--chart-info.lyrist'),
                        'd4dj.music-detail--chart-info.composer' => __('d4dj.music-detail--chart-info.composer'),
                        'd4dj.music-detail--chart-info.arranger' => __('d4dj.music-detail--chart-info.arranger'),

                        'd4dj.music.category.0' => __('d4dj.music.category.0'),
                        'd4dj.music.category.1' => __('d4dj.music.category.1'),
                        'd4dj.music.category.2' => __('d4dj.music.category.2'),
                        'd4dj.music.category.3' => __('d4dj.music.category.3'),
                        'd4dj.music.category.4' => __('d4dj.music.category.4'),
                        'd4dj.music.category.5' => __('d4dj.music.category.5'),
                    ],
                    'data' => [
                        'musics' => [
                            "sk" => $build_struct($music_struct, true),
                            "sv" => $musics,
                        ],
                        'clear_counts' => [
                            "sk" => $build_struct($clear_count_struct, true),
                            "sv" => $clear_counts,
                        ],
                        'charts' => [
                            "sk" => $build_struct($chart_struct, true),
                            "sv" => $charts,
                        ],
                        'display_fields' => [
                            "sk" => $build_struct($display_field_struct, true),
                            "sv" => $display_fields,
                        ],
                        'chart_note_counts' => [
                            "sk" => $build_struct($chart_note_count_struct, true),
                            "sv" => $chart_note_counts,
                        ],
                        'chart_difficulty_names' => [
                            "sk" => $build_struct($chart_difficulty_name_struct, true),
                            "sv" => $chart_difficulty_names,
                        ],
                    ],
                    'end_point' => [
                        'music.detail' => route('db.d4dj.web.music.detail', [
                            'region' => request()->route('region'),
                            'musicId' => ':musicId',
                        ]),
                        'music_cover' => base_url() . '/db/d4dj/images/4' . $Region . '/ab/music_jacket/:music_id.png',
                        'api.music.fetch_music_ap_count' => route('db.d4dj.web.api.music.fetch_music_ap_count', [
                            'region' => request()->route('region'),
                        ]),
                    ],
                ];
                break;
            case 'music-detail':
                $serializeData = $params;
                $charts = [];
                $audioEnable = false;
                $musicStatus = false;
                $full_url = null;
                $D4_REGION = [
                    'TW', 'JP', 'EN',
                ];
                $YT_LINK = [
                    5050261 => [
                        'Expert' => 'https://www.youtube.com/watch?v=9Lagqop2mOw',
                        'Expert(手元)' => 'https://www.youtube.com/watch?v=8TVQJB8r_GY',
                    ],
                    5050262 => [
                        'Expert' => 'https://www.youtube.com/watch?v=Yh4mTOL9F1Y',
                    ],
                    3020040 => [
                        'Expert 理論値PFC 手元動画' => 'https://www.youtube.com/watch?v=equKiq7Djug',
                    ],
                ];
                $chartIds = [];
                $scores = [];
                foreach (self::GetMusicCharts($serializeData['id']) as $_c) {
                    $serializeData2 = self::GetSerializationData('chart_master', $_c);
                    $chartIds[] = $serializeData2['id'];
                }
                $db = self::GetData4MySQL('player_charts');
                $db->select('id', 'chartId', 'userId', 'score', 'maxCombo', 'soloScore', 'clearRank', 'displayName', 'region')
                    ->whereIn('chartId', $chartIds)
                    ->where('score', '!=', 0)
                    ->where('clearRank', '>=', 4)
                    ->chunkById(5000, function ($rankings) use (&$scores) {
                        foreach ($rankings as $rank) {
                            $scores[] = (array) $rank;
                        }
                    });
                foreach (self::GetMusicCharts($serializeData['id']) as $_c) {
                    $serializeData2 = self::GetSerializationData('chart_master', $_c);
                    $score = [];
                    foreach ([0, 1, 2] as $_region) {
                        $db = self::GetData4MySQL('player_charts');
                        $query_data = [
                            'chartId' => $serializeData2['id'],
                            // ['score', '<>', '0'],
                            'region' => $_region,
                        ];
                        $_scores = [];
                        foreach ($scores as $score2) {
                            if ((int) $score2['chartId'] == $serializeData2['id'] && (int) $score2['region'] == $_region) {
                                $_scores[] = $score2;
                            }
                        }
                        usort($_scores, function ($a, $b) {
                            if ($b['clearRank'] != $a['clearRank']) {
                                return $b['clearRank'] - $a['clearRank'];
                            }
                            return $b['score'] - $a['score'];
                        });
                        $_scores = array_slice($_scores, 0, 50);
                        foreach ($_scores as $_score) {
                            $score[] = [
                                'userId' => $_score['userId'],
                                'score' => $_score['score'],
                                'maxCombo' => $_score['maxCombo'],
                                'soloScore' => $_score['soloScore'],
                                'clearRank' => $_score['clearRank'],
                                'displayName' => $_score['displayName'],
                                'region' => $D4_REGION[$_score['region']],
                                'profile' => route('db.d4dj.web.player.detail', ['userId' => $_score['userId'], 'region' => strtolower($D4_REGION[$_score['region']])]),
                            ];
                        }

                    }
                    usort($score, function ($a, $b) {
                        if ($b['clearRank'] != $a['clearRank']) {
                            return $b['clearRank'] - $a['clearRank'];
                        }
                        return $b['score'] - $a['score'];
                    });
                    $charts[] = [
                        'id' => $serializeData2['id'],
                        'difficulty' => $serializeData2['difficulty'],
                        'level' => $serializeData2['level'],
                        'overrideLevel' => $serializeData2['overrideLevel'],
                        'score' => $score,
                    ];
                }

                if (self::GetNowTime() >= $serializeData['startDate'] && self::GetNowTime() <= $serializeData['endDate']) {
                    $audioEnable = true;
                    if (self::GetNowTime() <= $serializeData['endDate']) {
                        $musicStatus = true;
                    }
                    if (auth()->check()) {
                        $canFavorite = true;
                        $user = auth()->user();
                        $fs = time();

                        $hash_data = [
                            't' => $fs,
                            'accountId' => $user->accountId,
                            'authKeyVer' => 1,
                            'service' => 'd4dj.cri',
                            'payload' => $serializeData['id'],
                        ];
                        $hash_data_a = $hash_data;
                        $authKey = 'DSGW';
                        ksort($hash_data_a);
                        foreach ($hash_data_a as $hdk => $hdd) {
                            $authKey .= $hdk . $hdd;
                        }
                        $authKey .= 'DSPYTHON-D4DJ_CRI';
                        $authKey2 = md5($authKey);
                        $hash_data['authKey'] = $authKey2;
                        $full_url = base_url() . '/db/d4dj/images/4' . request()->route('region') . '/cri/' . $serializeData['id'] . '.wav?' . http_build_query($hash_data);
                    }
                }

                $clear_info_counts = PlayerCharts::selectRaw("COUNT(*) AS total_count,
                    SUM(CASE WHEN `clearRank` = 5 THEN 1 ELSE 0 END) AS ap_count,
                    SUM(CASE WHEN `clearRank` = 4 THEN 1 ELSE 0 END) AS ag_count,
                    SUM(CASE WHEN `clearRank` = 3 THEN 1 ELSE 0 END) AS fc_count,
                    SUM(CASE WHEN `clearRank` != 0 THEN 1 ELSE 0 END) AS pass_count")
                    ->whereIn('chartId', $chartIds)
                    ->first();
                $clear_info = $clear_info_counts;

                $data = [
                    'i18n' => [
                        'music-detail--chart-audio--preview-title' => __('d4dj.music-detail--chart-audio--preview-title'),
                        'music-detail--chart-audio--full-title' => __('d4dj.music-detail--chart-audio--full-title'),
                        'music-detail--chart-reanking-title' => __('d4dj.music-detail--chart-reanking-title'),
                        'music-detail--chart-reanking--table-field-player' => __('d4dj.music-detail--chart-reanking--table-field-player'),
                        'music-detail--chart-reanking--table-field-score' => __('d4dj.music-detail--chart-reanking--table-field-score'),
                        'music-detail--chart-reanking--table-field-clear' => __('d4dj.music-detail--chart-reanking--table-field-clear'),
                        'music-detail--chart-reanking--table-field-region' => __('d4dj.music-detail--chart-reanking--table-field-region'),
                        'music-detail--chart-ranking--no-score' => __('d4dj.music-detail--chart-ranking--no-score'),
                        'music-detail--chart-info.title' => __('d4dj.music-detail--chart-info.title'),
                        'music-detail--chart-info.lyrist' => __('d4dj.music-detail--chart-info.lyrist'),
                        'music-detail--chart-info.composer' => __('d4dj.music-detail--chart-info.composer'),
                        'music-detail--chart-info.arranger' => __('d4dj.music-detail--chart-info.arranger'),
                        'music-detail--chart-info.bpm' => __('d4dj.music-detail--chart-info.bpm'),
                        'music-detail--chart-info.date.start' => __('d4dj.music-detail--chart-info.date.start'),
                        'music-detail--chart-info.date.end' => __('d4dj.music-detail--chart-info.date.end'),
                        'music-detail--yt-refs--title' => __('d4dj.music-detail--yt-refs.title'),
                        'music-detail--yt-refs--no-data' => __('d4dj.music-detail--yt-refs.no-data'),
                        'music-detail--clear-count--title' => __('d4dj.music-detail--clear-count--title'),
                        'music-detail--clear-count--total.title' => __('d4dj.music-detail--clear-count--total.title'),
                        'music-detail--clear-count--ag.title' => __('d4dj.music-detail--clear-count--ag.title'),
                        'music-detail--clear-count--ap.title' => __('d4dj.music-detail--clear-count--ap.title'),
                    ],
                    'music' => [
                        'id' => $serializeData['id'],
                        'name' => $serializeData['name'],
                        'pic' => base_url() . '/db/d4dj/images/4' . request()->route('region') . '/ab/music_jacket/' . $serializeData['id'] . '.png',
                        'readName' => $serializeData['readName'],
                        'lyrist' => $serializeData['lyrist'],
                        'composer' => $serializeData['composer'],
                        'arranger' => $serializeData['arranger'],
                        'bpm' => $serializeData['musicBpm'],
                        'startDate' => $serializeData['startDate'],
                        'endDate' => $serializeData['endDate'],
                        'hasMovie' => $serializeData['hasMovie'],
                        'charts' => $charts,
                        'chartVer' => '6',
                        'preview_url' => base_url() . '/db/d4dj/images/4' . request()->route('region') . '/cri/preview/' . $serializeData['id'] . '.wav',
                        'full_url' => $full_url,
                        'audioEnable' => $audioEnable,
                        'hca_key' => D4Model::GetMusicHcaKey($serializeData['id'], request()->route('region'), $musicStatus),
                    ],
                    'youtube_refs' => isset($YT_LINK[$serializeData['id']]) ? $YT_LINK[$serializeData['id']] : null,
                    'clear_info' => $clear_info,
                    'end_point' => [
                        'img.chart-view' => base_url() . '/db/d4dj/images/4' . request()->route('region') . '/ab/chart_view/:musicId/:diff/:version.png',
                    ],
                ];
                break;
            case 'player-detail':
                $serializeData = $params;
                $chartClearInfo = null;
                $musics = [];
                $musicIds = [];
                $_chartids = [];
                $allMusic = self::GetAllMusicAndChart(); // all
                if (isset($serializeData['ChartClearInfos'])) {
                    $chartClearInfo = [];
                    $chartSer = self::GetChartSerializationDataByIdV2(array_keys($serializeData['ChartClearInfos']));
                    foreach ($serializeData['ChartClearInfos'] as $cid => $_cci) {
                        $ser2 = self::GetSerializationData('ClearInfo', $_cci);
                        $_chartids[] = $cid;
                        $ser3 = $chartSer[$cid];
                        $music_id = $ser3['MusicPrimaryKey'];
                        if (!in_array($music_id, $musicIds)) {
                            $musicIds[] = $music_id;
                        }
                        $chartClearInfo[$cid] = [
                            'id' => $ser3['id'],
                            'music_id' => $music_id,
                            'difficulty' => $ser3['difficulty'],
                            'lv' => $ser3['level'],
                            'score' => $ser2['Score'],
                            'max_combo' => $ser2['MaxCombo'],
                            'clear_count' => $ser2['ClearCount'],
                            'solo_score' => $ser2['SoloScore'],
                            'clear_rank' => $ser2['ClearRank'],
                            'technical_score' => $ser2['TechnicalScore'],
                        ];
                    }
                    foreach ($allMusic['chartIdsByGroup'] as $clv => $cids) {
                        foreach ($cids as $cid2) {
                            if (!in_array($cid2, $_chartids)) {
                                $ser3 = self::GetChartSerializationDataById($cid2);
                                $music_id = $ser3['MusicPrimaryKey'];
                                $chartClearInfo[$cid2] = [
                                    'id' => $ser3['id'],
                                    'music_id' => $music_id,
                                    'difficulty' => $ser3['difficulty'],
                                    'lv' => $ser3['level'],
                                    'score' => 0,
                                    'max_combo' => 0,
                                    'clear_count' => 0,
                                    'solo_score' => 0,
                                    'clear_rank' => 0,
                                    'technical_score' => 0,
                                ];
                            }
                        }
                    }
                }
                $musicSer = self::GetMusicSerializationDataByIdV2($musicIds);
                foreach ($musicIds as $musicId) {
                    $ser4 = $musicSer[$musicId];
                    $musics[] = [
                        'id' => $ser4['id'],
                        'name' => $ser4['name'],
                        'bpm' => $ser4['musicBpm'],
                        'pic' => base_url() . '/db/d4dj/images/4' . $Region . '/ab/music_jacket/' . $musicId . '.png',
                        'preview' => base_url() . '/db/d4dj/images/4' . $Region . '/cri/preview/' . $musicId . '.wav',
                    ];
                }
                $data = [
                    'i18n' => [
                        'player-detail--chartClearInfo-title' => __('d4dj.player-detail--chartClearInfo-title'),
                        'player-detail--chart-ranking--no-score' => __('d4dj.player-detail--chart-ranking--no-score'),

                        'chart-clear-view--title' => __('d4dj.chart-clear-view--title'),
                        'chart-clear-view--rank-type--title' => __('d4dj.chart-clear-view--rank-type--title'),
                        'chart-clear-view--rank-type--none' => __('d4dj.chart-clear-view--rank-type--none'),
                        'chart-clear-view--rank-type--ag' => __('d4dj.chart-clear-view--rank-type--ag'),
                        'chart-clear-view--rank-type--ap' => __('d4dj.chart-clear-view--rank-type--ap'),
                        'chart-clear-view--rank-type--not-ag' => __('d4dj.chart-clear-view--rank-type--not-ag'),
                        'chart-clear-view--rank-type--not-ap' => __('d4dj.chart-clear-view--rank-type--not-ap'),
                        'card_filter-tool_result-count' => __('d4dj.card_filter-tool_result-count'),
                        'chart-clear-view--diff-type--title' => __('d4dj.chart-clear-view--diff-type--title'),
                        'chart-clear-view--diff-type--none' => __('d4dj.chart-clear-view--diff-type--none'),
                        'chart-clear-view--diff-type--ma' => __('d4dj.chart-clear-view--diff-type--ma'),
                        'chart-clear-view--no-data' => __('d4dj.chart-clear-view--no-data'),
                    ],
                    'player' => [
                        'id' => 0,
                        'chartClearInfo' => $chartClearInfo,
                    ],
                    'music_data' => $musics,
                    'ext' => [
                        'all_music' => $allMusic,
                        'over_music' => null,
                    ],
                    'end_point' => [
                        'music.detail' => route('db.d4dj.web.music.detail', [
                            'region' => request()->route('region'),
                            'musicId' => ':musicId',
                        ]),
                        'music.pic.res' => base_url() . '/db/d4dj/images/4' . $Region . '/ab/music_jacket/:mid.png',
                    ],
                ];
                break;
        }
        if ($data) {
            if (isset($data['i18n'])) {
                $data['i18n']['fav-btn_card'] = __('d4dj.fav-btn_card');
                $data['i18n']['msg-need_login'] = __('d4dj.msg-need_login');
            }
            $data['common'] = [
                'account_id' => auth()->check() ? auth()->user()->accountId : -1,
                'region' => request()->route('region'),
            ];
            $data['_G'] = microtime(true) - $DEBUG_TIME;
        }
        return json_encode($data);
    }

    public static function GetRegionType($region = null)
    {
        if ($region == null) {
            $region = request()->route('region');

            if (empty($region)) {
                $region = 'jp';
            }
        }
        switch ($region) {
            case 'tw':
                return 0;
            case 'jp':
                return 1;
            case 'en':
                return 2;
            default:
                PushDC::dispatch("[ D4DJ ] GetRegionType Faild: got unknower value: {$region}");
                break;
        }
        throw new \InvalidArgumentException();
    }

    public static function GetRegionByType($region)
    {
        switch ((int) $region) {
            case 0:
                return "tw";
            case 1:
                return "jp";
            case 2:
                return "en";
            default:
                PushDC::dispatch("[ D4DJ ] GetRegionByType Faild: got unknower value: {$region}");
                break;
        }
        throw new \InvalidArgumentException();
    }

    public static function GetRaidBossTotalDamage($eventId)
    {
        $db = self::GetData4MySQL("raid_event_rankings");
        $query_data = [
            'eventId' => $eventId,
            'region' => self::GetRegionType(request()->route('region')),
        ];

        $users = [];
        $userName = [];
        $db->where($query_data)->chunkById(100, function ($rankings) use (&$users, &$userName) {
            foreach ($rankings as $rank) {
                $userId = (string) $rank->userId;
                if (!isset($users[$userId])) {
                    $users[$userId] = 0;
                    $userDetail = D4Model::GetProfileDetailByUserId($userId, request()->route('region'), false);
                    if (isset($userDetail['Profile']['Nickname'])) {
                        $userName[$userId] = $userDetail['Profile']['Nickname'];
                    } else {
                        $userName[$userId] = "(未知玩家)";
                    }
                }
                $users[$userId] += $rank->point;
            }
        });
        if (!$users) {
            return null;
        }
        arsort($users, 1);
        return [
            'users' => $users,
            'userName' => $userName,
        ];
    }

    public static function GetRaidEventAllRankings($eventId)
    {
        $db = self::GetData4MySQL("raid_event_rankings");
        $query_data = [
            'eventId' => $eventId,
            'region' => self::GetRegionType(request()->route('region')),
        ];
        $select_data = [
            'id', 'eventId', 'bossId', 'seq', 'point', 'rank', 'userId', 'createdTime', 'updateTime',
        ];

        $all_rankings = [];
        $all_users = [];
        $db->select($select_data)->where($query_data)->chunkById(100, function ($rankings) use (&$all_rankings, &$all_users) {
            foreach ($rankings as $rank) {
                $seq = (string) $rank->seq;
                $userId = (string) $rank->userId;
                if (!isset($all_rankings[$seq])) {
                    $all_rankings[$seq] = [];
                }
                $all_rankings[$seq][] = (array) $rank;
                if (!isset($all_users[$userId])) {
                    $all_users[$userId] = [
                        'displayName' => "(未知玩家)",
                    ];
                    $userDetail = D4Model::GetProfileDetailByUserId($userId, request()->route('region'), false);
                    if (isset($userDetail['Profile']['Nickname'])) {
                        $all_users[$userId]['displayName'] = $userDetail['Profile']['Nickname'];
                    }
                }
            }
        });
        if (!$all_rankings) {
            return null;
        }
        return [
            'bosses' => $all_rankings,
            '尾刀仔' => null,
            'users' => $all_users,
        ];
    }

    public static function GetSerializationRarityPrimaryKey($raw_rarity)
    {
        switch ($raw_rarity) {
            case 1:
                return 1;
            case 2:
                return 2;
            case 3:
            case 5:
                return 3;
            case 4:
            case 6:
            case 7:
                return 4;

            default:
                PushDC::dispatch("[D4DJ] GetSerializationRarityPrimaryKey got unknower value: {$raw_rarity}")->onQueue('LOG');
                return 0;
        }
    }

    public static function GetRaveShiftSerializationData($type = 0)
    {
        [$event_rave_shift_master, $ChartMaster_table] = D4Model::GetMstV2("event_rave_shift_master");
        $EventRaveShiftMaster = $event_rave_shift_master;
        $res = [];
        foreach ($EventRaveShiftMaster as $chart) {
            $ser = D4Helpers::GetSerializationData('event_rave_shift_master', $chart);
            switch ($type) {
                case 0:
                    // all
                    $res[] = $ser;
                    break;
                case 1:
                    // now
                    if (self::GetNowTime() >= $ser['startDate'] && self::GetNowTime() < $ser['endDate']) {
                        return $ser;
                    }
                    break;
                case 2:
                    // next
                    if (self::GetNowTime() < $ser['startDate']) {
                        $res[] = $ser;
                        // return $ser;
                    }
                    break;
                default:
                    PushDC::dispatch("[D4DJ] GetRaveShiftSerializationData got unknower value: {$type}")->onQueue('LOG');
                    return 0;
            }
        }
        usort($res, function ($a, $b) {
            return $a['startDate'] - $b['startDate'];
        });
        if ($type == 2) {
            if ($res) {
                return $res[0];
            }

            return null;
        }

        return $res;
    }

    public static function GetRaveClubNameById($clubId)
    {
        [$ee, $ChartMaster_table] = D4Model::GetMstV2("event_rave_club_master");
        $event_rave_club_master = $ee;
        if ($clubId === 0) {
            return "-";
        }

        foreach ($event_rave_club_master as $chart) {
            $ser = D4Helpers::GetSerializationData('event_rave_club_master', $chart);
            if ($ser['id'] == $clubId) {
                return $ser['name'];
            }

        }
        PushDC::dispatch("[D4DJ] GetRaveClubNameById cant find CLUB_NAME: {$clubId}")->onQueue('LOG');
        return '未知';
    }

    public static function GetGachaSummaryWordById($SummaryPrimaryKey)
    {
        [$ee, $ChartMaster_table] = D4Model::GetMstV2("gacha_summary_word_master");
        $gacha_summary_word_master = $ee;
        foreach ($gacha_summary_word_master as $chart) {
            $ser = D4Helpers::GetSerializationData('gacha_summary_word_master', $chart);
            if ($ser['id'] == $SummaryPrimaryKey) {
                return $ser['text'];
            }

        }
        return '未知';
    }

    public static function GetAllOverTimeMusic()
    {
        $res = [];
        [$music_master, $ChartMaster_table] = D4Model::GetMstV2("music_master");
        $nT = self::GetNowTime();
        $musicIds = [];
        foreach ($music_master as $music) {
            $ser = D4Helpers::GetSerializationData('music_master', $music);
            if ($ser['startDate'] > $nT || $ser['endDate'] <= $nT) {
                $musicIds[] = $ser['id'];
            }
        }
        $res = self::GetMusicChartIdsV2($musicIds);
        return $res;
    }

    public static function GetAllMusicAndChart()
    {
        $res = [];
        [$music_master, $ChartMaster_table] = D4Model::GetMstV2("music_master");
        [$ChartMaster, $ChartMaster_table] = D4Model::GetMstV2("chart_master");
        $nT = self::GetNowTime();
        $musics = [];
        $musicIds = [];
        $musicIdByOverTimes = [];
        $chartIdsByGroup = [];
        $chartIdsByMusic = [];
        foreach ($music_master as $music) {
            $ser = D4Helpers::GetSerializationData('music_master', $music);
            if ($ser['excludeChallenge']) {
                continue;
            }

            if ($ser['startDate'] <= $nT && $ser['endDate'] > $nT) {
                $musics[$ser['id']] = [
                    'name' => $ser['name'],
                    'over' => false,
                ];
                $musicIds[] = $ser['id'];
            }
        }
        foreach ($ChartMaster as $chart) {
            $ser = D4Helpers::GetSerializationData('chart_master', $chart);
            if (!in_array($ser['MusicPrimaryKey'], $chartIdsByMusic)) {
                $chartIdsByMusic[] = $ser['MusicPrimaryKey'];
            }
            if (in_array($ser['MusicPrimaryKey'], $musicIds)) {
                if (!isset($chartIdsByGroup[$ser['difficulty']])) {
                    $chartIdsByGroup[$ser['difficulty']] = [];
                }
                $chartIdsByGroup[$ser['difficulty']][] = $ser['id'];
            }
        }
        $musicIds = array_values(array_filter($musicIds, static function ($mid) use ($chartIdsByMusic) {
            return in_array($mid, $chartIdsByMusic);
        }));
        $res = [
            'musics' => $musics,
            'musicIds' => $musicIds,
            'chartIdsByGroup' => $chartIdsByGroup,
        ];
        return $res;
    }

    public static function GetUserMusicDifficultyClearCount(int $userId, $region)
    {
        $base_res = [
            'ap' => 0,
            'fc' => 0,
            'cl' => 0,
        ];
        $res = [
            'PerfectFullCombo' => 0,
            'GreatFullCombo' => 0,
            'FullCombo' => 0,
            'Clear' => 0,
            'NotFullCombo' => 0,
            'Rank' => -1,
        ];
        $selectRawCmd = "";
        $diffs = ['ez' => 1, 'nm' => 2, 'hr' => 3, 'ex' => 4];
        foreach ($diffs as $key => $value) {
            $selectRawCmd .= "COUNT(CASE WHEN SUBSTRING(chartId, -1) = '{$value}' THEN 1 END) AS {$key},";
            $selectRawCmd .= "COUNT(CASE WHEN (clearRank >= 5 and SUBSTRING(chartId, -1) = '{$value}') THEN 1 END) AS {$key}_PerfectFullCombo,";
            $selectRawCmd .= "COUNT(CASE WHEN (clearRank >= 4 and SUBSTRING(chartId, -1) = '{$value}') THEN 1 END) AS {$key}_GreatFullCombo,";
            $selectRawCmd .= "COUNT(CASE WHEN (clearRank >= 3 and SUBSTRING(chartId, -1) = '{$value}') THEN 1 END) AS {$key}_FullCombo,";
            $selectRawCmd .= "COUNT(CASE WHEN (clearRank != 0 and SUBSTRING(chartId, -1) = '{$value}') THEN 1 END) AS {$key}_Clear,";
        }
        $selectRawCmd .= "COUNT(CASE WHEN clearRank >= 5 THEN 1 END) AS PerfectFullCombo,
            COUNT(CASE WHEN clearRank >= 4 THEN 1 END) AS GreatFullCombo,
            COUNT(CASE WHEN clearRank >= 3 THEN 1 END) AS FullCombo,
            COUNT(CASE WHEN clearRank != 0 THEN 1 END) AS Clear,
            COUNT(CASE WHEN clearRank = 1 THEN 1 END) AS NotFullCombo";
        $musicResults = PlayerCharts::useIndex('key_user_chart_clearRank')->select("userId", "region")
            ->selectRaw($selectRawCmd)
            ->where('region', $region)
            ->groupBy('userId', 'region')
            ->get();
        $rank = 1;
        $musicResults = $musicResults->sortByDesc('PerfectFullCombo');
        $musicResults->each(function ($result) use (&$rank) {
            $result->rank = $rank++;
        });
        $userResult = $musicResults->first(function ($result) use ($userId) {
            return $result->userId == $userId;
        });
        if ($userResult) {
            $userId = $userResult->userId;
            $res['PerfectFullCombo'] = $userResult->PerfectFullCombo;
            $res['GreatFullCombo'] = $userResult->GreatFullCombo;
            $res['FullCombo'] = $userResult->FullCombo;
            $res['Clear'] = $userResult->Clear;
            $res['NotFullCombo'] = $userResult->NotFullCombo;
            $res['Rank'] = $userResult->rank;
            foreach ($diffs as $key => $value) {
                $_res = [];
                $_res['PerfectFullCombo'] = $userResult->{$key . "_PerfectFullCombo"};
                $_res['GreatFullCombo'] = $userResult->{$key . "_GreatFullCombo"};
                $_res['FullCombo'] = $userResult->{$key . "_FullCombo"};
                $_res['Clear'] = $userResult->{$key . "_Clear"};
                $res[$key] = $_res;
            }
        } else {
            // not found
        }
        return $res;
    }

    public static function issueGlobalEventInfoDiv()
    {
        $results = DB::table(DB::raw('(
            WITH ranked_table AS (
                SELECT eventId, `point`, `rank`
                FROM d4dj.event_rankings
                WHERE `number` = 0 AND region = ' . self::GetRegionType() . '
            )
            SELECT
                eventId,
                MAX(CASE WHEN `rank` = 1 THEN `point` ELSE NULL END) AS top_1_point,
                MAX(CASE WHEN `rank` = 3 THEN `point` ELSE NULL END) AS top_3_point,
                MAX(CASE WHEN `rank` = 5 THEN `point` ELSE NULL END) AS top_5_point,
                MAX(CASE WHEN `rank` = 10 THEN `point` ELSE NULL END) AS top_10_point,
                MAX(CASE WHEN `rank` = 20 THEN `point` ELSE NULL END) AS top_20_point
            FROM ranked_table
            GROUP BY eventId
        ) AS subquery'))
            ->get();
        $results = $results->filter(function ($r) {
            return $r->top_1_point != 0;
        });
        $results = $results->sortByDesc('eventId');
        $max_results = $results->take(15);
        $recent_count = 3;
        $recents = $results->take($recent_count);
        $max_point = $results->max('top_1_point');
        $avg_t1 = round($recents->avg('top_1_point'));
        $avg_t3 = round($recents->avg('top_3_point'));
        $avg_t5 = round($recents->avg('top_5_point'));
        $avg_t10 = round($recents->avg('top_10_point'));
        $avg_t20 = round($recents->avg('top_20_point'));
        $region = request()->route('region');
        $curr_event = D4Helpers::GetCurrEventData($region);
        $event_id = 0;
        if ($curr_event != null) {
            $event_id = $curr_event['id'];
        }
        $render_data = $max_results->sortBy('eventId')->values();
        $echarts_option = [
            'title' => [
                'text' => 'Event Ranks',
            ],
            'tooltip' => [
                'trigger' => 'axis',
            ],
            'legend' => [
                'data' => ['T1', 'T3', 'T5', 'T10', 'T20'],
            ],
            'grid' => [
                'left' => '3%',
                'right' => '4%',
                'bottom' => '3%',
                'containLabel' => true,
            ],
            'toolbox' => [
                'feature' => [
                ],
            ],
            'xAxis' => [
                'type' => 'category',
                'boundaryGap' => false,
                'data' => $render_data->pluck('eventId'),
            ],
            'yAxis' => [
                'type' => 'value',
            ],
            'series' => [
                [
                    'name' => 'T1',
                    'type' => 'line',
                    // 'stack' => 'Total',
                    'data' => $render_data->pluck('top_1_point'),
                ],
                [
                    'name' => 'T3',
                    'type' => 'line',
                    // 'stack' => 'Total',
                    'data' => $render_data->pluck('top_3_point'),
                ],
                [
                    'name' => 'T5',
                    'type' => 'line',
                    'stack' => 'Total',
                    'data' => $render_data->pluck('top_5_point'),
                ],
                [
                    'name' => 'T10',
                    'type' => 'line',
                    // 'stack' => 'Total',
                    'data' => $render_data->pluck('top_10_point'),
                ],
                [
                    'name' => 'T20',
                    'type' => 'line',
                    // 'stack' => 'Total',
                    'data' => $render_data->pluck('top_20_point'),
                ],
            ],
        ];
        $d3_chart = '<script>

        const data = ' . $max_results->sortBy('eventId')->values()->toJson() . ';
        // D3.js 用於生成簡單的條形圖
        const width = 800;
        const height = 300;
        const margin = {top: 20, right: 30, bottom: 20, left: 80};
        const event_id = ' . $event_id . ';

        const svg = d3.select("#rank_chart")
            .append("svg")
            .attr("width", width)
            .attr("height", height);

        // X 軸是 eventId
        const x = d3.scalePoint()
            .domain(data.map(d => d.eventId))
            .range([margin.left, width - margin.right]);

        // Y 軸是 point
        const y = d3.scaleLinear()
            .domain([0, d3.max(data, d => d.top_1_point)]).nice()
            .range([height - margin.bottom, margin.top]);

            // 定义折线
            const line = d3.line()
                .x(d => x(d.eventId))
                .y(d => y(d.top_1_point));

        // 定义一个函数来调整图表大小
        function resize() {
            // 获取容器的宽度
            const width = document.getElementById("rank_chart").clientWidth;

            // 更新 SVG 的宽度
            svg.attr("width", width);

            // 更新 X 轴比例尺的范围
            x.range([margin.left, width - margin.right]);

            // 移除旧的元素
            svg.selectAll("*").remove();

            // 重新绘制 X 轴
            svg.append("g")
                .attr("transform", `translate(0,${400 - margin.bottom})`)
                .call(d3.axisBottom(x));

            // 重新绘制 Y 轴
            svg.append("g")
                .attr("transform", `translate(${margin.left},0)`)
                .call(d3.axisLeft(y));

            // 重新绘制折线
            svg.append("path")
                .datum(data)
                .attr("fill", "none")
                .attr("stroke", "steelblue")
                .attr("stroke-width", 1.5)
                .attr("d", line);

            // 可选：在每个点上添加圆点
            svg.selectAll("circle")
                .data(data)
                .join("circle")
                .attr("cx", d => x(d.eventId))
                .attr("cy", d => y(d.top_1_point))
                .attr("r", 3)
                .attr("fill", (d, i) => d.eventId == event_id ? "red" : "steelblue");

        }

        // 当窗口大小变化时，调整图表大小
        window.addEventListener("resize", resize);

        // 初始化绘制图表
        setTimeout(()=> {resize();}, 1000);
</script><script src="https://d3js.org/d3.v7.min.js"></script>';
        $echarts_chart = '<script src="https://cdn.jsdelivr.net/npm/echarts@5.5.1/dist/echarts.min.js" data-turbolinks-track="reload"></script><script type="text/javascript" data-turbolinks-track="reload">
        $(document).ready(function() {
      var myChart = echarts.init(document.getElementById("rank_chart"), "dark");

      // 指定图表的配置项和数据
      var option = ' . json_encode($echarts_option) . ';


        // 当窗口大小变化时，调整图表大小
        window.addEventListener("resize",  function() {
            myChart.resize();
        });
        setTimeout(()=> {
            // 使用刚指定的配置项和数据显示图表。
            myChart.setOption(option);
            myChart.resize();
      }, 1500);
    });
    </script>';
        $res = '<!-- Global Event Info -->
            <div>
                    <div class="rounded border-black outline ring-offset-2 ring-4">歷史最高得點: ' . $max_point . '</div>
                    <div id="rank_chart" style="height:400px;"></div>
                    ' . $echarts_chart . '
            </div>';
        return $res;
    }
}
