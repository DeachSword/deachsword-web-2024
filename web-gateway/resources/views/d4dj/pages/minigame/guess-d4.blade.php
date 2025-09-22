@extends('d4dj.app')

@section('title', $title ?? '成員列表')
@section('subTitle', $subtitle ?? '活動排名')
@section('D4APP', 'MiniGame')

@section('CSS_SCDN')
@parent
@endsection

@section('content')
    <div id="app">
        {{$url}}
    </div>
@endsection

@section('javascript_end')
    @if (isset($jsonData4Js))
        <script id="json-card-list" type="application/json">
            {!! $jsonData4Js !!}
        </script>
    @endif
@endsection
