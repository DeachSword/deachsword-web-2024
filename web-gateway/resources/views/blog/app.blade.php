@php
    $subTitle = isset(View::getSections()['subTitle']) ? View::getSections()['subTitle'] : '';
    $subTitlePrefix = isset(View::getSections()['subTitlePrefix']) ? View::getSections()['subTitlePrefix'] : 'Blog';
    $HTML_TITLE = isset(View::getSections()['title']) ? View::getSections()['title'] : 'Home';
    $APP_NAME = isset(View::getSections()['BLOG_APP']) ? View::getSections()['BLOG_APP'] : $HTML_TITLE;
    $HTML_DESCRIPTION = isset(View::getSections()['description']) ? View::getSections()['description'] : "DeachSword 部落格";

    $APP_NAME = $APP_NAME . ' | Blog';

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
@endphp

@section('CSS_SCDN')
@parent
    <link rel="stylesheet" media="all" href="{{ unmix4GwAssetsSea('css/blog-ext.css') }}" data-turbolinks-track="reload">
@endsection

@section('title', $HTML_TITLE)
@section('subTitle', $subTitle)
@section('subTitlePrefix', $subTitlePrefix)
@section('description', $HTML_DESCRIPTION)
@section('APP_NAME', $APP_NAME)
@section('NAVBAR', 'blog.navbar')

@section('APP_LEGY', 'BLOG')

@extends('layouts.app')
