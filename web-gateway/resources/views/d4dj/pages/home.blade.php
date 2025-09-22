@extends('d4dj.app')

@section('title', $title ?? '成員列表')

@if (isset($APP_NAME))
    @section('APP_NAME', $APP_NAME)
@endif


@section('content')
    <div class="text-center">
        <h1>{{ $title }}</h1>
    </div>
    @inject('D4Helpers', 'App\Models\D4DJ\D4Helpers')
    <section>
        <h3>{{ __('d4dj.home_event_title') }}</h3>
        <div class="ms-4 mb-5">
            @if (isset($eventInfo))
                <div class="my-3 row g-0 row-cols-1">
                    @if (isset($eventInfo['now']))
                        @foreach ($eventInfo['now'] as $nowEvent)
                            <a href="{{ route('db.d4dj.web.event.rankings', ['region' => request()->region, 'eventId' => $nowEvent[0]]) }}"
                                class="a-wrap">
                                {!! $D4Helpers::GenerateEventBannerDiv($nowEvent, true) !!}
                            </a>
                        @endforeach
                    @else
                        {{ __('d4dj.home_event_nonext') }}
                    @endif
                </div>
                <div class="row row-cols-1 row-cols-lg-2">
                    <div class="col">
                        <h4>{{ __('d4dj.home_event_prev') }}</h4>
                        @if (isset($eventInfo['prev']))
                            <a href="{{ route('db.d4dj.web.event.rankings', ['region' => request()->region, 'eventId' => $eventInfo['prev'][0]]) }}"
                                class="a-wrap">
                                {!! $D4Helpers::GenerateEventBannerDiv($eventInfo['prev']) !!}
                            </a>
                        @else
                            {{ __('d4dj.home_event_nodata') }}
                        @endif
                    </div>
                    <div class="col">
                        <h4>{{ __('d4dj.home_event_next') }}</h4>
                        @if (isset($eventInfo['next']))
                            {!! $D4Helpers::GenerateEventBannerDiv($eventInfo['next']) !!}
                        @else
                            {{ __('d4dj.home_event_nodata') }}
                        @endif
                    </div>
                </div>
            @else
                {{ __('d4dj.home_nodata') }}
            @endif
        </div>
        <h3>{{ __('d4dj.home_card_title') }}</h3>
        <div class="ms-4 mb-5">
            <h4>{{ __('d4dj.home_card_coming') }}</h4>
            <div
                class="m-3 row g-1 row-cols-2 row-cols-sm-2 row-cols-md-2 row-cols-lg-3 row-cols-xl-4 row-cols-xxl-5 align-items-stretch">
                @if (isset($memberInfo) & isset($memberInfo['coming']) && count($memberInfo['coming']) > 0)
                    @foreach ($memberInfo['coming'] as $cData)
                        @break($loop->index == 5)
                        <div class="col">
                            {!! $D4Helpers::GenerateCardDiv($cData, true, false) !!}
                        </div>
                    @endforeach
                @else
                    {{ __('d4dj.home_card_nodata') }}
                @endif
            </div>
        </div>
        <h3>{{ __('d4dj.home_music_title') }}</h3>
        <div class="ms-4 mb-5">
            <h4>{{ __('d4dj.home_music_coming') }}</h4>
            <div
                class="m-3 row g-1 row-cols-2 row-cols-sm-2 row-cols-md-2 row-cols-lg-3 row-cols-xl-4 row-cols-xxl-5 align-items-stretch">
                @if (isset($musicInfo['coming']) && count($musicInfo['coming']) > 0)
                    @foreach ($musicInfo['coming'] as $_music)
                        @break($loop->index == 5)
                        <div class="col">
                            {!! $D4Helpers::GenerateMusicDiv($_music) !!}
                        </div>
                    @endforeach
                @else
                    {{ __('d4dj.home_music_nodata') }}
                @endif
            </div>
        </div>
        <h3>{{ __('d4dj.home_loginbonus_title') }}</h3>
        <div class="ms-4 mb-5">
            <h4>{{ __('d4dj.home_loginbonus_coming') }}</h4>
            <div class="m-3">
                @if (isset($loginBonusInfo['coming']) && count($loginBonusInfo['coming']) > 0)
                    {!! $D4Helpers::IssueLoginBonusBanner($loginBonusInfo['coming']) !!}
                @else
                    {{ __('d4dj.home_loginbonus_coming_nodata') }}
                @endif
            </div>
            <h4>{{ __('d4dj.home_loginbonus_now') }}</h4>
            <div class="m-3">
                @if (isset($loginBonusInfo['now']) && count($loginBonusInfo['now']) > 0)
                    {!! $D4Helpers::IssueLoginBonusBanner($loginBonusInfo['now']) !!}
                @else
                    {{ __('d4dj.home_loginbonus_now_nodata') }}
                @endif
            </div>
        </div>
        <h3>{{ __('d4dj.home_updated_log_title') }}</h3>
        <div class="ms-4 mb-5">
            <div class="alert alert-primary">
                @if (isset($updatedLog))
                    @foreach ($updatedLog as $t => $log)
                        <span class="d-block">{{ $t }}: {{ $log }}</span>
                    @endforeach
                @else
                {{ __('d4dj.home_nodata') }}
                @endif
            </div>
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
