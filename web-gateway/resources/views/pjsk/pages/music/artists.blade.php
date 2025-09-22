@extends('pjsk.layouts.app')

@section('title', $title ?? '成員列表')

@if (isset($APP_NAME))
    @section('PRSKAPP', $APP_NAME)
@endif
@if (isset($subTitle))
    @section('subTitle', $subTitle)
@endif

@section('CSS_SCDN')
    @parent

@endsection

@inject('SekaiHelper', 'App\Models\pjsk\SekaiHelper')
@inject('ProjectSekai', 'App\Models\pjsk\ProjectSekai')

@section('CONTENT_RAW')
    <section class="SekaiWorlds">
        <section class="SekaiWorld">
            <div class="text-center">
                <h1>{{ $title }}</h1>
            </div>
        </section>
        <section class="SekaiWorld">
            @php
                $musicArtists = $ProjectSekai::getMasterData('musicArtists');
                $rc_musics = collect($SekaiHelper->GetReleasedMusics())->groupBy('creatorArtistId');
            @endphp
            <section class="FillTheWorld">
                <table class="SekaiTable">
                    <thead>
                        <tr>
                            <th class="SekaiSetting:main SekaiSetting:ts">藝術家</th>
                            <th>創作譜面</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($musicArtists as $_musicArtist)
                            <tr>
                                <td class="SekaiSetting:ts">
                                    <a href="{{ route('db.pjsk.music.artist', [
                                        'creatorArtistId' => $_musicArtist['id']
                                    ]) }}">
                                        {!! $_musicArtist['name'] !!}
                                    </a>
                                </td>
                                <td>
                                    @php
                                        $_count = 0;
                                        $musics = $rc_musics->get($_musicArtist['id']);
                                        if ($musics != null) {
                                            $_count = $musics->count();
                                        }
                                    @endphp
                                    {{ $_count }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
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
