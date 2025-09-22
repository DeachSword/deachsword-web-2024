<?php

namespace App\Http\Controllers\Web\DB\pjsk;

use App\Jobs\PushDC;
use App\Libraries\Sekai\MstStoreV2;
use App\Models\pjsk\Gacha\GachaModel;
use App\Models\pjsk\ProjectSekai;
use App\Models\pjsk\SekaiHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class GachaController extends BaseController
{
    public function __construct()
    {
        parent::__construct();
    }

    function list() {
        $title = "招募列表";
        $now = get_rouned_ms_time();
        $gacha_select_keys = MstStoreV2::TABLE_DATA_SELECT_KEYS['gachas'];
        $gachas = [
            'now' => ProjectSekai::getMasterData('gachas', null, false, [
                ['data->startAt', "<=", $now],
                ['data->endAt', ">", $now],
            ], $gacha_select_keys),
            'coming' => ProjectSekai::getMasterData('gachas', null, false, [
                ['data->startAt', ">", $now],
            ], $gacha_select_keys),
            'over' => ProjectSekai::getMasterData('gachas', null, false, [
                ['data->endAt', "<", $now],
            ], $gacha_select_keys),
        ];
        $gachaOverTable = collect();
        foreach ($gachas['over'] as $item) {
            $start = Carbon::createFromTimestamp($item['startAt'] / 1000, "Asia/Taipei");
            $end = Carbon::createFromTimestamp($item['endAt'] / 1000, "Asia/Taipei");

            $base_ym = "2109";
            while ($start->format('ym') <= $end->format('ym')) {
                if ($start->format('ym') < $base_ym) {
                    $start->startOfMonth()->addMonth();
                    continue;
                }
                $year = $start->format('y');
                $month = $start->format('m');

                if (!isset($gachaOverTable[$year])) {
                    $gachaOverTable[$year] = collect();
                }
                if (!isset($gachaOverTable[$year][$month])) {
                    $gachaOverTable[$year][$month] = collect();
                }

                $gachaOverTable[$year][$month]->push($item);
                $start->startOfMonth()->addMonth();
            }

        }

        $config = [
            "gacha.over.v2" => true,
        ];
        return view('pjsk.pages.gacha.list')->with([
            'title' => $title,
            'gachas' => $gachas,
            'config' => $config,
            'gachaOverTable' => $gachaOverTable,
        ]);
    }

    public function info(Request $request, int $gachaId)
    {
        $title = "未知的招募活動";
        $subTitle = "招募";
        $status = -1;
        $eventsDB = ProjectSekai::getMasterData('gachas', null, false, [
            ["data->id", "=", $gachaId],
        ]);
        $info = null;
        foreach ($eventsDB as $event) {
            if ($event['id'] == $gachaId) {
                $info = $event;
                $title = "{$event['name']}";
                $status = 3;
                if (time() >= $event['startAt'] / 1000) {
                    if (time() < $event['endAt'] / 1000) {
                        $status = 1;
                    } else {
                        $status = 2;
                    }
                }
            }
        }
        if ($status != -1) {
            //$rankings = ProjectSekai::getEventRankings($eventId, $status == 1 ? true : false);
        }
        return view('pjsk.pages.gacha.info')->with([
            'title' => $title,
            'subTitle' => $subTitle,
            'status' => $status,
            'info' => $info,
        ]);
    }

    public function simulation(Request $request, ?string $sessionId = null)
    {
        $title = "模擬招募";
        $subTitle = null;
        $gachasDB = ProjectSekai::getTriagedDatas('gachas', 'startAt', 'endAt');
        $gachas = array_merge($gachasDB['now'], $gachasDB['over']);
        $isViewOnly = false;
        $record = null;
        $recordByExecType = [];
        if (!empty($sessionId)) {
            $isViewOnly = true;
            $db = DB::connection('pjsk');
            $db_session = $db->table('sessions');
            $db_gacha_simulation = $db->table('gacha_simulation');
            if ($db_session->where(['sessionId' => $sessionId])->count() > 0) {
                $db_session->where('sessionId', $sessionId)->update([
                    'lastActivedTime' => \Carbon\Carbon::now(),
                ]);
                $_record = $db_gacha_simulation->where(['sessionId' => $sessionId])->get();
                $_gachas = [];
                $gachaIds = [];
                foreach ($_record as $gsr) {
                    $gachaId = $gsr->gachaId;
                    $gachaExecType = $gsr->gachaExecType;
                    if (!in_array($gachaId, $gachaIds)) {
                        foreach ($gachas as $gacha) {
                            if ($gacha['id'] == $gachaId) {
                                $gachaIds[] = $gachaId;
                                $_gachas[] = $gacha;
                                break;
                            }
                        }
                    }
                    if (!isset($record[$gachaId])) {
                        $record[$gachaId] = [];
                    }

                    if (!isset($recordByExecType[$gachaExecType])) {
                        $recordByExecType[$gachaExecType] = 0;
                    }

                    $recordByExecType[$gachaExecType]++;
                    $record[$gachaId] = array_merge($record[$gachaId], json_decode($gsr->gachaDetails, true));
                }
                $gachas = $_gachas;
            }
        }
        if (auth()->check()) {
            $account = user();
        } else {
            abort(401);
        }
        return view('pjsk.pages.gacha.simulation')->with([
            'title' => $title,
            'subTitle' => $subTitle,
            'gachas' => $gachas,
            'requestToken' => $account->issetToken('execGacha', ['post:create']),
            'isViewOnly' => $isViewOnly,
            'record' => $record,
            'recordByExecType' => $recordByExecType,
            'sesId' => $sessionId,
        ]);
    }

    public function gachaExec(Request $request, int $gachaId, int $gachaExecType = 0, bool $isViewOnly = false)
    {
        $sessionKey = sha1($request->bearerToken());
        $code = 200;
        $message = "success";
        $data = [];
        $gachasDB = ProjectSekai::getMasterData('gachas');

        // $gachaId = 10;
        $execCount = 1;
        $overRarity = [];
        $overWeight = false;
        switch ($gachaExecType) {
            case 0:
                $execCount = 1;
                break;
            case 1:
                $execCount = 1;
                $overRarity = [
                    3 => 1,
                ];
                break;
            case 2:
                $execCount = 1;
                $overRarity = [
                    4 => 1,
                ];
                break;
            case 5:
                $execCount = 10;
                break;
            case 6:
                $execCount = 10;
                $overRarity = [
                    3 => 1,
                ];
                break;
            case 7:
                $execCount = 10;
                $overRarity = [
                    4 => 1,
                ];
                break;
            case 10:
                $execCount = 10;
                $overRarity = [
                    3 => 10,
                ];
                break;
            case 20:
                $execCount = 10;
                $overRarity = [
                    4 => 10,
                ];
                break;
            case 50:
                $execCount = 1;
                $overWeight = true;
                break;
            case 55:
                $execCount = 10;
                $overWeight = true;
                break;
            case 100:
                $execCount = 100;
                $overRarity = [];
                break;
        }

        $gachaType = null;
        $gachaStatus = -1;
        $gachaName = null;
        $gachaDetails = [];
        $gachaDetailsForHtml = '';

        foreach ($gachasDB as $gacha) {
            if ($gacha['id'] == $gachaId) {
                $gachaType = $gacha['gachaType'];
                if (time() >= $gacha['startAt'] / 1000) {
                    $gachaStatus = 1;
                    if (time() > $gacha['endAt'] / 1000) {
                        $gachaStatus = 2;
                    }
                    $gachaPickups = [];
                    foreach ($gacha['gachaPickups'] as $gp) {
                        $gachaPickups[] = $gp['cardId'];
                    }
                    $gachaCardRarityRates = [];
                    foreach ($gacha['gachaCardRarityRates'] as $gp) {
                        switch ($gp['cardRarityType']) {
                            case 'rarity_1':
                                $gachaCardRarityRates[0] = $gp['rate'];
                                break;
                            case 'rarity_2':
                                $gachaCardRarityRates[1] = $gp['rate'];
                                break;
                            case 'rarity_3':
                                $gachaCardRarityRates[2] = $gp['rate'];
                                break;
                            case 'rarity_4':
                                $gachaCardRarityRates[3] = $gp['rate'];
                                break;
                            case 'rarity_birthday':
                                $gachaCardRarityRates[6] = $gp['rate'];
                                break;

                            default:
                                PushDC::dispatch("PJSK gachaExec Faild: got unknower cardRarity: {$gp['cardRarityType']}");
                                break;
                        }
                    }
                    $gachaDetails = GachaModel::tryGacha($gachaCardRarityRates, $gacha['gachaDetails'], $execCount, $overRarity, $overWeight, $gachaPickups);
                    foreach ($gachaDetails as $gd) {
                        $gachaDetailsForHtml .= '<div class="col">' . SekaiHelper::issueCardIconByCardId($gd['cardId']) . '</div>';
                    }
                }
                $gachaName = $gacha['name'];
                break;
            }
        }

        if (count($gachaDetails) > 0) {
            $db = DB::connection('pjsk');
            $db_session = $db->table('sessions');
            $db_gacha_simulation = $db->table('gacha_simulation');
            if ($db_session->where(['sessionId' => $sessionKey])->count() == 0) {
                $db_session->insert([
                    'sessionId' => $sessionKey,
                ]);
            }
            $db_session->where('sessionId', $sessionKey)->update([
                'lastActivedTime' => \Carbon\Carbon::now(),
            ]);
            $db_gacha_simulation->insert([
                'sessionId' => $sessionKey,
                'gachaId' => $gachaId,
                'gachaExecType' => $gachaExecType,
                'gachaDetails' => json_encode($gachaDetails),
            ]);
        }

        $data = [
            'gachaId' => $gachaId,
            'gachaType' => $gachaType,
            'gachaStatus' => $gachaStatus,
            'gachaName' => $gachaName,
            'gachaDetails' => $gachaDetails,
            'gachaDetailsForHtml' => $gachaDetailsForHtml,
            'sesId' => $sessionKey,
            // 'count' => app(\Illuminate\Cache\RateLimiter::class)->attempts('api:'.sha1($request->bearerToken())),
        ];

        return $this->RESP->jsonResponseData($code, $message, $data);
    }
}
