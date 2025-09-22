@extends('d4dj.app')

@section('title', $title ?? '成員列表')
@section('subTitle', $subtitle ?? '活動排名')

@section('D4APP', 'Card Detail')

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
    @if (isset($card))
        @inject('D4Helpers', 'App\Models\D4DJ\D4Helpers')
        @php
            $CARD_SER = $D4Helpers::GetSerializationData('card_master', $card);
        @endphp
        <section class="my-5">
            <div class="m-3">
                <div class="row g-0 justify-content-around">
                    <div class="col-12 col-lg-10 col-xxl-6">
                        <div class="row g-0">
                            <div class="col-6">
                                <div class="card bg-dark">
                                    {!! $D4Helpers::IssueCardIcon($card, 3, 0, 1, 0, 1, 0, false) !!}
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="card bg-dark">
                                    {!! $D4Helpers::IssueCardIcon($card, 1, 0, 1, 0, 1, 1, false) !!}
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-lg-10 col-xxl-6">
                        <div class="card bg-dark">
                            {!! $D4Helpers::IssueCardIcon($card, 1, 0, 1, 0, 1, 2, false) !!}
                        </div>
                    </div>
                </div>
            </div>
            <div class="m-3">
                <div class="row g-0 justify-content-center">
                    <div class="col col-3" id='card-detail--div-lv'>
                        {{ __('d4dj.card-detail_lv') }}: <span id="card-detail--display-lv"
                            class="js-react--card-detail--display-lv">1</span>
                    </div>
                    <div class="col col-9" id='card-detail--div-lv_range'>
                        <div id="card-detail--display-lv_range" class="js-react--card-detail--display-lv_range"></div>
                    </div>
                    <div class="col col-12 col-xl-9">
                        <div id="card-detail--div-ext_lv" class="js-react--card-detail--div-ext_lv"></div>
                    </div>
                </div>
                <div class="row g-2 align-items-stretch">
                    <div class="col col-12 col-lg-4">
                        <div id="card-detail--div-ability" class="h-100 js-react--card-detail--div-ability"></div>
                    </div>
                    <div class="col col-12 col-lg-8">
                        <div id="card-detail--div-skill" class="h-100 js-react--card-detail--div-skill"></div>
                    </div>
                </div>
                <div class="my-3 js-react--card-detail--div-main" id="card-detail--div-main"></div>
            </div>
        </section>
    @else
        這裡沒有任何資料ρ(・ω・、)
    @endif
@endsection

@section('javascript_end')
    @if (isset($jsonData4Js))
        <script id="json-card-detail" type="application/json">
            {!! $jsonData4Js !!}
        </script>
    @endif

    <script>
        $(function() {
            var fixedScrollSpy = function(el) {
                var scrollSpy = bootstrap.ScrollSpy.getInstance(el)
                var dataSpyList = [].slice.call(document.querySelectorAll('[data-bs-spy="scroll"]'))
                if (dataSpyList) {
                    dataSpyList.forEach(function(dataSpyEl) {
                        var _ins = bootstrap.ScrollSpy.getInstance(dataSpyEl);
                        if (_ins) {
                            _ins.refresh()
                        }

                    })
                }

            }
            var lazyLoadInstance = new LazyLoad({
                // Your custom settings go here
                callback_loaded: fixedScrollSpy
            });

            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
            var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl)
            })
        })
    </script>

    <div class="d-none js-react-turbolinks--script" data-src="{{ unmix4GwAssetsSea('js/d4dj-cards-detail.js') }}"></div>
@endsection
