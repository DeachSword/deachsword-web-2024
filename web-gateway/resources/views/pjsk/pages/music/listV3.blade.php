@extends('pjsk.layouts.app')

@section('title', $title ?? '成員列表')

@if (isset($APP_NAME))
    @section('PRSKAPP', $APP_NAME)
@endif

@section('CSS_SCDN')
    @parent

    <link rel="stylesheet" media="all" href="{{ unmix4GwAssetsSea('css/pjsk.music-list.css') }}"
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
        <section class="SekaiWorld">
            @if (isset($newlyMusics))
                <section>
                    <h3 class="SekaiSctTitle">新上架</h3>
                    <section id="SekaiNewMusics">
                        @foreach ($newlyMusics as $newlyMusic)
                            {!! $SekaiHelper->issueMusicByData($newlyMusic) !!}
                        @endforeach
                    </section>
                </section>
            @endif
        </section>
        @if (isset($limitedTimeMusics) && count($limitedTimeMusics) > 0)
            <section class="SekaiWorld">
                <h3 class="SekaiSctTitle">期間限定</h3>
                <section id="SekaiNewMusics">
                    @foreach ($limitedTimeMusics as $newlyMusic)
                        {!! $SekaiHelper->issueMusicByData($SekaiHelper->GetMusicDataById($newlyMusic['musicId'])) !!}
                    @endforeach
                </section>
            </section>
        @endif
        <section class="SekaiWorld">
            <h3 class="SekaiSctTitle">尚未釋出</h3>
            @if (isset($comeingMusics) && count($comeingMusics) > 0)
                <section id="SekaiNewMusics">
                    @foreach ($comeingMusics as $newlyMusic)
                        {!! $SekaiHelper->issueMusicByData($newlyMusic) !!}
                    @endforeach
                </section>
            @else
                <div class="text-center text-muted">
                    所有歌曲都已發布>w<
                </div>
            @endif
        </section>
        <section class="SekaiWorld">
            <h3 class="SekaiSctTitle">曲目統計</h3>
            <section id="SekaiMusicCounts">
                @php
                    $rc_musics = $SekaiHelper->GetReleasedMusics();
                    $rc_charts = $SekaiHelper->GetReleasedMusicCharts();
                @endphp
                <div>歌曲總計</div>
                <div></div>
                <div>{{ count($rc_musics) }}首</div>
                <div>{{ count($rc_charts['all']) }}個難度</div>
                @foreach (['ez' => 'EASY', 'nm' => 'NORMAL', 'hr' => 'HARD', 'ex' => 'EXCEPT', 'ma' => 'MASTER', 'apd' => 'APPEND'] as $d_k => $d_n)
                    @php
                        $min_diff_range = $rc_charts[$d_k]->min('playLevel');
                        $max_diff_range = $rc_charts[$d_k]->max('playLevel');
                    @endphp
                    <div>Lv.{{ $min_diff_range }}~Lv.{{ $max_diff_range }}</div>
                    <div>{{ $d_n }}</div>
                    <div></div>
                    <div>{{ count($rc_charts[$d_k]) }}(個)</div>
                @endforeach
            </section>
        </section>
        @php
            $groupByTags = $SekaiHelper::GetReleasedMusicsGroupByTag();
        @endphp
        @foreach ($groupByTags as $tag => $_musics)
            @continue($tag == 'all')
            <section class="SekaiWorld">
                <h3 class="SekaiSctTitle">{{ $SekaiHelper::GetUnitName($tag) }} ({{ count($_musics) }})</h3>
                
                @include('pjsk.objects._musicTable', [
                    'musics' => $_musics,
                ])
            </section>
        @endforeach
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
