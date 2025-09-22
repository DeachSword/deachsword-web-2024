@php
    $subTitle = isset(View::getSections()['subTitle']) ? View::getSections()['subTitle'] : '';
    $subTitlePrefix = isset(View::getSections()['subTitlePrefix']) ? View::getSections()['subTitlePrefix'] : __('d4dj.web--prefix');
    $HTML_TITLE = isset(View::getSections()['title']) ? View::getSections()['title'] : 'Home';
    $APP_NAME = isset(View::getSections()['D4APP']) ? View::getSections()['D4APP'] : $HTML_TITLE;
    $HTML_ICON_URL = isset(View::getSections()['image_url']) ? View::getSections()['image_url'] : base_url() . '/db/d4dj/images/ab/chara_ficon/22.png';
    $HTML_DESCRIPTION = isset(View::getSections()['description']) ? View::getSections()['description'] : __('d4dj.web--desc');
    $REGION = strtoupper(request()->route('region'));

    $APP_NAME = $APP_NAME . ' | D4DJ [' . $REGION . ']';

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
    //$udp = new app\Transformers\UserCompactTransformer();
    //$userData = json_encode($udp->transform(auth()->user()));
@endphp

@section('CSS_SCDN')
    @parent
    
    <link rel="stylesheet" media="all" href="{{ unmix4GwAssetsSea('css/d4dj.css') }}" data-turbolinks-track="reload">
@endsection

@section('title', $HTML_TITLE)
@section('subTitle', $subTitle)
@section('subTitlePrefix', $subTitlePrefix)
@section('description', $HTML_DESCRIPTION)
@section('APP_NAME', $APP_NAME)
@section('image_url', $HTML_ICON_URL)
@section('NAVBAR', 'd4dj.navbar')

@section('APP_LEGY', 'D4DJ')

@extends('layouts.app')
