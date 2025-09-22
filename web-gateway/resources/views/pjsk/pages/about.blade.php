@extends('pjsk.layouts.app')

@section('title', 'About')
@section('PRSKAPP', '關於')

@section('content')
<h1>{{$title}}</h1>
<section class="mt-5">
    此資料庫是由熱情的粉絲所製作, 最愛的團體是 25點 >w<
        <br/>
    現階段礙於種種限制, 還無法做的很完善 <br/>
    目前也正在製作SINoALICE資料庫的Discord Bot, 常常搞混這三種語言的寫法(php, python, go) <br/>
    當然希望能夠快點正式上線, 還請多指教 <br/>
    <br/>
    若有任何問題, 請透過<a href="https://www.facebook.com/DeachSword.tw">facebook</a>專頁連絡小編
</section>
@endsection