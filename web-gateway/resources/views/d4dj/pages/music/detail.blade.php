@extends('d4dj.app')

@section('title', $title ?? '成員列表')
@section('subTitle', $subtitle ?? '活動排名')

@section('D4APP', 'Music Detail')

@section('CSS_SCDN')
    @parent
    <link rel="stylesheet" media="all" href="{{ unmix4GwAssetsSea('css/d4dj--music-detail.css') }}"
        data-turbolinks-track="reload">
@endsection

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
    <section class="D4DJ">
        <section class="D4FLOW">
            <div class="text-center">
                <h1>{{ $title }}</h1>
            </div>
            @if (isset($music))
                @inject('D4Helpers', 'App\Models\D4DJ\D4Helpers')
                <div class="js-react--music-detail D4DJ"></div>
            @else
                這裡沒有任何資料ρ(・ω・、)
            @endif
            <div id="main-player" class="d-none" data-turbolinks-permanent>
                <div class="js-audio--main"></div>
            </div>
        </section>
    </section>
@endsection

@section('javascript_end')
    @if (isset($jsonData4Js))
        <script id="json-music-detail" type="application/json">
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

    <div class="d-none js-react-turbolinks--script" data-src="{{ unmix4GwAssetsSea('js/d4dj-music-detail.js') }}"></div>
@endsection
