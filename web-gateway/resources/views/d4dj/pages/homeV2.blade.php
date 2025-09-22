@extends('d4dj.app')

@section('title', $title ?? '成員列表')

@section('D4APP', 'Home')

@section('CONTENT_RAW')
    @inject('D4Helpers', 'App\Models\D4DJ\D4Helpers')
    <div id="app">
        <div class="container mx-auto grid gap-4">
            <h1 class="text-2xl">{{ $title }}</h1>

            <section class="flex gap-2 flex-col md:flex-row">
                <section class="flex flex-column gap-2 bg-gray-700 p-2 rounded md:w-4/6">
                    <h3 class="text-xl">{{ __('d4dj.home_info_title') }}</h3>
                    <div class="px-3 h-full flex flex-column">
                        @if (isset($updatedLog))
                            @php
                                $newNoti = end($updatedLog);
                                $newNotiDate = key($updatedLog);
                            @endphp
                            <p class="grow">{!! $newNoti !!}</p>
                            <hr>
                            <p class="mb-0 text-end">{{ $newNotiDate }}</p>
                        @else
                            {{ __('d4dj.home_nodata') }}
                        @endif
                    </div>
                </section>
                <section class="grid gap-2 bg-gray-700 p-2 rounded md:w-2/6">
                    <h3 class="text-xl">Links</h3>
                    <div class="px-3 grid gap-2 grid-cols-12">
                        <div class="col-span-1 md:col-span-2 lg:col-span-1 text-center"><i class="fa-brands fa-patreon"></i>
                        </div>
                        <div class="col-span-11 md:col-span-10 lg:col-span-11 underline underline-offset-4 text-teal-300"><a
                                href="https://www.patreon.com/join/YinMo0913" target="_blank">Support with Patreon</a></div>
                        <div class="col-span-1 md:col-span-2 lg:col-span-1 text-center"><i class="fa-brands fa-discord"></i>
                        </div>
                        <div class="col-span-11 md:col-span-10 lg:col-span-11 underline underline-offset-4 text-teal-300"><a
                                href="https://discord.gg/vQrMbjA" target="_blank">Join Us
                                on Discord</a></div>
                        <div class="col-span-1 md:col-span-2 lg:col-span-1 text-center"><i
                                class="fa-brands fa-facebook"></i></div>
                        <div class="col-span-11 md:col-span-10 lg:col-span-11 underline underline-offset-4 text-teal-300"><a
                                href="https://www.facebook.com/DeachSword.tw" target="_blank">Contact Us with Facebook
                                Page</a></div>
                        <div class="col-span-1 md:col-span-2 lg:col-span-1 text-center"><i class="fa-solid fa-envelope"></i>
                        </div>
                        <div class="col-span-11 md:col-span-10 lg:col-span-11 underline underline-offset-4 text-teal-300"><a
                                href="mailto:support@deachsword.com" target="_blank">Contact Us with Email</a></div>

                    </div>
                </section>
            </section>

            <section class="grid gap-2 bg-zinc-600 p-2 rounded">
                <h3 class="text-xl">{{ __('d4dj.home_event_title') }}</h3>
                @if (isset($eventInfo))
                    <div>
                        @if (isset($eventInfo['now']))
                            <div class="flex gap-2 flex-col lg:flex-row">
                                <div class="w-full">
                                    @foreach ($eventInfo['now'] as $nowEvent)
                                        <a href="{{ route('db.d4dj.web.event.rankings', ['region' => request()->region, 'eventId' => $nowEvent[0]]) }}"
                                            class="a-wrap mb-0">
                                            {!! $D4Helpers::GenerateEventBannerDiv($nowEvent, true) !!}
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <div class="text-center my-auto">
                                {{ __('d4dj.home_event_nonext') }}
                            </div>
                        @endif
                    </div>
                    <div class="flex gap-2 flex-col lg:flex-row">
                        <div class="w-100 h-100 flex flex-column">
                            <h4 class="mb-2">{{ __('d4dj.home_event_prev') }}</h4>
                            @if (isset($eventInfo['prev']))
                                <a href="{{ route('db.d4dj.web.event.rankings', ['region' => request()->region, 'eventId' => $eventInfo['prev'][0]]) }}"
                                    class="a-wrap mb-0 h-full">
                                    {!! $D4Helpers::GenerateEventBannerDiv($eventInfo['prev']) !!}
                                </a>
                            @else
                                <div class="text-center my-auto">
                                    {{ __('d4dj.home_nodata') }}</div>
                            @endif
                        </div>
                        <div class="w-100 h-100 flex flex-column">
                            <h4 class="mb-2">{{ __('d4dj.home_event_next') }}</h4>
                            @if (isset($eventInfo['next']))
                                {!! $D4Helpers::GenerateEventBannerDiv($eventInfo['next']) !!}
                            @else
                                <div class="text-center my-auto">
                                    {{ __('d4dj.home_nodata') }}</div>
                            @endif
                        </div>
                    </div>
                @else
                    {{ __('d4dj.home_nodata') }}
                @endif
            </section>

            <section class="grid gap-2 bg-zinc-600 p-2 rounded grid-cols-3">
                <h3 class="text-xl col-span-full">{{ __('d4dj.home_card_title') }}</h3>
                <section class="flex flex-column gap-2 bg-zinc-700 p-2 rounded md:col-span-2 col-span-full">
                    <h4>{{ __('d4dj.card-list--new-cards') }}</h4>
                    @if (isset($memberInfo['new']) && $memberInfo['new'])
                        <div class="grid gap-2 grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                            @foreach ($memberInfo['new'] as $cData)
                                <div class="col-span-1">
                                    {!! $D4Helpers::GenerateCardDiv($cData, true, false) !!}
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center my-auto">
                            {{ __('d4dj.home_nodata') }}</div>
                    @endif
                </section>
                <section class="flex flex-column gap-2 bg-zinc-700 p-2 rounded md:col-span-1 col-span-full">
                    <h4>{{ __('d4dj.home_card_coming') }}</h4>
                    @if (isset($memberInfo['coming']) && $memberInfo['coming'])
                        @php
                            $comingTime = 9999999999999;
                            $comingCards = [];
                            foreach ($memberInfo['coming'] as $cData) {
                                $card_ser_data = $D4Helpers::GetSerializationData('card_master', $cData);
                                $StartDate = $card_ser_data['startDate'];
                                $comingCards[] = [
                                    't' => $StartDate,
                                    'd' => $cData,
                                ];
                                if ($StartDate < $comingTime) {
                                    $comingTime = $StartDate;
                                }
                            }
                        @endphp
                        <div class="grid gap-2 grid-cols-2 md:grid-cols-1 lg:grid-cols-2">
                            @foreach ($comingCards as $cData)
                                @break($cData['t'] != $comingTime)
                                <div class="col-span-1">
                                    {!! $D4Helpers::GenerateCardDiv($cData['d'], true, false, true) !!}
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center my-auto">
                            {{ __('d4dj.home_card_nodata') }}</div>
                    @endif
                </section>
            </section>

            <section class="grid gap-2 bg-zinc-600 p-2 rounded grid-cols-3">
                <h3 class="text-xl col-span-full">{{ __('d4dj.home_music_title') }}</h3>
                <section class="flex flex-column gap-2 bg-zinc-700 p-2 rounded md:col-span-2 col-span-full">
                    <h4>{{ __('d4dj.music-list--new-musics') }}</h4>
                    @if (isset($musicInfo['new']) && $musicInfo['new'])
                        <div class="grid gap-2 grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                            @foreach ($musicInfo['new'] as $cData)
                                <div class="col-span-1">
                                    {!! $D4Helpers::GenerateMusicDiv($cData, true) !!}
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center my-auto">
                            {{ __('d4dj.home_nodata') }}</div>
                    @endif
                </section>
                <section class="flex flex-column gap-2 bg-zinc-700 p-2 rounded md:col-span-1 col-span-full">
                    <h4>{{ __('d4dj.home_music_coming') }}</h4>
                    @if (isset($musicInfo['coming']) && $musicInfo['coming'])
                        @php
                            $comingTime = 9999999999999;
                            $comingCards = [];
                            foreach ($musicInfo['coming'] as $cData) {
                                $card_ser_data = $D4Helpers::GetSerializationData('music_master', $cData);
                                $StartDate = $card_ser_data['startDate'];
                                $comingCards[] = [
                                    't' => $StartDate,
                                    'd' => $cData,
                                ];
                                if ($StartDate < $comingTime) {
                                    $comingTime = $StartDate;
                                }
                            }
                        @endphp
                        <div class="grid gap-2 grid-cols-2 md:grid-cols-1 xl:grid-cols-2 h-full">
                            @foreach ($comingCards as $cData)
                                @break($cData['t'] != $comingTime)
                                <div class="col-span-1">
                                    {!! $D4Helpers::GenerateMusicDiv($cData['d']) !!}
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center my-auto">
                            {{ __('d4dj.home_card_nodata') }}</div>
                    @endif
                </section>
            </section>

            <section class="grid gap-2 bg-zinc-600 p-2 rounded grid-cols-3">
                <h3 class="text-xl col-span-full">{{ __('d4dj.nav_gacha') }}</h3>
                <section class="flex flex-column gap-2 bg-zinc-700 p-2 rounded md:col-span-2 col-span-full">
                    <h4>{{ __('d4dj.gacha-list--new-gachas') }}</h4>
                    @if (isset($gachaInfo['new']) && $gachaInfo['new'])
                        <div class="grid gap-2 grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                            @foreach ($gachaInfo['new'] as $cData)
                                <div class="col-span-1">
                                    {!! $D4Helpers::GenerateGachaDiv($cData) !!}
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center my-auto">
                            {{ __('d4dj.home_nodata') }}</div>
                    @endif
                </section>
                <section class="flex flex-column gap-2 bg-zinc-700 p-2 rounded md:col-span-1 col-span-full">
                    <h4>{{ __('d4dj.home_music_coming') }}</h4>
                    @if (isset($gachaInfo['coming']) && $gachaInfo['coming'])
                        @php
                            $comingTime = 9999999999999;
                            $comingCards = [];
                            foreach ($gachaInfo['coming'] as $cData) {
                                $card_ser_data = $D4Helpers::GetSerializationData('music_master', $cData);
                                $StartDate = $card_ser_data['startDate'];
                                $comingCards[] = [
                                    't' => $StartDate,
                                    'd' => $cData,
                                ];
                                if ($StartDate < $comingTime) {
                                    $comingTime = $StartDate;
                                }
                            }
                        @endphp
                        <div class="grid gap-2 grid-cols-2 md:grid-cols-1 lg:grid-cols-2 h-full">
                            @foreach ($comingCards as $cData)
                                @break($cData['t'] != $comingTime)
                                <div class="col-span-1">
                                    {!! $D4Helpers::GenerateGachaDiv($cData['d']) !!}
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center my-auto">
                            {{ __('d4dj.home_card_nodata') }}</div>
                    @endif
                </section>
            </section>

            <section class="flex flex-column gap-2 bg-stone-700 p-2 rounded">
                <h3 class="text-xl">{{ __('d4dj.home_updated_log_title') }}</h3>
                <div class="grid gap-2 grid-cols-8 bg-stone-800 p-2 rounded" style="max-height: 380px; overflow-y: auto">
                    @if (isset($updatedLog))
                        @foreach ($updatedLog as $noti_d => $noti_m)
                            <div class="col-span-2 lg:col-span-1">{{ $noti_d }}</div>
                            <div class="col-span-6 lg:col-span-7">{!! $noti_m !!}</div>
                        @endforeach
                    @else
                        <div class="col-span-8 p-10 m-auto">{{ __('d4dj.home_nodata') }}</div>
                    @endif
                </div>
            </section>
        </div>
    </div>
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
