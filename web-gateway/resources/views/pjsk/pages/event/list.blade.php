@extends('pjsk.layouts.app')

@section('title', $title ?? '活動列表')
@section('PRSKAPP', '活動列表')

@section('CSS_SCDN')
    @parent
    <link rel="stylesheet" media="all" href="{{ unmix4GwAssetsSea('css/pjsk--event-list.css') }}"
        data-turbolinks-track="reload">
@endsection

@inject('SekaiHelper', 'App\Models\pjsk\SekaiHelper')

@section('CONTENT_RAW')
    <section class="SekaiWorlds">
        <section class="SekaiWorld">
            <div class="text-center">
                <h1>{{ $title }}</h1>
            </div>
        </section>
        <section class="SekaiWorld">{!! $SekaiHelper->issueGlobalEventInfoDiv() !!}</section>
        <section class="SekaiWorld">
            <h3>舉辦中</h3>
            @if (isset($event['now']) && count($event['now']) > 0)
                @foreach ($event['now'] as $nowEvent)
                    {!! $SekaiHelper->issuEventDivByData($nowEvent) !!}
                @endforeach
            @else
                沒有任何記錄！( ‘д‘⊂彡☆))Д´)
            @endif
        </section>
        <section class="SekaiWorld">
            <h3>即將開始</h3>
            <div>
                @if (isset($event['coming']) && count($event['coming']) > 0)
                    <div class="SekaiList">
                        @foreach ($event['coming'] as $comingEvent)
                            {!! $SekaiHelper->issuEventDivByData($comingEvent) !!}
                        @endforeach
                    </div>
                @else
                    沒有任何記錄！( ‘д‘⊂彡☆))Д´)
                @endif
            </div>
        </section>
        @if (isset($config['event.over.v2']) && $config['event.over.v2'] == true)
            <section class="SekaiWorld">
                <section class="FillTheWorld" id="EventOverSctV2" data-conf-key="event.over.v2"
                    data-conf-val="{{ $config['event.over.v2'] }}">
                    <h3>已結束</h3>
                    @if (isset($eventOverTable))
                        <div class="btn-group justify-content-center" role="group" id="EventByYearGroup">
                            @foreach ($eventOverTable as $yk => $yv)
                                @php
                                    $btn_color = [
                                        '1H' => 'primary',
                                        '2H' => 'success',
                                    ];
                                    $mms = [
                                        '1H' => [],
                                        '2H' => [],
                                    ];
                                    foreach ($yv as $mk => $mv) {
                                        $mms[$mk > 6 ? '2H' : '1H'][] = $mk;
                                    }
                                @endphp
                                <div class="btn-group" role="group">
                                    @foreach ($mms as $mmk => $mmv)
                                        @continue(count($mmv) == 0)
                                        <button type="button" class="btn btn-{{ $btn_color[$mmk] }} dropdown-toggle"
                                            data-bs-toggle="dropdown" aria-expanded="false">
                                            {{ $mmk }}{{ $yk }}
                                        </button>
                                        <ul class="dropdown-menu">
                                            @foreach ($mmv as $mv)
                                                <li>
                                                    <a class="dropdown-item"
                                                        href="?cat={{ $yk }}_{{ $mv }}#EventOverSctV2">
                                                        {{ $mv }}
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                        @php
                            if (request()->has('cat')) {
                                $cat = request()->query('cat');
                            } else {
                                $cat = date('y_m');
                            }
                            $overEventTimeStr = 'nil';
                            $overEvents = [];
                            foreach ($eventOverTable as $yk => $yv) {
                                foreach ($yv as $mk => $mv) {
                                    $cat_str = "{$yk}_{$mk}";

                                    if ($cat_str == $cat) {
                                        foreach ($mv as $overEvent) {
                                            $overEvents[] = $overEvent;
                                        }
                                    }
                                }
                            }
                            if ($overEvents) {
                                $overEvents = collect($overEvents);
                                $minTime = $overEvents->min('startAt');
                                $maxTime = $overEvents->max('closedAt');
                                $overEventTimeStr = \Carbon\Carbon::createFromTimestamp($minTime / 1000, 'Asia/Taipei')->format('Y/m/d H:i:s') . '~' . \Carbon\Carbon::createFromTimestamp($maxTime / 1000, 'Asia/Taipei')->format('Y/m/d H:i:s');
                            }
                        @endphp
                        <div class="text-center">{{ $overEventTimeStr }}</div>
                        <div class="SekaiList">
                            @foreach ($overEvents as $overEvent)
                                {!! $SekaiHelper->issuEventDivByData($overEvent, false) !!}
                            @endforeach
                        </div>
                    @else
                        <div>
                            沒有資料
                        </div>
                    @endif
                </section>
            </section>
        @else
            <section class="SekaiWorld">
                <section class="FillTheWorld">
                    <h3>已結束</h3>
                    <div>
                        @if (isset($event['over']) && count($event['over']) > 0)
                            <div class="SekaiList">
                                @foreach ($event['over'] as $overEvent)
                                    {!! $SekaiHelper->issuEventDivByData($overEvent, false) !!}
                                @endforeach
                            </div>
                        @else
                            沒有任何記錄！( ‘д‘⊂彡☆))Д´)
                        @endif
                    </div>
                </section>
            </section>
        @endif
    </section>
@endsection

@section('javascript_end')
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
@endsection
