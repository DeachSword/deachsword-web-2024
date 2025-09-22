@extends('d4dj.app')

@section('title', $title ?? '成員列表')

@section('D4APP', 'Gacha List')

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
    @if ($coming)
        <section class="my-5">
            <h3>即將解放</h3>
            <div class="row g-2 row-cols-2 row-cols-sm-2 row-cols-md-2 row-cols-lg-3 row-cols-xl-4 align-items-stretch">
                @if ($coming)
                    @foreach ($coming as $cId => $cData)
                        <div class="col">
                            {!! $D4Helpers::GenerateGachaDiv($cData) !!}
                        </div>
                    @endforeach
                @else
                    沒有資料
                @endif
            </div>
        </section>
    @endif
    @if (isset($now) && count($now) > 0)
        <section class="">
            <h3>舉辦中</h3>
            <div class="row g-2 row-cols-2 row-cols-lg-4 row-cols-xxl-5 align-items-stretch">
                @foreach ($now as $cId => $cData)
                    <div class="col">
                        {!! $D4Helpers::GenerateGachaDiv($cData) !!}
                    </div>
                @endforeach
            </div>
        </section>
    @else
        沒有任何資料どこ━━━━(゜∀゜三゜∀゜)━━━━!!??
    @endif
    <section class="my-5">
        <h3>已結束</h3>
        <div class="row g-2 row-cols-auto align-items-stretch">
            @php
                $over2 = clone $over;
                $cat = collect(collect($over->getOptions())->get('query'))->get('cat');
                $cats = [
                    1 => __('d4dj.gacha.category.1'),
                    2 => __('d4dj.gacha.category.2'),
                    3 => __('d4dj.gacha.category.3'),
                    4 => __('d4dj.gacha.category.4'),
                    5 => __('d4dj.gacha.category.5'),
                    6 => __('d4dj.gacha.category.6'),
                    7 => __('d4dj.gacha.category.7'),
                ];
            @endphp
            @foreach ($cats as $_cat => $_catKey)
                <a href="{{ $over2->appends(['cat' => $_cat])->url($over->currentPage()) }}">
                    <div class="btn {{ $cat == $_cat ? 'btn-info' : 'btn-outline-info' }}">{{ $_catKey }}</div>
                </a>
            @endforeach
        </div>
        @if ($over)
            @include('objects._pagination', [
                'object' => $over,
            ])
            <div class="row g-2 row-cols-2 row-cols-sm-2 row-cols-md-2 row-cols-lg-3 row-cols-xl-4 align-items-stretch">
                @foreach ($over as $cId => $cData)
                    <div class="col">
                        {!! $D4Helpers::GenerateGachaDiv($cData) !!}
                    </div>
                @endforeach
            </div>
            @include('objects._pagination', [
                'object' => $over,
            ])
        @else
            沒有資料
        @endif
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
