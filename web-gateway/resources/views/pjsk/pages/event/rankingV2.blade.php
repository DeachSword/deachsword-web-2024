@extends('pjsk.layouts.app')

@section('title', $title ?? '未知的活動')
@section('subTitle', $subTitle ?? '活動排名')
@section('PRSKAPP', '活動排名')

@section('javascript_headers')
@endsection

@section('CSS_SCDN')
@parent
    <script src="https://cdn.tailwindcss.com" data-turbolinks-track="reload"></script>
@endsection



@section('content')
    @if (isset($event))
        @inject('SekaiHelper', 'App\Models\pjsk\SekaiHelper')
        @php
            $src_event_icon = $SekaiHelper->GetImageUrlByAssetName("event/{$event['assetbundleName']}/logo", 'logo');

            $isCheerful = $event['eventType'] == 'cheerful_carnival';
        @endphp
        <section>
            <div class="text-center">
                <h1 class="text-3xl font-bold tracking-tight text-white sm:text-4xl">{{ $title }}</h1>
                <img src="{{ $src_event_icon }}" class="mx-auto my-4">
                @if ($isCheerful)
                    <div class="max-w-xs rounded-3xl rounded-b-none bg-gray-600 text-orange-400 font-bold text-sm mx-auto">
                        <span class="">
                            Cheerful嘉年華活動
                        </span>
                    </div>
                @endif
                <div
                    class="w-full max-w-md flex-auto overflow-hidden rounded-3xl bg-gray-600 text-white-200 font-bold text-sm leading-6 mx-auto">
                    <span class="">
                        {{ date('Y/m/d H:i:s', $event['startAt'] / 1000) }}
                        ~ {{ date('Y/m/d H:i:s', $event['closedAt'] / 1000) }}</span>
                </div>

                @if (isset($teamCount) && $teamCount)
                    <div class="grid grid-cols-2 mt-4">
                        @foreach ($teamCount as $assetbundleName => $_count)
                            @php
                                $src_event_team_icon = $SekaiHelper->GetImageUrlByAssetName("event/{$event['assetbundleName']}/team_image", $assetbundleName);
                            @endphp
                            <div
                                class="rounded-full p-4 relative bg-clip-border bg-teal-600 border-4 border-violet-300 mx-auto">
                                <img src="{{ $src_event_team_icon }}" class="max-h-32">
                                <div
                                    class="absolute bottom-0 left-0 w-full rounded-full bg-teal-800 text-orange-400 font-bold text-md ring-1">
                                    {{ $_count }} <span class="text-white">人</span></div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
        <section class="my-4 bg-sky-900 rounded-lg px-2 md:!px-6 py-8 shadow-xl">
            <div class="bg-slate-900 ring-1 ring-white/10 shadow-lg p-6 rounded-t-lg text-end">
                @if (isset($CanSearch) && $CanSearch)
                    <form>
                        <label class="inline-block">
                            <span class="text-sm font-medium text-slate-200">玩家名稱</span>
                            <input name="username"
                                class="border-slate-200 placeholder-slate-400 contrast-more:border-slate-400 contrast-more:placeholder-slate-500 rounded-lg text-slate-900 px-1"
                                value="{!! request('username') !!}" placeholder="透過玩家名稱篩選" maxlength="8" />
                        </label>
                    </form>
                @else
                    <p class="text-xs">完成玩家驗證以透過名稱進行搜索</p>
                @endif
            </div>
            @if (isset($selfRk) && $selfRk)
                <div class="bg-blue-900 border-b-2 border-b-stone-500">
                    <div class="row g-0 h-100 row-cols-1" role="rowgroup">
                        <div class="col my-auto" role="row">
                            {!! $SekaiHelper->GenerateUserProfileBar($selfRk) !!}
                        </div>
                        <div class="col mb-3 mx-auto" role="row">
                            <div class="text-center" role="cell">
                                第 {{ $selfRk->rank }} 名 <br />
                                {{ $selfRk->score }} 得點
                            </div>
                        </div>
                    </div>
                </div>
            @endif
            @if (isset($rankings) && count($rankings) > 0)
                <div class="grid grid-cols-1 lg:grid-cols-2" style="max-height: 46rem;overflow-y: auto;">
                    @foreach ($rankings as $rk)
                        <div class="col" role="cell">
                            <div
                                class="bg-sky-700{{ !$loop->last ? ' border-b-2 border-b-stone-500' : ' lg:border-b-2 border-b-stone-500' }} h-full">
                                <div class="row g-0 h-100 row-cols-1" role="rowgroup">
                                    <div class="col my-auto" role="row">
                                        {!! $SekaiHelper->GenerateUserProfileBar($rk) !!}
                                    </div>
                                    <div class="col mb-3 mx-auto" role="row">
                                        <div class="text-center" role="cell">
                                            第 {{ $rk->rank }} 名 <br />
                                            {{ $rk->score }} 得點
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                沒有排名資料
            @endif
        </section>
        @if (isset($afterCampaignId))
            @php
                $eventData = $SekaiHelper->GetEventDataById($afterCampaignId);
            @endphp
            <a class="page-nav-fancy page-nav-fancy--next"
                href={{ route('db.pjsk.event.ranking', ['eventId' => $afterCampaignId]) }}
                style="background-image: url({{ url('db/pjsk/images/ab/event/' . $eventData['assetbundleName'] . '/screen/bg.png') }});">
                <img src="{{ url('db/pjsk/images/ab/event/' . $eventData['assetbundleName'] . '/screen/character.png') }}"
                    class="absolute right-0 bottom-0" style="height: 188px;">
                <div class='page-nav-fancy__label'>
                    <div class='page-nav-fancy__subtitle'>
                        下期活動
                    </div>
                    <div class='page-nav-fancy__title'>
                        <img src="{{ url('db/pjsk/images/ab/event_story/' . $eventData['assetbundleName'] . '/screen_image/banner_event_story.png') }}"
                            style="height: 66px;">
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
            @endphp
            <a class="page-nav-fancy page-nav-fancy--prev"
                href={{ route('db.pjsk.event.ranking', ['eventId' => $beforeCampaignId]) }}
                style="background-image: url({{ url('db/pjsk/images/ab/event/' . $eventData['assetbundleName'] . '/screen/bg.png') }});">
                <img src="{{ url('db/pjsk/images/ab/event/' . $eventData['assetbundleName'] . '/screen/character.png') }}"
                    class="absolute left-0 bottom-0" style="height: 188px;">
                <div class='page-nav-fancy__label'>
                    <div class='page-nav-fancy__subtitle'>
                        上期活動
                    </div>
                    <div class='page-nav-fancy__title'>
                        <img src="{{ url('db/pjsk/images/ab/event_story/' . $eventData['assetbundleName'] . '/screen_image/banner_event_story.png') }}"
                            style="height: 66px;">
                    </div>
                </div>
                <div class='page-nav-fancy__icon'>
                    <i class="fas fa-chevron-right"></i>
                </div>
            </a>
        @endif
        <ins class="adsbygoogle" style="display:block" data-ad-client="ca-pub-8903262899674676" data-ad-slot="2408613361"
            data-ad-format="auto" data-full-width-responsive="true"></ins>
        <script>
            (adsbygoogle = window.adsbygoogle || []).push({});
        </script>
    @else
        <div class="text-center">
            <h1>{{ $title }}</h1>
        </div>
    @endif
    <div class="js-react--event-ranking my-4"></div>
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
