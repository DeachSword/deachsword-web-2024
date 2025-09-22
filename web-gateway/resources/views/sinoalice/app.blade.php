@php
    $subTitle = isset(View::getSections()['subTitle']) ? View::getSections()['subTitle'] : '';
    $subTitlePrefix = isset(View::getSections()['subTitlePrefix']) ? View::getSections()['subTitlePrefix'] : 'SINoALICE ' . strtoupper(request()->region) . ' Database';
    $HTML_TITLE = isset(View::getSections()['title']) ? View::getSections()['title'] : 'Home';
    $APP_NAME = isset(View::getSections()['SOAPP']) ? View::getSections()['SOAPP'] : $HTML_TITLE;
    $HTML_ICON_URL = isset(View::getSections()['image_url']) ? View::getSections()['image_url'] : base_url() . '/db/sinoalice/jp/images/ab/character/685/685.png';
    $HTML_DESCRIPTION = isset(View::getSections()['description']) ? View::getSections()['description'] : '《SINoALICE 死亡愛麗絲》資料庫';

    $APP_NAME = $APP_NAME . ' | SINoALICE [' . strtoupper(request()->region) . ']';
@endphp

@section('title', $HTML_TITLE)
@section('subTitle', $subTitle)
@section('subTitlePrefix', $subTitlePrefix)
@section('description', $HTML_DESCRIPTION)
@section('APP_NAME', $APP_NAME)
@section('image_url', $HTML_ICON_URL)
@section('NAVBAR', 'sinoalice.navbar')


@section('APP_LEGY', 'SINoALICE')

@extends('layouts.app')
