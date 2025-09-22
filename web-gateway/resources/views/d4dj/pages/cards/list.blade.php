@extends('d4dj.app')

@section('title', $title ?? '成員列表')

@if (isset($APP_NAME))
    @section('APP_NAME', $APP_NAME)
@endif

@section('javascript_headers')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/clusterize.js/0.18.0/clusterize.css"
        integrity="sha512-EhS3ScT4pPbaBKduk1uogfaKwFP9LzodMlLzRMapRqJrhoOV6K/s6FMb00JlinE0xVUMVDS6BazFaUnlbIKXEw=="
        crossorigin="anonymous"
        referrerpolicy="no-referrer" />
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
        <h3>{{ __('d4dj.card-list_coming') }}</h3>
        <div class="m-3 row g-1 row-cols-2 row-cols-sm-2 row-cols-md-2 row-cols-lg-3 row-cols-xl-4 align-items-stretch">
            @if ($coming)
                @foreach ($coming as $cId => $cData)
                    <div class="col">
                        {!! $D4Helpers::GenerateCardDiv($cData, true, false) !!}
                    </div>
                @endforeach
            @else
                {{ __('d4dj.card-list_no-data') }}
            @endif
        </div>
    </section>
    @if (isset($now) && count($now) > 0)
        <section class="my-5">
            <div id="cards-filter-tool" class="js-react--card-list_filter_tool"></div>
            <div
                class="card-list--div-card_list my-3 row g-2 row-cols-2 row-cols-sm-2 row-cols-md-3 row-cols-xl-4 row-cols-xxl-5 align-items-stretch">
                @foreach ($now as $cId => $cData)
                    <div class="col">
                        {!! $D4Helpers::GenerateCardDiv($cData) !!}
                    </div>
                @endforeach
            </div>
        </section>
    @else
        @if (isset($jsonData4Js))
            <section class="my-5">
                <div class="card-list--div-filter_tool js-react--card-list_filter_tool"></div>
                <div class="card-list--div-cards_list"></div>
                <div id="card-list--div-main">
                </div>
            </section>
        @else
            沒有任何資料どこ━━━━(゜∀゜三゜∀゜)━━━━!!??
        @endif
    @endif
@endsection

@section('javascript_end')

    @if (isset($jsonData4Js))
        <script id="json-card-list" type="application/json">
            {!! $jsonData4Js !!}
        </script>
    @endif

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

    <div class="d-none js-react-turbolinks--script" data-src="{{ unmix4GwAssetsSea('js/d4dj-cards-list.js') }}"></div>
@endsection
