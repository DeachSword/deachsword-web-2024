@extends('pjsk.layouts.app')

@section('title', $title ?? '未知的活動')
@section('subTitle', '世界區域角色對話')

@section('PRSKAPP', '世界區域角色對話')


@php
    // {"id":2458,"areaId":26,"scriptId":"as_ev_ensta_005","scenarioId":"areatalk_ev_ensta_005","isNextGrade":true,"characterIds":[289,912],"actionSetType":"limited","archiveDisplayType":"none","archivePublishedAt":1752390000000,"releaseConditionId":1
@endphp

@section('CONTENT_RAW')
    <section class="SekaiWorlds">
        <section class="SekaiWorld">
            <h1 class="text-center">{{ $title }}</h1>
        </section>
        <div class="js-react--pjsk-areas-talks"></div>
    </section>
@endsection


@section('javascript_end')

    @if (isset($jsonData4Js))
        <script id="json-areas-talks" type="application/json">
            {!! $jsonData4Js !!}
        </script>
    @endif
    <div class="d-none js-react-turbolinks--script" data-src="{!! unmix4GwAssetsSea('js/pjsk-areas-talks.js') !!}"></div>
@endsection

