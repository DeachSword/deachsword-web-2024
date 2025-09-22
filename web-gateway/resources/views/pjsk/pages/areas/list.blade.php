@extends('pjsk.layouts.app')

@section('title', '世界區域')

@section('PRSKAPP', '世界區域')

@inject('SekaiHelper', 'App\Models\pjsk\SekaiHelper')

@section('CONTENT_RAW')
    <section class="SekaiWorlds">
        <section class="SekaiWorld">
            <h1 class="text-center">世界區域</h1>
        </section>
        @php
            $Areas = $SekaiHelper->GetAreas();
        @endphp
        <section class="SekaiWorld">
            <h3>限時區域</h3>

            <section class="ワールドイズマイン">
                <div class="ふいに抱きしめられた">
                    <table class="SekaiTable">
                        <thead>
                            <tr>
                                <th></th>
                                <th class="SekaiSetting:main SekaiSetting:ts"></th>
                                <th>舉辦時間</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($Areas['limits'] as $_area)
                                @if (!$_area['isBaseArea'])
                                    @continue
                                @endif
                                @php
                                    $imgs = $SekaiHelper->GetAreaImages($_area);
                                @endphp
                                <tr>
                                    <td class="SekaiSetting:ts">
                                        <a
                                            href="{{ route('db.pjsk.areas.detail', [
                                                'areaId' => $_area['id'],
                                            ]) }}">
                                            <div
                                                style="
                                            display: flex;
                                            flex-direction: column;
                                            align-items: center;
                                        ">
                                                <img data-src="{{ $imgs['worldmap'] }}" class="lazy" alt
                                                    style="height: 6rem; padding: 0.25rem;width: auto;">
                                                {!! $_area['name'] !!}
                                            </div>
                                        </a>
                                    </td>
                                    <td>
                                    </td>
                                    <td>
                                        @if (!empty($_area['startAt']))
                                            <time class="js-timeago" datetime="{{ date('c', $_area['startAt'] / 1000) }}">
                                                {{ date('c', $_area['startAt'] / 1000) }}
                                            </time>
                                        @endif
                                        ~
                                        @if (!empty($_area['endAt']))
                                            <time class="js-timeago" datetime="{{ date('c', $_area['endAt'] / 1000) }}">
                                                {{ date('c', $_area['endAt'] / 1000) }}
                                            </time>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        </section>
        <section class="SekaiWorld">
            <h3>「世界」區域</h3>
            <section class="ワールドイズマイン">
                <div class="ふいに抱きしめられた">
                    <table class="SekaiTable">
                        <thead>
                            <tr>
                                <th></th>
                                <th class="SekaiSetting:main SekaiSetting:ts"></th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($Areas['normal'] as $_area)
                                @if (!$_area['isBaseArea'])
                                    @continue
                                @endif
                                @php
                                    $imgs = $SekaiHelper->GetAreaImages($_area);
                                @endphp
                                <tr>
                                    <td class="SekaiSetting:ts">
                                        <a
                                            href="{{ route('db.pjsk.areas.detail', [
                                                'areaId' => $_area['id'],
                                            ]) }}">
                                            <div
                                                style="
                                            display: flex;
                                            flex-direction: column;
                                            align-items: center;
                                        ">
                                                <img data-src="{{ $imgs['worldmap'] }}" class="lazy" alt
                                                    style="height: 6rem; padding: 0.25rem;width: auto;">
                                                {!! $_area['name'] !!}
                                            </div>
                                        </a>
                                    </td>
                                    <td>
                                    </td>
                                    <td>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        </section>
        <section class="SekaiWorld">
            <h3>現實區域</h3>
            <section class="ワールドイズマイン">
                <div class="ふいに抱きしめられた">
                    <table class="SekaiTable">
                        <thead>
                            <tr>
                                <th></th>
                                <th class="SekaiSetting:main SekaiSetting:ts"></th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($Areas['normal'] as $_area)
                                @if ($_area['isBaseArea'])
                                    @continue
                                @endif
                                @php
                                    $imgs = $SekaiHelper->GetAreaImages($_area);
                                @endphp
                                <tr>
                                    <td class="SekaiSetting:ts">
                                        <a
                                            href="{{ route('db.pjsk.areas.detail', [
                                                'areaId' => $_area['id'],
                                            ]) }}">
                                            <div
                                                style="
                                            display: flex;
                                            flex-direction: column;
                                            align-items: center;
                                        ">
                                                <img data-src="{{ $imgs['worldmap'] }}" class="lazy" alt
                                                    style="height: 6rem; padding: 0.25rem;width: auto;">
                                                {!! $_area['name'] !!}
                                            </div>
                                        </a>
                                    </td>
                                    <td>
                                    </td>
                                    <td>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        </section>
    </section>
@endsection
