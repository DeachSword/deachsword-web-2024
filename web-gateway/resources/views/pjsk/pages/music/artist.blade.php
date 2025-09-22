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
        @if(isset($musicArtist))
            <section class="SekaiWorld">
                @php
                    $rc_musics = collect($SekaiHelper->GetReleasedMusics())->where('creatorArtistId', $musicArtist['id']);
                @endphp
                
                @include('pjsk.objects._musicTable', [
                    'musics' => $rc_musics,
                ])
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
