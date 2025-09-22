@extends('d4dj.app')

@section('title', $title ?? '成員列表')
@section('subTitle', $subtitle ?? '活動排名')

@if (isset($APP_NAME))
    @section('D4APP', $APP_NAME)
@endif

@section('javascript_headers')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/clusterize.js/0.18.0/clusterize.css"
        integrity="sha512-EhS3ScT4pPbaBKduk1uogfaKwFP9LzodMlLzRMapRqJrhoOV6K/s6FMb00JlinE0xVUMVDS6BazFaUnlbIKXEw=="
        crossorigin="anonymous"
        referrerpolicy="no-referrer" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/clusterize.js/0.18.0/clusterize.min.js"
        integrity="sha512-J9kWigtolF+Ur3ozrZwj18sLPTeAFNiwLxFHaXtmjKao7MZ1g3UWnTn8y1ChS48V2JM7ErQV2r1uMeMaplN+EA=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="/web/js/jquery.subscribe.js"></script>
@endsection


@section('content')
    <div class="text-center">
        <h1>{{ $title }}</h1>
    </div>
    @if ($eventStatus == -1)
        {{ __('d4dj.event_not_found') }}
        @php
            http_response_code(404);
        @endphp
    @else
        @inject('D4Helpers', 'App\Models\D4DJ\D4Helpers')
        <section>
            {!! $D4Helpers::GenerateEventBannerDiv($eventData, true) !!}
        </section>

        @if (isset($NowShiftMaster['id']))
            <section class="my-4">
                <h3>RAVE NOW TREND</h3>
                <div class="ms-4">
                    <h4>CLUB {{ $D4Helpers::GetRaveClubNameById($NowShiftMaster['clubId']) }}</h4>
                    <p>
                        <i class="fa-regular fa-clock"></i> {{ date('Y/m/d H:i:s', $NowShiftMaster['startDate']) }} ~
                        {{ date('Y/m/d H:i:s', $NowShiftMaster['endDate']) }}
                    </p>
                    @if (isset($EventRaveShiftData))
                        @if (isset($EventRaveShiftData['CurrentMemberTrendIds']))
                            <div class="my-3 row g-1 row-cols-auto justify-content-end">
                                @foreach ($EventRaveShiftData['CurrentMemberTrendIds'] as $CurrentMemberTrendId)
                                    <div class="col">
                                        {!! $D4Helpers::GenerateMemberTrendDivById($CurrentMemberTrendId) !!}
                                    </div>
                                @endforeach
                            </div>
                        @else
                            資訊未同步
                        @endif
                        @if (isset($EventRaveShiftData['CurrentMusicIds']))
                            <div class="my-3 row g-1 row-cols-2 row-cols-lg-3">
                                @foreach ($EventRaveShiftData['CurrentMusicIds'] as $CurrentMusicIds)
                                    @foreach ($CurrentMusicIds as $CurrentMusicId)
                                        <div class="col">
                                            {!! $D4Helpers::GenerateMusicDivById($CurrentMusicId, true) !!}
                                        </div>
                                    @endforeach
                                @endforeach
                            </div>
                        @else
                            資訊未同步
                        @endif
                    @endif
                </div>
            </section>
        @endif

        @if (isset($NextShiftMaster['id']))
            <section class="my-4">
                <h3>RAVE NEXT TREND</h3>
                <div class="ms-4">
                    <h4>CLUB {{ $D4Helpers::GetRaveClubNameById($NextShiftMaster['clubId']) }}</h4>
                    <p>
                        <i class="fa-regular fa-clock"></i> {{ date('Y/m/d H:i:s', $NextShiftMaster['startDate']) }} ~
                        {{ date('Y/m/d H:i:s', $NextShiftMaster['endDate']) }}
                    </p>
                    @if ($EventRaveShiftData)
                        <div class="my-3 row g-1 row-cols-auto justify-content-end">
                            @foreach ($EventRaveShiftData['NextMemberTrendIds'] as $CurrentMemberTrendId)
                                <div class="col">
                                    {!! $D4Helpers::GenerateMemberTrendDivById($CurrentMemberTrendId) !!}
                                </div>
                            @endforeach
                        </div>
                        @if (isset($EventRaveShiftData['NextMusicIds']))
                            <div class="my-3 row g-1 row-cols-2 row-cols-lg-3">
                                @foreach ($EventRaveShiftData['NextMusicIds'] as $CurrentMusicIds)
                                    @foreach ($CurrentMusicIds as $CurrentMusicId)
                                        <div class="col">
                                            {!! $D4Helpers::GenerateMusicDivById($CurrentMusicId, true) !!}
                                        </div>
                                    @endforeach
                                @endforeach
                            </div>
                        @else
                            資訊未同步
                        @endif
                    @endif
                </div>
            </section>
        @endif

        @if (isset($NextEventRaveShiftData['NextMusicIds']))
            <section>
                <h3>RAVE NEXT after TREND</h3>
                <div class="ms-4">
                    <h4>CLUB ???</h4>
                    <p>
                        <i class="fa-regular fa-clock"></i> ??? ~ ???
                    </p>
                    <div class="my-3 row g-1 row-cols-auto justify-content-end">
                        @foreach ($NextEventRaveShiftData['NextMemberTrendIds'] as $CurrentMemberTrendId)
                            <div class="col">
                                {!! $D4Helpers::GenerateMemberTrendDivById($CurrentMemberTrendId) !!}
                            </div>
                        @endforeach
                    </div>
                    @if (isset($NextEventRaveShiftData['NextMusicIds']))
                        <div class="my-3 row g-1 row-cols-2 row-cols-lg-3">
                            @foreach ($NextEventRaveShiftData['NextMusicIds'] as $CurrentMusicIds)
                                @foreach ($CurrentMusicIds as $CurrentMusicId)
                                    <div class="col">
                                        {!! $D4Helpers::GenerateMusicDivById($CurrentMusicId, true) !!}
                                    </div>
                                @endforeach
                            @endforeach
                        </div>
                    @else
                        沒有任何資料どこ━━━━(゜∀゜三゜∀゜)━━━━!!??
                    @endif
                </div>
            </section>
        @endif

        @if (isset($RaidBossMaster) && $RaidBossMaster)
            <section class="my-4">
                <h3>此次共有 {{ count($RaidBossMaster) }} 名討伐對象</h3>
                <div class="ms-4 mb-3 row row-cols-3 row-cols-lg-6 g-0">
                    @foreach ($RaidBossMaster as $RaidBoss)
                        {!! $D4Helpers::GenerateRaidBossDiv($RaidBoss) !!}
                    @endforeach
                </div>
                @if (isset($curr_raid_bosses))
                    <h3>當前討伐進度</h3>
                    <div class="ms-4 mb-3">
                        @if ($curr_raid_bosses !== null)
                            已抵擋波次: {{ $curr_raid_bosses['TotalDefeatCount'] }}
                            <div class="d-flex">
                                @foreach ($curr_raid_bosses['Bosses'] as $RaidBoss)
                                    {!! $D4Helpers::GenerateRaidBossBigDivById($RaidBoss['BossId']) !!}
                                @endforeach
                            </div>
                        @else
                            資訊未同步
                        @endif
                    </div>
                @endif
                @if (isset($RaidBossTotalDamage))
                    <h3>傷害貢獻值</h3>
                    <div class="ms-4 mb-3">
                        @if ($RaidBossTotalDamage['users'] !== null)
                            <table class="table table-dark table-striped table-hover">
                                <caption>總傷害: {{ array_sum($RaidBossTotalDamage['users']) }}</caption>
                                <thead>
                                    <tr>
                                        <th scope="col">#</th>
                                        <th scope="col">玩家</th>
                                        <th scope="col">傷害</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($RaidBossTotalDamage['users'] as $userId => $damage)
                                        @break($loop->index >= 100)
                                        <tr>
                                            <th scope="row">
                                                {{ $loop->index + 1 }}
                                            </th>
                                            <td>
                                                <a href="{!! route('db.d4dj.web.player.detail', ['region' => request()->region, 'userId' => $userId]) !!}">
                                                    @if (isset($RaidBossTotalDamage['userName'][$userId]))
                                                        {{ $RaidBossTotalDamage['userName'][$userId] }}
                                                    @endif
                                                </a>
                                            </td>
                                            <td>{{ $damage }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @else
                            資訊未同步
                        @endif
                    </div>
                @endif
            </section>
        @endif
        <section role="article">
            <h3>{{ __('d4dj.event_ranking') }}</h3>
            <section class="">
                <div class="my-2">
                    @if (isset($rankings))
                        @if (isset($rankings['type']))
                            @if (isset($rankings['data']))
                            @else
                                資料有誤, 請聯繫管理員!!
                            @endif
                        @else
                            @php
                                $needRankingTitle = false;
                                if (count($rankings) > 2) {
                                    $needRankingTitle = true;
                                }
                                $AccordionData = [];
                            @endphp
                            @foreach ($rankings as $_EventAggregationBaseKeyId => $_EventRankingData)
                                @continue ($_EventAggregationBaseKeyId == "_keys")
                                @php
                                    $FixedEventAggregationBaseKeyId = $_EventAggregationBaseKeyId;
                                    $FixedEventAggregationBaseKeyVal = 0;
                                    if (strstr($FixedEventAggregationBaseKeyId, '_')) {
                                        $event_split = explode('_', $FixedEventAggregationBaseKeyId);
                                        $FixedEventAggregationBaseKeyId = $event_split[0];
                                        $FixedEventAggregationBaseKeyVal = $event_split[1];
                                    }
                                    $needAccordion = $FixedEventAggregationBaseKeyVal !== 0;
                                    $HashKeyGroup = "RK_{$FixedEventAggregationBaseKeyId}";
                                    $HashKeyId = "RK_{$FixedEventAggregationBaseKeyId}_{$FixedEventAggregationBaseKeyVal}";
                                    $HashValId2 = "RK_{$FixedEventAggregationBaseKeyId}_{$FixedEventAggregationBaseKeyVal}_body";
                                    if ($needAccordion) {
                                        $AccordionData[$_EventAggregationBaseKeyId] = $_EventRankingData;
                                    }
                                @endphp
                                @continue($needAccordion)
                                <section class="mb-5">
                                    @if (isset($EventMedleySetlist[$FixedEventAggregationBaseKeyId]))
                                        <h4>{{ $EventMedleySetlist[$FixedEventAggregationBaseKeyId][1] }}</h4>
                                    @elseif ($needRankingTitle)
                                        @foreach ($aggregations as $aggregation)
                                            @php
                                                $AggregationPrimaryKey = $aggregation[0];
                                                $PointTypeName = $aggregation[3];
                                                $FixedName = '';
                                                if ($FixedEventAggregationBaseKeyVal > 0) {
                                                    $FixedName = '(第' . $FixedEventAggregationBaseKeyVal . '天)';
                                                }
                                                //$RK_TITLE = $PointTypeName . '排名' . $FixedName;
                                                $RK_TITLE = __('d4dj.event_ranking_title', [
                                                    'name' => $PointTypeName,
                                                    'sub_name' => $FixedName,
                                                ]);
                                            @endphp
                                            @continue($AggregationPrimaryKey != $FixedEventAggregationBaseKeyId)
                                            <h4>{{ $RK_TITLE }}</h4>
                                        @endforeach
                                    @endif
                                    <div class="my-3 row g-0 row-cols-1 row-cols-xl-2" role="row"
                                        style="max-height: 85dvh;overflow-y: auto;">
                                        @foreach ($_EventRankingData[1] as $EventRank)
                                            <div class="col" role="cell">
                                                <div
                                                    class="container bg-dark{{ !$loop->last ? ' border-bottom border-secondary h-100' : '' }}">
                                                    <div class="row g-0 h-100 row-cols-1" role="rowgroup">
                                                        <div class="col my-auto" role="row">
                                                            {!! $D4Helpers::GenerateUserProfileBar($EventRank[2]) !!}
                                                        </div>
                                                        <div class="col mb-3 mx-auto" role="row">
                                                            <div class="text-center" role="cell">
                                                                第 {{ $EventRank[1] }} 名 <br />
                                                                {{ $EventRank[0] }} 得點
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                        @if (isset($_EventRankingData[2]))
                                            @foreach ($_EventRankingData[2] as $EventRank)
                                                <div class="col" role="cell">
                                                    <div class="container bg-dark border-top border-secondary h-100">
                                                        <div class="row g-0 h-100 row-cols-1" role="rowgroup">
                                                            <div class="col my-auto" role="row">
                                                                {!! $D4Helpers::GenerateUserProfileBar($EventRank[2]) !!}
                                                            </div>
                                                            <div class="col mb-3 mx-auto" role="row">
                                                                <div class="text-center" role="cell">
                                                                    第 {{ $EventRank[1] }} 名 <br />
                                                                    {{ $EventRank[0] }} 得點
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        @endif
                                    </div>
                                </section>
                            @endforeach
                            @if ($AccordionData)
                                <div class="accordion row g-2" id="accordion_erl">
                                    @foreach ($AccordionData as $_EventAggregationBaseKeyId => $_EventRankingData)
                                        @php
                                            $FixedEventAggregationBaseKeyId = $_EventAggregationBaseKeyId;
                                            $FixedEventAggregationBaseKeyVal = 0;
                                            if (strstr($FixedEventAggregationBaseKeyId, '_')) {
                                                $event_split = explode('_', $FixedEventAggregationBaseKeyId);
                                                $FixedEventAggregationBaseKeyId = $event_split[0];
                                                $FixedEventAggregationBaseKeyVal = $event_split[1];
                                            }
                                            $HashKeyGroup = 'accordion_erl';
                                            $HashKeyId = "RK_{$FixedEventAggregationBaseKeyId}_{$FixedEventAggregationBaseKeyVal}";
                                            $HashValId2 = "RK_{$FixedEventAggregationBaseKeyId}_{$FixedEventAggregationBaseKeyVal}_body";
                                        @endphp
                                        <div class="card bg-dark">
                                            <div class="card-header">
                                                <h3 class="mb-0" id="{{ $HashKeyId }}">
                                                    <button class="btn btn-link w-100 text-start" type="button"
                                                        data-bs-toggle="collapse" data-bs-target="#{{ $HashValId2 }}">
                                                        @foreach ($aggregations as $aggregation)
                                                            @php
                                                                $AggregationPrimaryKey = $aggregation[0];
                                                                $PointTypeName = $aggregation[3];
                                                                $FixedName = '';
                                                                if ($FixedEventAggregationBaseKeyVal > 0) {
                                                                    $FixedName = '(第' . $FixedEventAggregationBaseKeyVal . '天)';
                                                                }
                                                                $RK_TITLE = $PointTypeName . '排名' . $FixedName;
                                                            @endphp
                                                            @continue($AggregationPrimaryKey != $FixedEventAggregationBaseKeyId)
                                                            {{ $RK_TITLE }}
                                                        @endforeach
                                                    </button>
                                                </h3>
                                            </div>
                                            <div id="{{ $HashValId2 }}" class="accordion-collapse collapse"
                                                data-bs-parent="#{{ $HashKeyGroup }}">
                                                <div class="accordion-body">
                                                    <section class="mb-5">
                                                        <div class="my-3 row g-0 row-cols-1 row-cols-xl-2" role="row"
                                                            style="max-height: 85dvh;overflow-y: auto;">
                                                            @foreach ($_EventRankingData[1] as $EventRank)
                                                                <div class="col" role="cell">
                                                                    <div
                                                                        class="container bg-dark{{ !$loop->last ? ' border-bottom border-secondary h-100' : '' }}">
                                                                        <div class="row g-0 h-100 row-cols-1"
                                                                            role="rowgroup">
                                                                            <div class="col my-auto" role="row">
                                                                                {!! $D4Helpers::GenerateUserProfileBar($EventRank[2]) !!}
                                                                            </div>
                                                                            <div class="col mb-3 mx-auto" role="row">
                                                                                <div class="text-center" role="cell">
                                                                                    第 {{ $EventRank[1] }} 名 <br />
                                                                                    {{ $EventRank[0] }} 得點
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @endforeach
                                                            @if (isset($_EventRankingData[2]))
                                                                @foreach ($_EventRankingData[2] as $EventRank)
                                                                    <div class="col" role="cell">
                                                                        <div
                                                                            class="container bg-dark border-top border-secondary h-100">
                                                                            <div class="row g-0 h-100 row-cols-1"
                                                                                role="rowgroup">
                                                                                <div class="col my-auto" role="row">
                                                                                    {!! $D4Helpers::GenerateUserProfileBar($EventRank[2]) !!}
                                                                                </div>
                                                                                <div class="col mb-3 mx-auto"
                                                                                    role="row">
                                                                                    <div class="text-center"
                                                                                        role="cell">
                                                                                        第 {{ $EventRank[1] }} 名 <br />
                                                                                        {{ $EventRank[0] }} 得點
                                                                                    </div>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                @endforeach
                                                            @endif
                                                        </div>
                                                    </section>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        @endif
                    @else
                        沒有任何排名資料どこ━━━━(゜∀゜三゜∀゜)━━━━!!??
                    @endif
                </div>
            </section>
        </section>
        <section>
            <h3>報酬</h3>
            <div class="rows g-2">
                @if (isset($aggregations) && count($aggregations) > 0)
                    <div class="accordion row g-2">
                        @foreach ($aggregations as $aggregation)
                            @php
                                $AggregationPrimaryKey = $aggregation[0];
                                $PointTypeName = $aggregation[3];
                                if (isset($EventMedleySetlist[$AggregationPrimaryKey])) {
                                    $PointTypeName = $EventMedleySetlist[$AggregationPrimaryKey][1];
                                }
                                if (isset($RaidBossMaster) && $RaidBossMaster) {
                                    foreach ($RaidBossMaster as $_RaidBoss) {
                                        if ($_RaidBoss['AggregationPrimaryKey'] == $AggregationPrimaryKey) {
                                            $PointTypeName = $_RaidBoss['name'];
                                        }
                                    }
                                }
                                $ep_rewards = $D4Helpers::GetEventPointReward($AggregationPrimaryKey);
                                $er_rewards = $D4Helpers::GetEventRankingReward($AggregationPrimaryKey);
                            @endphp
                            @if ($ep_rewards)
                                @php
                                    $HashKeyId = md5("AggregationPrimaryKey_{$AggregationPrimaryKey}_ep");
                                    $HashValId = md5("AggregationPrimaryVal_{$AggregationPrimaryKey}_ep");
                                    $HashKeyId2 = "APK_{$AggregationPrimaryKey}_ep";
                                    $HashValId2 = "APV_{$AggregationPrimaryKey}_ep";
                                @endphp
                                <div class="card bg-dark">
                                    <div class="card-header">
                                        <h3 class="mb-0" id="{{ $HashKeyId }}">
                                            <button class="btn btn-link w-100 text-start" type="button"
                                                data-bs-toggle="collapse" data-bs-target="#{{ $HashValId2 }}">
                                                {{ $PointTypeName }}達成報酬
                                            </button>
                                        </h3>
                                    </div>
                                    <div id="{{ $HashValId2 }}" class="accordion-collapse collapse">
                                        <div class="accordion-body">
                                            <div class="ms-4">
                                                <div
                                                    class="row g-0 row-cols-4 row-cols-sm-5 row-cols-md-6 row-cols-lg-7 row-cols-xl-8">
                                                    @foreach ($ep_rewards as $reward)
                                                        @php
                                                            $RequiredPoint = $reward[2];
                                                            $Category = $reward[3];
                                                            $RewardId = $reward[4];
                                                            $Amount = $reward[5];
                                                        @endphp
                                                        <div class="col">
                                                            <div class="bg-dark">
                                                                <div class="row g-0">
                                                                    <div class="col-auto my-auto mx-auto">
                                                                        {!! $D4Helpers::GenerateRewardIconDiv($Category, $RewardId, $Amount) !!}
                                                                    </div>
                                                                    <div class="col-auto my-auto mx-auto">
                                                                        <div class="text-center">
                                                                            累計活動Pt: <b>{{ $RequiredPoint }}Pt</b>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif
                            @if (count($er_rewards) > 0)
                                @php
                                    $HashKeyId = md5("AggregationPrimaryKey_{$AggregationPrimaryKey}_er");
                                    $HashValId = md5("AggregationPrimaryVal_{$AggregationPrimaryKey}_er");
                                    $HashKeyId2 = "APK_{$AggregationPrimaryKey}_er";
                                    $HashValId2 = "APV_{$AggregationPrimaryKey}_er";
                                @endphp
                                <div class="card bg-dark">
                                    <div class="card-header">
                                        <h3 class="mb-0" id="{{ $HashKeyId }}">
                                            <button class="btn btn-link w-100 text-start" type="button"
                                                data-bs-toggle="collapse" data-bs-target="#{{ $HashValId2 }}">
                                                {{ $PointTypeName }}排名報酬
                                            </button>
                                        </h3>
                                    </div>
                                    <div id="{{ $HashValId2 }}" class="accordion-collapse collapse">
                                        <div class="accordion-body">
                                            <div class="ms-4">
                                                <div class="my-3 row g-0 row-cols-1">
                                                    @php
                                                        $RankingSet = [];
                                                        foreach ($er_rewards as $reward) {
                                                            $LowestRanking = $reward[2];
                                                            $HighestRanking = $reward[3];
                                                            $RankingSetUnit = "{$LowestRanking}~{$HighestRanking}";
                                                            if ($LowestRanking == $HighestRanking) {
                                                                $RankingSetUnit = "第 {$LowestRanking} 名";
                                                            }
                                                            if (!isset($RankingSet[$RankingSetUnit])) {
                                                                $RankingSet[$RankingSetUnit] = [];
                                                            }
                                                            $RankingSet[$RankingSetUnit][] = $reward;
                                                        }
                                                    @endphp
                                                    @foreach ($RankingSet as $ranking_unit => $ranking_reward)
                                                        <div class="col">
                                                            <div class="container bg-dark">
                                                                <div class="row g-0 border border-info">
                                                                    <div class="col-3 my-auto mx-auto">
                                                                        <div class="text-center">
                                                                            {{ $ranking_unit }}
                                                                        </div>
                                                                    </div>
                                                                    <div class="col-6 my-auto mx-auto">
                                                                        <div class="my-3 row g-0 row-cols-3 row-cols-lg-5">
                                                                            @foreach ($ranking_reward as $reward)
                                                                                @php
                                                                                    $Category = $reward[4];
                                                                                    $RewardId = $reward[5];
                                                                                    $Amount = $reward[6];
                                                                                    $fix_col = '';
                                                                                    if (in_array($Category, [6])) {
                                                                                        $fix_col = ' w-100';
                                                                                    }
                                                                                @endphp
                                                                                <div class="col{{ $fix_col }}">
                                                                                    {!! $D4Helpers::GenerateRewardIconDiv($Category, $RewardId, $Amount) !!}
                                                                                </div>
                                                                            @endforeach
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @else
                    沒有任何資料どこ━━━━(゜∀゜三゜∀゜)━━━━!!??
                @endif
            </div>
        </section>
        @if ($eventStatus === 1)
            <section>
                <h3>資訊</h3>
                <div class="mb-3">
                    <div class="mb-3">
                        {!! $D4Helpers::IssueEventBigBanner($eventData[0]) !!}
                    </div>
                    @if (isset($EventMedleySetlist) && count($EventMedleySetlist) > 0)
                        <h2>指定組曲</h5>
                            <div class="ms-4 mb-3">
                                @foreach ($aggregations as $aggregation)
                                    @php
                                        $AggregationPrimaryKey = $aggregation[0];
                                    @endphp
                                    @if (isset($EventMedleySetlist[$AggregationPrimaryKey]))
                                        @php
                                            $EventMedleySetName = $EventMedleySetlist[$AggregationPrimaryKey][1];
                                            $EventMedleySetMusicIds = $EventMedleySetlist[$AggregationPrimaryKey][2];
                                        @endphp
                                        <h4>{{ $EventMedleySetName }}</h4>
                                        <div class="my-3 row g-1 row-cols-4">
                                            @foreach ($EventMedleySetMusicIds as $MusicId)
                                                <div class="col">
                                                    {!! $D4Helpers::GenerateMusicDivById($MusicId, true) !!}
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                    @endif
                </div>
            </section>
            <section class="js-react--event-rankings--div-main"></section>
        @endif
        </section>
    @endif
@endsection

@section('javascript_end')
    @if (isset($jsonData4Js))
        <script id="json-event-rankings" type="application/json">
            {!! $jsonData4Js !!}
        </script>
    @endif

    <script>
        $(function() {
            var lazyLoadInstance = new LazyLoad({
                // Your custom settings go here
            });
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
            var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl)
            })
        })
    </script>

    <div class="d-none js-react-turbolinks--script" data-src="{{ unmix4GwAssetsSea('js/d4dj-event-rankings.js') }}">
    </div>

@endsection
