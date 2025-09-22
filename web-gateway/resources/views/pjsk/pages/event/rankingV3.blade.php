@extends('pjsk.layouts.app')

@section('title', $title ?? '未知的活動')
@section('subTitle', $subTitle ?? '活動排名')
@section('PRSKAPP', '活動排名')

@section('CSS_SCDN')
    @parent

    <link rel="stylesheet" media="all" href="{{ unmix4GwAssetsSea('css/pjsk.event-ranking-v3.css') }}"
        data-turbolinks-track="reload">
@endsection
@section('CONTENT_RAW')
    @inject('ProjectSekai', 'App\Models\pjsk\ProjectSekai')
    @inject('SekaiHelper', 'App\Models\pjsk\SekaiHelper')
    @inject('UserWorldBloomChapterRanking', 'App\Models\pjsk\UserWorldBloomChapterRanking')

    @if (isset($event))
        <section class="SekaiWorlds">
            @php
                $src_event_icon = $SekaiHelper->GetImageUrlByAssetName("event/{$event['assetbundleName']}/logo", 'logo');
                $src_event_screen_bg = $SekaiHelper->GetImageUrlByAssetName("event/{$event['assetbundleName']}/screen", 'bg');

                $isCheerful = $event['eventType'] == 'cheerful_carnival';
                $isWorldBloom = $event['eventType'] == 'world_bloom';
                $event_unit = $event['unit'];
            @endphp
            <section class="SekaiWorld">
                <h1>{{ $title }}</h1>
            </section>
            <section class="SekaiWorld" id="SekaiEventTitle" style="--sekai-screen-bg: url({{ $src_event_screen_bg }})">
                <img data-src="{{ $src_event_icon }}" class="SekaiSetting:cover" class="lazy" alt="{{$event['name']}}">
                @if ($isCheerful)
                    <div class="SekaiEventType">
                        <span>
                            Cheerful嘉年華活動
                        </span>
                    </div>
                @elseif ($isWorldBloom)
                    <div class="SekaiEventType">
                        <span>
                            World
                        </span>
                        <span
                            style='background-image:-webkit-gradient( linear, left top, right top, color-stop(0, #da955c),color-stop(1, #656e7a) );color:transparent;-webkit-background-clip: text;'>Bloom</span>
                    </div>
                @endif
                <div class="SekaiEventTime">
                    <span class="">
                        {{ date('Y/m/d H:i:s', $event['startAt'] / 1000) }}
                        ~ {{ date('Y/m/d H:i:s', $event['closedAt'] / 1000) }}</span>
                </div>

                @if (isset($teamCount) && $teamCount)
                    <div class="SekaiEventTeams">
                        @foreach ($teamCount as $assetbundleName => $_count)
                            @php
                                $src_event_team_icon = $SekaiHelper->GetImageUrlByAssetName("event/{$event['assetbundleName']}/team_image", $assetbundleName);
                            @endphp
                            <div class="SekaiEventTeam">
                                <img data-src="{{ $src_event_team_icon }}" class="SekaiSetting:icon" class="lazy" alt>
                                <div class="SekaiEventTeamInfo">
                                    <span class="SekaiSetting:main">{{ $_count }}</span>
                                    <span class="SekaiSetting:muted">人</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
            @if ($isWorldBloom)
                @php
                    $wb_rankings = $UserWorldBloomChapterRanking->where('eventId', $event['id'])->get();
                    $wb_groups = $wb_rankings->groupBy('gameCharacterId')->map(function ($item) {
                        return [
                            's' => $item->sum('score'),
                            'd' => $item,
                        ];
                    });
                    $wb_g_max = $wb_groups->max('s');
                    $wb_max = $wb_rankings->sum('score');
                @endphp
                @php
                    $worldBlooms_chapterNos = $ProjectSekai
                        ->getMasterData('worldBlooms')
                        ->where('eventId', $event['id'])
                        ->keyBy('chapterNo');
                @endphp
                <section class="SekaiWorld" id="SekaiEventWorldBloom">
                    <h3>應援角色總得點</h3>
                    <div class="SekaiRankingChapters">
                        @foreach ($worldBlooms_chapterNos as $_chapterNo => $_worldBloom)
                            @php
                                $src_character_chapter_bg = $SekaiHelper->GetImageUrlByAssetName("event/{$event['assetbundleName']}/screen", "character_chapter{$_chapterNo}");
                                $ext_cls = $_chapterNo == $chapterNo ? 'SekaiSetting:actived' : '';
                            @endphp
                            <a href={{ route('db.pjsk.event.ranking_world_bloom_chapter', ['eventId' => $event['id'], 'chapterNo' => $_chapterNo]) }}
                                class="a-wrap">
                                <div class="SekaiChapterCharacter {{ $ext_cls }}">
                                    <div class="SekaiChapterTitle">
                                        章節 {{ $_chapterNo }}
                                    </div>
                                    <div class="SekaiChapterCover">
                                        <img class="{{ $ext_cls }}" data-src="{{ $src_character_chapter_bg }}"
                                            class="lazy">
                                    </div>
                                    <div class="SekaiCharacterName">
                                        {{ $SekaiHelper->getGameCharacterNameById($_worldBloom['gameCharacterId']) }}
                                    </div>
                                </div>
                            </a>
                        @endforeach
                    </div>
                    <div class="SekaiWorldBloomProgress">
                        @foreach ($worldBlooms_chapterNos as $_chapterNo => $_worldBloom)
                            @php
                                $gameCharacterId = $_worldBloom['gameCharacterId'];
                                $chr_ts = base_url() . '/db/pjsk/images/ab/_/chr_ts/chr_ts_' . $gameCharacterId . '.png';
                                $_p = "0%";
                                if(!isset($wb_groups[$gameCharacterId])){
                                    continue;
                                }
                                $chr_data = $SekaiHelper->getGameCharacterById($gameCharacterId);
                                $chr_name = $SekaiHelper->getGameCharacterNameById($gameCharacterId);
                                $chr_color = $SekaiHelper->getGameCharacterUnitsByCharacterIdId($gameCharacterId)['colorCode'];
                                $_rank = $wb_groups[$gameCharacterId];
                                $_p = floor(($_rank['s'] / $wb_max) * 100 * 100) / 100 . '%';
                            @endphp
                            <div class="SekaiWorldBloomProgress__subs"
                                style="--sekai-wb-progress: {{ $_p }};--sekai-wb-progress-color: {{ $chr_color }}" title="{{ $_p }}" data-tooltip-position="bottom center">

                                <img data-src="{{ $chr_ts }}" class="lazy SekaiWorldBloomChrIcon">
                                <div class="SekaiSetting:ts">
                                    {{ $chr_name }}
                                </div>
                                <div class="SekaiSetting:main">
                                    {{ $_p }}
                                </div>
                                <div>
                                    {{ number_format($_rank['s']) }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
            @if (isset($event_unit) && !empty($event_unit) && $event_unit != "none")
                @php
                    $events = $ProjectSekai
                        ->getMasterData('events')
                        ->filter(function ($item) use ($event) {
                            return $item['startAt'] / 1000 < time() && $item['startAt'] <= $event['startAt'];
                        })
                        ->sortByDesc('closedAt');
                    $unit_events = $events
                        ->where('unit', $event_unit)
                        ->take(5)
                        ->map(function ($item) use ($ProjectSekai) {
                            $d = [
                                'i' => $item['id'],
                                'd' => $item,
                                'r' => $ProjectSekai->getEventRankings($item['id'], false),
                            ];
                            $d['ms'] = $d['r']->max('score');
                            return $d;
                        })
                        ->keyBy('i');
                    $unit_events_sum = $unit_events->max('ms');
                @endphp
                <section class="SekaiWorld" id="SekaiEventUnitRankings">
                    <h3>歷屆最高得點</h3>
                    <table class="SekaiTable">
                        <tbody>
                            @foreach ($unit_events as $_event_id => $_unit_event_data)
                                @php
                                    $chr_ts = base_url() . '/db/pjsk/images/ab/event_story/' . $_unit_event_data['d']['assetbundleName'] . '/screen_image/banner_event_story.png';
                                    $chr_name = $_unit_event_data['d']['name'];
                                    $_p = floor(($_unit_event_data['ms'] / $unit_events_sum) * 100 * 100) / 100 . '%';
                                @endphp
                                <tr class="SekaiUnitEventProgress" style="--sekai-ue-progress:{{ $_p }};"
                                    title="{{ $_p }}">
                                    <th class="SekaiSetting:ts">
                                        <a
                                            href={{ route('db.pjsk.event.ranking', ['eventId' => $_unit_event_data['i']]) }}>
                                            <img data-src="{{ $chr_ts }}" class="lazy SekaiUnitEventBanner">
                                        </a>
                                    </th>
                                    <td class="SekaiSetting:ts SekaiSetting:hidden:max-md">
                                        {{ $chr_name }}
                                    </td>
                                    <td class="SekaiSetting:main"></td>
                                    <td>
                                        {{ number_format($_unit_event_data['ms']) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>
            @endif
            <section class="SekaiWorld" id="SekaiEventRankings">
                @if ($isWorldBloom && !empty($gameCharacterName))
                    @php
                        $src_character_chapter_bg = $SekaiHelper->GetImageUrlByAssetName("event/{$event['assetbundleName']}/screen", "character_chapter{$chapterNo}");
                        $worldBlooms_chapterNos = $ProjectSekai
                            ->getMasterData('worldBlooms')
                            ->where('eventId', $event['id'])
                            ->pluck('chapterNo');
                    @endphp
                    <h3>
                        章節排名 - {{ $chapterNo }} - [{{ $gameCharacterName }}]
                    </h3>
                @endif
                <div class="SekaiRankingTable">
                    <div class="SekaiSetting:header">
                        @if (isset($CanSearch) && $CanSearch)
                            <form>
                                <label class="SekaiSetting:name-for">
                                    <span class="SekaiSetting:placeholder">玩家名稱</span>
                                    <input name="username" class="SekaiSetting:name" value="{!! request('username') !!}"
                                        placeholder="透過玩家名稱篩選" maxlength="8" />
                                </label>
                            </form>
                        @else
                            <p class="SekaiSetting:hint">完成玩家驗證以透過名稱進行搜索</p>
                        @endif
                    </div>
                    @if (isset($selfRk) && $selfRk)
                        <div class="SekaiSetting:caption">
                            <div class="SekaiSetting:ranks" role="rowgroup">
                                <div class="SekaiSetting:rank-profle" role="row">
                                    {!! $SekaiHelper->GenerateUserProfileBar($selfRk) !!}
                                </div>
                                <div class="SekaiSetting:rank-point" role="row">
                                    <div role="cell">
                                        第 {{ $selfRk->rank }} 名 <br />
                                        {{ number_format($selfRk->score) }} 得點
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                    @if (isset($rankings) && count($rankings) > 0)
                        <div class="SekaiSetting:body">
                            @foreach ($rankings as $rk)
                                <div class="SekaiSetting:body-cell SekaiSetting:body-cell--border{{ !$loop->last ? '' : ' SekaiSetting:last' }}"
                                    role="cell">
                                    <div class="SekaiSetting:ranks" role="rowgroup">
                                        <div class="SekaiSetting:rank-profle" role="row">
                                            {!! $SekaiHelper->GenerateUserProfileBar($rk) !!}
                                        </div>
                                        <div class="SekaiSetting:rank-point" role="row">
                                            <div role="cell">
                                                第 {{ $rk->rank }} 名 <br />
                                                {{ number_format($rk->score) }} 得點
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        沒有排名資料
                    @endif
                </div>
            </section>
            <div>
                @if (isset($afterCampaignId))
                    @php
                        $eventData = $SekaiHelper->GetEventDataById($afterCampaignId);
                        $screen_character_imgs = $SekaiHelper->getEventScreenCharacterImgUrls($afterCampaignId);
                        $screen_character_src = $screen_character_imgs != null ? $screen_character_imgs->random() : null;
                    @endphp
                    <a class="page-nav-fancy page-nav-fancy--next"
                        href={{ route('db.pjsk.event.ranking', ['eventId' => $afterCampaignId]) }}
                        style="background-image: url({{ base_url() . '/db/pjsk/images/ab/event/' . $eventData['assetbundleName'] . '/screen/bg.png' }});">
                        <img data-src="{{ $screen_character_src }}"
                            style="height: 188px;position: absolute;left: 0;bottom: 0;width: unset;" class="lazy" alt>
                        <div class='page-nav-fancy__label'>
                            <div class='page-nav-fancy__subtitle'>
                                下期活動
                            </div>
                            <div class='page-nav-fancy__title'>
                                <img data-src="{{ base_url() . '/db/pjsk/images/ab/event_story/' . $eventData['assetbundleName'] . '/screen_image/banner_event_story.png' }}"
                                    style="height: 66px;" class="lazy" alt="{{$eventData['name']}}">
                            </div>
                        </div>
                        <div class='page-nav-fancy__icon'>
                            <i class="fas fa-chevron-right"></i>
                        </div>
                    </a>
                @endif
                @if (isset($beforeCampaignId))
                    @php
                        $eventData = $SekaiHelper->GetEventDataById($beforeCampaignId);
                        $screen_character_imgs = $SekaiHelper->getEventScreenCharacterImgUrls($beforeCampaignId);
                        $screen_character_src = $screen_character_imgs != null ? $screen_character_imgs->random() : null;
                    @endphp
                    <a class="page-nav-fancy page-nav-fancy--prev"
                        href={{ route('db.pjsk.event.ranking', ['eventId' => $beforeCampaignId]) }}
                        style="background-image: url({{ base_url() . '/db/pjsk/images/ab/event/' . $eventData['assetbundleName'] . '/screen/bg.png' }});">
                        <img data-src="{{ $screen_character_src }}"
                            style="height: 188px;position: absolute;right: 0;bottom: 0;width: unset;" class="lazy" alt>
                        <div class='page-nav-fancy__label'>
                            <div class='page-nav-fancy__subtitle'>
                                上期活動
                            </div>
                            <div class='page-nav-fancy__title'>
                                <img data-src="{{ base_url() . '/db/pjsk/images/ab/event_story/' . $eventData['assetbundleName'] . '/screen_image/banner_event_story.png' }}"
                                    style="height: 66px;" class="lazy" alt="{{$eventData['name']}}">
                            </div>
                        </div>
                        <div class='page-nav-fancy__icon'>
                            <i class="fas fa-chevron-right"></i>
                        </div>
                    </a>
                @endif
            </div>
            <div class="js-react--event-ranking"></div>
        </section>
    @else
        <section class="SekaiWorld">
            <div class="text-center">
                <h1>{{ $title }}</h1>
            </div>
        </section>
    @endif
@endsection

@section('javascript_end')

    @if (isset($jsonData4Js))
        <script id="json-event-ranking" type="application/json">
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
    <div class="d-none js-react-turbolinks--script" data-src="{!! unmix4GwAssetsSea('js/pjsk-event-ranking.js') !!}"></div>
@endsection
