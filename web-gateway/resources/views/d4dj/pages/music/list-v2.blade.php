@extends('d4dj.app')

@section('title', $title ?? '成員列表')

@if (isset($APP_NAME))
    @section('APP_NAME', $APP_NAME)
@endif

@section('javascript_headers')
    <script src="/web/js/bootstrap-notify.js"></script>
    <script src="/web/js/jquery.subscribe.js"></script>
@endsection

@section('CSS_SCDN')
    @parent
    
    <link rel="stylesheet" media="all" href="{{ unmix4GwAssetsSea('css/d4dj--music-list.css') }}" data-turbolinks-track="reload">
@endsection

@section('content')
    <div id="app">
        <div class="text-center">
            <h1>{{ $title }}</h1>
        </div>
        <div class="js-react--music-list-v2 D4DJ"></div>
        
        <div id="main-player" class="d-none" data-turbolinks-permanent>
            <div class="js-audio--main"></div>
        </div>
    </div>
@endsection

@section('javascript_end')
    @if (isset($jsonData4Js))
        <script id="json-music-list-v2" type="application/json">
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

    <div class="d-none js-react-turbolinks--script" data-src="{{ unmix4GwAssetsSea('js/d4dj-music-list-v2.js') }}"></div>
@endsection
