<?php

namespace App\Http\Controllers\Web\DB\pjsk;

use App\Libraries\Sekai\MstStoreV2;
use App\Models\pjsk\ProjectSekai;
use Illuminate\Support\Facades\Storage;

class PjskController extends BaseController
{
    public function __construct(){
        parent::__construct();
    }
    
    public function index()
    {
        $title = "主頁";
        $now = get_rouned_ms_time();
        $musicsDB = ProjectSekai::getMasterData('musics', null, false, [
            ['data->publishedAt', "<=", $now],
        ]);
        $musics = $musicsDB->sortByDesc('publishedAt')->take(4);
        $events = ProjectSekai::getTriagedDatas("events");
        $gachasDB = ProjectSekai::getMasterData('gachas', null, false, [
            ['data->startAt', "<=", $now],
            ['data->endAt', ">", $now],
        ], MstStoreV2::TABLE_DATA_SELECT_KEYS['gachas']);
        $gachas = $gachasDB->sortBy('endAt');

        $noti = [
            '2021/10/14' => 'System Beta',
            '2022/09/23' => '修復 活動稱號 & 成就稱號 圖片加載異常的問題.',
            '2022/09/25' => '修復 玩家資訊頁面中的排名資訊未正確返回資料的問題.',
            '2022/09/30' => '修復 遊戲資料未自動更新的問題 & 時間異常的問題.',
            '2022/10/04' => '修復 模擬招募異常的問題.',
            '2022/10/10' => '更新 添加生日卡片的卡面 & 添加卡片的稀有度星級圖片 & 招募詳細中的生日卡片由"7星"改變至"生日限定" & 模擬招募中生日卡片將判定為4星而不再是7星 & 修復 招募詳細的中獎機率資訊異常的問題.',
            '2022/11/04' => '修復 譜面成績上傳異常的問題(這個異常也包括導致玩家資料/排名紀錄無法正常更新的問題).',
            '2023/03/16' => '添加 PP-Sys.',
            '2023/03/22' => '修復 圖片解碼問題.',
            '2023/06/04' => '修復 音樂 & 成就部分圖片無法加載的問題.',
            '2023/06/10' => '修復 皆傳成就的等級問題 & 活動成就的紀念字樣未正確顯示的問題.',
            '2023/06/18' => '添加 玩家譜面進度 & 譜面AP進度.',
            '2023/06/23' => '添加 段位配對排行.',
            '2023/07/01' => '修復 玩家歷史排名 & 玩家譜面紀錄 & 更新 活動排名 & 優化代碼邏輯.',
            '2023/07/30' => '修復 活動排名未更新玩家稱號的問題(從65th後才會正常更新) & 支援名稱篩選排名.',
            '2023/08/26' => '添加 玩家個人卡片的原生與轉譯資料(預覽圖仍是開發狀態).',
            '2023/09/20' => '修正 v2.6.0更新帶來的錯誤 & 從v2.6.0開始排名資料只能顯示前100名.',
            '2023/11/05' => '更新 譜面AP進度 & 移除 PP-Sys.',
            '2024/03/01' => '更新 版本比較 添加部分內容以表格來顯示.',
            '2024/03/20' => '更新 v2.8.0 部分資料的差異補正.',
            '2024/06/21' => '更新 活動列表 已過時的活動將以當前月份顯示.',
            '2024/06/23' => '更新 活動列表 已過時的活動將可以跨月份顯示.',
            '2024/07/25' => '修正 Mst資料快取問體導致<a href="'.route('db.pjsk..mvc.detail', ['hash' => '47a3edbdd7823571e6b1ab26a30a0be9']).'">2.8.0.22至2.8.0.23</a>的版本比對出現錯誤無法瀏覽.',
            '2024/09/26' => '添加 活動列表 近期活動排名分數的可視化圖表.',
            '2024/09/29' => '修正 v3.4.0更新帶來的錯誤. 添加譜面難度APPEND的支持(用於DC推播 but我沒有圖標orz).',
            '2024/10/02' => '添加 DC Bot玩家查詢對APPEND的支持.',
            '2024/10/06' => '更新 音樂列表.',
            '2024/10/12' => '添加 音樂藝術家創作者頁面(由譜面creator作分類).',
            '2024/11/11' => '新增 Live Master的特殊等級顯示. 修正 段位稱號無法顯示的問題(終於阿老哥). 新增 稱號一覽(debug比較方便啦QQ). 修正 特殊活動稱號的邊框及排名圖片錯位的問題.',
            '2024/11/13' => '新增 World Bloom的個別角色總分(排名暫不顯示).',
            '2024/11/14' => '新增 對角色情誼稱號的支持. 新增 活動排名中的歷屆最高得點. 修正 玩家自訂卡無法瀏覽的問題(原因是字型缺失, 日後不再補檔, 這東西就是個坑orz).',
            '2025/01/20' => '修正 角色情誼稱號的文字大小不一的問題',
            '2025/01/21' => '修正 圖片解碼問題(可能會影響部分資源, 若有發現大小不一的圖片都可寫信/DC回報)',
            '2025/01/23' => '新增 World Bloom的個別角色排名.',
            '2025/02/22' => '新增 活動[精彩時刻]排名.',
            '2025/02/23' => '修正 活動[歷屆最高得點]的顯示條件: 特定團體不為空.',
            '2025/03/08' => '新增 活動>團體精彩時刻(TICKET#34).',
            '2025/03/09' => '修正 World Bloom的個別角色排名異常導致的錯誤.',
            '2025/03/27' => '修正 稱號一覽中名稱過濾的異常.',
            '2025/04/26' => '修正 團體精彩時刻中生日數量重複計算的問題. 新增 團體精彩時刻虛擬歌手的頁面.',
            '2025/05/16' => '修正 圖片因快取機制導致的異常.',
            '2025/05/21' => '修正 遊戲資料(Mst)損毀導致無法瀏覽部分頁面.',
            '2025/05/22' => '更新 遊戲資料快取機能(beta).',
            '2025/05/31' => '更新 譜面AP排行的快取優化.',
            '2025/06/21' => '修正 MstStore(快取機能)缺少版本控制導致無法比對版本差異, 進而影響MVC(MstVersionCompare)機能.',
            '2025/07/03' => '更新 MVC頁面的資料顯示方式.',
            '2025/07/04' => '更新 MstStore.',
            '2025/07/09' => '更新 優化內部代碼.',
            '2025/07/31' => '新增 世界區域.',
            '2025/08/11' => '修正 [世界區域] > [角色對話] 中部分圖片不支援的問題.',
            '2025/08/18' => '修正 [活動排名] 虛擬歌手的名子造成的問題.',
            '2025/08/20' => '修正 [世界區域] > [角色對話] 中已過期的對話導致的錯誤.',
            '2025/09/17' => '修正 v5.2.0 帶來的數據變化.',
        ];

        return view('pjsk.pages.index')->with([
            'title' => $title,
            'musics' => $musics,
            'events' => $events,
            'gachas' => $gachas,
            'noti' => $noti,
        ]);
    }

    public function about()
    {
        $title = "關於此資料庫";
        return view('pjsk.pages.about')->with('title', $title);
    }

    public function levelup()
    {
        $title = "升級經驗";
        $userLevelUp = [];
        $levelsDB = ProjectSekai::getMasterData('levels');
        foreach ($levelsDB as $lv) {
            switch ($lv['levelType']) {
                case 'user':
                    array_push($userLevelUp, $lv);
                    break;
            }
        }
        return view('pjsk.pages.levelup')->with([
            'title' => $title,
            'userLevelUp' => $userLevelUp,
        ]);
    }

    public function getInformations()
    {
        $events = [];
        $musics = [];
        if (Storage::exists('informations.json')) {
            $informationsData = json_decode(Storage::get('informations.json'), true)['informations'];
            $newInformations = ProjectSekai::checkGetApi("information", 600);
            if ($newInformations != false) {
                try {
                    $newInformations = json_decode($newInformations, true);
                    if (isset($newInformations['informations']) && $newInformations != $informationsData) {
                        Storage::put('informations.json', json_encode($newInformations));
                    }
                } catch (\Throwable $th) {
                    //throw $th;
                }
            }
            foreach ($informationsData as $informations) {
                switch ($informations['informationType']) {
                    case 'normal':
                        switch ($informations['informationTag']) {
                            case 'event':
                                $startTime = new \DateTime(date('Y-m-d', $informations['startAt'] / 1000));
                                $nowTime = new \DateTime(date('Y-m-d'));
                                $intvl = $startTime->diff($nowTime);
                                if ($intvl->days <= 10) {
                                    array_push($events, $informations);
                                }
                                break;
                            case 'music':
                                $startTime = new \DateTime(date('Y-m-d', $informations['startAt'] / 1000));
                                $nowTime = new \DateTime(date('Y-m-d'));
                                $intvl = $startTime->diff($nowTime);
                                if ($intvl->days <= 7) {
                                    array_push($musics, $informations);
                                }
                                break;
                            default:
                                # code...
                                break;
                        }
                        break;

                    default:
                        # code...
                        break;
                }
            }
        }
        $musicsDB = ProjectSekai::getMasterData('musics');
        $musics_unreleased = collect();
        if($musicsDB){
            foreach ($musicsDB as $music) {
                $musicId = $music['id'];
                $music_name = $music['title'];
                if ($music['publishedAt'] / 1000 < time()) {
                    // array_push($musics_released, $music);
                } else {
                    $musics_unreleased->push($music);
                }
            }
            $musics_unreleased = $musics_unreleased->sortBy('publishedAt');
        }
        return [
            'musics' => $musics_unreleased,
            'events' => $events,
        ];
    }
}
