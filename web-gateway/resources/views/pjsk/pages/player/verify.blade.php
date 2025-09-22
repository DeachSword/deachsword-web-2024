@extends('pjsk.layouts.app')

@section('title', $title ?? '驗證系統')

@section('PRSKAPP', '玩家驗證')

@section('javascript_headers')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/clusterize.js/0.18.0/clusterize.css" integrity="sha512-EhS3ScT4pPbaBKduk1uogfaKwFP9LzodMlLzRMapRqJrhoOV6K/s6FMb00JlinE0xVUMVDS6BazFaUnlbIKXEw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/clusterize.js/0.18.0/clusterize.min.js" integrity="sha512-J9kWigtolF+Ur3ozrZwj18sLPTeAFNiwLxFHaXtmjKao7MZ1g3UWnTn8y1ChS48V2JM7ErQV2r1uMeMaplN+EA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
@endsection

@section('content')
    <div class="text-center">
        <h1>{{$title}}</h1>
    </div>
    <section class="my-5">
        @switch($status)
            @case(-1)
                請先進行<a href="/serverbot/sso">登入本站</a>才可驗證玩家資料
                @break
            @case(0)
                <form method="POST">
                    歡迎來到驗證系統 <br />
                    有些資料較為隱私, 故我們會要求使用者進行驗證, 以確保您是"玩家" <br />
                    <hr>
                    {{ csrf_field() }}
                    首先, 請您在下方輸入您的<b>玩家ID</b>, 您可以在個人頁面上找到它 <br />
                    <div class="input-group mb-3">
                        <span class="input-group-text">玩家ID</span>
                        <input type="text" class="form-control" placeholder="7014....." name="userId">
                    </div>
                    當您輸入完後, 請點擊下方的驗證按鈕 <br />

                    <button type="submit" class="btn btn-primary">驗證</button>
                </form>
                @break
            @case(1)
                <form method="POST">
                    現在, 您需要複製以下驗證碼, 並將它設為您的留言(個人頁面上的留言)
                    {{ csrf_field() }}
                    <div class="input-group mb-3">
                        <span class="input-group-text">驗證碼</span>
                        <input type="hidden" class="form-control" value="{{ $userId }}" name="userId">
                        <input type="text" class="form-control" value="{{ $verifier }}" name="verifier" disabled>
                    </div>
                    當您更新完留言後, 請點擊下方的驗證按鈕 <br />
                    <p class="my-3">
                        ※您的留言必須完全是驗證碼, 請確保前後並<span class="text-danger">沒有任何空格</span> <br />
                        ※您可能需要等待約 <span class="text-danger">1小時</span> 才可檢查驗證 <br />
                        ※驗證完畢後, 即可刪除留言中的驗證碼 <br />
                    </p>
                    <button type="submit" class="btn btn-primary">檢查驗證</button>
                </form>
                @break
            @case(20)
                <p class="text-center">
                    恭喜您, 你已經驗證完畢囉( ^ω^) <br /> <br />
                    ※請記得刪除留言中的驗證碼唷
                </p>
                @break
            @default
                目前暫未開放
        @endswitch
    </section>
@endsection

@section('javascript_end')
    <script>
        $(function () {
            var lazyLoadInstance = new LazyLoad({
                // Your custom settings go here
            });
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
            var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
            })
        })
    </script>
@endsection