@extends('sinoalice.app')

@section('title', $title ?? '成員列表')
@section('subTitle', $subtitle ?? '活動排名')
@section('SOAPP', 'Card List')

@section('CSS_SCDN')
@parent
    <link rel="stylesheet" media="all" href="{{ unmix4GwAssetsSea('css/sinoalice--alice-area.css') }}"
        data-turbolinks-track="reload">
@endsection

@section('content')
    @inject('AliceHelper', 'App\Models\SINoALICE\AliceHelper')
    <div id="app">
        <div class="sinalice">
            <div class="alice">
                <h1 class="text-2xl font-bold text-center">{{ $title }}</h1>
                <section class="areas">
                    <section class="bg-rose-900 rounded p-2 gap-2 flex flex-col">
                        <h4 class="text-xl font-bold">Version</h4>
                        @if (isset($alice_quest_map_mst))
                            <div>
                                Alice Quest Map Mst <span
                                    class="bg-rose-950 rounded px-2">{{ $alice_quest_map_mst ? 'v' . $alice_quest_map_mst->version : 'Nil' }}</span>
                            </div>
                        @endif
                        @if (isset($alice_quest_area_group_mst))
                            <div>
                                Alice Quest Area Group Mst <span
                                    class="bg-rose-950 rounded px-2">{{ $alice_quest_area_group_mst ? 'v' . $alice_quest_area_group_mst->version : 'Nil' }}</span>
                            </div>
                        @endif
                    </section>
                    <section class="bg-rose-900 rounded p-2 gap-2 flex flex-col">
                        @if (isset($alice_quest_area_groups))
                            @php
                                function cmp($a, $b)
                                {
                                    return $a['characterOrderNo'] > $b['characterOrderNo'];
                                }
                                $MAX_ORDER = 1;
                                $CHARACTERS = [];
                                $MAX_AREA_NO = 1;
                                $AREAS = [];
                                $AREA_GROUP_BY_MAPS = [];
                                $AREA_GROUP_BY_ORDERS = [];
                                foreach ($alice_quest_area_groups as $alice_quest_area_group) {
                                    $CHARACTERS[$alice_quest_area_group['characterOrderNo']] = $alice_quest_area_group['characterUniqueId'];
                                    if ($alice_quest_area_group['questAreaNo'] > $MAX_AREA_NO) {
                                        $MAX_AREA_NO = $alice_quest_area_group['questAreaNo'];
                                    }
                                    if (!isset($AREAS[$alice_quest_area_group['questAreaNo']])) {
                                        $AREAS[$alice_quest_area_group['questAreaNo']] = [];
                                    }
                                    $AREAS[$alice_quest_area_group['questAreaNo']][] = $alice_quest_area_group;
                                    if ($alice_quest_area_group['characterOrderNo'] > $MAX_ORDER) {
                                        $MAX_ORDER = $alice_quest_area_group['characterOrderNo'];
                                    }
                                    usort($AREAS[$alice_quest_area_group['questAreaNo']], 'cmp');
                                }
                                foreach ($AREAS as $area_no => $_areas) {
                                    $_groupby_map = [];
                                    $_groupby_order = [];
                                    foreach ($_areas as $_area) {
                                        $_groupby_order[$_area['characterOrderNo']] = $_area;
                                        if (!isset($_groupby_map[$_area['questMapMstId']])) {
                                            $_groupby_map[$_area['questMapMstId']] = [];
                                        }
                                        $_groupby_map[$_area['questMapMstId']][] = $_area;
                                    }
                                }

                                $STAGE_NAMES_BY_ORDER = [
                                    1 => '第一章',
                                    2 => '第二章',
                                    3 => '第三章',
                                    4 => '第四章',
                                    5 => '第五章',
                                ];
                                ksort($CHARACTERS);
                                //{{ json_encode($alice_quest_area_groups) }}
                            @endphp
                            <div class="chapter_group" style="--area-group-count:{{ $MAX_ORDER }};">
                                {!! '<div class="chapter_group_scroller" style="--area-group-count:' .
                                    $MAX_ORDER .
                                    ';"><div class="chapter_group_scroll" style="--area-group-count:' .
                                    $MAX_ORDER .
                                    ';">' !!}
                                @foreach ($CHARACTERS as $CHARACTER_NO => $CHARACTER_UID)
                                    @php
                                        $character_boss_img = $AliceHelper->GetQuestCharacterImage($questMapMstId, $CHARACTER_UID);
                                    @endphp
                                    <root_tree data-order="{{ $CHARACTER_NO }}">
                                        <frame_bg>
                                        </frame_bg>
                                        <chara_frame>
                                        </chara_frame>
                                        <chara style="background-image: url({!! $character_boss_img !!})">
                                        </chara>
                                    </root_tree>
                                @endforeach
                                @foreach ($CHARACTERS as $CHARACTER_NO => $CHARACTER_UID)
                                    <root_line_header></root_line_header>
                                @endforeach
                                @for ($AREA_NO = 1, $IS_GROUP = false; $AREA_NO <= $MAX_AREA_NO; $AREA_NO++, $IS_GROUP = false)
                                    @if ($AREA_NO == $MAX_AREA_NO)
                                        {!! '</div></div>' !!}
                                    @endif
                                    @if (isset($AREAS[$AREA_NO]))
                                        @php
                                            $GROUP_COUNT = 1;
                                            $GROUP_MAP_ID = 0;
                                            $PREV_ORDER = 0;
                                            $CURR_ORDER = 1;
                                            $LINE_RENDER = []; // 輸出線
                                        @endphp
                                        @foreach ($AREAS[$AREA_NO] as $AREA)
                                            @php
                                                $QUEST_MAP_ID = $AREA['questMapMstId'];
                                                if ($PREV_ORDER == $AREA['characterOrderNo']) {
                                                    continue;
                                                }
                                                $LINE_RENDER[$AREA['characterOrderNo']] = true;
                                                $AliceQuestAreaData = $AliceHelper->GetAliceQuestAreaById($GROUP_MAP_ID ?? $AREA['questAreaMstId']);
                                            @endphp
                                            @if (($IS_GROUP && $GROUP_MAP_ID == $AREA['questAreaMstId']) || !$IS_GROUP)
                                                @if (!$IS_GROUP)
                                                    @php
                                                        $GROUP_COUNT = 1;
                                                        $IS_GROUP = true;
                                                        $GROUP_MAP_ID = $AREA['questAreaMstId'];
                                                    @endphp
                                                @else
                                                    @if ($GROUP_COUNT < $MAX_ORDER)
                                                        @php
                                                            $GROUP_COUNT++;
                                                        @endphp
                                                    @endif
                                                @endif
                                            @else
                                                @if ($IS_GROUP)
                                                    @php
                                                        $IS_GROUP = false;
                                                    @endphp
                                                    {!! '<div class="chapter" style="--area-group-col-start:' .
                                                        $GROUP_COUNT .
                                                        ';--area-group-col-end:' .
                                                        $GROUP_COUNT .
                                                        ';">' !!}
                                                    @if (isset($STAGE_NAMES_BY_ORDER[$AREA_NO]))
                                                        {{ $STAGE_NAMES_BY_ORDER[$AREA_NO] }}({{ $AliceQuestAreaData ? $AliceQuestAreaData['name'] : null }})
                                                        {{ $AREA['characterOrderNo'] . '/' . $CURR_ORDER }}
                                                    @else
                                                        第{{ $AREA_NO }}章
                                                    @endif
                                                    {!! '</div>' !!}
                                                    @php
                                                        if ($CURR_ORDER < $AREA['characterOrderNo']) {
                                                            if ($AREA['characterOrderNo'] > $CURR_ORDER + $GROUP_COUNT) {
                                                                for ($ORDER_DIFF = 0; $ORDER_DIFF < $AREA['characterOrderNo'] - ($CURR_ORDER + $GROUP_COUNT); $ORDER_DIFF++) {
                                                                    echo '<div></div>';
                                                                }
                                                            }
                                                            $CURR_ORDER = $AREA['characterOrderNo'];
                                                        }
                                                    @endphp
                                                @else
                                                @endif
                                                @if ($AREA['questAreaType'] == 2)
                                                    @php
                                                        $GROUP_COUNT = 1;
                                                        $IS_GROUP = true;
                                                        $GROUP_MAP_ID = $AREA['questAreaMstId'];
                                                    @endphp
                                                @else
                                                    @php
                                                        $GROUP_COUNT = 1;
                                                        $IS_GROUP = true;
                                                        $GROUP_MAP_ID = $AREA['questAreaMstId'];
                                                    @endphp
                                                @endif
                                            @endif
                                            @php
                                                $PREV_ORDER = $AREA['characterOrderNo'];
                                            @endphp
                                        @endforeach
                                        @if ($IS_GROUP)
                                            @php
                                                $IS_GROUP = false;
                                            @endphp
                                            <div class="chapter"
                                                style="--area-group-col-start:{{ $GROUP_COUNT }};--area-group-col-end:{{ $GROUP_COUNT }};">
                                                @if (isset($STAGE_NAMES_BY_ORDER[$AREA_NO]))
                                                    {{ $STAGE_NAMES_BY_ORDER[$AREA_NO] }}
                                                @else
                                                    第{{ $AREA_NO }}章
                                                @endif
                                            </div>
                                        @endif
                                    @endif
                                    @if ($AREA_NO < $MAX_AREA_NO)
                                        @foreach ($CHARACTERS as $CHARACTER_NO => $CHARACTER_UID)
                                            @if (isset($LINE_RENDER[$CHARACTER_NO]))
                                                <root_line></root_line>
                                            @else
                                                <div></div>
                                            @endif
                                        @endforeach
                                    @endif
                                @endfor
                            </div>
                        @endif
                    </section>
            </div>
        </div>
    </div>
@endsection

@section('javascript_end')
    @if (isset($jsonData4Js))
        <script id="json-card-list" type="application/json">
            {!! $jsonData4Js !!}
        </script>
    @endif
@endsection
