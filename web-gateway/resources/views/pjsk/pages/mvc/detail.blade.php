@extends('pjsk.layouts.app')

@section('title', $title ?? '玩家資料')
@section('subTitle', $subTitle ?? '版本更新')
@section('PRSKAPP', 'Mst更新差異')

@section('javascript_headers')
@endsection

@section('CSS_SCDN')
    @parent
    <script src="https://cdn.tailwindcss.com" data-turbolinks-track="reload"></script>
    <script>
        tailwind.config = {
            important: "#app",
        }
    </script>
@endsection


@section('content')
    @inject('ProjectSekai', 'App\Models\pjsk\ProjectSekai')
    @inject('SekaiHelper', 'App\Models\pjsk\SekaiHelper')
    <div id="app">
        <div class="container bg-teal-950 px-0">
            <div class="flex flex-col-reverse lg:flex-row">
                <div class="flex-none lg:w-4/6 p-2">
                    @if (isset($mvc))
                        <h3 class="mt-2 mb-1 text-lg font-bold">{{ $title }}</h3>
                        @php
                            $AC = 0;
                            $UC = 0;
                            $MC = 0;
                            $Tables = [];
                            foreach ($mvc->data as $mstTable => $tt) {
                                $Tables[$mstTable] = [
                                    'A' => [],
                                    'U' => [],
                                    'M' => [],
                                ];
                                foreach ($tt as $tkey => $tvv) {
                                    if ($tvv['CHECK_TYPE'] == 'ADDED') {
                                        $AC++;
                                        $Tables[$mstTable]['A'][] = $tvv;
                                    } elseif ($tvv['CHECK_TYPE'] == 'UPDATED') {
                                        $UC++;
                                        $Tables[$mstTable]['U'][] = $tvv;
                                    } else {
                                        $MC++;
                                        $Tables[$mstTable]['M'][] = $tvv;
                                    }
                                }
                            }
                        @endphp
                        <div class="flex flex-col lg:flex-row">
                            <div>新增 {{ $AC }} 筆資料<br>更新 {{ $UC }} 筆資料<br>遺失 {{ $MC }} 筆資料
                            </div>
                        </div>
                    @else
                        {{ $title }}
                    @endif
                </div>
            </div>
        </div>
        @if (isset($Tables))
            @foreach ($Tables as $mstTable => $tt)
                <section class="container bg-teal-950 my-4 p-2">
                    @switch($mstTable)
                        @case('gachas')
                            <h3>轉蛋</h3>
                        @break

                        @case('honors')
                            <h3>稱號</h3>
                        @break

                        @case('cards')
                            <h3>成員</h3>
                        @break

                        @case('musics')
                            <h3>歌曲</h3>
                        @break

                        @case('stamps')
                            <h3>貼圖</h3>
                        @break

                        @case('virtualLives')
                            <h3>虛擬Live</h3>
                        @break

                        @case('supportEvents')
                            <h3>支援活動</h3>
                        @break

                        @case('musicVocals')
                            <h3>音樂 Another Vocals</h3>
                        @break

                        @case('cardEpisodes')
                            <h3>成員 支線劇情</h3>
                        @break

                        @case('eventStories')
                            <h3>活動 劇情大綱</h3>
                        @break

                        @case('virtualShops')
                            <h3>虛擬商店</h3>
                        @break

                        @case('panelMissionCampaigns')
                            <h3>集章任務</h3>
                        @break

                        @case('eventMissions')
                            <h3>活動任務</h3>
                        @break

                        @case('gachaCeilItems')
                            <h3>招募貼紙</h3>
                        @break

                        @case('musicOriginals')
                            <h3>音樂 原曲MV</h3>
                        @break

                        @case('specialStories')
                            <h3>特殊活動故事</h3>
                        @break

                        @case('events')
                            <h3>活動</h3>
                        @break

                        @case('eventDeckBonuses')
                            <h3>活動隊伍加成</h3>
                        @break

                        @case('rankMatchSeasons')
                            <h3>段位賽季</h3>
                        @break

                        @case('episodeCharacters')
                            <h3>劇情 登場角色</h3>
                        @break

                        @case('musicDifficulties')
                            <h3>音樂 難度Lv</h3>
                        @break

                        @case('releaseConditions')
                            <h3>劇情觀看條件</h3>
                        @break

                        @case('giftGachaExchanges')
                            <h3>禮物包招募 道具</h3>
                        @break

                        @case('limitedLoginBonuses')
                            <h3>限時登入獎勵</h3>
                        @break

                        @case('musicVideoCharacters')
                            <h3>音樂 MV登場角色</h3>
                        @break

                        @case('cheerfulCarnivalTeams')
                            <h3>活動 嘉年華隊伍</h3>
                        @break

                        @case('eventExchangeSummaries')
                            <h3>活動 交換所</h3>
                        @break

                        @case('cheerfulCarnivalSummaries')
                            <h3>活動 嘉年華隊伍選擇題目</h3>
                        @break

                        @case('limitedLoginBonuses')
                            <h3>限時登入獎勵</h3>
                        @break

                        @case('cheerfulCarnivalPartyNames')
                            <h3>活動 嘉年華預設組隊名稱</h3>
                        @break

                        @default
                            <h3>{{ $mstTable }}</h3>
                    @endswitch
                    @foreach ($tt as $aoru => $ttt)
                        @if (!$ttt)
                            @continue
                        @endif
                        @php
                            $mst_ver = $mvc->compare_version;

                            if ($aoru == 'A' || $aoru == 'U') {
                                $mst_ver = $mvc->target_version;
                            }
                        @endphp
                        @if ($aoru == 'A')
                            <div class="mt-4">添加了 {{ count($ttt) }} 筆資料</div>
                        @elseif ($aoru == 'U')
                            <div class="mt-4">更新了 {{ count($ttt) }} 筆資料</div>
                        @else
                            <div class="mt-4">遺失了 {{ count($ttt) }} 筆資料</div>
                        @endif
                        @if (false)
                            <div class="max-h-[24rem] overflow-y-auto">
                                @if ($mstTable == 'gachas')
                                    {!! '<div class="row g-2 row-cols-1 row-cols-sm-2 row-cols-md-3 max-w-full">' !!}
                                    {!! '<table class="table table-dark table-hover table-striped break-keep mb-0"><thead><tr><th>#</th><th>名稱</th><th>類型</th><th>開始時間</th><th>結束時間</th></tr></thead><tbody>' !!}
                                @elseif ($mstTable == 'honors')
                                    {!! '<div class="row g-2 row-cols-3 row-cols-md-5 max-w-full">' !!}
                                @elseif ($mstTable == 'musicVocals')
                                    {!! '<div class="row g-2 row-cols-1 row-cols-sm-2 row-cols-md-3 max-w-full">' !!}
                                @elseif ($mstTable == 'musics')
                                    {!! '<div class="row g-2 row-cols-1 row-cols-sm-2 row-cols-xl-3 max-w-full">' !!}
                                @elseif ($mstTable == 'cards')
                                    {!! '<table class="table table-dark table-hover table-striped break-keep mb-0"><thead><tr><th>#</th><th>名稱</th><th>技能ID</th><th>角色ID</th><th>招募台詞</th><th>應援unit</th><th>技能名稱</th></tr></thead><tbody>' !!}
                                @elseif ($mstTable == 'shopItems')
                                    {!! '<table class="table table-dark table-hover table-striped break-keep mb-0"><thead><tr><th>#</th><th>商店ID</th><th>開放條件ID</th><th>禮物盒ID</th><th>開始時間</th><th>結束時間</th><th>購買選項</th></tr></thead><tbody>' !!}
                                @elseif ($mstTable == 'cheerfulCarnivalPartyNames')
                                    {!! '<div class="row g-2 row-cols-2 row-cols-lg-3 max-w-full">' !!}
                                @elseif ($mstTable == 'panelMissionCampaigns')
                                    {!! '<table class="table table-dark table-hover table-striped break-keep mb-0"><thead><tr><th>#</th><th>名稱</th><th>集卡數量</th><th>開始時間</th><th>結束時間</th></tr></thead><tbody>' !!}
                                @elseif ($mstTable == 'musicTags')
                                    {!! '<table class="table table-dark table-hover table-striped break-keep mb-0"><thead><tr><th>#</th><th>歌曲ID</th><th>TAG</th></tr></thead><tbody>' !!}
                                @elseif ($mstTable == 'events')
                                    {!! '<table class="table table-dark table-hover table-striped break-keep mb-0"><thead><tr><th>#</th><th>活動名</th><th>unit</th><th>開始時間</th><th>結束時間</th><th>類型</th><th>虛擬Live</th></tr></thead><tbody>' !!}
                                @elseif ($mstTable == 'stamps')
                                    {!! '<table class="table table-dark table-hover table-striped break-keep mb-0"><thead><tr><th>#</th><th>名稱</th><th>說明</th><th>開始時間</th></tr></thead><tbody>' !!}
                                @elseif ($mstTable == 'limitedLoginBonuses')
                                    {!! '<table class="table table-dark table-hover table-striped break-keep mb-0"><thead><tr><th>#</th><th>名稱</th><th>開始時間</th><th>結束時間</th><th>實際獎勵天數</th></tr></thead><tbody>' !!}
                                @elseif ($mstTable == 'eventMissions')
                                    {!! '<table class="table table-dark table-hover table-striped break-keep mb-0"><thead><tr><th>#</th><th>活動ID</th><th>說明</th></tr></thead><tbody>' !!}
                                @endif
                                @foreach ($ttt as $tkey => $tvv)
                                    @switch($mstTable)
                                        @case ('gachas')
                                            @php
                                                $Renders = ['name', 'gachaType', 'startAt', 'endAt'];
                                                $TimeRenders = ['startAt', 'endAt'];
                                            @endphp
                                            <tr>
                                                <th class="align-middle text-center" style="min-width: 300px;" scope="row"
                                                    rowspan="{{ $aoru == 'U' ? 2 : 1 }}">
                                                    {!! $SekaiHelper->issueGachaDivByData($tvv) !!}
                                                    {{ $tvv['id'] }}-{{ $tvv['seq'] }}
                                                </th>
                                                @foreach ($Renders as $r_name)
                                                    @if (in_array($r_name, $TimeRenders))
                                                        @php
                                                            $uptime = date('c', $tvv[$r_name] / 1000);
                                                        @endphp
                                                        <td class="align-middle">
                                                            <time class="js-timeago" datetime="{{ $uptime }}">
                                                                {{ $uptime }}
                                                            </time>
                                                        </td>
                                                    @else
                                                        <td class="align-middle">{{ $tvv[$r_name] }}</td>
                                                    @endif
                                                @endforeach
                                            </tr>
                                            @if ($aoru == 'U')
                                                <tr>
                                                    @foreach ($Renders as $r_name)
                                                        @if (in_array($r_name, $TimeRenders))
                                                            @php
                                                                $uptime = date('c', $tvv['RAW'][$r_name] / 1000);
                                                            @endphp
                                                            <td class="align-middle">
                                                                <time class="js-timeago" datetime="{{ $uptime }}">
                                                                    {{ $uptime }}
                                                                </time>
                                                            </td>
                                                        @else
                                                            <td class="align-middle">{{ $tvv['RAW'][$r_name] }}</td>
                                                        @endif
                                                    @endforeach
                                                </tr>
                                            @endif
                                        @break

                                        @case ('honors')
                                            <div class="col">
                                                {!! $SekaiHelper->issueHonorWithoutType($tvv) !!}
                                            </div>
                                        @break

                                        @case ('cards')
                                            <tr>
                                                <th class="align-middle text-center" scope="row"
                                                    rowspan="{{ $aoru == 'U' ? 2 : 1 }}">
                                                    {!! $SekaiHelper->issueCardIconByCardData($tvv) !!}
                                                    {{ $tvv['id'] }}-{{ $tvv['seq'] }}
                                                </th>
                                                <td class="align-middle">{{ $tvv['prefix'] }}</td>
                                                <td class="align-middle">{{ $tvv['skillId'] }}</td>
                                                <td class="align-middle">{{ $tvv['characterId'] }}</td>
                                                <td class="align-middle">{{ $tvv['gachaPhrase'] }}</td>
                                                <td class="align-middle">{{ $tvv['supportUnit'] }}</td>
                                                <td class="align-middle">{{ $tvv['cardSkillName'] }}</td>
                                            </tr>
                                            @if ($aoru == 'U')
                                                <tr>
                                                    <td class="align-middle">{{ $tvv['RAW']['prefix'] }}</td>
                                                    <td class="align-middle">{{ $tvv['RAW']['skillId'] }}</td>
                                                    <td class="align-middle">{{ $tvv['RAW']['characterId'] }}</td>
                                                    <td class="align-middle">{{ $tvv['RAW']['gachaPhrase'] }}</td>
                                                    <td class="align-middle">{{ $tvv['RAW']['supportUnit'] }}</td>
                                                    <td class="align-middle">{{ $tvv['RAW']['cardSkillName'] }}</td>
                                                </tr>
                                            @endif
                                        @break

                                        @case ('musics')
                                            <div class="col d-flex">
                                                @if ($aoru == 'U')
                                                    {!! $SekaiHelper->issueMusicByData($tvv['RAW'], null, $mst_ver) !!}
                                                @else
                                                    {!! $SekaiHelper->issueMusicByData($tvv, null, $mst_ver) !!}
                                                @endif
                                            </div>
                                        @break

                                        @case ('musicVocals')
                                            <div class="col">
                                                {!! $SekaiHelper->issueMusicVoice($tvv, $mst_ver) !!}
                                            </div>
                                        @break

                                        @case ('panelMissionCampaigns')
                                            @php
                                                $uptime = date('c', $tvv['startAt'] / 1000);
                                                $progressEndAt = date('c', $tvv['progressEndAt'] / 1000);

                                                $panelMissionSheetGroups = $tvv['panelMissionSheetGroups'];
                                            @endphp
                                            <tr>
                                                <th class="align-middle" scope="row" rowspan="{{ $aoru == 'U' ? 2 : 1 }}">
                                                    {{ $tvv['id'] }}</th>
                                                <td>{{ $tvv['name'] }}</td>
                                                <td>{{ isset($tvv['selectableLimit']) ? $tvv['selectableLimit'] : null }}</td>
                                                <td><time class="js-timeago"
                                                        datetime="{{ $uptime }}">{{ $uptime }}</time></td>
                                                <td><time class="js-timeago"
                                                        datetime="{{ $progressEndAt }}">{{ $progressEndAt }}</time></td>
                                            </tr>
                                            @if ($aoru == 'U')
                                                @php
                                                    $uptime = date('c', $tvv['RAW']['startAt'] / 1000);
                                                    $progressEndAt = date('c', $tvv['RAW']['progressEndAt'] / 1000);
                                                @endphp
                                                <tr>
                                                    <td>{{ $tvv['RAW']['name'] }}</td>
                                                    <td>{{ isset($tvv['RAW']['selectableLimit']) ? $tvv['RAW']['selectableLimit'] : null }}
                                                    </td>
                                                    <td><time class="js-timeago"
                                                            datetime="{{ $uptime }}">{{ $uptime }}</time></td>
                                                    <td><time class="js-timeago"
                                                            datetime="{{ $progressEndAt }}">{{ $progressEndAt }}</time></td>
                                                </tr>
                                            @endif
                                        @break

                                        @case ('musicTags')
                                            <tr>
                                                <th scope="row">{{ $tvv['id'] }}</th>
                                                <td>{{ $tvv['musicId'] }}</td>
                                                <td>{{ $tvv['musicTag'] }}</td>
                                            </tr>
                                        @break

                                        @case ('stamps')
                                            @php
                                                $uptime = date('c', $tvv['archivePublishedAt'] / 1000);
                                            @endphp
                                            <tr>
                                                <th class="align-middle" scope="row" rowspan="{{ $aoru == 'U' ? 2 : 1 }}">
                                                    {{ $tvv['id'] }}</th>
                                                <td>{{ $tvv['name'] }}</td>
                                                <td>{{ isset($tvv['description']) ? $tvv['description'] : null }}</td>
                                                <td><time class="js-timeago"
                                                        datetime="{{ $uptime }}">{{ $uptime }}</time>
                                                </td>
                                            </tr>
                                            @if ($aoru == 'U')
                                                @php
                                                    $uptime = date('c', $tvv['RAW']['archivePublishedAt'] / 1000);
                                                @endphp
                                                <tr>
                                                    <td>{{ $tvv['RAW']['name'] }}</td>
                                                    <td>{{ isset($tvv['RAW']['description']) ? $tvv['RAW']['description'] : null }}
                                                    </td>
                                                    <td><time class="js-timeago"
                                                            datetime="{{ $uptime }}">{{ $uptime }}</time>
                                                    </td>
                                                </tr>
                                            @endif
                                        @break

                                        @case ('events')
                                            @php
                                                $uptime = date('c', $tvv['startAt'] / 1000);
                                                $uptime2 = date('c', $tvv['closedAt'] / 1000);
                                            @endphp
                                            <tr>
                                                <th class="align-middle" scope="row" rowspan="{{ $aoru == 'U' ? 2 : 1 }}">
                                                    {{ $tvv['id'] }}</th>
                                                <td>{{ $tvv['name'] }}</td>
                                                <td>{{ $tvv['unit'] != 'none' ? $tvv['unit'] : null }}</td>
                                                <td><time class="js-timeago"
                                                        datetime="{{ $uptime }}">{{ $uptime }}</time>
                                                </td>
                                                <td><time class="js-timeago"
                                                        datetime="{{ $uptime2 }}">{{ $uptime2 }}</time>
                                                </td>
                                                <td>{{ $tvv['eventType'] }}</td>
                                                <td>{{ $tvv['virtualLiveId'] }}</td>
                                            </tr>
                                            @if ($aoru == 'U')
                                                @php
                                                    $uptime = date('c', $tvv['RAW']['startAt'] / 1000);
                                                    $uptime2 = date('c', $tvv['RAW']['closedAt'] / 1000);
                                                @endphp
                                                <tr>
                                                    <td>{{ $tvv['RAW']['name'] }}</td>
                                                    <td>{{ $tvv['RAW']['unit'] != 'none' ? $tvv['RAW']['unit'] : null }}</td>
                                                    <td><time class="js-timeago"
                                                            datetime="{{ $uptime }}">{{ $uptime }}</time>
                                                    </td>
                                                    <td><time class="js-timeago"
                                                            datetime="{{ $uptime2 }}">{{ $uptime2 }}</time>
                                                    </td>
                                                    <td>{{ $tvv['RAW']['eventType'] }}</td>
                                                    <td>{{ $tvv['RAW']['virtualLiveId'] }}</td>
                                                </tr>
                                            @endif
                                        @break

                                        @case ('limitedLoginBonuses')
                                            @php
                                                $uptime = date('c', $tvv['startAt'] / 1000);
                                                $uptime2 = date('c', $tvv['endAt'] / 1000);
                                                $bonuses = count($tvv['limitedLoginBonusDetails']);
                                            @endphp
                                            <tr>
                                                <th class="align-middle" scope="row" rowspan="{{ $aoru == 'U' ? 2 : 1 }}">
                                                    {{ $tvv['id'] }}</th>
                                                <td>{{ $tvv['assetbundleName'] }}</td>
                                                <td><time class="js-timeago"
                                                        datetime="{{ $uptime }}">{{ $uptime }}</time>
                                                </td>
                                                <td><time class="js-timeago"
                                                        datetime="{{ $uptime2 }}">{{ $uptime2 }}</time>
                                                </td>
                                                <td>{{ $bonuses }}</td>
                                            </tr>
                                            @if ($aoru == 'U')
                                                @php
                                                    $uptime = date('c', $tvv['RAW']['startAt'] / 1000);
                                                    $uptime2 = date('c', $tvv['RAW']['endAt'] / 1000);
                                                    $bonuses = count($tvv['RAW']['limitedLoginBonusDetails']);
                                                @endphp
                                                <tr>
                                                    <td>{{ $tvv['RAW']['assetbundleName'] }}</td>
                                                    <td><time class="js-timeago"
                                                            datetime="{{ $uptime }}">{{ $uptime }}</time>
                                                    </td>
                                                    <td><time class="js-timeago"
                                                            datetime="{{ $uptime2 }}">{{ $uptime2 }}</time>
                                                    </td>
                                                    <td>{{ $bonuses }}</td>
                                                </tr>
                                            @endif
                                        @break

                                        @case ('shopItems')
                                            @php
                                                $uptime = date('c', $tvv['startAt'] / 1000);
                                                $uptime2 = isset($tvv['endAt']) && $tvv['endAt'] != null ? date('c', $tvv['endAt'] / 1000) : null;
                                            @endphp
                                            <tr class="align-middle">
                                                <th class="align-middle" scope="row" rowspan="{{ $aoru == 'U' ? 2 : 1 }}">
                                                    {{ $tvv['id'] }}</th>
                                                <td>{{ $tvv['shopId'] }}</td>
                                                <td>{{ $tvv['releaseConditionId'] }}</td>
                                                <td>{{ $tvv['resourceBoxId'] }}</td>
                                                <td><time class="js-timeago"
                                                        datetime="{{ $uptime }}">{{ $uptime }}</time>
                                                </td>
                                                <td><time class="js-timeago"
                                                        datetime="{{ $uptime2 }}">{{ $uptime2 }}</time>
                                                </td>
                                                <td>
                                                    <div class="d-flex flex-column gap-1">
                                                        <div class="d-flex align-items-center gap-1">
                                                            @foreach ($tvv['costs'] as $_costs)
                                                                <div>
                                                                    <img data-src="{{ $SekaiHelper->GetThumbnailUrl($_costs['cost']['resourceType'], $_costs['cost']['resourceId']) }}"
                                                                        class="card-img lazy" style="padding: 0px; width:66px">
                                                                </div>
                                                                <div>x{{ $_costs['cost']['quantity'] }}</div>
                                                            @endforeach
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                            @if ($aoru == 'U')
                                                @php
                                                    $uptime = date('c', $tvv['RAW']['startAt'] / 1000);
                                                    $uptime2 = isset($tvv['RAW']['endAt']) && $tvv['RAW']['endAt'] != null ? date('c', $tvv['RAW']['endAt'] / 1000) : null;
                                                @endphp
                                                <tr>
                                                    <td>{{ $tvv['RAW']['shopId'] }}</td>
                                                    <td>{{ $tvv['RAW']['releaseConditionId'] }}</td>
                                                    <td>{{ $tvv['RAW']['resourceBoxId'] }}</td>
                                                    <td><time class="js-timeago"
                                                            datetime="{{ $uptime }}">{{ $uptime }}</time>
                                                    </td>
                                                    <td><time class="js-timeago"
                                                            datetime="{{ $uptime2 }}">{{ $uptime2 }}</time>
                                                    </td>
                                                    <td></td>
                                                </tr>
                                            @endif
                                        @break

                                        @case ('eventMissions')
                                            <tr>
                                                <th class="align-middle" scope="row" rowspan="{{ $aoru == 'U' ? 2 : 1 }}">
                                                    {{ $tvv['id'] }}
                                                </th>
                                                <td>{{ $tvv['eventId'] }}</td>
                                                <td>{{ $tvv['sentence'] }}</td>
                                            </tr>
                                            @if ($aoru == 'U')
                                                <tr>
                                                    <td>{{ $tvv['RAW']['eventId'] }}</td>
                                                    <td>{{ $tvv['RAW']['sentence'] }}</td>
                                                </tr>
                                            @endif
                                        @break

                                        @case ('cheerfulCarnivalPartyNames')
                                            <div class="col">
                                                {!! $SekaiHelper->issueCheerfulCarnivalPartyNameDiv($tvv) !!}
                                            </div>
                                        @break

                                        @default
                                            @if (isset($tvv['name']))
                                                <li><i class="fa-solid fa-plus"></i> {{ $tvv['name'] }}</li>
                                            @endif
                                    @endswitch
                                @endforeach
                                @if (in_array($mstTable, [
                                        'musicTags',
                                        'events',
                                        'stamps',
                                        'limitedLoginBonuses',
                                        'eventMissions',
                                        'cards',
                                        'gachas',
                                        'panelMissionCampaigns',
                                        'shopItems',
                                    ]))
                                    {!! '</tbody></table>' !!}
                                @endif
                                @if (in_array($mstTable, ['gachas', 'honors', 'musicVocals', 'musics']))
                                    {!! '</div>' !!}
                                @endif
                            </div>
                        @else
                            @php
                                if (!function_exists('renderCellContent')) {
                                    function renderCellContent($key_name, $data, $keyNames)
                                    {
                                        if (is_object($data)) {
                                            $data = (array) $data;
                                        }

                                        if (is_array($data)) {
                                            if (empty($data)) {
                                                return '<div class="p-2 text-muted">[]</div>';
                                            }
                                            $collapseId = 'collapse-' . \Illuminate\Support\Str::random(8);
                                            $count = count($data);
                                            $buttonText = "({$count}項資料)";

                                            $output = '<div class="p-1">';
                                            $output .= '<button class="btn btn-sm btn-outline-info w-100 text-start btn btn-sm break-keep btn-outline-info collapsed w-max" type="button" data-bs-toggle="collapse" data-bs-target="#' . $collapseId . '" aria-expanded="false" aria-controls="' . $collapseId . '">';
                                            $output .= e($buttonText);
                                            $output .= '</button>';
                                            $output .= '</div>';

                                            $output .= '<div class="collapse visible" id="' . $collapseId . '">';
                                            $table = '<table class="table table-dark table-hover table-sm table-bordered mb-0">';
                                            $table .= '<tbody>';
                                            if ($key_name == 'cost' && isset($data['resourceType']) && isset($data['resourceId']) && isset($data['quantity'])) {
                                                $table =
                                                    '<div class="d-flex align-items-center gap-1">
                                                        <div>
                                                            <img data-src="' .
                                                    \App\Models\pjsk\SekaiHelper::GetThumbnailUrl($data['resourceType'], $data['resourceId']) .
                                                    '" class="card-img lazy" style="padding: 0px; width:66px">
                                                        </div>
                                                        <div>x' .
                                                    $data['quantity'] .
                                                    '</div>
                                                    </div>';
                                            } else {
                                                foreach ($data as $key => $value) {
                                                    $table .= '<tr>';
                                                    $table .= '<th class="align-middle" scope="row" style="width: 1%; white-space: nowrap;">' . e($keyNames->get($key, $key)) . '</th>';
                                                    if ($key_name == 'costs' && in_array('resourceType', $value) && in_array('resourceId', $value) && in_array('quantity', $value)) {
                                                    } else {
                                                        $table .= '<td class="align-middle p-0">' . renderCellContent($key, $value, $keyNames) . '</td>';
                                                    }
                                                    $table .= '</tr>';
                                                }
                                                $table .= '</tbody></table>';
                                            }
                                            $output .= $table . '</div>';
                                            return $output;
                                        }

                                        if (is_bool($data)) {
                                            return '<div class="p-2">' . ($data ? 'true' : 'false') . '</div>';
                                        }
                                        if (is_numeric($data) && in_array($key_name, ['startAt', 'endAt', 'archivePublishedAt', 'releasedAt', 'publishedAt'])) {
                                            $uptime = date('c', $data / 1000);
                                            return '<time class="js-timeago" datetime="' . $uptime . '"></time>';
                                        }
                                        if (is_null($data)) {
                                            return '<div class="p-2 text-muted">null</div>';
                                        }

                                        return '<div class="p-2">' . e($data) . '</div>';
                                    }
                                }
                            @endphp
                            <div class="max-h-[24rem] overflow-y-auto">
                                @php
                                    $RenderKeyNames = collect([
                                        'id' => '#',
                                        'name' => '名稱',
                                        'description' => '說明',
                                        'level' => '等級',
                                        'endAt' => '結束時間',
                                        'startAt' => '開始時間',
                                        'gachaType' => '招募類型',
                                        'summary' => '簡介',
                                        'title' => '標題',
                                        'arranger' => '編曲者',
                                        'composer' => '作曲家',
                                        'lyricist' => '作詞家',
                                        'playLevel' => '難度定數',
                                        'totalNoteCount' => '打擊物件數量',
                                        'musicDifficulty' => '難度',
                                        'releaseConditionId' => '解放條件',
                                    ]);
                                    $RenderCells = collect($ttt)
                                        ->flatMap(function ($item) {
                                            return collect($item)
                                                ->except(['RAW', 'CHECK_TYPE', 'assetbundleName', 'balloonAssetbundleName'])
                                                ->keys()
                                                ->filter(function ($item2) {
                                                    return !Str::startsWith((string) $item2, '_');
                                                })
                                                ->all();
                                        })
                                        ->unique();
                                @endphp
                                <table class="table table-dark table-hover table-striped break-keep mb-0">
                                    <thead>
                                        <tr>
                                            @foreach ($RenderCells as $cell_key)
                                                <th>
                                                    {{ $RenderKeyNames->get($cell_key, $cell_key) }}
                                                </th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($ttt as $tkey => $tvv)
                                            <tr>
                                                @foreach ($RenderCells as $cell_key)
                                                    @if ($loop->first)
                                                        <th class="align-middle" scope="row"
                                                            rowspan="{{ $aoru == 'U' ? 2 : 1 }}">
                                                            @if ($mstTable == 'musics')
                                                                {!! $SekaiHelper->issueMusicByData($tvv, null, $mst_ver) !!}
                                                            @elseif($mstTable == 'cards')
                                                                {!! $SekaiHelper->issueCardIconByCardData($tvv) !!}
                                                            @elseif($mstTable == 'gachas')
                                                                {!! $SekaiHelper->issueGachaDivByData($tvv) !!}
                                                            @elseif($mstTable == 'honors')
                                                                {!! $SekaiHelper->issueHonorWithoutType($tvv) !!}
                                                            @elseif($mstTable == 'cheerfulCarnivalPartyNames')
                                                                {!! $SekaiHelper->issueCheerfulCarnivalPartyNameDiv($tvv) !!}
                                                            @else
                                                                {!! renderCellContent($cell_key, $tvv[$cell_key] ?? null, $RenderKeyNames) !!}
                                                            @endif
                                                        </th>
                                                    @else
                                                        <td>{!! renderCellContent($cell_key, $tvv[$cell_key] ?? null, $RenderKeyNames) !!}</td>
                                                    @endif
                                                @endforeach
                                            </tr>
                                            @if ($aoru == 'U')
                                                <tr>
                                                    @foreach ($RenderCells as $cell_key)
                                                        @if ($loop->first)
                                                        @else
                                                            <td>{!! renderCellContent($cell_key, $tvv['RAW'][$cell_key] ?? null, $RenderKeyNames) !!}</td>
                                                        @endif
                                                    @endforeach
                                                </tr>
                                            @endif
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    @endforeach

                </section>
            @endforeach
    </div>
    @endif
    <ins class="adsbygoogle mb-2" style="display:block" data-ad-client="ca-pub-8903262899674676"
        data-ad-slot="8490823520" data-ad-format="auto" data-full-width-responsive="true">
        <script>
            (adsbygoogle = window.adsbygoogle || []).push({});
        </script>
    </ins>
@endsection

@section('javascript_end')
    <script>
        $(function() {
            var lazyLoadInstance = new LazyLoad({
                // Your custom settings go here
            });
            window.lazyLoadInstance = lazyLoadInstance;
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
            var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl)
            })
        })
    </script>
@endsection
