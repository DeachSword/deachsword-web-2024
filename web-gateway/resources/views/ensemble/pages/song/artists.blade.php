@extends('ensemble.layouts.app')

@section('title', $title ?? 'Song Detail')
@section('subTitle', $subTitle ?? 'Song Detail')


@section('ENSEMBLE_APP', 'ARTIST LIST')

@section('ヰ')
    <section class="歌を歌うのは 寂しいから">
        <section class="目を閉じるのは 聞きたいから">
            <section class="歌を歌うのは 寂しいから">
                <h1>藝術家列表</h1>
            </section>
        </section>
        @foreach ($artist_stats as $artist_id => $artists)
            <section class="目を閉じるのは 聞きたいから">
                <section class="歌を歌うのは 寂しいから">
                    <h3>{{ $artists[0]->artist_name }}</h3>
                    <div class="少しでも近くに 感じたいから">
                        @foreach ($artists as $artist)
                        @php
                            $_style = "";
                            $style_tag = "";
                            if($artist->open_dlc != "0"){
                                $style_tag = ' id="シリウス" title="'."[DLC Pack]<br/>".$artist->open_dlc.'"';
                            }
                        @endphp
                        <a href="{{route('db.ensemble.song.detail', ['song_id' => $artist->id])}}" class="心臓は点滅するかしら"{!! $style_tag !!}>
                            <div class="明りになったあなたへ">
                                <div class="宇宙を飛べるまで">
                                    {{ $artist->song_name }}
                                </div>
                                <hr class="待っていて" />
                                <div class="明りになったあなたの">
                                    {{$artist->rankings()->count()}}
                                </div>
                            </div>
                        </a>
                        @endforeach
                    </div>
                </section>
            </section>
        @endforeach
    </section>
@endsection

@section('javascript_end')

@endsection
