@extends('pjsk.layouts.app')

@section('title', $title ?? '活動列表')
@section('PRSKAPP', '團體精彩時刻')

@section('CSS_SCDN')
    @parent

@endsection

@inject('SekaiHelper', 'App\Models\pjsk\SekaiHelper')

@section('CONTENT_RAW')
    <section class="SekaiWorlds">
        <section class="SekaiWorld">
            <div class="text-center">
                <h1>{{ $title }}</h1>
            </div>
            <section>
                @if (isset($unitProfiles))
                    <table>
                        <thead>
                            <tr>
                                <th></th>
                                <th>團體名稱</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($unitProfiles as $unitProfile)
                                <tr>
                                    <td></td>
                                    <td>
                                        <a href="{{route('db.pjsk.event.unitBorderRankings', ['unit_type' => $unitProfile['unit']])}}">
                                            {{$unitProfile["unitName"]}}
                                        </a>
                                    </td>
                                    <td></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    沒有任何記錄！( ‘д‘⊂彡☆))Д´)
                @endif
            </section>
        </section>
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
