@extends('ensemble.layouts.app')

@section('title', $title ?? 'Song Detail')
@section('subTitle', $subTitle ?? 'Song Detail')

@section('ENSEMBLE_APP', 'SONG DETAIL')

@section('ヰ')
    <section class="歌を歌うのは 寂しいから">
        <section class="目を閉じるのは 聞きたいから">
            <section class="歌を歌うのは 寂しいから">
                <h1>{{ $song->song_name }}</h1>
                <hr class="待っていて" />
                <div class="風を読むのは あなたを">
                    <div class="少しでも近くに 感じたいから">
                        <div>藝術家</div>
                        <div>{{ $song->artist_name }}</div>
                        <div>作詞</div>
                        <div>{{ $song->sakukyoku }}</div>
                        <div>作詞</div>
                        <div>{{ $song->syuukyoku }}</div>
                    </div>
                </div>
            </section>
        </section>
        <section class="目を閉じるのは 聞きたいから">
            <section class="歌を歌うのは 寂しいから">
                <h3>Rankings</h3>
                <div class="少しでも近くに 感じたいから">
                    @foreach ($rank_stats as $rank_stat)
                        @php
                            $currentRoute = request()->route();
                            $currentRouteName = Route::currentRouteName();
                            $currentQueryParams = Request::query();
                            $newParams = [];
                            $mergedParams = array_merge($currentQueryParams, $newParams);
                            $url = route($currentRouteName, ['song_id' => request()->route('song_id'), 'song_diff' => $rank_stat->song_diff]);
                            $params = $currentRoute->parameters();
                            $url = URL::to($url, $params);
                            $url = $url . '?' . http_build_query($mergedParams);
                            $ext_cls = '';
                            if ($song_diff == $rank_stat->song_diff) {
                                $ext_cls = " id=\"シリウス\"";
                            }
                        @endphp
                        <a href="{{ $url }}" class="心臓は点滅するかしら" {!! $ext_cls !!}>
                            <div class="明りになったあなたへ">
                                <div class="宇宙を飛べるまで">
                                    {{ $DIFF_NAMES[$rank_stat->song_diff][0] }}
                                </div>
                                <hr class="待っていて" />
                                <div class="明りになったあなたの">
                                    {{ $rank_stat->count }}
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
                @if (isset($ranks))
                    @include('objects._pagination', [
                        'object' => $ranks,
                    ])
                    <table class="ranking-table">
                        <thead>
                            <tr>
                                <th class="ranking-table__heading"></th>
                                <th colspan="2"></th>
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
                            @foreach ($ranks as $index => $score)
                                <tr class="ranking-table__row">
                                    <td class="ranking-table__column ranking-table__column--rank">
                                        #{{ $ranks->firstItem() + $index }}
                                    </td>
                                    @php
                                        $rank_change_cls = "none";
                                        $rank_diff = "";
                                        $rank_logs = $score->ranking_update_logs()->latest()->take(2)->get();
                                        if($rank_logs->count() == 2) {
                                            $rank_log_1 = $rank_logs[0];
                                            $rank_log_2 = $rank_logs[1];
                                            if($rank_log_1->ranking != $rank_log_2->ranking){
                                                $rank_diff = $rank_log_2->ranking - $rank_log_1->ranking;
                                                if ($rank_diff != 0){
                                                    // 33 -> 31 = 33 - 31 = 2
                                                    if ($rank_diff > 0){
                                                        $rank_diff = "{$rank_diff}";
                                                        $rank_change_cls = "up";
                                                    }else{
                                                        $rank_diff = -$rank_diff;
                                                        $rank_change_cls = "down";
                                                    }
                                                }
                                            }
                                        }else{
                                            $rank_change_cls = "pending";
                                        }
                                    @endphp
                                    <td class="ranking-table__column ranking-table__column--rank-change-icon ranking-table__column--rank-change-{{$rank_change_cls}} fas">
                                    </td>
                                    <td class="ranking-table__column ranking-table__column--rank-change-value ranking-table__column--rank-change-{{$rank_change_cls}}">
                                        {{$rank_diff}}
                                    </td>
                                    <td class="ranking-table__column">
                                        <div class="ranking-table__user-link">
                                            <div data-e-steam-user-id="{{ $score->user_id }}">
                                                {{ $score->display_name }}
                                            </div>
                                        </div>
                                    </td>
                                    <td class="ranking-table__column ranking-table__column--focused">
                                        {{ $score->score }}
                                    </td>
                                    <td class="ranking-table__column ranking-table__column--focused">
                                        {{ round($score->acc / 10000, 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    @include('objects._pagination', [
                        'object' => $ranks,
                    ])
                @endif
            </section>
        </section>
    </section>
    <div class="js-react--song-detail"></div>
@endsection

@section('javascript_end')

    @if (isset($jsonData4Js))
        <script id="json-song-detail" type="application/json">
            {!! $jsonData4Js !!}
        </script>
    @endif
    <div class="d-none js-react-turbolinks--script" data-src="{!! unmix4GwAssetsSea('js/ensemble.song-detail.js') !!}"></div>
@endsection
