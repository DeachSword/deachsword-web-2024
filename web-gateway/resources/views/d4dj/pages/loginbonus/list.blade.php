@extends('d4dj.app')

@section('title', $title ?? '成員列表')

@if (isset($APP_NAME))
    @section('APP_NAME', $APP_NAME)
@endif

@section('javascript_headers')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/clusterize.js/0.18.0/clusterize.css"
        integrity="sha512-EhS3ScT4pPbaBKduk1uogfaKwFP9LzodMlLzRMapRqJrhoOV6K/s6FMb00JlinE0xVUMVDS6BazFaUnlbIKXEw=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/clusterize.js/0.18.0/clusterize.min.js"
        integrity="sha512-J9kWigtolF+Ur3ozrZwj18sLPTeAFNiwLxFHaXtmjKao7MZ1g3UWnTn8y1ChS48V2JM7ErQV2r1uMeMaplN+EA=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="/web/js/bootstrap-notify.js"></script>
    <script src="/web/js/jquery.subscribe.js"></script>
@endsection


@section('content')
    <div class="text-center">
        <h1>{{ $title }}</h1>
    </div>
    @inject('D4Helpers', 'App\Models\D4DJ\D4Helpers')
    <section class="my-5">
        <h3>即將解放</h3>
        <div class="m-3">
            @if ($coming)
                {!! $D4Helpers::IssueLoginBonusBanner($coming) !!}
            @else
                沒有資料
            @endif
        </div>
    </section>
    @if (isset($now) && count($now) > 0)
        <h3>舉辦中</h3>
        <section class="my-5">
            <div id="cards-filter-tool"></div>
            <div class="m-3">
                {!! $D4Helpers::IssueLoginBonusBanner($now) !!}
            </div>
        </section>
    @else
        沒有任何資料どこ━━━━(゜∀゜三゜∀゜)━━━━!!??
    @endif
    <section class="my-5">
        <h3>已結束</h3>
        <div class="m-3">
            @if ($over)
                {!! $D4Helpers::IssueLoginBonusBanner($over) !!}
            @else
                沒有資料
            @endif
        </div>
    </section>
@endsection

@section('javascript_end')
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

@endsection
