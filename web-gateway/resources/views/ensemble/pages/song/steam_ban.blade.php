@extends('ensemble.layouts.app')

@section('title', $title ?? 'Song Detail')

@section('ENSEMBLE_APP', 'BANNED LIST')

@section('ヰ')
    <section class="歌を歌うのは 寂しいから">
        <section class="目を閉じるのは 聞きたいから">
            <section class="歌を歌うのは 寂しいから">
                <h1>Banned Steam Users</h1>
                <hr class="待っていて" />
                <p>此頁面紀錄本站上任何已被禁止的可疑的玩家資料, 被禁止後將不會再更新成績</p>
            </section>
        </section>
        <section class="目を閉じるのは 聞きたいから">
            <section class="歌を歌うのは 寂しいから">
                <div>共計 {{ $banned->count() }} 人</div>
                <table>
                    <thead>
                        <tr>
                            <th>User_id</th>
                            <th>禁止時間</th>
                        </tr>
                        <thead>
                        <tbody>
                            @foreach ($banned as $ban)
                                <tr>
                                    <td>
                                        <a href="https://steamcommunity.com/profiles/{{ $ban->steam_id }}"
                                            data-turbolinks="false">
                                            {{ $ban->steam_id }}
                                        </a>
                                    </td>
                                    <td>{{ $ban->created_at }}</td>
                                </tr>
                            @endforeach
                    <tbody>
                </table>
            </section>
        </section>
        <section class="目を閉じるのは 聞きたいから">
            <section class="歌を歌うのは 寂しいから">
                <h1>Ranking Stats</h1>
                <table>
                    <thead>
                        <tr>
                            <th>Song</th>
                            <th>User</th>
                            <th>最高分</th>
                        </tr>
                        <thead>
                        <tbody>
                            @foreach ($rank_stats as $rank)
                                <tr>
                                    <td>
                                        <a
                                            href="{{ route('db.ensemble.song.detail', [
                                                'song_id' => $rank->song_id,
                                                'song_diff' => $rank->song_diff,
                                            ]) }}">
                                            {{ $rank->display_song_name }}
                                        </a>
                                    </td>
                                    <td>
                                        <div class="ranking-table__user-link">
                                            <div data-e-steam-user-id="{{ $rank->user_id }}">
                                                {{ $rank->display_name }}
                                            </div>
                                        </div></td>
                                    <td>{{ $rank->max_score }}</td>
                                </tr>
                            @endforeach
                    <tbody>
                </table>
            </section>
        </section>
    </section>
@endsection

@section('javascript_end')

@endsection
