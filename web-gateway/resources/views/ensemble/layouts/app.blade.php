@php
    $subTitle = isset(View::getSections()['subTitle']) ? View::getSections()['subTitle'] . ' ' : '';
    $HTML_TITLE = View::getSections()['title'] . ' | ' . $subTitle . '神椿ヰ協奏 Database';
    $APP_NAME = isset(View::getSections()['ENSEMBLE_APP']) ? View::getSections()['ENSEMBLE_APP'] : $HTML_TITLE;

    $HTML_DESCRIPTION = isset(View::getSections()['description']) ? View::getSections()['description'] : '';

    $userId = -1;
    $avatar_url = '';
    $username = null;
    if (auth()->user()) {
        $userId = auth()
            ->user()
            ->getUserId();
        $avatar_url = auth()
            ->user()
            ->getAvatar();
        $username = auth()
            ->user()
            ->getName();
    }
    // $APP_NAME = $APP_NAME . ' | 神椿ヰ協奏';
@endphp
@section('title', $HTML_TITLE)
@section('subTitle', $subTitle)
@section('subTitlePrefix', '神椿ヰ協奏 Database')
@section('description', $HTML_DESCRIPTION)
@section('NAVBAR', 'ensemble.inc.navbar')

@section('CSS_SCDN')
    @parent
    
    <link rel="stylesheet" media="all" href="{{ unmix4GwAssetsSea('css/ensemble.css') }}" data-turbolinks-track="reload">
    <script src="{{ unmix4GwAssetsSea('js/ensemble.js') }}" data-turbolinks-track="reload"></script>
@endsection

@section('CONTENT_RAW')
<section id="ヰ" class="・・ ・ー・・ ーーー ・・・ー ・ ー・ーー ーーー ・・ー">
    @yield('ヰ')
</section>
@endsection

@section('APP_LEGY', '神椿ヰ協奏')
@section('APP_NAME', $APP_NAME)

@section('EXT_MESSAGE')
    <div class="alert alert-info mx-auto px-4">
        本資料庫僅紀錄至 <b>2024-11-27 09:08:39</b><br />
        使用的API目前已開源至Github。
    </div>
@endsection

@extends('layouts.app')
