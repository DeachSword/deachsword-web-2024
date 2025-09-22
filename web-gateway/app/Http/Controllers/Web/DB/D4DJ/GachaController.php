<?php

namespace App\Http\Controllers\Web\DB\D4DJ;

use App\Models\D4DJ\D4Helpers;
use App\Models\D4DJ\D4Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class GachaController extends BaseController
{
    public function __construct()
    {
        parent::__construct();
    }

    function list(Request $request, $region) {
        $title = __('d4dj.gacha-list_title');
        [$gacha_master, $gacha_master_table] = D4Model::GetMstV2("gacha_master");
        $now = [];
        $over = [];
        $coming = [];
        $gacha_master->each(function ($item, $key) use (&$now, &$over, &$coming) {
            $sdata = D4Helpers::GetSerializationData('gacha_master', $item);
            if (D4Helpers::GetNowTime() >= $sdata['startDate']) {
                if (D4Helpers::GetNowTime() < $sdata['endDate']) {
                    $now[] = $item;
                } else {
                    $over[] = $sdata;
                }
            } else {
                if ($sdata['startDate'] - D4Helpers::GetNowTime() > 60 * 60 * 24 * 365) {
                    return;
                }

                $coming[] = $item;
            }
        });
        usort($now, function ($a, $b) {
            $sdata_a = D4Helpers::GetSerializationData('gacha_master', $a);
            $sdata_b = D4Helpers::GetSerializationData('gacha_master', $b);
            return $sdata_a['endDate'] - $sdata_b['endDate']; //以結束時間排序
        });
        $optQuerys = [];
        $Category = get_int(request('cat'));
        $over = collect($over);
        if ($Category) {
            $over = $over->where('category', $Category);
            $optQuerys['cat'] = $Category;
        }
        $over = $over->sortByDesc('endDate');
        $PAGE_SIZE = 16;
        $maxPages = ceil($over->count() / $PAGE_SIZE);
        $page = clamp(get_int(request('page')), 1, $maxPages);
        $scores = new LengthAwarePaginator(
            $over->forPage($page, $PAGE_SIZE),
            $maxPages * $PAGE_SIZE,
            $PAGE_SIZE,
            $page,
            [
                'path' => route("db.d4dj.web.gachas.list", [
                    'region' => $region,
                ]),
                'query' => $optQuerys
            ]
        );
        D4Helpers::AddViewCount($title);
        return view('d4dj.pages.gacha.list')->with([
            'title' => $title,
            'now' => $now,
            'over' => $scores,
            'coming' => $coming,
        ]);
    }

    public function detail(Request $request, $region, $gachaId)
    {
        $title = __('d4dj.gacha-detail_title-if-unkowner');
        [$gachas, $gachas_table] = D4Model::GetMstV2("gacha_master");
        $gacha = null;
        foreach ($gachas as $_gacha) {
            if ($_gacha[0] == $gachaId) {
                $gacha = $_gacha;
                $title = $_gacha[1];
            }
        }
        if ($gacha === null) {
            return response()
                ->view('d4dj.pages.gacha.detail', [
                    'title' => $title,
                    'gacha' => $gacha,
                    'subtitle' => __('d4dj.gacha-detail_subTitle'),
                ], 404);
        }
        $sdata = D4Helpers::GetSerializationData('gacha_master', $gacha);
        $jsonData4Js = D4Helpers::GenerateJsonData4Js('gacha-detail', $gacha);
        D4Helpers::AddViewCount($title);
        return view('d4dj.pages.gacha.detail')->with([
            'title' => $title,
            'gacha' => $sdata,
            'subtitle' => __('d4dj.gacha-detail_subTitle'),
            'jsonData4Js' => $jsonData4Js,
        ]);
    }

    public function execGacha(Request $request, $region, $gachaId)
    {
        $EXEC_COUNT = $request->input('count', 0);
        if (is_numeric($EXEC_COUNT)) {
            $EXEC_COUNT = (int) $EXEC_COUNT;
        }

        [$gachas, $gachas_table] = D4Model::GetMstV2("gacha_master");
        $gacha = null;
        foreach ($gachas as $_gacha) {
            if ($_gacha[0] == $gachaId) {
                $gacha = D4Helpers::GetSerializationData('gacha_master', $_gacha);
                break;
            }
        }
        if (isset($gacha)) {
            $GACHA_POOL = [];
            $GACHA_TABLE = [];
            $otherCardDate = isset($gacha['otherCardDate']) ? $gacha['otherCardDate'] : -1;
            $StartDate = $gacha['startDate'];
            $EndDate = $gacha['endDate'];
            $Tables = D4Helpers::GetGachaTables($gacha['tableIds'], $gacha['gachaCardAttribute'], $StartDate, $EndDate, $otherCardDate);
            $Raritys = [];
            $RarityWeights = [];
            $CardWeights = [];
            $DarwCardRatity = [];
            foreach ($Tables as $_Table) {
                if ($_Table[2] == 0) {
                    continue;
                }

                $_CardData = D4Helpers::GetCardDataById($_Table[2]);
                $_CardRarity = D4Helpers::GetSerializationRarityPrimaryKey($_CardData[1]);
                if (!isset($Raritys[$_CardRarity])) {
                    $Raritys[$_CardRarity] = [];
                }
                if (!isset($RarityWeights[$_CardRarity])) {
                    $RarityWeights[$_CardRarity] = 0;
                }
                if (!isset($CardWeights[$_CardRarity])) {
                    $CardWeights[$_CardData[0]] = 0;
                }
                $Raritys[$_CardRarity][] = $_CardData;
                $RarityWeights[$_CardRarity] += $_Table[3];
                $CardWeights[$_CardData[0]] = $_Table[3];
            }
            foreach ($gacha['TableRatesPrimaryKey'] as $TableRatesPrimaryKey) {
                $tableRate = D4Helpers::GetGachaTableRate($TableRatesPrimaryKey);
                $Rates = $tableRate[1];
                $RarityIds = $tableRate[2];
                foreach ($RarityIds as $_index => $_RarityId) {
                    if ($Rates[$_index] === 0) {
                        continue;
                    }
                    // $TotalR = array_sum($Rates);
                    if (!isset($Raritys[$_RarityId])) {
                        continue;
                    }
                    foreach ($Raritys[$_RarityId] as $_CardData) {

                        $CurrR = $Rates[$_index];
                        $CurrR = round(($CurrR / $RarityWeights[$_RarityId]) * $CardWeights[$_CardData[0]], 3) * 1000;
                        $GACHA_TABLE[$_CardData[0]] = $CurrR;

                        for ($_rarityC = 0; $_rarityC < $CurrR; $_rarityC++) {
                            $GACHA_POOL[] = $_CardData;
                            if (!isset($DarwCardRatity['ALL'])) {
                                $DarwCardRatity['ALL'] = 0;
                            }
                            if (!isset($DarwCardRatity[$_CardData[0]])) {
                                $DarwCardRatity[$_CardData[0]] = 0;
                            }
                            $DarwCardRatity['ALL']++;
                            $DarwCardRatity[$_CardData[0]]++;
                        }
                    }
                }
                break; // 只取第一張表的機率
            }

            $exec_res = [];
            $rawDawnRatity = [];
            if(count($GACHA_POOL) == 0){
                return $this->RESP->jsonResponseData(200, 'success', [
                    "e" => [
                        "code" => 20,
                        "message" => "GachaPools is nil. Try to report this website admin.",
                    ],
                ]);
            }
            shuffle($GACHA_POOL);
            $PickUpCardIds = $gacha['PickUpCardsPrimaryKey'];
            for ($i = 0; $i < $EXEC_COUNT; $i++) {
                $rand_keys = array_rand($GACHA_POOL, 1);
                $_cardId = $GACHA_POOL[$rand_keys];
                $exec_res[] = $_cardId;
                $rawDawnRatity[] = round(($DarwCardRatity[$_cardId[0]] / $DarwCardRatity['ALL']) * 100, 3);
            }
            $cards = [];
            $cardHtml = [];
            foreach ($exec_res as $card) {
                $ser = D4Helpers::GetSerializationData("card_master", $card);
                $cards[] = [
                    'id' => $ser['id'],
                    'name' => $ser['name'],
                    'rarity' => $ser['RarityPrimaryKey'],
                    'gacha_message' => $ser['gachaMessage'],
                    'is_pickup' => in_array($ser['id'], $PickUpCardIds),
                ];
                $cardHtml[$ser['id']] = D4Helpers::IssueCardIcon($card);
            }

            return $this->RESP->jsonResponseData(200, 'success', [
                "id" => $gacha['id'],
                "name" => $gacha['name'],
                "result" => [
                    'cards' => $cards,
                    'cardHtml' => $cardHtml,
                    'rawDawnRatity' => $rawDawnRatity,
                ],
            ]);
        }
        return $this->RESP->jsonResponseData(200, 'success', [
            "e" => [
                "code" => 7,
                "message" => "Missing params",
            ],
        ]);
    }
}
