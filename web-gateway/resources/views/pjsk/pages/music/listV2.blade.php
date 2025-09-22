@extends('pjsk.layouts.app')

@section('title', $title ?? '成員列表')

@if (isset($APP_NAME))
    @section('PRSKAPP', $APP_NAME)
@endif

@section('CSS_SCDN')
@parent
    <script src="https://cdn.tailwindcss.com" data-turbolinks-track="reload"></script>
    <script>
        tailwind.config = {
            important: "#app",
        }
    </script>
@endsection


@section('CONTENT_RAW')
    @inject('SekaiHelper', 'App\Models\pjsk\SekaiHelper')
    <div id="app">
        {!! issueAdBlock() !!}
        <div class="container bg-teal-950 px-0">
            <div class="flex flex-col-reverse lg:flex-row">
                <div class="flex-none lg:w-4/6 p-2 pt-4">
                    @if (isset($hardestAP))
                        <h3 class="mt-2 mb-1 text-lg font-bold">擁有最少的AP</h3>
                        <div class="flex flex-col lg:flex-row">
                            @foreach ($hardestAP as $ap_diff => $ap_musics)
                                @php
                                    $bgColor = 'rgb(237 67 101)';
                                    if ($ap_diff == 'master') {
                                        $bgColor = 'rgb(186 51 237)';
                                    }
                                @endphp
                                <div class="px-2 -mx-2 lg:mr-2 flex-1 overflow-hidden">
                                    <div class="text-center">
                                        <span
                                            class="my-2 rounded-full w-2/3 text-sm inline-block leading-4 tracking-wide font-bold uppercase"
                                            style="background-color: {{ $bgColor }}">{{ $ap_diff }}</span>
                                    </div>
                                    @foreach ($ap_musics as $ap_stats)
                                        @php
                                            if (is_object($ap_stats)) {
                                                $musicId = $ap_stats->musicId;
                                                $cc = '<i class="fa-solid fa-star"></i> ' . $ap_stats->c;
                                            } else {
                                                $musicId = $ap_stats;
                                                $cc = '無紀錄';
                                            }
                                            $musicData = $SekaiHelper::GetMusicDataById($musicId);
                                            $src = base_url() . '/db/pjsk/images/ab/music/jacket/' . $musicData['assetbundleName'] . '/' . $musicData['assetbundleName'] . '.png';
                                            $uptime = date('c', $musicData['publishedAt'] / 1000);
                                            $art = $musicData['lyricist'] != '-' ? $musicData['lyricist'] : $musicData['arranger'];
                                            if ($musicData['arranger'] != '-' && $art != $musicData['arranger']) {
                                                $art .= " + {$musicData['arranger']}";
                                            }
                                        @endphp
                                        <div class="flex px-2 -mx-2 my-2 hover:bg-teal-900">
                                            <div class="legy-cover flex-none w-20 h-16 bg-cover bg-center rounded-md">
                                                <img srcset="{{ $src }}" loading="lazy"
                                                    class="rounded-md w-full h-full">
                                            </div>
                                            <div class="grow ml-2 overflow-hidden">
                                                <div class="flex flex-col">
                                                    <div class="text-lg truncate">{{ $musicData['title'] }}</div>
                                                    <div class="text-xs truncate">{{ $art }}</div>
                                                    <div class="text-xs flex">
                                                        {{ $musicData['composer'] }}
                                                        <span class="text-teal-300 font-bold text-right grow">
                                                            {!! $cc !!}
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="flex-initial lg:w-4/12 bg-teal-900 p-2 pt-4">
                    @if (isset($newlyMusics))
                        <h3 class="mt-2 mb-1 text-lg font-bold">新上架</h3>
                        @foreach ($newlyMusics as $newlyMusic)
                            @php
                                $src = base_url() . '/db/pjsk/images/ab/music/jacket/' . $newlyMusic['assetbundleName'] . '/' . $newlyMusic['assetbundleName'] . '.png';
                                $uptime = date('c', $newlyMusic['publishedAt'] / 1000);
                                $art = $newlyMusic['lyricist'] != '-' ? $newlyMusic['lyricist'] : $newlyMusic['arranger'];
                                if ($newlyMusic['arranger'] != '-' && $art != $newlyMusic['arranger']) {
                                    $art .= " + {$newlyMusic['arranger']}";
                                }
                            @endphp
                            <div class="flex px-2 -mx-2 my-2 hover:bg-teal-800">
                                <div class="legy-cover flex-none w-20 h-16 bg-cover bg-center rounded-md">
                                    <img srcset="{{ $src }}" loading="lazy" class="rounded-md w-full h-full">
                                </div>
                                <div class="grow ml-2 overflow-hidden">
                                    <div class="flex flex-col">
                                        <div class="text-lg truncate">{{ $newlyMusic['title'] }}</div>
                                        <div class="text-xs truncate">{{ $art }}</div>
                                        <div class="text-xs flex">
                                            {{ $newlyMusic['composer'] }}
                                            <span class="text-teal-600 font-bold text-right grow">
                                                <time class="js-timeago"
                                                    datetime="{{ $uptime }}">{{ $uptime }}</time>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @endif
                    @if (isset($comeingMusics))
                        <h3 class="mt-2 mb-1 text-lg font-bold">即將上架</h3>
                        @foreach ($comeingMusics as $newlyMusic)
                            @php
                                $src = base_url() . '/db/pjsk/images/ab/music/jacket/' . $newlyMusic['assetbundleName'] . '/' . $newlyMusic['assetbundleName'] . '.png';
                                $uptime = date('c', $newlyMusic['publishedAt'] / 1000);
                                $art = $newlyMusic['lyricist'] != '-' ? $newlyMusic['lyricist'] : $newlyMusic['arranger'];
                                if ($newlyMusic['arranger'] != '-' && $art != $newlyMusic['arranger']) {
                                    $art .= " + {$newlyMusic['arranger']}";
                                }
                            @endphp
                            <div class="flex px-2 -mx-2 my-2 hover:bg-teal-800">
                                <div class="legy-cover flex-none w-20 h-16 bg-cover bg-center rounded-md">
                                    <img srcset="{{ $src }}" loading="lazy" class="rounded-md w-full h-full">
                                </div>
                                <div class="grow ml-2 overflow-hidden">
                                    <div class="flex flex-col">
                                        <div class="text-lg truncate">{{ $newlyMusic['title'] }}</div>
                                        <div class="text-xs truncate">{{ $art }}</div>
                                        <div class="text-xs flex">
                                            {{ $newlyMusic['composer'] }}
                                            <span class="text-teal-600 font-bold text-right grow">
                                                <time class="js-timeago"
                                                    datetime="{{ $uptime }}">{{ $uptime }}</time>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>
            <div class="p-2 pt-4 bg-teal-800">
                <h3 class="mt-2 mb-1 text-lg font-bold">譜面一覽</h3>
                @if (isset($musics))
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                        @foreach ($musics as $mid => $newlyMusic)
                            @php
                                $src = base_url() . '/db/pjsk/images/ab/music/jacket/' . $newlyMusic['assetbundleName'] . '/' . $newlyMusic['assetbundleName'] . '.png';
                                $uptime = date('c', $newlyMusic['publishedAt'] / 1000);
                                $art = $newlyMusic['lyricist'] != '-' ? $newlyMusic['lyricist'] : $newlyMusic['arranger'];
                                if ($newlyMusic['arranger'] != '-' && $art != $newlyMusic['arranger']) {
                                    $art .= " + {$newlyMusic['arranger']}";
                                }
                                $musicDiff = $SekaiHelper::getMusicPlayLvAndNoteCount($mid);
                            @endphp
                            <div class="flex px-2 -mx-2 my-2 hover:bg-teal-900">
                                <div class="legy-cover flex-none w-20 h-16 bg-cover bg-center rounded-md">
                                    <img srcset="{{ $src }}" loading="lazy" class="rounded-md w-full h-full">
                                </div>
                                <div class="grow ml-2 overflow-hidden">
                                    <div class="flex flex-col">
                                        <div class="text-lg truncate">{{ $newlyMusic['title'] }}</div>
                                        <div class="text-xs truncate">{{ $art }}</div>
                                        <div class="text-xs flex">
                                            {{ $newlyMusic['composer'] }}
                                            <span class="text-teal-600 font-bold text-right grow">
                                                <time class="js-timeago"
                                                    datetime="{{ $uptime }}">{{ $uptime }}</time>
                                            </span>
                                        </div>
                                        <div class="text-xs flex justify-end gap-1 text-zinc-800 font-bold">
                                            @foreach ($musicDiff as $diffName => $diffDetail)
                                                @php
                                                    $bgColor = 'rgb(237 67 101)';

                                                    if ($diffName == 'easy') {
                                                        $bgColor = 'rgb(101 220 16)';
                                                    } elseif ($diffName == 'normal') {
                                                        $bgColor = 'rgb(51 187 238)';
                                                    } elseif ($diffName == 'hard') {
                                                        $bgColor = 'rgb(207 166 82)';
                                                    } elseif ($diffName == 'expert') {
                                                        $bgColor = 'rgb(237 67 101)';
                                                    } elseif ($diffName == 'master') {
                                                        $bgColor = 'rgb(186 51 237)';
                                                    }
                                                @endphp
                                                <span class="px-2 rounded-full text-sm"
                                                    style="background-color: {{ $bgColor }}">{{ $diffDetail['playLevel'] }}</span>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
        {!! issueAdBlock() !!}
    </div>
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
