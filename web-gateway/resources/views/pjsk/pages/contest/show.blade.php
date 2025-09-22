@extends('pjsk.layouts.app')

@section('title', $title ?? '未知的活動')
@section('subTitle', '投票')

@if (isset($imageUrl))
    @section('image_url', $imageUrl)
@endif

@section('PRSKAPP', '人氣投票')


@section('CONTENT_RAW')
    <section class="SekaiWorlds">
        <section class="SekaiWorld">
            <h1 class="text-center">{{ $title }}</h1>

            @if (!empty($cover))
                <div>
                    <img data-src="{{ $cover }}" class="lazy" style="width: 75%; margin: 0 auto;     max-width: fit-content;" alt>
                </div>
            @endif
            <p>{!! nl2br($desc) !!}</p>
            @if ($countdown != null)
                <div class='js-react--countdownTimer' data-deadline='{{ $countdown }}'></div>
            @endif
        </section>
        @if (isset($data) && false)
            <section class="SekaiWorld">
                {{ $data['wave_name'] }}
                <div class="SekaiCommonList">
                    @foreach ($data['enemys'] as $enemy)
                        <div>
                            <div>
                                @if (!empty($enemy['refs']))
                                    <a href="{{ $enemy['refs'] }}">
                                        {{ $enemy['name'] }}
                                    </a>
                                @else
                                    {{ $enemy['name'] }}
                                @endif
                            </div>
                            <div>
                                <img class="SekaiBanner lazy" data-src=" {{ $enemy['pic'] }}" alt>
                            </div>
                            <div>
                                {{ $enemy['desc'] }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </section>
    <div class="js-react--pjsk-contests" data-src="sekai-stage-{{ $ssid ?? '0' }}"></div>
    <script id="sekai-stage-{{$ssid ?? '0'}}" type="application/json">
        @if (isset($jsonData4Js))
            {!! $jsonData4Js !!}
        @endif
    </script>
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
    <div class="d-none js-react-turbolinks--script" data-src="{!! unmix4GwAssetsSea('js/pjsk-contests.js') !!}"></div>
@endsection
