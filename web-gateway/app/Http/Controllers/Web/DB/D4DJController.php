<?php

namespace App\Http\Controllers\Web\DB;

use App\Jobs\PushDC;
use App\Models\D4DJ\D4Helpers;
use App\Models\D4DJ\D4Model;
use Illuminate\Http\Request;

class D4DJController extends D4DJ\BaseController

{

    public function __construct()
    {
        parent::__construct();
    }

    public function test()
    {
        return $this->RESP->jsonResponseData(200, 'success', [
            "e" => [
                "code" => 7,
                "message" => "FFF params",
            ],
        ]);
    }

    public function home(Request $request, string $region)
    {
        [$events, $events_table] = D4Model::GetMstV2("event_master");
        [$cards, $cards_table] = D4Model::GetMstV2("card_master");
        [$musics, $musics_table] = D4Model::GetMstV2("music_master");
        [$loginBonus, $loginBonus_table] = D4Model::GetMstV2("login_bonus_master");
        $eventInfo = [
            "now" => [],
            "prev" => null,
            "next" => null,
        ];
        $memberInfo = [
            "coming" => [],
        ];
        $musicInfo = [
            "coming" => [],
        ];
        $loginBonusInfo = [
            "coming" => [],
            "now" => [],
        ];
        $nowTime = D4Helpers::GetNowTime();
        foreach ($events as $event) {
            if ($nowTime >= $event[3]) {
                if ($nowTime < $event[7]) {
                    $eventInfo['now'][] = $event;
                } else {
                    if (empty($eventInfo['prev'])) {
                        $eventInfo['prev'] = $event;
                    } else {
                        if ($event[7] > $eventInfo['prev'][7]) {
                            $eventInfo['prev'] = $event;
                        }
                    }
                }
            } else {
                if ($event[3] - D4Helpers::GetNowTime() > 60 * 60 * 24 * 365) {
                    continue;
                }

                if (empty($eventInfo['next'])) {
                    $eventInfo['next'] = $event;
                } else {
                    if ($event[3] < $eventInfo['next'][3]) {
                        $eventInfo['next'] = $event;
                    }
                }
            }
        }

        foreach ($cards as $card) {
            $sdata = D4Helpers::GetSerializationData("card_master", $card);
            if ($sdata['startDate'] - D4Helpers::GetNowTime() > 60 * 60 * 24 * 365) {
                continue;
            }

            if ($nowTime < $sdata['startDate']) {
                $memberInfo['coming'][] = $card;
            }
        }

        foreach ($musics as $music) {
            $sdata = D4Helpers::GetSerializationData("music_master", $music);
            if ($sdata['startDate'] - D4Helpers::GetNowTime() > 60 * 60 * 24 * 365) {
                continue;
            }

            if ($nowTime < $sdata['startDate']) {
                $musicInfo['coming'][] = $music;
            }
        }

        foreach ($loginBonus as $bonus) {
            if (in_array($bonus[1], [2, 3, 4, 5, 6])) {
                continue;
            }

            if ($nowTime >= $bonus[5]) {
                if ($nowTime < $bonus[6]) {
                    $loginBonusInfo['now'][] = $bonus[0];
                }
            } else {
                $loginBonusInfo['coming'][] = $bonus[0];
            }
        }
        usort($musicInfo['coming'], function ($a, $b) {
            $sdata_a = D4Helpers::GetSerializationData("music_master", $a);
            $sdata_b = D4Helpers::GetSerializationData("music_master", $b);
            return $sdata_a['startDate'] - $sdata_b['startDate'];
        });
        usort($memberInfo['coming'], function ($a, $b) {
            $sdata_a = D4Helpers::GetSerializationData("card_master", $a);
            $sdata_b = D4Helpers::GetSerializationData("card_master", $b);
            return $sdata_a['startDate'] - $sdata_b['startDate'];
        });
        return view('d4dj.pages.home')->with([
            'title' => __('d4dj.home_title'),
            'eventInfo' => $eventInfo,
            'memberInfo' => $memberInfo,
            'musicInfo' => $musicInfo,
            'loginBonusInfo' => $loginBonusInfo,
            'updatedLog' => [
                '2022/05/30' => 'System Initialized & 人物列表 Initialized',
                '2022/06/01' => '卡片列表 Initialized',
                '2022/06/10' => '活動列表 Initialized',
                '2022/06/11' => '活動排名 Initialized & 首頁更新: 添加活動導引',
                '2022/06/12' => '活動排名更新: 添加累計Pt達成報酬',
                '2022/06/15' => '修復時區問題 & 更新活動排名邏輯',
                '2022/06/22' => '因為吃太飽睡不著所以新增了<即將釋出的歌曲> & 新增轉蛋資訊',
                '2022/06/30' => '修正活動排名資訊中, 使用了錯誤的人物立繪',
                '2022/07/06' => '首頁更新: 添加即將開始與正在進行的登入獎勵欄位',
                '2022/07/07' => '活動排名更新: 添加日排名支持',
                '2022/07/08' => '首頁更新: 添加<即將釋出的成員>',
                '2022/07/10' => '玩家查詢系統 Initialized',
                '2022/07/18' => '導入國際服(EN)資料 (beta)',
                '2022/07/19' => '導入日服(JP)資料 (beta)',
                '2022/07/20' => '更新圖片資源 for JP server',
                '2022/08/03' => '成員列表 & 成員詳細 Release',
                '2022/08/11' => '成員故事 (成員詳細Only) & 活動故事 (活動排名Only) Release',
                '2022/08/16' => '新增 模擬轉蛋 (轉蛋詳細Only) & 新增 音樂預覽',
                '2022/08/23' => '新增 音樂詳細',
                '2022/09/01' => '新增 圖譜排行 (音樂詳細Only)',
                '2022/09/25' => 'Added event type: Growth',
                '2022/09/30' => '新增 Raid boss資訊.',
                '2022/10/03' => '新增 Raid boss 傷害貢獻排名(beta).',
                '2022/10/08' => '修正 模擬轉蛋當沒有特定星級而導致的錯誤.',
                '2022/10/20' => '修正 Raid Boss 的誤判導致遊戲進度無法更新的異常.',
                '2022/10/25' => '修正 台服數據無法正常更新的問題.',
                '2022/10/26' => 'Added event type: RAVE. 修正 故事無法顯示的問題 & 添增 Growth 活動的篇章, 已知 Rave 活動的排名無法顯示之問題(未修復).',
                '2022/10/28' => '新增 Rave活動的趨勢預測(TREND).',
                '2022/10/30' => '修正 Card Filter中的名子篩選功能異常的問題 & 已知 Gacha機率異常的問題(未修正) & 暫時性關閉圖譜通關排行.',
                '2022/10/31' => '更新 台服資料同步日服. 新增 NV角色 & Link Up技能. 修復 轉蛋說明文本.',
                '2022/11/05' => '修正 Rave活動資料的邏輯異常.',
                '2022/11/09' => '修正 Growth劇情異常的問題(回朔資料) & 修正 Gacha機率異常的問題.',
                '2022/11/13' => '修正 EventRanking中的活動劇情將可能為空的問題.',
                '2022/12/01' => '修正 卡片星級的icon異常 & 重新上線 圖譜排行.',
                '2022/12/02' => '修正 Gacha機率異常的問題(五等份的理由) & 修正 玩家資訊中的排行始終獲取台服資料的問題 & 更新 玩家資訊中的排行支持Rave活動資料.',
                '2022/12/03' => '新增 卡片的獲取途徑.',
                '2022/12/09' => '新增 譜面AP/AG進度.',
                '2022/12/12' => '新增 譜面AP/AG進度的篩選器.',
                '2022/12/22' => '修正 譜面AP/AG進度不顯示無通關記錄的資料.',
                '2023/01/01' => 'BETA: AP進度頁面.',
                '2023/01/02' => '新增 AP進度頁面.',
                '2023/01/18' => '新增 玩家驗證系統.',
                '2023/03/31' => '修正 部分成員資訊無法瀏覽(獲取途徑的邏輯有異常).',
                '2023/07/01' => '修正 部分譜面難度的無法生成圖片的問題.',
                '2023/10/22' => '更新 成員一覽.',
                '2023/12/28' => '修正 DC BOT的 D4DJ Player Track 始終回應找不到玩家的錯誤.',
                '2024/01/12' => '新增 YouTube Refs.',
            ],
        ]);
    }

    public function homeV2(Request $request, string $region)
    {
        [$events, $events_table] = D4Model::GetMstV2("event_master");
        [$cards, $cards_table] = D4Model::GetMstV2("card_master");
        [$musics, $musics_table] = D4Model::GetMstV2("music_master");
        [$gachas, $gachas_table] = D4Model::GetMstV2("gacha_master");
        [$loginBonus, $loginBonus_table] = D4Model::GetMstV2("login_bonus_master");
        $eventInfo = [
            "now" => [],
            "prev" => null,
            "next" => null,
        ];
        $memberInfo = [
            "new" => [],
            "coming" => [],
        ];
        $musicInfo = [
            "new" => [],
            "coming" => [],
        ];
        $loginBonusInfo = [
            "coming" => [],
            "now" => [],
        ];
        $gachaInfo = [
            "coming" => [],
            "now" => [],
        ];
        $nowTime = D4Helpers::GetNowTime();
        foreach ($events as $event) {
            if ($nowTime >= $event[3]) {
                if ($nowTime < $event[7]) {
                    $eventInfo['now'][] = $event;
                } else {
                    if (empty($eventInfo['prev'])) {
                        $eventInfo['prev'] = $event;
                    } else {
                        if ($event[7] > $eventInfo['prev'][7]) {
                            $eventInfo['prev'] = $event;
                        }
                    }
                }
            } else {
                if ($event[3] - D4Helpers::GetNowTime() > 60 * 60 * 24 * 365) {
                    continue;
                }

                if (empty($eventInfo['next'])) {
                    $eventInfo['next'] = $event;
                } else {
                    if ($event[3] < $eventInfo['next'][3]) {
                        $eventInfo['next'] = $event;
                    }
                }
            }
        }

        $cardLastTime = 0;
        foreach ($cards as $card) {
            $sdata = D4Helpers::GetSerializationData("card_master", $card);
            if ($sdata['startDate'] - D4Helpers::GetNowTime() > 60 * 60 * 24 * 365) {
                continue;
            }

            if ($nowTime < $sdata['startDate']) {
                $memberInfo['coming'][] = $card;
            }
            if ($nowTime >= $sdata['startDate']) {
                if ($sdata['startDate'] > $cardLastTime) {
                    $cardLastTime = $sdata['startDate'];
                    $memberInfo['new'] = [];
                    $memberInfo['new'][] = $card;
                } else if ($sdata['startDate'] == $cardLastTime) {
                    $memberInfo['new'][] = $card;
                }
            }
        }

        $musicLastTime = 0;
        foreach ($musics as $music) {
            $sdata = D4Helpers::GetSerializationData("music_master", $music);
            if ($sdata['startDate'] - D4Helpers::GetNowTime() > 60 * 60 * 24 * 365) {
                continue;
            }

            if ($nowTime < $sdata['startDate']) {
                $musicInfo['coming'][] = $music;
            }
            if ($nowTime >= $sdata['startDate']) {
                if ($sdata['startDate'] > $musicLastTime) {
                    $musicLastTime = $sdata['startDate'];
                    $musicInfo['new'] = [];
                    $musicInfo['new'][] = $music;
                } else if ($sdata['startDate'] == $musicLastTime) {
                    $musicInfo['new'][] = $music;
                }
            }
        }

        $gachaLastTime = 0;
        foreach ($gachas as $gacha) {
            $sdata = D4Helpers::GetSerializationData('gacha_master', $gacha);
            if ($nowTime < $sdata['startDate']) {
                $gachaInfo['coming'][] = $gacha;
            }
            if ($nowTime >= $sdata['startDate']) {
                if ($sdata['startDate'] > $gachaLastTime) {
                    $gachaLastTime = $sdata['startDate'];
                    $gachaInfo['new'] = [];
                    $gachaInfo['new'][] = $gacha;
                } else if ($sdata['startDate'] == $gachaLastTime) {
                    $gachaInfo['new'][] = $gacha;
                }
            }
        }

        foreach ($loginBonus as $bonus) {
            if (in_array($bonus[1], [2, 3, 4, 5, 6])) {
                continue;
            }

            if ($nowTime >= $bonus[5]) {
                if ($nowTime < $bonus[6]) {
                    $loginBonusInfo['now'][] = $bonus[0];
                }
            } else {
                $loginBonusInfo['coming'][] = $bonus[0];
            }
        }
        usort($musicInfo['coming'], function ($a, $b) {
            return $a[13] - $b[13];
        });
        usort($memberInfo['coming'], function ($a, $b) {
            $sdata_a = D4Helpers::GetSerializationData("card_master", $a);
            $sdata_b = D4Helpers::GetSerializationData("card_master", $b);
            return $sdata_a['startDate'] - $sdata_b['startDate'];
        });
        // D4Helpers::AddViewCount(__('d4dj.home_title'));
        return view('d4dj.pages.homeV2')->with([
            'title' => __('d4dj.home_title'),
            'eventInfo' => $eventInfo,
            'memberInfo' => $memberInfo,
            'musicInfo' => $musicInfo,
            'gachaInfo' => $gachaInfo,
            'loginBonusInfo' => $loginBonusInfo,
            'updatedLog' => [
                '2022/05/30' => 'System Initialized & 人物列表 Initialized',
                '2022/06/01' => '卡片列表 Initialized',
                '2022/06/10' => '活動列表 Initialized',
                '2022/06/11' => '活動排名 Initialized & 首頁更新: 添加活動導引',
                '2022/06/12' => '活動排名更新: 添加累計Pt達成報酬',
                '2022/06/15' => '修復時區問題 & 更新活動排名邏輯',
                '2022/06/22' => '因為吃太飽睡不著所以新增了<即將釋出的歌曲> & 新增轉蛋資訊',
                '2022/06/30' => '修正活動排名資訊中, 使用了錯誤的人物立繪',
                '2022/07/06' => '首頁更新: 添加即將開始與正在進行的登入獎勵欄位',
                '2022/07/07' => '活動排名更新: 添加日排名支持',
                '2022/07/08' => '首頁更新: 添加<即將釋出的成員>',
                '2022/07/10' => '玩家查詢系統 Initialized',
                '2022/07/18' => '導入國際服(EN)資料 (beta)',
                '2022/07/19' => '導入日服(JP)資料 (beta)',
                '2022/07/20' => '更新圖片資源 for JP server',
                '2022/08/03' => '成員列表 & 成員詳細 Release',
                '2022/08/11' => '成員故事 (成員詳細Only) & 活動故事 (活動排名Only) Release',
                '2022/08/16' => '新增 模擬轉蛋 (轉蛋詳細Only) & 新增 音樂預覽',
                '2022/08/23' => '新增 音樂詳細',
                '2022/09/01' => '新增 圖譜排行 (音樂詳細Only)',
                '2022/09/25' => 'Added event type: Growth',
                '2022/09/30' => '新增 Raid boss資訊.',
                '2022/10/03' => '新增 Raid boss 傷害貢獻排名(beta).',
                '2022/10/08' => '修正 模擬轉蛋當沒有特定星級而導致的錯誤.',
                '2022/10/20' => '修正 Raid Boss 的誤判導致遊戲進度無法更新的異常.',
                '2022/10/25' => '修正 台服數據無法正常更新的問題.',
                '2022/10/26' => 'Added event type: RAVE. 修正 故事無法顯示的問題 & 添增 Growth 活動的篇章, 已知 Rave 活動的排名無法顯示之問題(未修復).',
                '2022/10/28' => '新增 Rave活動的趨勢預測(TREND).',
                '2022/10/30' => '修正 Card Filter中的名子篩選功能異常的問題 & 已知 Gacha機率異常的問題(未修正) & 暫時性關閉圖譜通關排行.',
                '2022/10/31' => '更新 台服資料同步日服. 新增 NV角色 & Link Up技能. 修復 轉蛋說明文本.',
                '2022/11/05' => '修正 Rave活動資料的邏輯異常.',
                '2022/11/09' => '修正 Growth劇情異常的問題(回朔資料) & 修正 Gacha機率異常的問題.',
                '2022/11/13' => '修正 EventRanking中的活動劇情將可能為空的問題.',
                '2022/12/01' => '修正 卡片星級的icon異常 & 重新上線 圖譜排行.',
                '2022/12/02' => '修正 Gacha機率異常的問題(五等份的理由) & 修正 玩家資訊中的排行始終獲取台服資料的問題 & 更新 玩家資訊中的排行支持Rave活動資料.',
                '2022/12/03' => '新增 卡片的獲取途徑.',
                '2022/12/09' => '新增 譜面AP/AG進度.',
                '2022/12/12' => '新增 譜面AP/AG進度的篩選器.',
                '2022/12/22' => '修正 譜面AP/AG進度不顯示無通關記錄的資料.',
                '2023/01/01' => 'BETA: AP進度頁面.',
                '2023/01/02' => '新增 AP進度頁面.',
                '2023/01/18' => '新增 玩家驗證系統.',
                '2023/03/31' => '修正 部分成員資訊無法瀏覽(獲取途徑的邏輯有異常).',
                '2023/07/01' => '修正 部分譜面難度的無法生成圖片的問題.',
                '2023/10/22' => '更新 成員一覽.',
                '2023/11/03' => '更新 主頁.',
                '2023/12/03' => '修正 活動資訊的人物圖片 & 優化 Raid 活動邏輯.',
                '2024/01/12' => '新增 YouTube Refs.',
                '2024/03/24' => '更新 譜面一覽.',
                '2024/03/29' => '更新 轉蛋一覽: 已結束的卡池已進行分頁處理.',
                '2024/07/18' => 'Fixed player charts error with Music Mst not found. 更新 譜面詳細中的成績將以AP狀態優先排名(仍默認以score排序).',
                '2024/07/27' => 'Added HCA Key on Music Detail.',
                '2024/09/07' => '新增 活動列表 近期活動排名Charts. 修正 歌曲列表 AP數量的異常顯示.',
                '2025/06/18' => '修正 PlayerId無法解析為UserId的問題(此問題連帶影響DC機器人的綁定/查詢功能, 以及本站的玩家查詢功能).',
                '2025/06/23' => '更新 優化<譜面AP排行>的快取機制.',
                '2025/08/13' => '修正 <轉蛋詳情>特定道具導致的錯誤.',
            ],
        ]);
    }
}
