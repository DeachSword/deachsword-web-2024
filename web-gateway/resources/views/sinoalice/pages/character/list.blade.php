@extends('sinoalice.app')

@section('title', $title ?? '成員列表')
@section('SOAPP', 'Chara List')

@section('CSS_SCDN')
@parent
    <script src="https://cdn.tailwindcss.com" data-turbolinks-track="reload"></script>
    <script>
        tailwind.config = {
            important: "#app",
        }
    </script>
@endsection

@section('content')
    <div id="app">
        <div class="container px-0">
            <div class="flex flex-col gap-4">
                <h1 class="text-2xl font-bold text-center">{{ $title }}</h1>
                <div class="js-react--character-list"></div>
            </div>
        </div>
    </div>
@endsection

@section('javascript_end')
    @if (isset($jsonData4Js))
        <script id="json-character-list" type="application/json">
            {!! $jsonData4Js !!}
        </script>

        <div class="d-none js-react-turbolinks--script" data-src="{!! unmix4GwAssetsSea('js/soa-character-list.js') !!}"></div>
    @endif
@endsection
