@extends('pjsk.layouts.app')

@section('title', $title ?? '成員列表')

@if (isset($APP_NAME))
    @section('PRSKAPP', $APP_NAME)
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


@section('CONTENT_RAW')
    <section class="SekaiWorlds">
        <section class="SekaiWorld">
            <div class="text-center">
                <h1>{{ $title }}</h1>
            </div>
        </section>
        <section class="SekaiWorld">
            @if (isset($selfStats) && $selfStats)
                <div class="card bg-dark">
                    <div class="card-header">
                        # {{ $selfStats['seq'] }}
                    </div>
                    <div class="card-body">
                        <p class="card-text">AP數: {{ $selfStats['stats']->c }}</p>
                    </div>
                </div>
            @endif
            @if (isset($SelfRank) && $SelfRank)
                <div class="card bg-dark">
                    <div class="card-header">
                        #{{ $SelfRank->rank }} -
                        <a
                            href=" {{ route('db.pjsk.player.info', ['playerId' => $SelfRank->userId]) }}">
                            {{ $SelfRank->player_name }}
                        </a>
                    </div>
                    <div class="card-body">
                        <p class="card-text">
                            All Perfect: {{ $SelfRank->allPerfect }} <br />
                            Full Combo: {{ $SelfRank->fullCombo }} <br />
                            Clear: {{ $SelfRank->liveClear }} <br />
                            Append: {{ $SelfRank->apd_count }} ({{ $SelfRank->apd_liveClear }} / {{ $SelfRank->apd_fullCombo }} / {{ $SelfRank->apd_count }})
                        </p>
                    </div>
                </div>
            @endif
            @if (isset($scores))
                @include('objects._pagination', [
                    'object' => $scores,
                ])
                <section class="ワールドイズマイン">
                    <div class="ふいに抱きしめられた">
                        <table class="ranking-table">
                            <thead>
                                <tr>
                                    <th class="ranking-table__heading"></th>
                                    <th class="ranking-table__heading ranking-table__heading--main"></th>
                                    <th class="ranking-table__heading">
                                        Append
                                    </th>
                                    <th class="ranking-table__heading">
                                        Clear
                                    </th>
                                    <th class="ranking-table__heading">
                                        Full Combo
                                    </th>
                                    <th class="ranking-table__heading">
                                        All Perfect
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($scores as $index => $score)
                                    <tr class="ranking-table__row">
                                        <td class="ranking-table__column ranking-table__column--rank">
                                            #{{ $scores->firstItem() + $index }}
                                        </td>
                                        <td class="ranking-table__column">
                                            <div class="ranking-table__user-link">
                                                <a
                                                    href=" {{ route('db.pjsk.player.info', ['playerId' => $score->userId]) }}">
                                                    {{ $score->player_name }}
                                                </a>
                                            </div>
                                        </td>
                                        <td class="ranking-table__column ranking-table__column--focused"
                                            title="{{ $score->apd_liveClear }} / {{ $score->apd_fullCombo }} / {{ $score->apd_count }}">
                                            {{ $score->apd_count }}
                                        </td>
                                        <td class="ranking-table__column ranking-table__column--focused">
                                            {{ $score->liveClear }}
                                        </td>
                                        <td class="ranking-table__column ranking-table__column--focused">
                                            {{ $score->fullCombo }}
                                        </td>
                                        <td class="ranking-table__column ranking-table__column--focused">
                                            {{ $score->allPerfect }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
                @include('objects._pagination', [
                    'object' => $scores,
                ])
            @else
                沒有任何資料
            @endif
        </section>
    </section>
    <ins class="adsbygoogle" style="display:block" data-ad-client="ca-pub-8903262899674676" data-ad-slot="8490823520"
        data-ad-format="auto" data-full-width-responsive="true"></ins>
    <script>
        (adsbygoogle = window.adsbygoogle || []).push({});
    </script>
    <div class="js-react--music-clear"></div>
    <div id="main-player" class="d-none" data-turbolinks-permanent>
        <div class="js-audio--main"></div>
    </div>
@endsection

@section('javascript_end')
    @if (isset($jsonData4Js))
        <script id="json-music-clear" type="application/json">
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

@endsection
