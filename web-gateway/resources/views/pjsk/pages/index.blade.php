@extends('pjsk.layouts.app')

@section('title', $title ?? '活動列表')
@section('PRSKAPP', '主頁')

@inject('SekaiHelper', 'App\Models\pjsk\SekaiHelper')

@section('CSS_SCDN')
    @parent
    <link rel="stylesheet" media="all" href="{{ unmix4GwAssetsSea('css/pjsk--home.css') }}" data-turbolinks-track="reload">
@endsection

@section('CONTENT_RAW')
    <section class="SekaiWorlds">
        <section class="SekaiWorld">
            <div class="text-center">
                <h1>{{ $title }}</h1>
            </div>
            <div class="alert alert-danger px-4">
                @inject('SekaiPackHelper', 'App\Models\pjsk\PackFormatters\SekaiPackHelper')
                當前Mst使用的資料轉換器版本為 <span class="px-1 text-bold bg-danger text-white">{{ $SekaiPackHelper::VERSION }}</span>
                <br>
                你可以在<a href="https://github.com/DeachSword/SekaiPackFormatters" target="_blank">Github</a>上查看當前進度<br>
            </div>
            @if (isset($noti))
                <section id="SekaiWebNews" class="alert alert-primary" role="alert">
                    @php
                        $newNoti = end($noti);
                        $newNotiDate = key($noti);
                    @endphp
                    <p>{!! $newNoti !!}</p>
                    <hr>
                    <p class="mb-0 text-end">{{ $newNotiDate }}</p>
                </section>
            @endif
            <section id="SekaiEvents">
                <section id="SekaiNowEvent">
                    <h3>近期活動</h3>
                    <div>
                        @if (isset($events['now']) && count($events['now']) > 0)
                            @foreach ($events['now'] as $event)
                                {!! $SekaiHelper->issuEventDivByData($event) !!}
                            @endforeach
                        @else
                            沒有資料(ｏﾟﾛﾟ)┌┛Σ(ﾉ´*ω*`)ﾉ
                        @endif
                    </div>
                </section>
                <section id="SekaiPrevEvent">
                    <h3>上期活動</h3>
                    <div>
                        @if (isset($events['over']) && count($events['over']) > 0)
                            @foreach ($events['over'] as $event)
                                @if ($loop->last)
                                    {!! $SekaiHelper->issuEventDivByData($event) !!}
                                @endif
                            @endforeach
                        @else
                            沒有資料(ｏﾟﾛﾟ)┌┛Σ(ﾉ´*ω*`)ﾉ
                        @endif
                    </div>
                </section>
                <section id="SekaiNextEvent">
                    <h3>下期活動</h3>
                    <div>
                        @if (isset($events['coming']) && count($events['coming']) > 0)
                            @foreach ($events['coming'] as $event)
                                @if ($loop->first)
                                    {!! $SekaiHelper->issuEventDivByData($event) !!}
                                @endif
                            @endforeach
                        @else
                            沒有資料(ｏﾟﾛﾟ)┌┛Σ(ﾉ´*ω*`)ﾉ
                        @endif
                    </div>
                </section>

            </section>
            <section class="">
                <h3>新增歌曲</h3>
                <div class="">
                    @if (count($musics) > 0)
                        <div class="SekaiCommonList">
                            @foreach ($musics as $_music)
                                @if ($loop->index < 4)
                                        {!! $SekaiHelper->issueMusicByData($_music) !!}
                                @endif
                            @endforeach
                        </div>
                    @else
                        所有歌曲都已發布>w< @endif
                </div>
            </section>
            <section class="">
                <h3>招募</h3>
                <div class="">
                    @if (isset($gachas) && count($gachas) > 0)
                        <div class="SekaiCommonList">
                            @foreach ($gachas as $_gacha)
                                @if ($loop->index < 40)
                                    {!! $SekaiHelper->issueGachaDivByData($_gacha) !!}
                                @endif
                            @endforeach
                        </div>
                    @else
                        所有歌曲都已發布>w< @endif
                </div>
            </section>
            @if (isset($noti))
                <div class="alert alert-info text-left" role="alert">
                    <h4 class="alert-heading">Update Logs</h4>
                    <p style="max-height: 380px; overflow-y: auto">
                        @foreach ($noti as $noti_d => $noti_m)
                            {{ $noti_d }}: {!! $noti_m !!}<br />
                        @endforeach
                    </p>
                    <p class="text-end">{{ key($noti) }}</p>
                </div>
            @endif
        </section>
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
