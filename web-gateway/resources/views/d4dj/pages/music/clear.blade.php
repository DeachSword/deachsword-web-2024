@extends('d4dj.app')

@section('title', $title ?? '成員列表')

@section('D4APP', 'Music Clear')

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
    <div class="ds-com-page ds-com-page--generic">
        <div class="music-clear-page">
            @if (isset($SelfRank) && !empty($SelfRank))
                <div class="card bg-dark">
                    <div class="card-header">
                        #{{ $SelfRank->rank }} -
                        <a href="{{ route('db.d4dj.web.player.detail', [
                            'region' => request()->route('region'),
                            'userId' => $SelfRank->userId,
                        ]) }}"
                            class="ranking-page-table__user-link-text js-usercard" data-user-id="{{ $SelfRank->userId }}">
                            {{ $SelfRank->displayName }}
                        </a>
                    </div>
                    <div class="card-body">
                        <p class="card-text">
                            PFC: {{ $SelfRank->chartCount }} <br />
                        </p>
                    </div>
                </div>
            @endif
            @include('objects._pagination', [
                'object' => $scores,
            ])
            <table class="ranking-table">
                <thead>
                    <tr>
                        <th class="ranking-table__heading"></th>
                        <th class="ranking-table__heading ranking-table__heading--main"></th>
                        <th class="ranking-table__heading">
                            AP數量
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
                                    <a href="{{ route('db.d4dj.web.player.detail', [
                                        'region' => request()->route('region'),
                                        'userId' => $score->userId,
                                    ]) }}"
                                        class="ranking-page-table__user-link-text js-usercard"
                                        data-user-id="{{ $score->userId }}">
                                        {{ $score->displayName }}
                                    </a>
                                </div>
                            </td>
                            <td class="ranking-table__column ranking-table__column--focused">
                                {{ $score->chartCount }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('objects._pagination', [
                'object' => $scores,
            ])
        </div>
    </div>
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
