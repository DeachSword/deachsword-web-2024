<?php

namespace App\Http\Controllers\Web\DB\SOA;

use App\Http\Controllers\Controller;
use App\Models\DearSakura\Post;
use App\Models\SINoALICE\AliceHelper;
use App\Models\SINoALICE\GvgRanking;
use App\Models\SINoALICE\GvgUltimateBattle;
use Illuminate\Http\Request;

class ApiController extends Controller
{
    public function __construct()
    {
        parent::__construct();
    }

    public function GetGvgRankingsByEventId(Request $request, $region, $eventId)
    {
        if (!in_array($region, ['en', 'jp'])) {
            return $this->RESP->jsonResponseData(404, "Region not found: {$region}", null);
        }
        $req_data = request()->attributes->get("DS_REQ_DATA", []);
        $leagueId = isset($req_data['leagueId']) ? $req_data['leagueId'] : -1;
        $idx = isset($req_data['idx']) ? $req_data['idx'] : 0;
        if ($idx > 0 && !$this->CheckDearSakura()) {
            if (!auth()->check()) {
                $data = [
                    'e' => [
                        'code' => 5,
                        'message' => 'NOT_AUTHENTICATED',
                    ],
                ];
                return $this->RESP->LegyV2Response(200, "Not logged in..", $data);
            }
            $data = [
                'e' => [
                    'code' => 20,
                    'message' => 'NO_SUCH_MESSAGE_BOX',
                ],
            ];
            return $this->RESP->LegyV2Response(200, "success", $data);
        }
        $db = new GvgRanking;
        $db2 = new GvgUltimateBattle;
        $query = [
            'gvgEventId' => $eventId,
            'server' => AliceHelper::GetServerType($region),
        ];

        $select = [
            'id', 'gvgEventRankingDataId', 'guildDataId', 'gvgEventId', 'guildName', 'guildLevel', 'memberNum', 'guildMasterUserId', 'guildMasterName', 'guildMasterGvgCharacterMstId', 'guildCountryCode', 'point', 'winPoint', 'sourceCount', 'achievementCount', 'ranking', 'rankingInBattleTerm', 'isEntryUltimateBattle', 'rank', 'gvgTimeType', 'leagueId', 'region',
        ];
        $all_rankings = [];
        $all_mainBattleTeams = [];
        $offset = $idx * 50;
        $cacheKey = "soa-api:gvg-rankings-v2:{$region}:{$eventId}:{$leagueId}:{$idx}";
        [$all_rankings, $all_mainBattleTeams] = cache_remember_mutexed($cacheKey, 60 * 30, [$all_rankings, $all_mainBattleTeams], function () use (&$all_rankings, $db, $db2, $select, &$query, $offset, $leagueId, &$all_mainBattleTeams) {

            $leagueIds = $db::where($query)->distinct('leagueId')->pluck('leagueId');

            if ($leagueId != -1) {
                $query['leagueId'] = $leagueId;
            }
            if ((count($leagueIds) === 1 || $leagueId != -1) && $offset === 0) {
                $all_mainBattleTeams = $db2->where($query)->get()->toArray();
            }
            $rankings = $db->select($select)->where($query)->orderBy('point', 'desc')->offset($offset)->limit(50)->get();

            foreach ($rankings as $rank) {
                $all_rankings[] = [
                    'id' => $rank->id,
                    'gid' => $rank->guildDataId,
                    'name' => $rank->guildName,
                    'ranking' => $rank->ranking,
                    'ranking4Term' => $rank->rankingInBattleTerm,
                    'point' => $rank->point,
                    'wins' => $rank->winPoint,
                    'timeTeam' => AliceHelper::GetGvgTime($rank->gvgTimeType),
                    'leagueId' => $rank->leagueId,
                ];
            }
            return [$all_rankings, $all_mainBattleTeams];
        });

        $data = [
            'mainBattleTeams' => $all_mainBattleTeams,
            'rankings' => $all_rankings,
            'ext' => [
                'region' => $region,
                'eventId' => $eventId,
                'sesId' => null,
            ],
        ];
        return $this->RESP->LegyV2Response(200, "success", $data);
    }

    public function GetGvgRankingsByGuildId(Request $request, $region, $guildId)
    {
        if (!in_array($region, ['en', 'jp'])) {
            return $this->RESP->jsonResponseData(404, "Region not found: {$region}", null);
        }
        if (!auth()->check()) {
            return $this->RESP->LegyV2Response(401, "Not logged in..", null);
        }
        if (!$this->CheckDearSakura()) {

            $data = [
                'e' => [
                    'code' => 20,
                    'message' => 'NO_SUCH_MESSAGE_BOX',
                ],
            ];
            return $this->RESP->LegyV2Response(200, "success", $data);
        }
        $db = new GvgRanking;
        $query = [
            'guildDataId' => $guildId,
            'server' => AliceHelper::GetServerType($region),
        ];
        $select = [
            'id', 'gvgEventRankingDataId', 'guildDataId', 'gvgEventId', 'guildName', 'guildLevel', 'memberNum', 'guildMasterUserId', 'guildMasterName', 'guildMasterGvgCharacterMstId', 'guildCountryCode', 'point', 'winPoint', 'sourceCount', 'achievementCount', 'ranking', 'rankingInBattleTerm', 'isEntryUltimateBattle', 'rank', 'gvgTimeType', 'leagueId', 'region',
        ];
        $all_rankings = [];
        $req_data = request()->attributes->get("DS_REQ_DATA", []);
        $idx = isset($req_data['idx']) ? $req_data['idx'] : 0;
        $offset = $idx * 10;
        $rankings_sel = $db->where($query);

        $cacheKey = "soa-api:gvg-guild-rankings-v2:{$region}:{$guildId}:{$idx}";
        $all_count = 0;
        [$all_rankings, $all_count] = cache_remember_mutexed($cacheKey, 60 * 60 * 8, [$all_rankings, $all_count], function () use ($rankings_sel, $offset, &$all_rankings, &$all_count) {

            $all_count = $rankings_sel->count();
            $rankings = $rankings_sel->orderBy('gvgEventId')->offset($offset)->limit(10)->get();

            foreach ($rankings as $rank) {
                $all_rankings[$rank->gvgEventId] = [
                    'id' => $rank->id,
                    'gid' => $rank->guildDataId,
                    'name' => $rank->guildName,
                    'ranking' => $rank->ranking,
                    'ranking4Term' => $rank->rankingInBattleTerm,
                    'point' => $rank->point,
                    'wins' => $rank->winPoint,
                    'mainBattleLog' => $rank->mainBattleLog(),
                    'timeTeam' => AliceHelper::GetGvgTime($rank->gvgTimeType),
                    'leagueId' => $rank->leagueId,
                ];
            }
            return [$all_rankings, $all_count];
        });
        $hasNext = $offset + 10 < $all_count;

        $data = [
            'rankings' => $all_rankings,
            'ext' => [
                'hasNext' => $hasNext,
                'all' => $all_count,
            ],
        ];
        return $this->RESP->LegyV2Response(200, "success", $data);
    }

    public function CheckDearSakura()
    {
        if (auth()->check()) {
            $user = auth()->user();
            $hasFavorite = Post::where([
                'accountId' => $user->accountId,
            ])
                ->whereNull('deletedTime')
                ->whereRaw("tags REGEXP CONCAT('(^| )', 'sinoalice' ,'( |$)')")
                ->exists();
            return $hasFavorite;
        }
        return false;
    }
}
