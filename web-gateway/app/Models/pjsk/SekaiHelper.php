<?php

namespace App\Models\pjsk;

use App\Jobs\PushDC;
use App\Libraries\CommentBundle;
use App\Libraries\Sekai\MstStoreV2;
use App\Models\Model;
use App\Models\pjsk\ProjectSekai;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SekaiHelper extends Model
{
    public static function GenerateMasterData4Js($data_name, $params = null)
    {
        $data = [];
        switch ($data_name) {
            case 'music-data':
                $data = [
                    "id" => $params['id'],
                    "name" => $params['title'],
                    "pic" => base_url() . '/db/pjsk/images/ab/music/jacket/' . $params['assetbundleName'] . '/' . $params['assetbundleName'] . '.png',
                ];
                break;
            case 'areatalk-scenario-data':
                $TalkData = collect($params['TalkData'])->map(function ($item) {
                    return [
                        "text" => $item['Body'],
                        "display_name" => $item['WindowDisplayName'],
                        "characters" => collect($item['TalkCharacters'])->pluck('Character2dId')->all(),
                    ];
                });
                $CharacterMaps = $TalkData->pluck('characters')->flatten()->unique()->map(function ($item) {
                    return [
                        "id" => $item,
                        "icon" => SekaiHelper::GetCharacterIconByCharacter2dId($item),
                    ];
                });
                $data = [
                    "id" => $params['ScenarioId'],
                    "area_map_id" => "j",
                    "talks" => $TalkData,
                    "characters" => $CharacterMaps->values(),
                ];
                break;
            case 'areatalk-map-data':
                $Details = collect($params["Details"]);

                $minX = -1;
                $maxX = -1;
                $minY = -1;
                $maxY = -1;

                $svgWidth = 100;
                $svgHeight = 40;
                $imgWidth = 30;
                $imgHeight = 30;
                $padding = 0;

                $imgs = $Details->map(function ($item) use (&$minX, &$maxX, &$minY, &$maxY, &$padding, $imgWidth) {
                    $action = collect($item["ActionPaths"])->first();
                    $Direction = $action["Direction"];
                    $Transform = '';
                    $MotionName = $action["MotionName"];
                    $c2d = self::GetCostume2dByGroupIdAndCharacter2dId($item["Costume2dGroupId"], $item["AreaCharacterId"]);
                    if ($c2d == null) {
                        return "";
                    }

                    $assetName = $c2d["spineAssetbundleName"];
                    $img_url = base_url() . '/db/pjsk/images/ab/alice_spine_gateway/area_sd/' . $assetName . '/' . $MotionName . '.png';
                    $x = $action["CellPosition"]["x"] + $padding;
                    $y = $action["CellPosition"]["y"];
                    $minX = $minX == -1 ? $x : min($minX, $x);
                    $maxX = $maxX == -1 ? $x + $imgWidth : max($maxX, $x + $imgWidth);
                    $minY = $minY == -1 ? $y : min($minY, $y);
                    $maxY = $maxY == -1 ? $y : max($maxY, $y);
                    if ($Direction == 4) {
                        $_offset = -($imgWidth + $x) - $x;
                        $Transform = ' transform="scale(-1,1),translate(' . $_offset . ',0)"';
                    }
                    $padding += $imgWidth / 2;
                    return '<g' . $Transform . '>
                        <image class="lazyload4svg" data-href="' . $img_url . '" x="' . $x . '" y="' . $y . '" width="' . $imgWidth . '" height="' . $imgWidth . '" loading="lazy" />
                    </g>';
                });

                $data = $Details->map(function ($item) {
                    return [
                        "character_id" => $item["AreaCharacterId"],
                        "character_name" => SekaiHelper::GetCharacterNameByCharacterId($item["AreaCharacterId"]),
                        "messages" => collect($item["Balloons"])->pluck("Message"),
                    ];
                });
                $groupWidth = max($maxX - $minX, $imgWidth);
                $groupHeight = max($maxY - $minY, $imgHeight);
                $offsetX = ($svgWidth - $groupWidth) / 2 - $minX;
                $offsetY = ($svgHeight - $groupHeight) / 2 - $minY;
                $data = [
                    "summarys" => $data,
                    "svgs" => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $svgWidth . ' ' . $svgHeight . '" width="100%" height="100%" preserveAspectRatio="none">
                        <g transform="translate(' . $offsetX . ', ' . $offsetY . ')">
                        ' . implode("", $imgs->toArray()) . '
                        </g>
                    </svg>',
                ];
                break;

            default:
                # code...
                break;
        }
        return collect($data);
    }

    public static function GenerateJsonData4Js($data_name, $params = null)
    {
        $data = [];
        $cmt_data = collect([
            'i18n' => collect([
                'comments.title' => __('common.comments.title'),
                'comments.placeholder.new' => __('common.comments.placeholder.new'),
                'comments.placeholder.reply' => __('common.comments.placeholder.reply'),
                'common.buttons.post' => __('common.buttons.post'),
                'common.buttons.reply' => __('common.buttons.reply'),
                'common.buttons.cancel' => __('common.buttons.cancel'),
                'common.buttons.edit' => __('common.buttons.edit'),
                'common.buttons.delete' => __('common.buttons.delete'),
                'comments.editor.textarea_hint._' => __('common.comments.editor.textarea_hint._'),
                'comments.editor.textarea_hint.edit' => __('common.comments.editor.textarea_hint.edit'),
                'comments.editor.textarea_hint.new' => __('common.comments.editor.textarea_hint.new'),
                'comments.editor.textarea_hint.reply' => __('common.comments.editor.textarea_hint.reply'),
                'comments.empty' => __('common.comments.empty'),
                'comments.guest_button.new' => __('common.comments.guest_button.new'),
                'comments.guest_button.reply' => __('common.comments.guest_button.reply'),
                'authorization.comment.store.disabled' => __('common.authorization.comment.store.disabled'),
                'common.time.remaining' => __('common.time.remaining'),
                'common.countdown.days' => __('common.countdown.days'),
                'common.countdown.hours' => __('common.countdown.hours'),
                'common.countdown.minutes' => __('common.countdown.minutes'),
                'common.countdown.seconds' => __('common.countdown.seconds'),
            ]),
            'end_point' => collect([
                'cmt.new' => route('db.pjsk.api.cmt.new', ['postId' => ":postId"]),
                'cmt.update' => route('db.pjsk.api.cmt.update', ['comment' => ":comment"]),
                'cmt.destroy' => route('db.pjsk.api.cmt.destroy', ['comment' => ":comment"]),
            ]),
        ]);
        switch ($data_name) {
            case 'event-rankings':
                $target_profile = EventRanking::where('eventId', $params)->first();
                $cmts = CommentBundle::forEmbed($target_profile)->toArray();
                $data = [
                    'i18n' => [],
                    'cmts' => $cmts,
                    'end_point' => [
                        'cmt.new' => route('db.pjsk.event.cmt.create', ['eventId' => $params]),
                    ],
                    'config' => [],
                ];
                break;
            case 'areatalks':
                $data = [
                    'i18n' => [],
                    'end_point' => [
                        'api.areatalks.init' => route('db.pjsk.areas.json_api', ['areaId' => $params['areaId'], 'character2dId' => $params['character2dId'], "json_name" => "init"]),
                        'api.areatalks.fetch_all' => route('db.pjsk.areas.json_api', ['areaId' => $params['areaId'], 'character2dId' => $params['character2dId'], "json_name" => "fetch_all"]),
                        'api.areatalks.get' => route('db.pjsk.areas.json_api', ['areaId' => $params['areaId'], 'character2dId' => $params['character2dId'], "json_name" => "get"]),
                    ],
                    'config' => [],
                ];
                break;
            case 'contests':
                $state = (now() >= $params->start_time) ? ($params->end_time == null || now() < $params->end_time ? 1 : 2) : 0;
                $deaths = [];
                $user = user();
                if ($user != null && $state > 0) {
                    $deaths = $params->waves->map(function ($wave) use ($user) {
                        return $wave->enemys()->whereHas("deaths", function ($query) use ($user) {
                            $query->where('account_id', $user->id);
                        })->get()->map(function ($enemy) {
                            return $enemy->id;
                        });
                    })->flatten();
                }
                $data = [
                    'i18n' => [],
                    'ssinit' => [
                        "ssid" => $params->id,
                        "sstate" => $state,
                        "sswaves" => $params->waves,
                        'ssekilleds' => $deaths,
                    ],
                    'end_point' => [
                        'ss.sse_encountered' => route('db.pjsk.contests.sse.encountered_enemy', ['sseid' => ":sseid"]),
                    ],
                    'config' => [],
                ];
                break;
            case 'event-unit-border-detail':

                $data = [
                    'i18n' => [],
                    'end_point' => [
                        'api.mst.verison' => route("db.pjsk.api.mst.check_mst_version"),
                        'api.mst.event' => route("db.pjsk.api.mst.fetch_mst_table", [
                            "mst_table" => "event",
                        ]),
                        'api.mst.event_ranking_summary' => route("db.pjsk.api.mst.fetch_mst_table", [
                            "mst_table" => "event_ranking_summary",
                        ]),
                        'api.mst.event_debug_point' => route("db.pjsk.api.mst.fetch_mst_table", [
                            "mst_table" => "debug_event_point",
                        ]),
                        'api.mst.character' => route("db.pjsk.api.mst.fetch_mst_table", [
                            "mst_table" => "character",
                        ]),
                        'api.mst.world_bloom_ranking_summary' => route("db.pjsk.api.mst.fetch_mst_table", [
                            "mst_table" => "world_bloom_ranking_summary",
                        ]),
                    ],
                    'config' => [
                        "function.apicapability.mst_service" => "Y",
                        "event_ranking_record_tops" => [
                            1 => "T1",
                            2 => "T2",
                            3 => "T3",
                            4 => "T4",
                            5 => "T5",
                            10 => "T10",
                            20 => "T20",
                            30 => "T30",
                            40 => "T40",
                            50 => "T50",
                            100 => "T100",
                            200 => "T200",
                            300 => "T300",
                            400 => "T400",
                            500 => "T500",
                            1000 => "T1K",
                            2000 => "T2K",
                            3000 => "T3K",
                            4000 => "T4K",
                            5000 => "T5K",
                            10000 => "T10K",
                            20000 => "T20K",
                            30000 => "T30K",
                            40000 => "T40K",
                            50000 => "T50K",
                        ],
                    ],
                ];
                break;
            case 'player-detail':
                $cacheKey = "pjsk:json-data4js-player-detail:tw:{$params}-v7";
                $scores = [
                    't10' => [],
                    'ap' => [],
                    'fc' => [],
                    'clear' => [],
                    'recent' => [],
                ];
                $musics = [];
                $musicIds = [];
                $userCustomProfileCards = [];
                $userCustomProfileCards_raw = null;

                // comments
                $target_profile = PjskUser::where('userId', $params)->first();
                $cmts = CommentBundle::forEmbed($target_profile)->toArray();

                // profile
                $profile = ProjectSekai::getPlayerInfo($params, false);
                $UserHonors = isset($profile['userHonors']) ? $profile['userHonors'] : [];
                if (isset($profile['user']['userId'])) {
                    if (true) {
                        //if ($profile['user']['userGamedata']['userId'] == 7013766761866681089) {
                        if (isset($profile['userCustomProfileCards'])) {
                            $userCustomProfileCards_raw = json_encode($profile['userCustomProfileCards']);
                        }
                        if (isset($profile['userCustomProfileCards'][0]['customProfileCard'])) {

                            $objKeys = ['generalBackgrounds', 'cardMembers', 'honors', 'texts', 'others', 'shapes', 'storyBackgrounds', 'standMembers'];
                            foreach ($profile['userCustomProfileCards'] as $customProfileCard) {
                                $branchs = [];
                                foreach ($objKeys as $_okey) {
                                    foreach ($customProfileCard['customProfileCard'][$_okey] as $cardMembers) {

                                        $gsize = [1, 1 * 0.75];
                                        $HONOR_SR = [-0.03, -0.03, 0.0155, 11];
                                        if ($_okey == 'cardMembers') {
                                            $cardData = self::GetCardByCardId($cardMembers['id']);
                                            $src_type = $cardMembers['type'];
                                            if ($src_type == 1) {
                                                $src = self::GetImageUrlByAssetName('character/member_cutout/' . $cardData['assetbundleName'], "normal_deck");
                                                if ($cardMembers['useAfterSpecialTraining']) {
                                                    $src = self::GetImageUrlByAssetName('character/member_cutout/' . $cardData['assetbundleName'], "after_training_deck");
                                                }
                                                $asize = 510 / 320;
                                                $bsize = .32;
                                                $gsize = [$bsize, $bsize * $asize]; // 2048x1261
                                            } else if ($src_type == 2) {
                                                $src = base_url() . '/db/pjsk/images/ab/character/member/' . $cardData['assetbundleName'] . '/card_normal.png';
                                                $src = self::GetImageUrlByAssetName('character/member_small/' . $cardData['assetbundleName'], "card_normal");
                                                if ($cardMembers['useAfterSpecialTraining']) {
                                                    $src = self::GetImageUrlByAssetName('character/member_small/' . $cardData['assetbundleName'], "card_after_training");
                                                }
                                                $asize = 530 / 940;
                                                $bsize = 1.133;
                                                $bsize = .933;
                                                $gsize = [$bsize, $bsize * $asize]; // 2048x1261
                                            } else {
                                                continue;
                                            }
                                        } else if ($_okey == 'honors') {
                                            $honorData = self::GetUserHonorDataById($cardMembers['id'], $UserHonors, $cardMembers['fullSize']);
                                            $src_type = "src_sub";
                                            $asize = 80 / 180;
                                            $bsize = 0.18;
                                            $gsize = [$bsize, $bsize * $asize]; // 180x80
                                            if ($cardMembers['fullSize']) {
                                                $src_type = "src_main"; // "degree_main";
                                                $asize = 80 / 380;
                                                $bsize = 0.38;
                                                $gsize = [$bsize, $bsize * $asize]; // 180x80
                                                $HONOR_SR = [-0.13, -0.032, 0.016, 24];
                                            }
                                            if (isset($honorData[$src_type])) {
                                                $src = $honorData[$src_type];
                                            }
                                        } else if ($_okey == 'texts') {
                                            $asize = 80 / 180;
                                            $bsize = 0.1;
                                            $gsize = [$bsize, $bsize * $asize]; // 180x80
                                            $src = null;
                                        } else if ($_okey == 'generalBackgrounds') {
                                            // customProfileGeneralBackgroundResources
                                            $gbgData = self::GetGeneralBackgroundById($cardMembers['id']);
                                            $asize = 813 / 1830;
                                            $bsize = 1.8;
                                            $gsize = [$bsize, $bsize * $asize]; // 180x80
                                            $src = self::GetImageUrlByAssetName($gbgData['resourceLoadVal'], $gbgData['fileName']);
                                        } else if ($_okey == 'others') {
                                            // customProfileGeneralBackgroundResources
                                            $gbgData = self::GetProfileEtcById($cardMembers['id']);
                                            $asize = 280 / 640;
                                            $bsize = 0.66;
                                            $gsize = [$bsize, $bsize * $asize]; // 180x80
                                            $src = self::GetImageUrlByAssetName($gbgData['resourceLoadVal'], $gbgData['fileName']);
                                        } else if ($_okey == 'shapes') {
                                            // customProfileGeneralBackgroundResources
                                            $gbgData = self::GetShapeById($cardMembers['id']);
                                            $asize = 1;
                                            $bsize = 1.15;
                                            $gsize = [$bsize, $bsize * $asize]; // 180x80
                                            $src = self::GetImageUrlByAssetName($gbgData['resourceLoadVal'], $gbgData['fileName']);
                                        } else if ($_okey == 'storyBackgrounds') {
                                            // customProfileGeneralBackgroundResources
                                            $gbgData = self::GetStoryBackgroundById($cardMembers['id']);
                                            $asize = 813 / 1830;
                                            $bsize = 1.8;
                                            $gsize = [$bsize, $bsize * $asize]; // 180x80
                                            $src = self::GetImageUrlByAssetName($gbgData['resourceLoadVal'], $gbgData['fileName']);
                                        } else if ($_okey == 'standMembers') {
                                            // customProfileGeneralBackgroundResources
                                            $gbgData = self::GetStandMemberById($cardMembers['id']);
                                            $asize = 7 / 6;
                                            $bsize = 1.5;
                                            $gsize = [$bsize, $bsize * $asize]; // 180x80
                                            $src = self::GetImageUrlByAssetName($gbgData['resourceLoadVal'], $gbgData['fileName']);
                                        }
                                        $layer = $cardMembers['objectData']['layer'];
                                        $pos_w = 1000;
                                        $px = $cardMembers['objectData']['position']['x'];
                                        $py = $cardMembers['objectData']['position']['y'];
                                        $pz = $cardMembers['objectData']['position']['z'];
                                        $sx = $cardMembers['objectData']['scale']['x'] * $pos_w;
                                        $sy = $cardMembers['objectData']['scale']['y'] * $pos_w;
                                        $sz = $cardMembers['objectData']['scale']['z'] * $pos_w;
                                        $rx = $cardMembers['objectData']['rotation']['x'];
                                        $ry = $cardMembers['objectData']['rotation']['y'];
                                        $rz = $cardMembers['objectData']['rotation']['z'];
                                        $rw = $cardMembers['objectData']['rotation']['w'];

                                        if (!$cardMembers['objectData']['visible']) {
                                            continue;
                                        }

                                        $branchs[] = [
                                            'l' => $layer,
                                            'i' => $src,
                                            'p' => [$px, $py, $layer],
                                            's' => [$sx, $sy, $sz],
                                            'r' => [$rx, $ry, $rz, $rw],
                                            'g' => $gsize,
                                        ];
                                        if ($_okey == 'honors') {
                                            end($branchs);
                                            $_branchs = &$branchs[key($branchs)];
                                            $_branchs['hs'] = [
                                                'sr' => isset($honorData) ? $honorData['lv'] : 0,
                                                'os' => $HONOR_SR,
                                            ];
                                            $_branchs['hf'] = [
                                                'ru' => isset($honorData) ? $honorData['src_frame'] : base_url() . "/db/pjsk/images/ab/_/frame_degree_s_2.png",
                                                'rk' => isset($honorData['src_rank']) ? $honorData['src_rank'] : null,
                                                'rk_os' => isset($honorData['src_rank_os']) ? $honorData['src_rank_os'] : [1, 1, 1, 1],
                                            ];
                                        } else if ($_okey == 'texts') {
                                            $tt = [
                                                't' => $cardMembers['text'],
                                                "f" => self::GetImageUrlByAssetName("font", self::GetFontById($cardMembers['fontId']), ".ttf?v=10.1"), // $cardMembers['fontId'],
                                                // "type" => $cardMembers['type'],
                                                "c" => self::GetTextColorById($cardMembers['colorId']),
                                                "s" => $cardMembers['size'] * 0.0019, //  0.00178
                                                "oc" => self::GetTextColorById($cardMembers['outlineColorId']),
                                                "os" => $cardMembers['outlineSize'] * 0.003,
                                                "ls" => ($cardMembers['lineSpacing'] + 100) * 0.023, //($cardMembers['lineSpacing'] + 100) * 0.62,
                                                "ta" => "left",
                                                "tax" => "55%", // "57%",
                                                "tay" => "50%", // "46%",
                                            ];
                                            if ($cardMembers['type'] == 514) {
                                                $tt['ta'] = "center";
                                            } else if ($cardMembers['type'] == 515) {
                                                $tt['ta'] = "right";
                                            }
                                            end($branchs);
                                            $_branchs = &$branchs[key($branchs)];
                                            $_branchs['tt'] = $tt;
                                        } else if ($_okey == 'shapes') {
                                            $tt = [
                                                'c' => self::GetTextColorById($cardMembers['colorId']),
                                                "oc" => self::GetTextColorById($cardMembers['outlineColorId']),
                                                "a" => $cardMembers['alpha'],
                                                "oa" => $cardMembers['outlineAlpha'],
                                                "os" => $cardMembers['outlineSize'],
                                            ];
                                            end($branchs);
                                            $_branchs = &$branchs[key($branchs)];
                                            $_branchs['sh'] = $tt;
                                        }
                                    }
                                }
                                $userCustomProfileCards[] = [
                                    'customProfileId' => 0,
                                    'customProfileCardId' => 0,
                                    'seq' => $customProfileCard['seq'],
                                    'branchs' => $branchs,
                                ];
                            }

                        }
                    } else {
                        $userCustomProfileCards = null;
                    }
                }

                if ($musicIds) {
                    $musics = SekaiHelper::GetMusicDataByIds(array_unique($musicIds));
                }
                $c_w = 1220;
                $c_h = 540;
                $c_k = $c_w / $c_h;
                $c_s = 3.8;
                $c_s = 400;
                $data = [
                    'i18n' => [
                        'player-detail--chartClearInfo-title' => __('pjsk.player-detail--chartClearInfo-title'),
                        'chart-clear-view--ap-count' => __('pjsk.player-detail--chart-clear-view--ap-count'),
                        'chart-clear-view--fc-count' => __('pjsk.player-detail--chart-clear-view--fc-count'),
                        'chart-clear-view--clear-count' => __('pjsk.player-detail--chart-clear-view--clear-count'),
                        'chart-clear-view--title' => __('pjsk.chart-clear-view--title'),
                        'chart-clear-view--rank-type--title' => __('pjsk.chart-clear-view--rank-type--title'),
                        'chart-clear-view--diff-type--title' => __('pjsk.chart-clear-view--diff-type--title'),
                        'chart-clear-view--rank-type--none' => __('pjsk.chart-clear-view--rank-type--none'),
                        'chart-clear-view--rank-type--fc' => __('pjsk.chart-clear-view--rank-type--fc'),
                        'chart-clear-view--rank-type--ap' => __('pjsk.chart-clear-view--rank-type--ap'),
                        'chart-clear-view--rank-type--not-fc' => __('pjsk.chart-clear-view--rank-type--not-fc'),
                        'chart-clear-view--rank-type--not-ap' => __('pjsk.chart-clear-view--rank-type--not-ap'),
                        'chart-clear-view--diff-type--none' => __('pjsk.chart-clear-view--diff-type--none'),
                        'chart-clear-view--diff-type--EZ' => __('pjsk.chart-clear-view--diff-type--EZ'),
                        'chart-clear-view--diff-type--NM' => __('pjsk.chart-clear-view--diff-type--NM'),
                        'chart-clear-view--diff-type--HR' => __('pjsk.chart-clear-view--diff-type--HR'),
                        'chart-clear-view--diff-type--EX' => __('pjsk.chart-clear-view--diff-type--EX'),
                        'chart-clear-view--diff-type--MA' => __('pjsk.chart-clear-view--diff-type--MA'),
                        'chart-clear-view--diff-type--S' => 'S',
                        'chart-clear-view--diff-type--SH' => __('pjsk.chart-clear-view--diff-type--SH'),
                        'chart-clear-view--diff-type--SSH' => __('pjsk.chart-clear-view--diff-type--SSH'),
                        'card_filter-tool_result-count' => __('d4dj.card_filter-tool_result-count'),
                        'player-detail--music-recent' => __('pjsk.player-detail--music-recent'),
                        'player-detail--music-top10' => __('pjsk.player-detail--music-top10'),
                    ],
                    'scores' => $scores,
                    'musics' => $musics,
                    'userCustomProfileCards' => $userCustomProfileCards,
                    'r_userCustomProfileCards' => $userCustomProfileCards_raw,
                    'cmts' => $cmts,
                    // 'mids' => $musicIds,
                    'end_point' => [
                        'cmt.new' => route('db.pjsk.player.cmt.create', ['playerId' => $params]),
                    ],
                    'config' => [
                        'prsk.custom_profile.camera.type' => 'OrthographicCamera',
                        'prsk.custom_profile.camera.left' => -$c_s * $c_k,
                        'prsk.custom_profile.camera.right' => $c_s * $c_k,
                        'prsk.custom_profile.camera.top' => $c_s,
                        'prsk.custom_profile.camera.bottom' => -$c_s,
                        'prsk.custom_profile.camera.near' => 0.1,
                        'prsk.custom_profile.camera.far' => 1000,
                        'prsk.custom_profile.camera.pos.z' => 999,
                        'prsk.custom_profile.camera.fov' => 100,
                        'prsk.custom_profile.width' => $c_w,
                        'prsk.custom_profile.height' => $c_h,
                        'prsk.custom_profile.light' => 'false',

                        'prsk.custom_profile.shape.alphaTest' => '0.2',
                        'prsk.custom_profile.shape.premultipliedAlpha' => 'false',
                        'prsk.custom_profile.shape.transparent' => 'true',
                        'prsk.custom_profile.shape.needsUpdate' => 'false',
                        'prsk.custom_profile.shape.alphaMap' => 'true',
                        'prsk.custom_profile.renderer.alphaMap_only' => 'true',
                        'prsk.custom_profile.shape.alphaToCoverage' => 'false',
                        'prsk.custom_profile.shape.clipShadows' => 'false',
                        'prsk.custom_profile.shape.forceSinglePass' => 'false',
                        'prsk.custom_profile.shape.vertexColors' => 'false',
                        'prsk.custom_profile.blending.mode' => '1', // 100
                        'prsk.custom_profile.blending.equation' => '100', // 100
                        'prsk.custom_profile.blending.src' => '204', // 204
                        'prsk.custom_profile.blending.dst' => '205', // 205
                        'prsk.custom_profile.blending.src_alpha' => 'null',
                        'prsk.custom_profile.blending.dst_alpha' => 'null',

                        'prsk.custom_profile.renderer.premultipliedAlpha' => 'true',
                        'prsk.custom_profile.renderer.alpha' => 'false',
                        'prsk.custom_profile.renderer.antialias' => 'true',

                        'prsk.custom_profile.controls.rotate' => 'false',
                        'prsk.custom_profile.controls.zoom' => 'true',
                        'prsk.custom_profile.controls.pan' => 'true',
                        'prsk.custom_profile.output.color_space' => 'srgb-linear',
                    ],
                ];
                break;
        }
        if ($data) {
            if (isset($data['i18n'])) {
            }
            $data['i18n'] = $cmt_data['i18n']->merge($data['i18n']);
            $data['end_point'] = $cmt_data['end_point']->merge($data['end_point']);
            $data['common'] = [
                'account_id' => auth()->check() ? auth()->user()->accountId : -1,
                // 'region' => request()->route('region'),
            ];
        }
        return json_encode($data);
    }

    public static function issueCardIconByCardId(int $cardId, array | Collection | null $userCardData = null)
    {
        $src = base_url() . "/web/img/nologinuser.jpg";
        $cards = ProjectSekai::getMasterData('cards', null, false, [
            ["data->id", "=", $cardId],
        ]);
        foreach ($cards as $card) {
            if ($card['id'] == $cardId) {
                return self::issueCardIconByCardData($card, $userCardData);
            }
        }
        $res = '<img class="lazy" data-src="' . $src . '" style="width: 132px" alt>';
        return $res;
    }

    public static function issueCardDivByData(array | Collection $cardData)
    {
        $card_icon = self::issueCardIconByCardData($cardData);

        $res = '<div class="card text-white bg-dark h-100">
            ' . $card_icon . '
            <div class="card-body">
                <p class="text-end">
                </p>
            </div>
        </div>';
        return $res;
    }

    public static function issueCardIconByCardData(array | Collection $cardData, array | Collection | null $userCardData = null)
    {
        $level = null;
        $masterRank = null;
        $specialTrainingStatus = false;
        if ($userCardData != null) {
            $level = @$userCardData["level"];
            $masterRank = @$userCardData["masterRank"];
            $specialTrainingStatus = @$userCardData["specialTrainingStatus"] == "done";
        }
        $card_img_name = $specialTrainingStatus ? "after_training" : "normal";
        $src = base_url() . '/db/pjsk/images/ab/character/member_cutout/' . $cardData['assetbundleName'] . "/{$card_img_name}.png";
        $rarity = self::GetRatityByType($cardData['cardRarityType']);
        $cardFrame = base_url() . '/db/pjsk/images/ab/_/cardFrame_S_' . self::GetRatityByType($cardData['cardRarityType'], 'img') . '.png';
        $attrIcon = base_url() . '/db/pjsk/images/ab/_/icon_attribute_' . $cardData['attr'] . '.png';
        $rarityIcon = base_url() . '/db/pjsk/images/ab/_/rarity_star_normal.png';
        if ($specialTrainingStatus) {
            $rarityIcon = base_url() . '/db/pjsk/images/ab/_/rarity_star_afterTraining.png';
        }
        $div_rarity = '';
        $rarity_width = 16;
        $rarity_bottom = 6;
        $rarity_left = 6;
        $div_level = '';
        $div_masterRank = '';
        if ($level != null) {
            $rarity_bottom = 22; // 固定星級icon位置
            $div_level = '
                <div class="card-img-overlay px-2" style="padding: 0px;background-color: #00000099;height: fit-content;bottom: 2%;top: unset;">
                    Lv.' . $level . '
                </div>';
        }
        if ($masterRank != null) {
            $div_masterRank = '
                <span class="card-img-overlay px-2" style="padding: 0px;background-color: #106d80;height: 22%;bottom: 5%;top: unset;width: 22%;left: unset;right: 5%;transform: rotate(45deg);min-width: 1.5rem;min-height: 1.5rem;">
                    <span style="transform: rotate(-45deg);position: absolute;">' . $masterRank . '</span>
                </span>';
        }
        if ($rarity == 7) {
            $rarityIcon = base_url() . '/db/pjsk/images/ab/_/rarity_birthday.png';
            $rarity_left = 8;
            $div_rarity = '<!-- 卡面稀有度表示 -->
                <div class="card-img-overlay" style="padding: 0px;">
                    <img data-src="' . $rarityIcon . '" class="lazy" style="width: ' . $rarity_width . '%;bottom: ' . $rarity_bottom . '%;left: ' . $rarity_left . '%;position: absolute;" alt>
                </div>';
        } else {
            $_div_rarity = '';
            for ($_i = 0; $_i < $rarity; $_i++) {
                $_div_rarity .= '<img data-src="' . $rarityIcon . '" class="lazy" style="width: ' . $rarity_width . '%;bottom: ' . $rarity_bottom . '%;left: ' . $rarity_left . '%;position: absolute;" alt>';
                $rarity_left += 16;
            }
            $div_rarity = '<!-- 卡面稀有度表示 -->
                <div class="card-img-overlay" style="padding: 0px;">
                    ' . $_div_rarity . '
                </div>';
        }
        $res = '<div class="card border-none" style="width: 132px; height: auto; max-width: 100%;background-color: unset;">
            <img data-src="' . $src . '" class="card-img lazy rounded" style="padding: 3%;" alt>
            ' . $div_level . '
            <div class="card-img-overlay" style="padding: 0px;width: 100%;height: 100%;">
                <img data-src="' . $cardFrame . '" class="lazy" style="width: 100%;height: 100%;" alt>
                ' . $div_masterRank . '
                <div class="card-img-overlay" style="padding: 0px;">
                    <img data-src="' . $attrIcon . '" class="lazy" style="width: 24%;top: 0;position: absolute;" alt>
                </div>
                ' . $div_rarity . '
            </div>
        </div>';
        return $res;
    }

    public static function issueCardCoverByCardData(array | Collection $cardData, bool $isAfterTraining = false)
    {
        $src = base_url() . '/db/pjsk/images/ab/character/member/' . $cardData['assetbundleName'] . '/card_normal.png';
        $srcV2 = base_url() . '/db/pjsk/images/ab/character/member/' . $cardData['assetbundleName'] . '/card_after_training.png';
        $cardFrame = base_url() . '/db/pjsk/images/ab/_/cardFrame_L_' . self::GetRatityByType($cardData['cardRarityType'], 'img') . '.png';
        $attrIcon = base_url() . '/db/pjsk/images/ab/_/icon_attribute_' . $cardData['attr'] . '.png';
        $res = '<div class="card bg-dark border-dark" style="">
            <img data-src="' . $src . '" class="lazy" style="width: 1600px; max-width: 100%;" alt>
            <div class="card-img-overlay" style="padding: 0px;">
                <img data-src="' . $cardFrame . '" class="lazy h-100" style="width: 1600px; max-width: 100%;" alt>
                <div class="card-img-overlay" style="padding: 0px;">
                    <img data-src="' . $attrIcon . '" class="lazy" style="width: 8%;right: 0px;position: inherit;top: 0;margin: 5px;" alt>
                </div>
            </div>
        </div>';
        return $res;
    }

    public static function issueHonorWithoutType(array | Collection $honorData)
    {
        $honorGroups = ProjectSekai::getTriagedDatasById('honorGroups');
        if (isset(($honorGroups[$honorData['groupId']]))) {
            return self::issueHonorsByData($honorData, $honorGroups[$honorData['groupId']]['honorType']);
        }
    }

    public static function issueHonorsByData(array | Collection $honorData, string $type, int $level = 1, $userHonorMissions = [], $bondsHonorWordId = null, $bondsHonorViewType = null)
    {
        $HonorRaritys = [
            // 1 => "low",
            2 => "middle",
            3 => "high",
            4 => "highest",
        ];
        $userHonorMissions = collect($userHonorMissions);
        $levelData = null;
        if (!isset($honorData['honorRarity'])) {
            $honorRarity = 'low';
            // levels
            if (isset($honorData['levels'])) {
                foreach ($honorData['levels'] as $honorLvData) {
                    if ($honorLvData['level'] == $level) {
                        $honorRarity = $honorLvData['honorRarity'];
                        $levelData = $honorLvData;
                        break;
                    }
                }
            }
            $honorRarity = array_search($honorRarity, $HonorRaritys, true);
        } else {
            $honorRarity = array_search($honorData['honorRarity'], $HonorRaritys, true);
        }

        $src = self::GetHonorBgByHonorData($honorData);
        $assetbundleName = '_';
        $frameName = null;
        if (isset($honorData['_group_info']['frameName'])) {
            $frameName = $honorData['_group_info']['frameName'];
        }
        if (isset($honorData['assetbundleName'])) {
            $assetbundleName = $honorData['assetbundleName'];
        } else {
            if (isset($honorData['levels'])) {
                foreach ($honorData['levels'] as $honorLvData) {
                    if ($honorLvData['level'] == $level) {
                        if (isset($honorLvData['assetbundleName'])) {
                            $assetbundleName = $honorLvData['assetbundleName'];
                        }
                        break;
                    }
                }
            }
        }
        $src_rank = base_url() . '/db/pjsk/images/ab/honor/' . $assetbundleName . '/rank_main.png';
        $src_rank_live_main = base_url() . '/db/pjsk/images/ab/rank_live/honor/' . $assetbundleName . '/main.png';
        $src_scroll = base_url() . '/db/pjsk/images/ab/honor/' . $assetbundleName . '/scroll.png';
        $src_icon_degreeLv = base_url() . '/db/pjsk/images/ab/_/icon_degreeLv.png';
        $src_icon_degreeLv6 = base_url() . '/db/pjsk/images/ab/_/icon_degreeLv6.png';
        $src_live_master_honor_star_1 = base_url() . '/db/pjsk/images/ab/_/live_master_honor_star_1.png';
        $src_live_master_honor_star_2 = base_url() . '/db/pjsk/images/ab/_/live_master_honor_star_2.png';
        $src_frame_degree = base_url() . '/db/pjsk/images/ab/_/frame_degree_m_1.png';
        $src_fixed = '';
        $is_live_master = false;
        $event_ranking_unitname = "/^第(.*?)名$/";
        $need_fix_event_frame = $frameName == null;
        if ($frameName != null && $honorRarity > 2) {
            $frameName = "honor_frame/{$frameName}";
        } else if ($honorRarity !== false) {
            $frameName = "_";
        }
        if ($frameName !== null && $honorRarity !== false) {
            $src_frame_degree = base_url() . '/db/pjsk/images/ab/' . $frameName . '/frame_degree_m_' . $honorRarity . '.png';
            $src_fixed .= '<div class="card-img-overlay" style="padding: 0px; height: 100%;">
                <img data-src="' . $src_frame_degree . '" class="card-img lazy" style="position: absolute;" alt>
            </div>';
        }
        switch ($type) {
            case "bonds":
                $bondsHonor = $honorData;
                $_gameCharacter1 = $bondsHonor['_gameCharacter1'];
                $_gameCharacter2 = $bondsHonor['_gameCharacter2'];
                if ($bondsHonorViewType == 'reverse') {
                    $_gameCharacter2 = $bondsHonor['_gameCharacter1'];
                    $_gameCharacter1 = $bondsHonor['_gameCharacter2'];
                }
                $_bondsHonorWord = $bondsHonor['_bondsHonorWords']->first();
                if (isset($bondsHonorWordId)) {
                    $_bondsHonorWord = $bondsHonor['_bondsHonorWords']->firstWhere('id', $bondsHonorWordId);
                }
                $g_level = '';
                if ($level > 1) {
                    $level = $level != 10 ? $level % 10 : $level;
                    $dlv_fixed = 50;
                    for ($dlv = 0; $dlv < $level; $dlv++) {
                        $g_level .= '<image class="lazyload4svg" data-href="' . $src_icon_degreeLv . '" x="' . $dlv_fixed . '" y="65" width="16" height="16" loading="lazy"></image>';
                        $dlv_fixed += 16;
                        if ($dlv == 4) {
                            $src_icon_degreeLv = $src_icon_degreeLv6;
                            $dlv_fixed = 50;
                        }
                    }
                }
                $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 380 80" width="100%" height="100%" preserveAspectRatio="none">
                <defs>
                    <mask id="mask1" x="0" y="0" width="380" height="80">
                        <rect x="20" y="10" width="340" height="60" rx="30" fill="white"></rect>
                    </mask>
                    <mask id="mask2">
                        <rect x="11" y="1" width="358" height="78" rx="40" fill="white"></rect>
                    </mask>
                </defs>
                <g mask="url(#mask1)">
                    <rect x="10" y="10" width="180" height="60" fill="' . $_gameCharacter1['colorCode'] . '" />
                    <rect x="190" y="10" width="180" height="60" fill="' . $_gameCharacter2['colorCode'] . '" />

                </g>
                <image class="lazyload4svg" data-href="https://yinmo.deachsword.com/db/pjsk/images/ab/_/degree_bgTexture_main.png" x="0" y="0"
                    width="380" height="80" loading="lazy" />
                <g mask="url(#mask2)">
                    <image class="lazyload4svg" data-href="' . $_gameCharacter1['_url_bonds_honor_sd'] . '" x="0" y="-45" width="160" height="136" loading="lazy"></image>
                    <image class="lazyload4svg" data-href="' . $_gameCharacter2['_url_bonds_honor_sd'] . '" x="220" y="-45" width="160" height="136" loading="lazy"></image>
                </g>
                <image class="lazyload4svg" data-href="' . $_bondsHonorWord['_url_bonds_honor_word'] . '" x="0" y="0" width="100%" height="80" loading="lazy"></image>
                <image class="lazyload4svg" data-href="' . $src_frame_degree . '" x="0" y="0" width="100%" height="80" loading="lazy"></image>
                <g>' . $g_level . '</g>
            </svg>';
                return $svg;
                return '<svg class="lazy-svg" data-src="' . htmlspecialchars($svg) . '"></svg>';
                break;
            case "character":
            case "achievement":
                preg_match("/LIVE Master (.*?)/", $honorData['name'], $matches);
                if (count($matches) > 1) {
                    $src_fixed .= '<div class="card-img-overlay" style="padding: 0px;">
                        <img data-src="' . $src_scroll . '" class="card-img lazy" style="position: inherit;width: 26%;right: 15%;top: 5%;" alt>
                    </div>';
                    $is_live_master = true;
                } else {
                    $src_fixed .= '';
                }
                break;
            case "event":
                preg_match($event_ranking_unitname, $honorData['name'], $matches);
                if (substr($honorData['name'], 0, 3) == 'TOP' || count($matches) > 1 || $honorData['name'] == "紀念") {
                    $src_fixed .= '<div class="card-img-overlay" style="padding: 0px;">
                    <img data-src="' . $src_rank . '" class="card-img lazy" style="position: inherit;' . ($need_fix_event_frame ? 'width: 40%;right: 10%' : '') . ';" alt>
                </div>';
                }

                break;
            case "rank_match":
                $src_fixed .= '<div class="card-img-overlay" style="padding: 0px;">
                    <img data-src="' . $src_rank_live_main . '" class="card-img lazy" style="position: inherit;width: 50%;right: 0%;" alt>
                </div>';
                break;
        }
        if ($level >= 1) {
            if (!$is_live_master) {
                if ($level > 1) {
                    $src_fixed .= '<div class="card-img-overlay" style="padding: 0px; height: 100%;" d-lv="' . $level . '">';
                    $level = $level != 10 ? $level % 10 : $level;
                    $dlv_fixed = 15;
                    for ($dlv = 0; $dlv < $level; $dlv++) {
                        $src_fixed .= '
                    <img data-src="' . $src_icon_degreeLv . '" class="card-img lazy" style="position: absolute;bottom: 0;left: ' . $dlv_fixed . '%;width: 5%;" alt>';
                        $dlv_fixed += 5;
                        if ($dlv == 4) {
                            $src_icon_degreeLv = $src_icon_degreeLv6;
                            $dlv_fixed = 15;
                        }
                    }
                    $src_fixed .= '</div>';
                }
            } else {
                $src_fixed .= '<div class="card-img-overlay" style="padding: 0px; height: 100%;width: 100%;" d-lv="' . $level . '">';
                $level2 = $level % 10;
                if ($level2 == 0) {
                    $level2 = 10;
                }
                $offsets = [
                    [60, 0],
                    [58.5, 16],
                    [57, 32],
                    [58.5, 48],
                    [60, 64],
                    [78, 0],
                    [79.5, 16],
                    [81, 32],
                    [79.5, 48],
                    [78, 64],
                ];

                for ($dlv = 0; $dlv < $level2; $dlv++) {
                    $x = 0;
                    $y = 0;
                    if (count($offsets) > $dlv) {
                        [$x, $y] = $offsets[$dlv];
                    }
                    $src_fixed .= '
                    <img data-src="' . $src_live_master_honor_star_1 . '" class="card-img lazy" style="position: absolute;bottom: ' . $y . '%;left: ' . $x . '%;width: 5%;" alt>';
                }
                if ($level2 < 10) {
                    for ($dlv = $level2; $dlv < 10; $dlv++) {
                        $x = 0;
                        $y = 0;
                        if (count($offsets) > $dlv) {
                            [$x, $y] = $offsets[$dlv];
                        }
                        $src_fixed .= '
                        <img data-src="' . $src_live_master_honor_star_2 . '" class="card-img lazy" style="position: absolute;bottom: ' . $y . '%;left: ' . $x . '%;width: 5%;" alt>';
                    }
                }
                if (isset($levelData)) {
                    $pc = $userHonorMissions->get($honorData['honorMissionType']);
                    if ($pc == null) {
                        preg_match("/達成(.*?)首/", $levelData['description'], $matches);
                        if (count($matches) > 1) {
                            $pc = $matches[1];
                        }
                    }
                    if ($pc != null) {
                        $src_fixed .= '<svg width="100%" height="100%" viewBox="0 0 50 20" preserveAspectRatio="xMinYMin meet" style="position: absolute;bottom: 10%;left: 64%;font-weight: bold;width: 16%;text-align: center;height: 30%;">
                            <foreignObject width="100%" height="100%" xmlns="http://www.w3.org/1999/xhtml">
                                <div xmlns="http://www.w3.org/1999/xhtml">
                                ' . $pc . '
                                </div>
                            </foreignObject>
                            </svg>';
                    }
                }
                $src_fixed .= '</div>';
            }
        }
        // height: 40px
        $res = '<div class="card border-none" style="height: 100%; max-width: 100%;background-color: unset;">
            <img data-src="' . $src . '" class="card-img lazy" style="aspect-ratio: 19 / 4" alt>
            ' . $src_fixed . '
        </div>';
        return $res;
    }

    public static function issueMusicCoverByData(array | Collection $musicData)
    {
        $src = base_url() . '/db/pjsk/images/ab/music/jacket/' . $musicData['assetbundleName'] . '/' . $musicData['assetbundleName'] . '.png';
        $res = '<div class="card bg-dark border-dark text-white" style="width: 132px; height: 132px; max-width: 100%;">
            <img data-src="' . $src . '" class="card-img lazy" style="padding: 0px;" alt>
        </div>';
        return $res;
    }

    public static function issueGachaDivByData(array | Collection $gachaData)
    {
        $startAt = date('Y/m/d H:i:s', $gachaData['startAt'] / 1000);
        $endAt = date('Y/m/d H:i:s', $gachaData['endAt'] / 1000);
        $sTime = date_create($startAt);
        $eTime = date_create($endAt);
        $nTime = date_create(date('Y/m/d H:i:s'));
        $diff = (array) date_diff($nTime, $eTime);
        $tipTitle = "{$endAt}";
        $lateTime = "cya";
        $gachaStaus = -1;
        $gachaTypes = [];
        if (time() >= $gachaData['startAt'] / 1000) {
            $gachaStaus = 1;
            if (time() > $gachaData['endAt'] / 1000) {
                $gachaStaus = 2;
            }
        }
        if ($gachaStaus == 2) {
            $tipTitle = "{$startAt}~{$endAt}";
            $lateTime = "";
        } else {
            if ($gachaStaus == -1) {
                $diff = (array) date_diff($nTime, $sTime);
                $tipTitle = "{$startAt}";
            }
            if ($diff['days'] > 0) {
                $lateTime = "{$diff['days']} 天";
                if ($diff['days'] > 360) {
                    $lateTime = "一年以上";
                }
            } else if ($diff['h'] > 0) {
                $lateTime = "{$diff['h']} 時";
            } else {
                $lateTime = "{$diff['i']} 分";
            }
            if ($gachaStaus == 1) {
                $lateTime = '剩餘 ' . $lateTime;
            } else {
                $lateTime = '將在 ' . $lateTime . '後舉辦';
            }
            $lateTime = '<span data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-html="true" title="' . $tipTitle . '">
                <i class="far fa-clock"></i>
                    ' . $lateTime . '
            </span>';
        }
        foreach ($gachaData['gachaBehaviors'] as $behavior) {
            if ($behavior['resourceCategory'] == "free_resource") {
                $gachaTypes[] = "free_resource";
            } else {
                $gachaTypes[] = $behavior['costResourceType'];
            }
        }
        $gachaTypes = array_unique($gachaTypes);
        $gachaTypesDiv = '';
        foreach ($gachaTypes as $gachaType) {
            switch ($gachaType) {
                case 'paid_jewel':
                    $gachaTypesDiv .= '<span class="badge bg-danger">
                        付費
                    </span>';
                    break;
                case 'jewel':
                    $gachaTypesDiv .= '<span class="badge bg-success">
                        普通
                    </span>';
                    break;
                case 'gacha_ticket':
                    $gachaTypesDiv .= '<span class="badge bg-warning">
                        票券
                    </span>';
                    break;
                case 'free_resource':
                    $gachaTypesDiv .= '<span class="badge bg-success">
                        免費
                    </span>';
                    break;
                default:
                    $gachaTypesDiv .= '<span class="badge bg-warning">
                        ' . $gachaType . '
                    </span>';
                    break;
            }
        }
        $res = '<div class="SekaiGachaCard">
            <div class="SekaiTitle">
                <div>' . $gachaData['name'] . '</div>
            </div>
            <div class="SekaiGachaBody">
                <div class="SekaiCover">
                    <img class="card-img lazy" data-src="' . base_url() . '/db/pjsk/images/ab/gacha/' . $gachaData['assetbundleName'] . '/logo/logo.png' . '" style="aspect-ratio: 403 / 175;" alt>
                </div>
                <div class="SekaiInfo">
                    <div class="SekaiTags">' . $gachaTypesDiv . '</div>
                    <div class="SekaiRCTime">' . $lateTime . '</div>
                </div>
            </div>
        </div>';
        if ($gachaStaus != -1) {
            $res = '<a href="' . route('db.pjsk.gacha.info', ['gachaId' => $gachaData['id']]) . '" class="a-wrap h-100">' . $res . '</a>';
        }
        return $res;
    }

    public static function issuEventDivByData(array | Collection $eventData, bool $eventCard = true)
    {
        $startAt = date('Y/m/d H:i:s', $eventData['startAt'] / 1000);
        $endAt = date('Y/m/d H:i:s', $eventData['closedAt'] / 1000);
        $aggregateAt = date('Y/m/d H:i:s', $eventData['aggregateAt'] / 1000);
        $rankingAnnounceAt = date('Y/m/d H:i:s', $eventData['rankingAnnounceAt'] / 1000);
        // $distributionStartAt = date('Y/m/d H:i:s', $eventData['distributionStartAt'] / 1000);
        $closedAt = date('Y/m/d H:i:s', $eventData['closedAt'] / 1000);
        $aTime = date_create($aggregateAt);
        $bTime = date_create($rankingAnnounceAt);
        // $cTime = date_create($distributionStartAt);
        $dTime = date_create($closedAt);
        $nTime = date_create(date('Y/m/d H:i:s'));
        $sTime = date_create($startAt);
        $diff = (array) date_diff($nTime, $aTime);
        $tipTitle = "將於{$startAt}開始活動";
        $lateTime = "<font class=\"text-danger\">即將進行結算</font>";
        $eventStaus = -1;
        if (time() >= $eventData['startAt'] / 1000) {
            $eventStaus = 1;
            if (time() > $eventData['closedAt'] / 1000) {
                $eventStaus = 2;
            }
        }
        if ($eventStaus == 1) {
            $tipTitle = "將於{$closedAt}關閉活動";
            $lateTime = "<font class=\"text-danger\">即將進行結算</font>";
            if (time() < $eventData['aggregateAt'] / 1000) {
                if ($diff['days'] > 0) {
                    $lateTime = "<font class=\"text-success\">將在 {$diff['days']} 天後結算</font>";
                } else if ($diff['h'] > 0) {
                    $lateTime = "<font class=\"text-warning\">將在 {$diff['h']} 小時後結算</font>";
                }
            } else if (time() > $eventData['aggregateAt'] / 1000) {
                if (time() < $eventData['rankingAnnounceAt'] / 1000) {
                    $lateTime = "<font class=\"text-info\">排名結算中</font>";
                } else {
                    $lateTime = "<font class=\"text-danger\">即將關閉活動</font>";
                }
            }
        } else if ($eventStaus == 2) {
            $tipTitle = "{$startAt}~{$endAt}";
            $lateTime = "<font class=\"text-danger\">已結束</font>";
        } else {
            $lateTime = "幾秒鐘";
            $diff = (array) date_diff($sTime, $nTime);
            if ($diff['days'] > 0) {
                $lateTime = "{$diff['days']} 天";
            } else if ($diff['h'] > 0) {
                $lateTime = "{$diff['h']} 小時";
            } else if ($diff['i'] > 0) {
                $lateTime = "{$diff['i']} 分鐘";
            }
            $lateTime = '<font class="text-muted">將在 ' . $lateTime . '後舉辦</font>';
        }
        $lateTime = '<span data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-html="true" title="' . $tipTitle . '">
            <i class="far fa-clock"></i>
                ' . $lateTime . '
        </span>';

        $eventCardDiv = '';
        if ($eventStaus != 3 && $eventCard) {
            $eventCards = ProjectSekai::getMasterData('eventCards', null, false, [
                ['data->eventId', '=', $eventData['id']],
            ]);
            foreach ($eventCards as $eCard) {
                if ($eCard['eventId'] == $eventData['id']) {
                    $eventCardDiv .= SekaiHelper::issueCardIconByCardId($eCard['cardId']);
                }
            }
        }
        $res = '<div class="SekaiEventCard">
            <img class="SekaiBanner lazy" data-src="' . base_url() . '/db/pjsk/images/ab/event_story/' . $eventData['assetbundleName'] . '/screen_image/banner_event_story.png' . '" alt>
            <div class="SekaiEventCards">
                ' . $eventCardDiv . '
            </div>
            <div class="card-body">
                <p class="text-end">
                    ' . $lateTime . '
                </p>
            </div>
        </div>';
        if ($eventStaus != -1) {
            $res = '<a href="' . route('db.pjsk.event.ranking', ['eventId' => $eventData['id']]) . '" class="a-wrap">' . $res . '</a>';
        }
        return $res;
    }

    public static function getEventScreenCharacterImgUrls($event_id)
    {
        $event = self::GetEventDataById($event_id);
        $res = null;
        if ($event) {
            $res = collect();
            $base_src = self::GetImageUrlByAssetName("event/{$event['assetbundleName']}/screen", "character");
            $isWorldBloom = $event['eventType'] == 'world_bloom';

            if ($isWorldBloom) {
                $worldBlooms_chapterNos = ProjectSekai::getMasterData('worldBlooms')
                    ->where('eventId', $event['id'])
                    ->keyBy('chapterNo');
                foreach ($worldBlooms_chapterNos as $_chapterNo => $_worldBloom) {
                    $src_character_chapter_bg = self::GetImageUrlByAssetName("event/{$event['assetbundleName']}/screen", "character_chapter{$_chapterNo}");
                    $res->push($src_character_chapter_bg);
                }
            } else {
                $res->push($base_src);
            }
        }
        return $res;
    }

    public static function getMusicPlayLvAndNoteCount($musicId)
    {
        $musicDifficulties = ProjectSekai::getMasterData('musicDifficulties')->where('musicId', $musicId);
        $res = [];
        foreach ($musicDifficulties as $_md) {
            if ($_md['musicId'] == $musicId) {
                $res[$_md['musicDifficulty']] = [
                    'playLevel' => $_md['playLevel'],
                    'noteCount' => $_md['totalNoteCount'],
                ];
            }
        }
        return $res;
    }

    public static function getMusicPlayLevel($musicId, $diff)
    {
        $musicDifficulties = self::getMusicDifficulties($musicId);
        foreach ($musicDifficulties as $dn => $_md) {
            if ($dn == $diff) {
                return $_md['playLevel'];
            }

        }
        return 0;
    }

    public static function getMusicDifficulties($musicId)
    {
        $musicDifficulties = ProjectSekai::getMasterData('musicDifficulties');
        $res = [];
        $cacheKey = "pjsk:getMusicDifficulties:tw:{$musicId}";
        return cache_remember_mutexed($cacheKey, 60 * 60, $res, function () use ($musicDifficulties, &$res, $musicId) {
            foreach ($musicDifficulties as $_md) {
                if ($_md['musicId'] == $musicId) {
                    $res[$_md['musicDifficulty']] = $_md;
                }
            }
            return $res;
        });
        return $res;
    }

    public static function getGameCharacterById($gameCharacterId)
    {
        return MstStoreV2::get("gameCharacters", $gameCharacterId);
    }

    public static function getGameCharacterNameById($gameCharacterId)
    {
        $gameCharacter = self::getGameCharacterById($gameCharacterId);
        if ($gameCharacter) {
            return ($gameCharacter['firstName'] ?? "") . $gameCharacter['givenName'];
        }
        return "未知角色";
    }

    public static function getGameCharacterUnitsById($gameCharacterUnitId)
    {
        $card = MstStoreV2::get("gameCharacterUnits", $gameCharacterUnitId);
        if ($card) {
            return $card;
        }
        return null;
    }

    public static function getGameCharacterUnitsByCharacterIdId($gameCharacterId)
    {
        $gameCharacterUnits = ProjectSekai::getMasterData('gameCharacterUnits');
        $card = $gameCharacterUnits->where('gameCharacterId', $gameCharacterId)->first();
        if ($card) {
            return $card;
        }
        return null;
    }

    public static function getGameCharacterIdByUnitId($gameCharacterUnitId)
    {
        $gameCharacterUnit = self::getGameCharacterUnitsById($gameCharacterUnitId);
        if (isset($gameCharacterUnit['gameCharacterId'])) {
            return $gameCharacterUnit['gameCharacterId'];
        }
        return null;
    }

    public static function issueCheerfulCarnivalPartyNameDiv(array | Collection $cheerfulCarnivalPartyNameData)
    {

        $characterDiv = '';
        foreach ([1, 2, 3, 4, 5] as $fieldId) {
            $fieldName = "gameCharacterUnitId{$fieldId}";
            if (isset($cheerfulCarnivalPartyNameData[$fieldName])) {
                // gameCharacterUnits
                $characterId = self::getGameCharacterIdByUnitId($cheerfulCarnivalPartyNameData[$fieldName]);
                $chr_ts = base_url() . '/db/pjsk/images/ab/_/chr_ts/chr_ts_' . $characterId . '.png';
                $characterDiv .= '<div><img data-src="' . $chr_ts . '" class="lazy" style="" alt></div>';
            }
        }
        $res = '<div class="card bg-dark text-white h-100">
            <div class="card-header text-center justify-content-center h-100">
                ' . $cheerfulCarnivalPartyNameData['partyName'] . '
            </div>
            <div class="card-text flex justify-content-center p-1">
                ' . $characterDiv . '
            </div>
        </div>';
        return $res;
    }

    public static function issueMusicVoice(array | Collection $musicVoiceData, $mst_ver = null)
    {
        $musicId = $musicVoiceData['musicId'];
        $musicData = self::GetMusicDataById($musicId, $mst_ver);
        $imgData = self::issueMusicCoverByData($musicData);
        $characters = $musicVoiceData['characters'];
        $characterDiv = '';
        $fixed_left = 0;
        foreach ($characters as $character) {
            $characterId = $character['characterId'];
            $chr_ts = base_url() . '/db/pjsk/images/ab/_/chr_ts/chr_ts_' . $characterId . '.png';
            $characterDiv .= '<div class="position-absolute" style="bottom: 5%;padding-left: ' . $fixed_left . '%;margin-left: -10%;width: max-content;"><img data-src="' . $chr_ts . '" class="card-img lazy" style="padding: 0px; width:30%" alt></div>';
            $fixed_left += 15;
        }
        $res = '<div class="card bg-dark text-white h-100">
            <div class="card-header text-center justify-content-center h-100">
                ' . $musicData['title'] . '
            </div>
            <div class="card-text flex justify-content-center pt-1 pb-4 px-3">
                ' . $imgData . '
                ' . $characterDiv . '
            </div>
        </div>';
        return $res;
    }

    public static function issueMusicDiffByData($music_id, array | Collection | null $musicDifficulties = null, $mst_ver = null, array | null $where_diffs = null)
    {
        if (!$musicDifficulties) {
            $musicDifficulties = ProjectSekai::getMasterData('musicDifficulties', $mst_ver);
        }
        $musicDifficultie_div = '';
        $musicDifficulties = collect($musicDifficulties)->filter(function ($item) use ($music_id) {
            return $item['musicId'] == $music_id;
        });
        if ($musicDifficulties) {
            if ($where_diffs) {
                $musicDifficulties = $musicDifficulties->whereIn('musicDifficulty', $where_diffs);
            }
            foreach ($musicDifficulties as $_md) {
                if ($_md['musicId'] == $music_id) {
                    $playLevel = $_md['playLevel'];
                    switch ($_md['musicDifficulty']) {
                        case 'easy':
                            $musicDifficultie_div .= '<span class="badge rounded-pill bg-success" title="Easy">
                                ' . $playLevel . '
                            </span>';
                            break;
                        case 'normal':
                            $musicDifficultie_div .= '<span class="badge rounded-pill bg-info" title="Normal">
                                ' . $playLevel . '
                            </span>';
                            break;
                        case 'hard':
                            $musicDifficultie_div .= '<span class="badge rounded-pill bg-warning" title="Hard">
                                ' . $playLevel . '
                            </span>';
                            break;
                        case 'expert':
                            $musicDifficultie_div .= '<span class="badge rounded-pill bg-danger" title="Expert">
                                ' . $playLevel . '
                            </span>';
                            break;
                        case 'master':
                            $musicDifficultie_div .= '<span class="badge rounded-pill" style="background-color: slateblue;" title="Master">
                                    ' . $playLevel . '
                                </span>';
                            break;
                        case 'append':
                            $musicDifficultie_div .= '<span class="badge rounded-pill" style="background-color: hsl(296.73deg 53.49% 57.84% / 92%);"  title="APPEND">
                                        ' . $playLevel . '
                                    </span>';
                            break;
                    }
                }
            }
        }
        return $musicDifficultie_div;
    }

    public static function issueMusicByData(array | Collection $musicData, array | Collection | null $musicDifficulties = null, $mst_ver = null)
    {
        $imgData = self::issueMusicCoverByData($musicData);
        $releaseStatus = $musicData['publishedAt'] / 1000 < time() ? 1 : 0;

        $music_categories_div = '';
        $musicDifficultie_div = self::issueMusicDiffByData($musicData['id'], $musicDifficulties, $mst_ver, ['easy', 'normal', 'hard', 'expert', 'master']);
        $musicDifficultie_div_ex = self::issueMusicDiffByData($musicData['id'], $musicDifficulties, $mst_ver, ['append']);
        if (empty($musicDifficultie_div) && empty($musicDifficultie_div_ex)) {
            $musicDifficultie_div = "沒有難度定數";
        } else {
            $musicDifficultie_div = '<div class="SekaiDiffs__Group">' . $musicDifficultie_div . '</div>';
            if (!empty($musicDifficultie_div_ex)) {
                $musicDifficultie_div .= '<div class="SekaiDiffs__Group">' . $musicDifficultie_div_ex . '</div>';
            }
        }
        $released_div = '';
        $releaseTime_div = '';
        $limitedTimeMusicData = collect(self::GetLimitedTimeMusics())->firstWhere('musicId', $musicData['id']);
        if ($limitedTimeMusicData != null) {
            $released_div = '<div class="text-end">
                <span class="badge rounded-pill bg-danger">期間限定</span>
            </div>';
            $startAt = date('c', $limitedTimeMusicData['startAt'] / 1000);
            $endAt = date('c', $limitedTimeMusicData['endAt'] / 1000);
            $lateTime = "<time class=\"js-timeago\" datetime=\"{$startAt}\"></time> ~ <time class=\"js-timeago\" datetime=\"{$endAt}\"></time>";
            $sTime = date_create($startAt);
            $nTime = date_create(date('Y/m/d H:i:s'));
            $diff = (array) date_diff($sTime, $nTime);
            $tipTitle = "{$startAt}~{$endAt}";

            $releaseTime_div = '<div class="SekaiRCTime">
                <span data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-html="true" title="' . $tipTitle . '">
                    <i class="far fa-clock"></i>  ' . $lateTime . '
                </span>
            </div>';
        } else if ($releaseStatus == 0) {
            $released_div = '<div class="text-end">
                <span class="badge rounded-pill bg-danger">未發布</span>
            </div>';
            $startAt = date('Y/m/d H:i:s', $musicData['publishedAt'] / 1000);
            $sTime = date_create($startAt);
            $nTime = date_create(date('Y/m/d H:i:s'));
            $diff = (array) date_diff($sTime, $nTime);
            $tipTitle = "{$startAt}";
            if ($diff['days'] > 0) {
                if ($diff['days'] > 365) {
                    $lateTime = "一年以上";
                } else if ($diff['days'] > 30) {
                    $lateTime = "一個月以上";
                } else {
                    $lateTime = "{$diff['days']} 天後";
                }
            } else if ($diff['h'] > 0) {
                $lateTime = "{$diff['h']} 小時後";
            } else {
                $lateTime = "即將發布";
            }
            $releaseTime_div = '<div class="SekaiRCTime">
                <span data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-html="true" title="' . $tipTitle . '">
                    <i class="far fa-clock"></i>  ' . $lateTime . '
                </span>
            </div>';
        }
        foreach ($musicData['categories'] as $_categories) {
            switch ($_categories['musicCategoryName']) {
                case "mv":
                    $music_categories_div .= '<span class="badge bg-secondary">
                        MV
                    </span>';
                    break;
                case "original":
                    $music_categories_div .= '<span class="badge bg-info text-muted">原曲</span>';
                    break;
                case "image":
                    break;
                default:
                    $music_categories_div .= '<span class="badge bg-secondary">
                        ' . $_categories['musicCategoryName'] . '
                    </span>';
                    break;
            }
        }
        if (isset($musicData['isFullLength']) && $musicData['isFullLength']) {
            $music_categories_div .= '<span class="badge bg-secondary">FULL</span>';
        }

        $res = '<div class="SekaiMusicCard">
            <div class="SekaiTitle">
                <div>' . $musicData['title'] . '</div>
                <div>' . $released_div . '</div>
            </div>
            <div class="SekaiCardBody">
                <div class="SekaiCover">
                    ' . $imgData . '
                </div>
                <div class="SekaiInfo">
                    <div class="SekaiArts">
                        <div>作詞</div>
                        <div>' . $musicData['lyricist'] . '</div>
                        <div>作曲</div>
                        <div>' . $musicData['composer'] . '</div>
                        <div>編曲</div>
                        <div>' . $musicData['arranger'] . '</div>
                    </div>
                    <div class="SekaiTags">
                        ' . $music_categories_div . '
                    </div>
                    <div class="SekaiDiffs">
                        ' . $musicDifficultie_div . '
                    </div>
                    ' . $releaseTime_div . '
                </div>
            </div>
        </div>';
        return $res;
    }

    public static function getCardTotalPowerByLevel(array | Collection $cardParams, int $level, array | Collection $params = ['param1', 'param2', 'param3'])
    {
        $power = 0;
        foreach ($cardParams as $cardParam) {
            if ($cardParam['cardLevel'] == $level) {
                if (in_array($cardParam['cardParameterType'], $params)) {
                    $power += $cardParam['power'];
                }
            }
        }
        return $power;
    }

    public static function getCardParamPowerByLevel(array | Collection $cardParams, string $cardParameterType, int $level)
    {
        foreach ($cardParams as $cardParam) {
            if ($cardParam['cardParameterType'] == $cardParameterType && $cardParam['cardLevel'] == $level) {
                return $cardParam['power'];
            }
        }
        return 0;
    }

    public static function issueAdsenseDiv()
    {
        $res = '<!-- 橫幅 -->
        <ins class="adsbygoogle"
             style="display:block"
             data-ad-client="ca-pub-8903262899674676"
             data-ad-slot="2408613361"
             data-ad-format="auto"
             data-full-width-responsive="true"
        >
            <script>
                (adsbygoogle = window.adsbygoogle || []).push({});
            </script>
        </ins>';
        return $res;
    }

    public static function GetRatityByType($type, $for = null)
    {
        switch ($type) {
            case 'rarity_1':
                if ($for == 'str') {
                    return str_repeat('★', 1);
                }

                return 1;
            case 'rarity_2':
                if ($for == 'str') {
                    return str_repeat('★', 2);
                }

                return 2;
            case 'rarity_3':
                if ($for == 'str') {
                    return str_repeat('★', 3);
                }

                return 3;
            case 'rarity_4':
                if ($for == 'str') {
                    return str_repeat('★', 4);
                }

                return 4;
            case 'rarity_birthday':
                if ($for == 'str') {
                    return '生日限定';
                }

                if ($for == 'img') {
                    return 'bd';
                }
                return 7;
            default:
                PushDC::dispatch("PJSK GetRatityByType Faild: got unknower cardRarity: {$type}");
                break;
        }
        return 0;
    }

    public static function GetHonorBgByHonorData($honorData, $_type = "degree_main", $level = 1)
    {
        $honorGroups = ProjectSekai::getMasterData('honorGroups');
        $assetbundleName = '_';
        if (isset($honorData['assetbundleName'])) {
            $assetbundleName = $honorData['assetbundleName'];
        } else {
            if (isset($honorData['levels'])) {
                foreach ($honorData['levels'] as $honorLvData) {
                    if ($honorLvData['level'] == $level) {
                        if (isset($honorLvData['assetbundleName'])) {
                            $assetbundleName = $honorLvData['assetbundleName'];
                        }
                        break;
                    }
                }
            }
        }
        $src = base_url() . '/db/pjsk/images/ab/honor/' . $assetbundleName . '/' . $_type . '.png';
        if (isset($honorData['groupId'])) {
            foreach ($honorGroups as $hg) {
                if ($hg['id'] == $honorData['groupId']) {
                    if (isset($hg['backgroundAssetbundleName'])) {
                        $src = base_url() . '/db/pjsk/images/ab/honor/' . $hg['backgroundAssetbundleName'] . '/' . $_type . '.png';
                        if ($hg['honorType'] == "rank_match") {
                            $src = base_url() . '/db/pjsk/images/ab/rank_live/honor/' . $hg['backgroundAssetbundleName'] . '/' . $_type . '.png';
                        }
                    }
                    break;
                }
            }
        }
        return $src;
    }

    public static function GetPjskDB($name)
    {
        $db = DB::connection('pjsk');
        return $db->table($name);
    }

    public static function GetMusicDiffType(string $musicDiff)
    {
        $MUSIC_DIFFS = [
            'MA' => 'master',
            'EX' => 'expert',
            'HR' => 'hard',
            'NM' => 'normal',
            'EZ' => 'easy',
        ];
        $idx = array_search($musicDiff, $MUSIC_DIFFS);
        if ($idx !== false) {
            return $idx;
        }
        PushDC::dispatch("PJSK GetMusicDiffType Faild: got unknower val: {$musicDiff}");
        return 'NIL';
    }

    public static function GetMusicPlayResultType(string $playResult)
    {
        $MUSIC_DIFFS = [
            'NC' => 'clear',
            'FC' => 'full_combo',
            'AP' => 'full_perfect',
        ];
        $idx = array_search($playResult, $MUSIC_DIFFS);
        if ($idx !== false) {
            return $idx;
        }
        PushDC::dispatch("PJSK GetMusicPlayResultType Faild: got unknower val: {$playResult}");
        return 'NIL';
    }

    public static function GetMusicDataById(int $musicId, $mst_ver = null)
    {
        return MstStoreV2::get("musics", $musicId, $mst_ver);
    }

    public static function GetMusicDataByIds(array | Collection $musicIds)
    {
        $res = [];
        $musicsDB = ProjectSekai::getMasterData('musics');
        foreach ($musicsDB as $m) {
            if (in_array($m['id'], $musicIds)) {
                $res[] = self::GenerateMasterData4Js('music-data', $m);
            }
        }
        return $res;
    }

    public static function GetRankMatchSeasonDataById(int $seasonId)
    {
        return MstStoreV2::get("rankMatchSeasons", $seasonId);
    }

    public static function GenerateUserProfileBar(Model $EventRankingData)
    {
        $UserId = $EventRankingData->userId;
        $Score = $EventRankingData->score;
        $Rank = $EventRankingData->rank;
        $Nickname = $EventRankingData->name;
        $UserCard = $EventRankingData->userCard;
        $UserProfile = $EventRankingData->userProfile;
        $UserProfileHonors = $EventRankingData->userProfileHonors;
        $UserCheerfulCarnival = $EventRankingData->userCheerfulCarnival;
        $UserRankMatchSeason = $EventRankingData->userRankMatchSeason;
        $UserHonorMissions = $EventRankingData->userHonorMissions;
        $_userHonorMissions = [];
        $honors = ProjectSekai::getTriagedDatasById('honors');
        $honorGroups = ProjectSekai::getTriagedDatasById('honorGroups');
        $bondsHonors = ProjectSekai::getMasterData('bondsHonors')->keyBy('id');
        $DisplayHonors = '';
        $DisplayRankMatch = '';
        $HonorsKeys = [["honorId1", "honorLevel1"], ["honorId2", "honorLevel2"], ["honorId3", "honorLevel3"]];
        if (isset($UserProfile) && $UserProfile) {
            foreach ($HonorsKeys as $seq => $hd) {
                if (isset($UserProfile[$hd[0]])) {
                    if (!isset($Honors)) {
                        $Honors = [];
                    }
                    if (isset($honors[$UserProfile[$hd[0]]])) {
                        $Honors[] = [$honors[$UserProfile[$hd[0]]], $honorGroups[$honors[$UserProfile[$hd[0]]]['groupId']]['honorType'], $UserProfile[$hd[1]]];
                    }
                }
            }
            if (isset($UserProfile['userHonorMissions'])) {
                foreach ($UserProfile['userHonorMissions'] as $hd) {
                    $_userHonorMissions[$hd['honorMissionType']] = $hd['progress'];
                }
            }
        }

        if (isset($UserHonorMissions) && $UserHonorMissions) {
            foreach ($UserHonorMissions as $hd) {
                $_userHonorMissions[$hd['honorMissionType']] = $hd['progress'];
            }
        }
        if (isset($UserProfileHonors) && $UserProfileHonors) {
            foreach ($UserProfileHonors as $_userProfileHonor) {
                if (!isset($Honors)) {
                    $Honors = [];
                }
                $honorId = $_userProfileHonor['honorId'];
                if ($_userProfileHonor['profileHonorType'] == "bonds" && isset($bondsHonors[$honorId])) {
                    $Honors[] = [$bondsHonors[$honorId], 'bonds', $_userProfileHonor['honorLevel'], $_userProfileHonor['bondsHonorWordId'], $_userProfileHonor['bondsHonorViewType']];
                } else if (isset($honors[$honorId])) {
                    $Honors[] = [$honors[$honorId], $honorGroups[$honors[$honorId]['groupId']]['honorType'], $_userProfileHonor['honorLevel']];
                }
            }
        }
        if (isset($Honors)) {
            foreach ($Honors as $user_honor) {
                $DisplayHonors .= '<div class="col">' . self::issueHonorsByData($user_honor[0], $user_honor[1], $user_honor[2], $_userHonorMissions, $user_honor[3] ?? null, $user_honor[4] ?? null) . '</div>';
            }
            $DisplayHonors = '<!-- 用戶稱號表示 -->
            <div class="player-detail--d4-player-info__item" style="min-width: 90%; flex: 1;">
                <div class="row g-0 row-cols-3 row-cols-1 row-cols-sm-2 row-cols-xxl-3" style="justify-content: space-around;">
                    ' . $DisplayHonors . '
                </div>
            </div>';
        }
        if ($UserRankMatchSeason && isset($UserRankMatchSeason['rankMatchTierId'])) {
            $tier_src = base_url() . '/db/pjsk/images/ab/rank_live/honor/common/tier_' . str_pad($UserRankMatchSeason['rankMatchTierId'], 2, "0", STR_PAD_LEFT) . '/main.png';
            $DisplayRankMatch = '<img class="sk-banner" src="' . $tier_src . '" style="grid-column-end: 3;" alt>';
        }
        if ($UserCheerfulCarnival) {
            $event = self::GetEventDataById($UserCheerfulCarnival['eventId']);
            $cheerfulCarnivalTeam = self::GetCheerfulCarnivalTeamById($UserCheerfulCarnival['cheerfulCarnivalTeamId']);
            if ($event && $cheerfulCarnivalTeam) {
                $team_src = self::GetImageUrlByAssetName("event/{$event['assetbundleName']}/team_image", $cheerfulCarnivalTeam['assetbundleName']);
                $DisplayRankMatch = '<img class="mx-auto" src="' . $team_src . '" style="grid-column-end: 3;max-height: 64px;grid-column-start: 1;max-width: fit-content;" alt>';
            }
        }
        $res = '<!-- 用戶橫幅表示 -->
        <div class="player-detail--d4-player-info" style="
        flex-direction: row; flex-wrap: wrap;
    ">
            <div class="player-detail--d4-player-info__item" style="
            width: 35%;flex: 0;">
                <div>
                ' . self::IssueCardIconByCardId($UserCard['cardId'], $UserCard) . '
                </div>
            </div>
            <div class="player-detail--d4-player-info__item" style="flex: 1;">
                <div style="text-transform: none;padding: 10px 0;margin: 0;display: flex;align-items: center;flex-wrap: wrap;">
                    <span style="
                    font-size: 1.5rem;
                    font-weight: 300;
                    margin-bottom: -10px;"><a href="' . route('db.pjsk.player.info', [
            'playerId' => $UserId,
        ]) . '">' . htmlentities($Nickname) . '</a></span>
                </div>
                <div style="
                font-size: 12px;
                display: grid;
                grid-template-columns: auto 1fr;
                grid-gap: 2px 10px;
                margin: 15px 0;">
                    ' . $DisplayRankMatch . '
                    <span>' . __('d4dj.player-detail--player-info.comment') . '
                    </span>
                    <pre class="text-dark" style="padding: 0 0 0 5px;margin: 0;">' . (isset($UserProfile['word']) ? htmlentities($UserProfile['word']) : '') . '</pre>
                </div>
            </div>
            ' . $DisplayHonors . '
        </div>';
        return $res;
    }

    public static function GetImageUrlByAssetName(string $assetbundleName, string $fileName, string $ext = ".png")
    {
        return base_url() . "/db/pjsk/images/ab/{$assetbundleName}/{$fileName}{$ext}";
    }

    public static function GetEventDataById(int $eventId): ?Collection
    {
        return MstStoreV2::get("events", $eventId);
    }

    public static function GetCheerfulCarnivalTeamById(int $cheerfulCarnivalTeamId)
    {
        return MstStoreV2::get("cheerfulCarnivalTeams", $cheerfulCarnivalTeamId);
    }

    public static function GetCheerfulCarnivalTeamByEventId(int $eventId): array
    {
        $eventsDB = ProjectSekai::getMasterData('cheerfulCarnivalTeams');
        $res = [];
        foreach ($eventsDB as $_event) {
            if ($_event['eventId'] == $eventId) {
                $res[] = $_event;
            }
        }
        return $res;
    }

    public static function GetCardByCardId(int $cardId)
    {
        return MstStoreV2::get("cards", $cardId);
    }

    public static function GetUnitName(string $unitType)
    {
        $unitProfiles = collect(ProjectSekai::getMasterData('unitProfiles'));
        $unitProfile = $unitProfiles->firstWhere('unit', $unitType);
        if ($unitProfile != null) {
            return $unitProfile['unitProfileName'];
        }
        return $unitType;
    }

    public static function GetGeneralBackgroundById(int $gbgId)
    {
        return MstStoreV2::get("customProfileGeneralBackgroundResources", $gbgId);
    }

    public static function GetProfileEtcById(int $gbgId)
    {
        return MstStoreV2::get("customProfileEtcResources", $gbgId);
    }

    public static function GetShapeById(int $gbgId)
    {
        return MstStoreV2::get("customProfileShapeResources", $gbgId);
    }

    public static function GetStoryBackgroundById(int $gbgId)
    {
        return MstStoreV2::get("customProfileStoryBackgroundResources", $gbgId);
    }

    public static function GetStandMemberById(int $gbgId)
    {
        return MstStoreV2::get("customProfileMemberStandingPictureResources", $gbgId);
    }

    public static function GetTextColorById(int $gbgId)
    {
        return MstStoreV2::get("customProfileTextColors", $gbgId);
    }

    public static function GetFontById(int $gbgId)
    {
        $card = MstStoreV2::get("customProfileTextFonts", $gbgId);
        if ($card) {
            return $card['fontName'];
        }
        return null;
    }

    public static function GetUserClearProgress(int $userId)
    {
        $player = true;
        $res = [
            'ap' => 0,
            'fc' => 0,
            'cl' => -1,
        ];
        if ($player) {
            $res['cl'] = -2;
            $musicResults = PlayerMusicResults::where([
                "userId" => $userId,
            ])->get();
            if ($musicResults) {
                $res['cl'] = 0;
                $aps = $musicResults->where('fullPerfectFlg', 1)->keyBy(function ($item) {
                    return $item['musicId'] . '-' . $item['musicDifficulty'];
                });
                $fcs = $musicResults->where('fullComboFlg', 1)->filter(function ($item) use ($aps) {
                    return !isset($aps[$item->musicId . '-' . $item->musicDifficulty]);
                })->keyBy(function ($item) {
                    return $item['musicId'] . '-' . $item['musicDifficulty'];
                });
                $cls = $musicResults->where('fullComboFlg', 0)->filter(function ($item) use ($aps, $fcs) {
                    $unitKey = $item->musicId . '-' . $item->musicDifficulty;
                    return !isset($aps[$unitKey]) && !isset($fcs[$unitKey]);
                })->keyBy(function ($item) {
                    return $item['musicId'] . '-' . $item['musicDifficulty'];
                });
                $res = [
                    'ap' => $aps->count(),
                    'fc' => $fcs->count(),
                    'cl' => $cls->count(),
                ];
            }
        }
        return $res;
    }

    public static function GetUserMusicDifficultyClearCount(int $userId)
    {
        $player = true;
        $MAX_COUNT = self::GetReleasedMusicCount();
        $CHART_COUNT = self::GetReleasedMusicChartCount();
        $MAX_APD_COUNT = $CHART_COUNT['apd'];
        $res = [
            'ap' => 0,
            'fc' => 0,
            'cl' => -1,
            'rank' => '-',

            'ez' => [
                'ap' => 0,
                'fc' => 0,
                'cl' => 0,
            ],
            'nm' => [
                'ap' => 0,
                'fc' => 0,
                'cl' => 0,
            ],
            'hr' => [
                'ap' => 0,
                'fc' => 0,
                'cl' => 0,
            ],
            'ex' => [
                'ap' => 0,
                'fc' => 0,
                'cl' => 0,
            ],
            'ma' => [
                'ap' => 0,
                'fc' => 0,
                'cl' => 0,
            ],
            'apd' => [
                'ap' => 0,
                'fc' => 0,
                'cl' => 0,
            ],
        ];
        if ($player) {
            $res['cl'] = -2;
            $musicResults = UserMusicDifficultyClearCount::where([
                "userId" => $userId,
            ])->get();
            if ($musicResults) {
                $res['cl'] = 0;
                $ez = $musicResults->where('musicDifficultyType', 'easy')->first();
                $nm = $musicResults->where('musicDifficultyType', 'normal')->first();
                $hr = $musicResults->where('musicDifficultyType', 'hard')->first();
                $ex = $musicResults->where('musicDifficultyType', 'expert')->first();
                $ma = $musicResults->where('musicDifficultyType', 'master')->first();
                $apd = $musicResults->where('musicDifficultyType', 'append')->first();

                $res = [
                    'rank' => '-',
                    'ap' => $musicResults->sum('allPerfect'),
                    'fc' => $musicResults->sum('fullCombo'),
                    'cl' => $musicResults->sum('liveClear'),
                ];
                foreach (['ap', 'fc', 'cl'] as $dk) {
                    $res["{$dk}p"] = (int) (($res[$dk] / $CHART_COUNT['all']) * 100);
                }
                foreach ([
                    'ez' => $ez,
                    'nm' => $nm,
                    'hr' => $hr,
                    'ex' => $ex,
                    'ma' => $ma,
                    'apd' => $apd,
                ] as $dk => $dv) {
                    $res[$dk] = [
                        'ap' => 0,
                        'fc' => 0,
                        'cl' => 0,
                        'app' => 0,
                        'fcp' => 0,
                        'clp' => 0,
                    ];
                    $_MAX_COUNT = $CHART_COUNT[$dk];
                    if ($dv) {
                        $res[$dk] = [
                            'ap' => $dv->allPerfect,
                            'fc' => $dv->fullCombo,
                            'cl' => $dv->liveClear,
                        ];
                        $res[$dk]['app'] = (int) (($dv->allPerfect / $_MAX_COUNT) * 100);
                        $res[$dk]['fcp'] = (int) (($dv->fullCombo / $_MAX_COUNT) * 100);
                        $res[$dk]['clp'] = (int) (($dv->liveClear / $_MAX_COUNT) * 100);
                    }
                }
                $userResult = UserMusicDifficultyClearCount::getUserRankById($userId);
                if ($userResult) {
                    $res['rank'] = $userResult->rank;
                }
            }
        }
        return $res;
    }

    public static function Quaternion2Euler($x, $y, $z, $w)
    {

        $heading = 0;
        $attitude = 0;
        $bank = 0;

        $qw = (float) $w;
        $qx = (float) $x;
        $qy = (float) $y;
        $qz = (float) $z;

        $test = $qx * $qy + $qz * $qw;

        $qw2 = $qw * $qw;
        $qx2 = $qx * $qx;
        $qy2 = $qy * $qy;
        $qz2 = $qz * $qz;

        if ($test > 0.499) {
            $heading = 360 / pi() * atan2($qx, $qw);
            $attitude = 90;
            $bank = 0;
        } elseif ($test < -0.499) {
            $heading = -360 / pi() * atan2($qx, $qw);
            $attitude = -90;
            $bank = 0;
        } else {
            $h = atan2(2 * $qy * $qw - 2 * $qx * $qz, 1 - 2 * $qy2 - 2 * $qz2);
            $a = asin(2 * $qx * $qy + 2 * $qz * $qw);
            $b = atan2(2 * $qx * $qw - 2 * $qy * $qz, 1 - 2 * $qx2 - 2 * $qz2);
            $heading = $h * 180 / pi();
            $attitude = $a * 180 / pi();
            $bank = $b * 180 / pi();
        }

        return (object) [
            'x' => $bank,
            'y' => $attitude,
            'z' => $heading,
        ];

    }

    public static function GetUserHonorDataById(int $hid, array | Collection $UserHonors, bool $fullSize = false)
    {
        $HonorRaritys = [
            // 1 => "low",
            2 => "middle",
            3 => "high",
            4 => "highest",
        ];
        foreach ($UserHonors as $_honor) {
            if ($_honor['honorId'] == $hid) {
                $honors = ProjectSekai::getTriagedDatasById('honors');
                $honorGroups = ProjectSekai::getTriagedDatasById('honorGroups');
                if (!isset($honors[$_honor['honorId']])) {
                    continue;
                }
                $src_main = self::GetHonorBgByHonorData($honors[$_honor['honorId']]);
                $src_sub = self::GetHonorBgByHonorData($honors[$_honor['honorId']], '/degree_sub.png');
                $src_rank = null;
                $src_rank_os = [1, 1, 1, 1];
                $honorRarity = 'low';
                if (isset($honors[$_honor['honorId']]['honorRarity'])) {
                    $honorRarity = $honors[$_honor['honorId']]['honorRarity'];
                }
                $honorRarity = array_search($honorRarity, $HonorRaritys, true);
                if ($honorGroups[$honors[$_honor['honorId']]['groupId']]['honorType'] == 'event') {
                    $src_rank = base_url() . '/db/pjsk/images/ab/honor/' . $honors[$_honor['honorId']]['assetbundleName'] . '/rank_sub.png';
                    $asize = 38 / 120;
                    $bsize = 0.12;
                    $src_rank_os = [$bsize, $bsize * $asize, 0, -0.02];
                    if ($fullSize) {
                        $src_rank_os = [1, 1, 1, 1];
                        $src_rank = base_url() . '/db/pjsk/images/ab/honor/' . $honors[$_honor['honorId']]['assetbundleName'] . '/rank_main.png';
                    }
                }

                return [
                    'id' => $_honor['honorId'],
                    'lv' => $_honor['level'],
                    'src_main' => $src_main,
                    'src_sub' => $src_sub,
                    'src_rank' => $src_rank,
                    'src_frame' => base_url() . '/db/pjsk/images/ab/_/frame_degree_' . ($fullSize ? 'm' : 's') . '_' . $honorRarity . '.png',
                    'src_rank_os' => $src_rank_os,
                ];
            }
        }
        return null;
    }

    public static function GetLimitedTimeMusics()
    {
        $musicsDB = ProjectSekai::getMasterData('limitedTimeMusics');
        $now = time();
        return collect($musicsDB)->filter(function ($music) use ($now) {
            return ($music['startAt'] / 1000) <= $now && ($music['endAt'] / 1000) > $now;
        })->values()->all();
    }

    public static function GetReleasedMusics()
    {
        $musicsDB = ProjectSekai::getMasterData('musics');
        return collect($musicsDB)->filter(function ($music) {
            return ($music['publishedAt'] / 1000) < time();
        })->values()->all();
    }

    public static function GetReleasedMusicsGroupByTag()
    {
        $musics = collect(self::GetReleasedMusics())->groupBy('id')->map(function ($group) {
            return $group->first();
        });
        $musicTags = collect(ProjectSekai::getMasterData('musicTags'))->groupBy('musicTag');

        $arrRes = [];
        foreach ($musicTags as $item => $mid) {
            $tag = $item;

            if (!isset($arrRes[$tag])) {
                $arrRes[$tag] = [];
            }
            $arrRes[$tag] = $mid->map(function ($aItem) use ($musics) {
                return $musics->get($aItem['musicId']);
            })->filter(function ($item) {
                return $item != null;
            });
        }
        return $arrRes;
    }

    public static function GetReleasedMusicCount()
    {
        return count(self::GetReleasedMusics());
    }

    public static function GetReleasedMusicDiffCount(string $diff_name)
    {
        $c = 0;
        $released = self::GetReleasedMusics();
        $released_mid = collect($released)
            ->pluck('id')
            ->values()
            ->all();
        $musicsDB = ProjectSekai::getMasterData('musicDifficulties');
        foreach ($musicsDB as $md) {
            if ($md['musicDifficulty'] == $diff_name && in_array($md['musicId'], $released_mid)) {
                $c++;
            }
        }
        return $c;
    }

    public static function GetReleasedMusicCharts()
    {
        $musics = collect(self::GetReleasedMusics())->values();
        $musicIds = collect($musics)->pluck('id');
        $musicDifficulties = collect(ProjectSekai::getMasterData('musicDifficulties'))->filter(function ($item) use ($musicIds) {
            return $musicIds->contains($item['musicId']);
        })->values();

        return [
            'all' => $musicDifficulties,
            'ez' => $musicDifficulties->where('musicDifficulty', 'easy'),
            'nm' => $musicDifficulties->where('musicDifficulty', 'normal'),
            'hr' => $musicDifficulties->where('musicDifficulty', 'hard'),
            'ex' => $musicDifficulties->where('musicDifficulty', 'expert'),
            'ma' => $musicDifficulties->where('musicDifficulty', 'master'),
            'apd' => $musicDifficulties->where('musicDifficulty', 'append'),
        ];
    }

    public static function GetReleasedMusicChartCount()
    {
        $musicDifficulties = collect(self::GetReleasedMusicCharts())->map(function ($dv) {
            return count($dv);
        })->toArray();

        return $musicDifficulties;
    }

    public static function GetUserProflieImage($PlayerInfo, $UserMusicDifficultyClearCount)
    {
        $leader_card_id = data_get($PlayerInfo, 'userDeck.leader', 1);
        $user_cards = collect(data_get($PlayerInfo, 'userCards', []));
        $leader_card = $user_cards->first(function ($item) use ($leader_card_id) {
            return $item['cardId'] == $leader_card_id;
        });
        $card_img_key = "normal";
        if ($leader_card && $leader_card['specialTrainingStatus'] == "done") {
            $card_img_key = "after_training";
        }
        $cardData = SekaiHelper::GetCardByCardId($PlayerInfo['userDeck']['leader']);
        $src = "http://python:5000/db/pjsk/images/ab/character/member_cutout/" . $cardData['assetbundleName'] . "/{$card_img_key}.png";
        $cover_src = "http://python:5000/db/pjsk/images/ab/character/member/" . $cardData['assetbundleName'] . "/card_{$card_img_key}.png";
        $image_attrs = [
            "name" => $PlayerInfo['user']['name'],
            "userId" => $PlayerInfo['user']['userId'],
            "level" => $PlayerInfo['user']['rank'],
            "pic" => $src,
            "cover" => $cover_src,
            "masterRank" => 0,
            "specialTrainingStatus" => "done",
            "defaultImage" => "special_training",
            "app_ez" => $UserMusicDifficultyClearCount['ez']['app'],
            "app_nm" => $UserMusicDifficultyClearCount['nm']['app'],
            "app_hr" => $UserMusicDifficultyClearCount['hr']['app'],
            "app_ex" => $UserMusicDifficultyClearCount['ex']['app'],
            "app_ma" => $UserMusicDifficultyClearCount['ma']['app'],
            "rank" => isset($UserMusicDifficultyClearCount['rank']) ? $UserMusicDifficultyClearCount['rank'] : "-",
        ];
        $image_data = http_build_query([
            'd' => json_encode($image_attrs),
        ]);
        $image_data_hash = md5($image_data);
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "http://python:5000/db/pjsk/images/ab/profile/issue/{$image_data_hash}.png?{$image_data}");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        $json_data = curl_exec($ch);
        curl_close($ch);
        $data_array = json_decode($json_data, true);
        if (isset($data_array['status'])) {
            return "https://yinmo.deachsword.com/db/pjsk/images/ab/profile/{$data_array['status']}.png?v={$image_data_hash}";
        }
        return null;
    }
    public static function issueGlobalEventInfoDiv()
    {
        $results = DB::table(DB::raw("(SELECT
    er.eventId,
    MAX(CASE WHEN er.`rank` = 1 THEN er.`score` END) AS top_1_point,
    MAX(CASE WHEN er.`rank` = 3 THEN er.`score` END) AS top_3_point,
    MAX(CASE WHEN er.`rank` = 10 THEN er.`score` END) AS top_10_point,
    MAX(CASE WHEN er.`rank` = 50 THEN er.`score` END) AS top_50_point,
    MAX(CASE WHEN er.`rank` = 100 THEN er.`score` END) AS top_100_point,
    MAX(CASE WHEN er.`rank` = 1000 THEN er.`score` END) AS top_1000_point,
    MAX(CASE WHEN er.`rank` = 5000 THEN er.`score` END) AS top_5000_point,
    MAX(CASE WHEN er.`rank` = 10000 THEN er.`score` END) AS top_10000_point
FROM pjsk.event_rankings er
JOIN (
    SELECT eventId
    FROM pjsk.event_rankings
    GROUP BY eventId
    ORDER BY eventId DESC
    LIMIT 12
) AS last_events ON er.eventId = last_events.eventId
GROUP BY er.eventId
        ) AS subquery"))
            ->get();
        $results = $results->filter(function ($r) {
            return $r->top_1_point != 0;
        });
        $results = $results->sortByDesc('eventId');
        $max_results = $results->take(15);
        $recent_count = 3;
        $recents = $results->take($recent_count);
        $max_point = $results->max('top_1_point');
        $event_id = ProjectSekai::GetCurrEventId();
        $render_data = $max_results->sortBy('eventId')->values();
        $echarts_option = [
            'title' => [
                'text' => 'Event Ranks',
                'show' => false,
            ],
            'tooltip' => [
                'trigger' => 'axis',
                'type' => 'scroll',
                'axisPointer' => [
                    'type' => 'shadow',
                ],
            ],
            'legend' => [
                'data' => ['T1', 'T3', 'T10', 'T50', 'T100', 'T1K', 'T5K', 'T10K'],
            ],
            'grid' => [
                'left' => '2%',
                'right' => '2%',
                'bottom' => '0%',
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
                'axisLabel' => [
                    'show' => false,
                ],
            ],
            'yAxis' => [
                'type' => 'value',
                'axisLabel' => [
                    'show' => false,
                ],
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
                    'name' => 'T10',
                    'type' => 'line',
                    'stack' => 'Total',
                    'data' => $render_data->pluck('top_10_point'),
                ],
                [
                    'name' => 'T50',
                    'type' => 'line',
                    // 'stack' => 'Total',
                    'data' => $render_data->pluck('top_50_point'),
                ],
                [
                    'name' => 'T100',
                    'type' => 'line',
                    // 'stack' => 'Total',
                    'data' => $render_data->pluck('top_100_point'),
                ],
                [
                    'name' => 'T1K',
                    'type' => 'line',
                    // 'stack' => 'Total',
                    'data' => $render_data->pluck('top_1000_point'),
                ],
                [
                    'name' => 'T5K',
                    'type' => 'line',
                    // 'stack' => 'Total',
                    'data' => $render_data->pluck('top_5000_point'),
                ],
                [
                    'name' => 'T10K',
                    'type' => 'line',
                    // 'stack' => 'Total',
                    'data' => $render_data->pluck('top_10000_point'),
                ],
            ],
        ];
        $echarts_chart = '<script src="https://cdn.jsdelivr.net/npm/echarts@5.6.0/dist/echarts.min.js" data-turbolinks-track="reload"></script><script type="text/javascript" data-turbolinks-track="reload">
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

    public static function GetThumbnailUrl($_type, $_id)
    {
        return "https://yinmo.deachsword.com/db/pjsk/images/ab/thumbnail/{$_type}/{$_type}{$_id}.png";
    }

    public static function GetAvailableContests($inc_coming = false)
    {
        $now = Carbon::now();
        $contests = ContestStage::where('start_time', '<=', $now);
        if ($inc_coming) {
            $contests = new ContestStage;
        }
        $contests = $contests->where(function ($query) use ($now) {
            $query->whereNull('end_time')
                ->orWhere('end_time', '>=', $now);
        })
            ->get();
        return $contests->where('id', ">", 1);
    }

    public static function GetEndedContests()
    {
        $now = Carbon::now();
        $contests = ContestStage::where('end_time', '<', $now)->get();
        return $contests->where('id', ">", 1);
    }

    public static function GetAreas()
    {
        $areas = ProjectSekai::getMasterData("areas");
        return [
            "limits" => $areas->where("startAt", ">", 0),
            "normal" => $areas->where("startAt", 0),
        ];
    }

    public static function GetAreaImages($area)
    {
        $url = base_url() . '/db/pjsk/images/ab/';
        $worldmap_contents = 'normal/img_worldmap_areas' . str_pad($area["id"], 2, '0', STR_PAD_LEFT) . '.png';
        if (isset($area["startAt"]) && $area["startAt"] > 0) {
            $worldmap_contents = 'collaboration/' . $area["assetbundleName"] . '/img_worldmap_areas' . $area["id"] . '.png';
        } elseif (!$area['isBaseArea']) {
            $areaId = 1;
            switch ($area["id"]) {
                case 1:
                    $areaId = 3;
                    break;
                case 2:
                    $areaId = 1;
                    break;
                case 3:
                    $areaId = 4;
                    break;
                case 4:
                    $areaId = 5;
                    break;
                case 11:
                    $areaId = 2;
                    break;
                case 12:
                    $areaId = 7;
                    break;
                case 13:
                    $areaId = 6;
                    break;
            }
            $worldmap_contents = 'normal/worldmap_area' . str_pad($areaId, 2, '0', STR_PAD_LEFT) . '.png';
        }
        return [
            "bg" => $url . 'area/' . $area["assetbundleName"] . '/bg.png',
            "worldmap" => $url . 'worldmap/contents/' . $worldmap_contents,
        ];
    }

    /**
     * Get all items in given area
     *
     * @param array $area Area data
     * @return Collection
     */

    public static function GetAreaItems($area)
    {
        $areaId = $area["id"];
        $areaItems = ProjectSekai::getMasterData("areaItems", null, false, [
            ["data->areaId", "=", $areaId],
        ]);
        return $areaItems->map(function ($item) {
            $url = base_url() . '/db/pjsk/images/ab/';
            return $item->merge([
                "image" => $url . 'areaitem/' . $item["assetbundleName"] . '/' . $item["assetbundleName"] . '.png',
                "levels" => ProjectSekai::getMasterData("areaItemLevels", null, false, [
                    ["data->areaItemId", "=", $item["id"]],
                ]),
            ]);
        });
    }

    public static function GetAreaActionSetsByAreaId($areaId)
    {
        return ProjectSekai::getMasterData('actionSets', null, false, [["data->areaId", "=", $areaId]]);
    }

    public static function GetCharacterNameByCharacterId($characterId, $withUnit = false)
    {
        $character = self::GetCharacter2d($characterId);
        if ($character) {
            $characterType = $character['characterType'];
            $characterId2 = $character['characterId'];
            $unit = $character['unit'];
            $unitName = "";
            if ($unit && $withUnit) {
                $unitProfile = ProjectSekai::getMasterData('unitProfiles', null, false, [["data->unit", "=", $unit]])->first();
                if ($unitProfile) {
                    $unitName = ' (' . $unitProfile['unitName'] . ")";
                } else {
                    $unitName = " (未知團體)";
                }
            }
            if ($characterType == "sub_game_character") {
                $subGameCharacter = ProjectSekai::getMasterData('subGameCharacters', null, false, [["data->id", "=", $characterId2]])->first();
                if ($subGameCharacter) {
                    return $subGameCharacter['name'];
                }
            } else if ($characterType == "game_character") {
                $gameCharacter = ProjectSekai::getMasterData('gameCharacters', null, false, [["data->id", "=", $characterId2]])->first();
                if ($gameCharacter) {
                    return $gameCharacter->get('firstName') . $gameCharacter->get('givenName') . $unitName;
                }
            }
        }
        return "(未知角色)";
    }

    /**
     *  character2dId
     *
     * @param int $character2dId
     * @return \Illuminate\Support\Collection|null
     */
    public static function GetCharacter2d($character2dId)
    {
        return ProjectSekai::getMasterData('character2ds', null, false, [["data->id", "=", $character2dId]])->first();
    }

    public static function GetCostume2dByGroupIdAndCharacter2dId($costume2dGroupId, $character2dId)
    {
        return ProjectSekai::getMasterData('costume2ds', null, false, [["data->costume2dGroupId", "=", $costume2dGroupId], ["data->character2dId", "=", $character2dId]])->first();
    }

    public static function GetCharacterIconByCharacter2dId($character2dId)
    {
        $character = self::GetCharacter2d($character2dId);
        $chr_ts = base_url() . '/db/pjsk/images/ab/_/chr_ts/chr_ts_empty.png?v=' . $character2dId;
        if ($character) {
            $characterType = $character['characterType'];
            $characterId2 = $character['characterId'];
            if ($characterType == "sub_game_character") {
                $chr_ts = base_url() . '/db/pjsk/images/ab/_/chr_ts/chr_ts_sub_' . $characterId2 . '.png';
            } else if ($characterType == "game_character") {
                $chr_ts = base_url() . '/db/pjsk/images/ab/_/chr_ts/chr_ts_' . $characterId2 . '.png';
            }
        }
        return $chr_ts;
    }
}
