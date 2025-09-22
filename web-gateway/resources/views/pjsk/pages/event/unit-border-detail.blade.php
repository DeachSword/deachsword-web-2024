@extends('pjsk.layouts.app')

@section('title', $title ?? '活動列表')
@if (isset($subTitle))
    @section('subTitle', $subTitle)
@endif
@section('PRSKAPP', '團體精彩時刻分數詳情')

@section('CSS_SCDN')
    @parent

@endsection

@inject('SekaiHelper', 'App\Models\pjsk\SekaiHelper')

@section('CONTENT_RAW')
    <section class="SekaiWorlds">
        <section class="SekaiWorld">
            <div class="text-center">
                <h1>{{ $title . ($subTitle ?? '') }}</h1>
            </div>
            @if (isset($events) && false)
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>活動</th>
                            <th>T1</th>
                            <th>T2</th>
                            <th>T3</th>
                            <th>T10</th>
                            <th>T100</th>
                            <th>T1000</th>
                            <th>T10000</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($events as $event)
                            <tr>
                                <td>#{{ $event['id'] }}</td>
                                <td>
                                    <a href="{{ route('db.pjsk.event.ranking', ['eventId' => $event['id']]) }}">
                                        {{ $event['name'] }}
                                    </a>
                                </td>
                                <td>{{ $event['rankings']->max('score') }}</td>
                                <td>{{ $event['rankings']->firstWhere('rank', 2)->score }}</td>
                                <td>{{ $event['rankings']->firstWhere('rank', 3)->score }}</td>
                                <td>{{ $event['rankings']->firstWhere('rank', 10)->score }}</td>
                                <td>{{ $event['rankings']->firstWhere('rank', 100)->score }}</td>
                                <td>{{ $event['rankings']->firstWhere('rank', 1000)->score }}</td>
                                <td>{{ $event['rankings']->firstWhere('rank', 10000)->score }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @php
                    $totalRanks = $events
                        ->flatMap(function ($item) {
                            return $item['rankings'];
                        })
                        ->where('rank', '<=', 100);
                    $totalScore = $totalRanks->sum(function ($data) {
                        return $data['score'];
                    });
                    $totalDays = $events->sum(function ($data) {
                        return $data['days'];
                    });

                    $totalCount = $totalRanks->count();
                    $totalAvg = $totalRanks->avg('score');
                    $totalAvgByDay = $totalRanks->avg('score') / $totalDays;
                    $groupNums = $totalRanks->groupBy(function ($data) {
                        return mb_substr((string) $data['score'], -4);
                    });
                    $topNums = $groupNums
                        ->map(function ($group) {
                            return $group->count(); // 計算每組的數量
                        })
                        ->sortByDesc(function ($count) {
                            return $count; // 根據數量進行降序排序
                        })
                        ->take(5);

                @endphp
            @else
            @endif
        </section>
    </section>
    <div class="js-react--pjsk-event-unit-border-detail"></div>

    <section class="SekaiWorlds">
        <section class="SekaiWorld" id="disqus_thread"></section>
        <script>
            var disqus_config = function() {
                this.page.url =
                "{{ $disqus_config['page']['url'] }}"; // Replace PAGE_URL with your page's canonical URL variable
                this.page.identifier =
                "{{ $disqus_config['page']['identifier'] }}"; // Replace PAGE_IDENTIFIER with your page's unique identifier variable
            };
            (function() { // DON'T EDIT BELOW THIS LINE
                var d = document,
                    s = d.createElement('script');
                s.src = 'https://deachsword.disqus.com/embed.js';
                s.setAttribute('data-timestamp', +new Date());
                (d.head || d.body).appendChild(s);
            })();
        </script>
    </section>
@endsection

@section('javascript_end')

    @if (isset($jsonData4Js))
        <script id="json-event-unit-border-detail" type="application/json">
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
    <div class="d-none js-react-turbolinks--script" data-src="{!! unmix4GwAssetsSea('js/pjsk-event-unit-border-detail.js') !!}"></div>
@endsection
