@extends('pjsk.layouts.app')

@section('title', '投票')

@section('PRSKAPP', '投票清單')

@inject('SekaiHelper', 'App\Models\pjsk\SekaiHelper')

@section('CONTENT_RAW')
    <section class="SekaiWorlds">
        <section class="SekaiWorld">
            <h1 class="text-center">投票</h1>
        </section>
        @php
            $opens = $SekaiHelper->GetAvailableContests(true);
            $ends = $SekaiHelper->GetEndedContests();
        @endphp
        <section class="SekaiWorld">
            <h3>舉辦中</h3>

            <section class="ワールドイズマイン">
                <div class="ふいに抱きしめられた">
                    <table class="SekaiTable">
                        <thead>
                            <tr>
                                <th></th>
                                <th class="SekaiSetting:main SekaiSetting:ts"></th>
                                <th>結束時間</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($opens as $contest)
                                <tr>
                                    <td class="SekaiSetting:ts">
                                        <a
                                            href="{{ route('db.pjsk.contests.show', [
                                                'ssid' => $contest['id'],
                                            ]) }}">
                                            {!! $contest['name'] !!}
                                        </a>
                                    </td>
                                    <td>
                                        @if (!empty($contest->image_url))
                                            <img data-src="{{ $contest->image_url }}" class="lazy" alt
                                                style="width: 12rem; padding: 0.25rem;">
                                        @endif
                                    </td>
                                    <td>
                                        @if (!$contest->is_available)
                                            尚未開始
                                        @elseif (!empty($contest->end_time))
                                            <time class="js-timeago"
                                                datetime="{{ $contest->end_time->format(DateTime::ATOM) }}">{{ $contest->end_time->format(DateTime::ATOM) }}</time>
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
            <h3>已結束</h3>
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
                            @foreach ($ends as $contest)
                                <tr>
                                    <td class="SekaiSetting:ts">
                                        <a
                                            href="{{ route('db.pjsk.contests.show', [
                                                'ssid' => $contest['id'],
                                            ]) }}">
                                            {!! $contest['name'] !!}
                                        </a>
                                    </td>
                                    <td>
                                        @if (!empty($contest->image_url))
                                            <img data-src="{{ $contest->image_url }}" class="lazy" alt
                                                style="width: 12rem; padding: 0.25rem;">
                                        @endif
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
