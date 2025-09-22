@extends('d4dj.app')

@section('title', $title ?? '成員列表')

@section('D4APP', 'Event List')

@section('content')
    @inject('D4Helpers', 'App\Models\D4DJ\D4Helpers')
    <div class="text-center">
        <h1>{{ $title }}</h1>
    </div>
    <section>
        {!! $D4Helpers::issueGlobalEventInfoDiv() !!}
    </section>
    <section>
        <h3>{{ __('d4dj.event-list_now') }}</h3>
        @if (isset($now) && count($now) > 0)
            <div class="row g-0 row-cols-1">
                @foreach ($now as $cId => $cData)
                    <div class="col">
                        <a href="{{ route('db.d4dj.web.event.rankings', ['region' => request()->region, 'eventId' => $cData[0]]) }}"
                            class="a-wrap">
                            {!! $D4Helpers::GenerateEventBannerDiv($cData, true) !!}
                        </a>
                    </div>
                @endforeach
            </div>
        @else
            {{ __('d4dj.event-list_no-event') }}
        @endif
    </section>
    <section>
        <h3>{{ __('d4dj.event-list_coming') }}</h3>
        @if (isset($coming) && count($coming) > 0)
            @inject('D4Helpers', 'App\Models\D4DJ\D4Helpers')
            <div class="row g-2 row-cols-auto row-cols-lg-2">
                @foreach ($coming as $cId => $cData)
                    <div class="col">
                        {!! $D4Helpers::GenerateEventBannerDiv($cData, true) !!}
                    </div>
                @endforeach
            </div>
        @else
            {{ __('d4dj.event-list_no-event') }}
        @endif
    </section>
    <section>
        <h3>{{ __('d4dj.event-list_over') }}</h3>
        @if (isset($over) && count($over) > 0)
            @inject('D4Helpers', 'App\Models\D4DJ\D4Helpers')
            <div class="row g-2 row-cols-1 row-cols-lg-2">
                @foreach ($over as $cId => $cData)
                    <div class="col">
                        <a href="{{ route('db.d4dj.web.event.rankings', ['region' => request()->region, 'eventId' => $cData[0]]) }}"
                            class="a-wrap h-100">
                            {!! $D4Helpers::GenerateEventBannerDiv($cData) !!}
                        </a>
                    </div>
                @endforeach
            </div>
        @else
            {{ __('d4dj.event-list_no-event') }}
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
