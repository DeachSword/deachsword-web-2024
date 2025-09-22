@extends('pjsk.layouts.app')

@section('title', $title ?? '招募列表')
@section('PRSKAPP', '招募列表')

@inject('SekaiHelper', 'App\Models\pjsk\SekaiHelper')

@section('javascript_headers')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/clusterize.js/0.18.0/clusterize.css"
        integrity="sha512-EhS3ScT4pPbaBKduk1uogfaKwFP9LzodMlLzRMapRqJrhoOV6K/s6FMb00JlinE0xVUMVDS6BazFaUnlbIKXEw==" crossorigin="anonymous"
        referrerpolicy="no-referrer" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/clusterize.js/0.18.0/clusterize.min.js"
        integrity="sha512-J9kWigtolF+Ur3ozrZwj18sLPTeAFNiwLxFHaXtmjKao7MZ1g3UWnTn8y1ChS48V2JM7ErQV2r1uMeMaplN+EA=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>
@endsection

@section('CONTENT_RAW')
    <section class="SekaiWorlds">
        <section class="SekaiWorld">
            <div class="text-center">
                <h1>{{ $title }}</h1>
            </div>
            <section class="">
                <h3>舉辦中</h3>
                @if (isset($gachas['now']) && count($gachas['now']) > 0)
                    <div class="SekaiCommonList">
                        @foreach ($gachas['now'] as $nowEvent)
                            {!! $SekaiHelper->issueGachaDivByData($nowEvent) !!}
                        @endforeach
                    </div>
                @else
                    沒有任何記錄！( ‘д‘⊂彡☆))Д´)
                @endif
            </section>
            <section class="FillTheWorld">
                <h3>即將開始</h3>
                <div class="SekaiCommonList">
                    @if (isset($gachas['coming']) && count($gachas['coming']) > 0)
                        @foreach ($gachas['coming'] as $comingEvent)
                            {!! $SekaiHelper->issueGachaDivByData($comingEvent) !!}
                        @endforeach
                    @else
                        沒有任何記錄！( ‘д‘⊂彡☆))Д´)
                    @endif
                </div>
            </section>
            @if (isset($config['gacha.over.v2']) && $config['gacha.over.v2'] == true)
                <section class="FillTheWorld" id="GachaOverSctV2" data-conf-key="gacha.over.v2"
                    data-conf-val="{{ $config['gacha.over.v2'] }}">
                    <h3>已結束</h3>
                    @if (isset($gachaOverTable))
                        <div class="SekaiCommonList SekaiCommonSetting:fill-width" role="group" id="GachaByYearGroup" style="--sekai-list-fill-width: 80px;">
                            @foreach ($gachaOverTable as $yk => $yv)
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
                                                    href="?cat={{ $yk }}_{{ $mv }}#GachaOverSctV2">
                                                    {{ $mv }}
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endforeach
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
                            foreach ($gachaOverTable as $yk => $yv) {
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
                                $maxTime = $overEvents->max('endAt');
                                $overEventTimeStr = \Carbon\Carbon::createFromTimestamp($minTime / 1000, 'Asia/Taipei')->format('Y/m/d H:i:s') . '~' . \Carbon\Carbon::createFromTimestamp($maxTime / 1000, 'Asia/Taipei')->format('Y/m/d H:i:s');
                            }
                        @endphp
                        <div class="text-center">{{ $overEventTimeStr }}</div>
                        <div class="SekaiCommonList">
                            @foreach ($overEvents as $overEvent)
                                {!! $SekaiHelper->issueGachaDivByData($overEvent) !!}
                            @endforeach
                        </div>
                    @else
                        <div>
                            沒有資料
                        </div>
                    @endif
                </section>
            @else
                <section class="">
                    <h3>已結束</h3>
                    @if (isset($gachas['over']) && count($gachas['over']) > 0)
                        <div class="SekaiCommonList">
                            @foreach ($gachas['over'] as $overEvent)
                                {!! $SekaiHelper->issueGachaDivByData($overEvent) !!}
                            @endforeach
                        </div>
                    @else
                        沒有任何記錄！( ‘д‘⊂彡☆))Д´)
                    @endif
                </section>
            @endif
        </section>
    </section>
@endsection

@section('javascript_end')
    <script>
        $(function() {
            $('[data-bs-toggle="tooltip"]').tooltip()
            var lazyLoadInstance = new LazyLoad({
                // Your custom settings go here
            });
        })
    </script>
@endsection
