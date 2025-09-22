@extends('ensemble.layouts.app')

@section('title', $title)

@if (isset($subTitle))
    @section('subTitle', $subTitle)
@endif

@section('ENSEMBLE_APP', 'USER DETAIL')

@section('ヰ')
    <section class="歌を歌うのは 寂しいから">
        <section class="目を閉じるのは 聞きたいから">
            <section class="歌を歌うのは 寂しいから">
                <h1>{{ $title }}</h1>
                <hr class="待っていて" />
            </section>
        </section>
        <section class="目を閉じるのは 聞きたいから">
            <section class="歌を歌うのは 寂しいから">
                <h3>近期更新</h3>
                @if (isset($recents))
                    <table class="ranking-table">
                        <thead>
                            <tr>
                                <th class="ranking-table__heading"></th>
                                <th class="ranking-table__heading ranking-table__heading--main"></th>
                                <th colspan="2"></th>
                                <th class="ranking-table__heading">
                                    分數
                                </th>
                                <th class="ranking-table__heading"></th>
                                <th colspan="2"></th>
                                <th class="ranking-table__heading">
                                    達成率
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recents as $_recent)
                                <tr class="ranking-table__row">
                                    @php
                                        $score_diff = null;
                                        $acc_diff = null;
                                        $tip_score = null;
                                        $tip_acc = null;
                                        $rank_change_cls = 'pending';
                                        
                                        $songRanking = $_recent->songRanking;
                                        if(isset($_recent->old_record)){
                                            $old_record = $_recent->old_record;
                                            $score_diff = $_recent->score - $old_record->score;
                                            $acc_diff = round(($_recent->acc - $old_record->acc) / 10000, 2);
                                            $rank_change_cls = 'up';
                                            $tip_score = "old: {$old_record->score}";
                                            $tip_acc = 'old: ' . round($old_record->acc / 10000, 2);
                                        }
                                    @endphp
                                    <td class="ranking-table__column ranking-table__column--rank">
                                        <a class="ranking-table__user-link"
                                            href="{{ route('db.ensemble.song.detail', [
                                                'song_id' => $songRanking->song_id,
                                                'song_diff' => $songRanking->song_diff,
                                            ]) }}"
                                            class="心臓は点滅するかしら">
                                            {{ $songRanking->display_song_name }}
                                        </a>
                                    </td>
                                    <td class="ranking-table__column"></td>
                                    <td
                                        class="ranking-table__column ranking-table__column--rank-change-icon ranking-table__column--rank-change-{{ $rank_change_cls }} fas">
                                    </td>
                                    <td
                                        class="ranking-table__column ranking-table__column--rank-change-value ranking-table__column--rank-change-{{ $rank_change_cls }}">
                                        {{ $score_diff }}
                                    </td>
                                    <td class="ranking-table__column ranking-table__column--focused"
                                        title="{{ $tip_score }}">
                                        {{ $_recent->score }}
                                    </td>
                                    <td class="ranking-table__column"></td>
                                    <td
                                        class="ranking-table__column ranking-table__column--rank-change-icon ranking-table__column--rank-change-{{ $rank_change_cls }} fas">
                                    </td>
                                    <td
                                        class="ranking-table__column ranking-table__column--rank-change-value ranking-table__column--rank-change-{{ $rank_change_cls }}">
                                        {{ $acc_diff }}
                                    </td>
                                    <td class="ranking-table__column ranking-table__column--focused"
                                        title="{{ $tip_acc }}">
                                        {{ round($_recent->acc / 10000, 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>
        </section>

        <section class="目を閉じるのは 聞きたいから">
            <section class="歌を歌うのは 寂しいから">
                <h3>成績紀錄</h3>
                @if (isset($rankings))
                    @include('objects._pagination', [
                        'object' => $rankings,
                    ])
                    <table class="ranking-table">
                        <thead>
                            <tr>
                                <th class="ranking-table__heading"></th>
                                <th class="ranking-table__heading ranking-table__heading--main"></th>
                                <th class="ranking-table__heading">
                                    分數
                                </th>
                                <th class="ranking-table__heading">
                                    達成率
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rankings as $_recent)
                                <tr class="ranking-table__row">
                                    <td class="ranking-table__column ranking-table__column--rank">
                                        <a class="ranking-table__user-link"
                                            href="{{ route('db.ensemble.song.detail', [
                                                'song_id' => $_recent->song_id,
                                                'song_diff' => $_recent->song_diff,
                                            ]) }}"
                                            class="心臓は点滅するかしら">
                                            {{ $_recent->display_song_name }}
                                        </a>
                                    </td>
                                    <td class="ranking-table__column"></td>
                                    <td class="ranking-table__column ranking-table__column--focused">
                                        {{ $_recent->score }}
                                    </td>
                                    <td class="ranking-table__column ranking-table__column--focused">
                                        {{ round($_recent->acc / 10000, 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    @include('objects._pagination', [
                        'object' => $rankings,
                    ])
                @endif
            </section>
        </section>
    </section>
@endsection

@section('javascript_end')
    @if (isset($jsonData4Js))
        <script id="json-user-detail" type="application/json">
            {!! $jsonData4Js !!}
        </script>
    @endif
@endsection
