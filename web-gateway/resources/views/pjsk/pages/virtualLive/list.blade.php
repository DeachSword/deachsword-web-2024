@extends('pjsk.layouts.app')

@section('title', $title ?? '虛擬LIVE')

@section('javascript_headers')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/clusterize.js/0.18.0/clusterize.css"
        integrity="sha512-EhS3ScT4pPbaBKduk1uogfaKwFP9LzodMlLzRMapRqJrhoOV6K/s6FMb00JlinE0xVUMVDS6BazFaUnlbIKXEw=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/clusterize.js/0.18.0/clusterize.min.js"
        integrity="sha512-J9kWigtolF+Ur3ozrZwj18sLPTeAFNiwLxFHaXtmjKao7MZ1g3UWnTn8y1ChS48V2JM7ErQV2r1uMeMaplN+EA=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>
@endsection


@section('content')
    <div class="text-center">
        <h1>{{ $title }}</h1>
    </div>

    <section class="my-5">
        <h3>舉辦中</h3>
        @php
            $now_vl = 0;
        @endphp
        @if (isset($virtualLives['now']) && count($virtualLives['now']) > 0)
            @foreach ($virtualLives['now'] as $nowEvent)
                @if (count($nowEvent['virtualLiveSchedules']) == 0)
                    @continue
                @else
                    @php
                        $now_vl++;
                    @endphp
                @endif
                <div class="card text-white bg-dark">
                    <img
                        srcset="{{ url('db/pjsk/images/ab/virtual_live/select/banner/' . $nowEvent['assetbundleName'] . '/' . $nowEvent['assetbundleName'] . '.png') }}">
                    <div class="card-body">
                        <p class="text-end">
                            @php
                                if (count($nowEvent['virtualLiveSchedules']) > 0) {
                                    $startAt = date('Y/m/d H:i:s', $nowEvent['virtualLiveSchedules']->last()['endAt'] / 1000);
                                    $sTime = date_create($startAt);
                                    $nTime = date_create(date('Y/m/d H:i:s'));
                                    $diff = (array) date_diff($nTime, $sTime);
                                    $tipTitle = "{$startAt}";
                                    $lateTime = '即將結束';
                                    if ($diff['days'] > 0) {
                                        $lateTime = "將在 {$diff['days']} 天後結束";
                                    } elseif ($diff['h'] > 0) {
                                        $lateTime = "將在 {$diff['h']} 小時後結束";
                                    }
                                } elseif (count($nowEvent['virtualLiveBeginnerSchedules']) > 0) {
                                    $tipTitle = '詳細時間請見遊戲內';
                                    $lateTime = '即將開始';
                                    foreach ($nowEvent['virtualLiveBeginnerSchedules'] as $virtualLiveBeginnerSchedules) {
                                        $lateTime = '星期' . ['日', '一', '二', '三', '四', '五', '六'][date('w', strtotime($virtualLiveBeginnerSchedules['dayOfWeek']))];
                                    }
                                }
                                
                            @endphp
                            <span data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-html="true"
                                title="{{ $tipTitle }}">
                                <i class="far fa-clock"></i> {{ $lateTime }}
                            </span>
                        </p>
                    </div>
                </div>
            @endforeach
        @endif
        @if ($now_vl == 0)
            沒有任何記錄！( ‘д‘⊂彡☆))Д´)
        @endif
    </section>

    <section class="my-5">
        <h3>即將開始</h3>
        <div class="row">
            @if (isset($virtualLives['coming']) && count($virtualLives['coming']) > 0)
                @foreach ($virtualLives['coming'] as $comingEvent)
                    <div class="col-sm-6 col-md-4 col-xl-3 mb-3">
                        <div class="card text-white bg-secondary">
                            <h5 class="card-header" style="white-space: nowrap;text-overflow: ellipsis;overflow: hidden;">
                                {{ $comingEvent['name'] }}</h5>
                            <img class="sk-banner"
                                srcset="{{ url('db/pjsk/images/ab/virtual_live/select/banner/' . $comingEvent['assetbundleName'] . '/' . $comingEvent['assetbundleName'] . '.png') }}">
                            <div class="card-body">
                                <p class="card-text">
                                    <small class="text-muted"></small>
                                </p>
                                <p class="text-end">
                                    @php
                                        if (count($comingEvent['virtualLiveSchedules']) > 0) {
                                            $startAt = date('Y/m/d H:i:s', $comingEvent['virtualLiveSchedules']->last()['endAt'] / 1000);
                                            $sTime = date_create($startAt);
                                            $nTime = date_create(date('Y/m/d H:i:s'));
                                            $diff = (array) date_diff($nTime, $sTime);
                                            $tipTitle = "{$startAt}";
                                            $lateTime = '即將結束';
                                            if ($diff['days'] > 0) {
                                                $lateTime = "將在 {$diff['days']} 天後結束";
                                            } elseif ($diff['h'] > 0) {
                                                $lateTime = "將在 {$diff['h']} 小時後結束";
                                            }
                                        } elseif (count($comingEvent['virtualLiveBeginnerSchedules']) > 0) {
                                            $tipTitle = '詳細時間請見遊戲內';
                                            $lateTime = '即將開始';
                                            foreach ($comingEvent['virtualLiveBeginnerSchedules'] as $virtualLiveBeginnerSchedules) {
                                                $lateTime = '星期' . ['日', '一', '二', '三', '四', '五', '六'][date('w', strtotime($virtualLiveBeginnerSchedules['dayOfWeek']))];
                                            }
                                        }
                                    @endphp
                                    <span data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-html="true"
                                        title="{{ $tipTitle }}">
                                        <i class="far fa-clock"></i> 將在 {{ $lateTime }} 後開放進場
                                    </span>
                                </p>
                            </div>
                        </div>
                    </div>
                @endforeach
            @else
                沒有任何記錄！( ‘д‘⊂彡☆))Д´)
            @endif
        </div>
    </section>
    <section class="my-5">
        <h3>已結束</h3>
        @if (isset($virtualLives['over']) && count($virtualLives['over']) > 0)
            <div class="row">
                @foreach ($virtualLives['over'] as $overEvent)
                    <div class="col-sm-6 col-md-4 col-xl-3 mb-3">
                        <div class="card text-white bg-dark">
                            <h5 class="card-header" style="white-space: nowrap;text-overflow: ellipsis;overflow: hidden;">
                                {{ $overEvent['name'] }}</h5>
                            <img class="sk-banner"
                                srcset="{{ url('db/pjsk/images/ab/virtual_live/select/banner/' . $overEvent['assetbundleName'] . '/' . $overEvent['assetbundleName'] . '.png') }}">

                        </div>
                    </div>
                @endforeach
            </div>
        @else
            沒有任何記錄！( ‘д‘⊂彡☆))Д´)
        @endif
    </section>
@endsection

@section('javascript_end')
    <script>
        $(function() {
            $('[data-bs-toggle="tooltip"]').tooltip()
        })
    </script>
@endsection
