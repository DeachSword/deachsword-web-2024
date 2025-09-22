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
                                $MIN_ORDER = 5;
                                $MAX_ORDER = 1;
                                $FIXED_ORDER = 0;
                                $FIXED_ORDER_DIFF = 0;
                                $FIXED_ORDER_COL = 0;
                                $MANY_CHAR_MID = [664];
                                $CHARACTERS = [];
                                $CHARACTER_ORDERS = [];
                                $CHARACTER_GROUP_BY_UIDS = [];
                                $MAX_AREA_NO = 1;
                                $AREAS = [];
                                $AREA_GROUP_BY_MAPS = [];
                                $AREA_GROUP_BY_ORDERS = [];
                                foreach ($alice_quest_area_groups as $alice_quest_area_group) {
                                    // 先檢查角色order
                                    $CHARACTER_ORDERS[$alice_quest_area_group['characterUniqueId']] = $alice_quest_area_group['characterOrderNo'];
                                    if ($alice_quest_area_group['characterOrderNo'] > $MAX_ORDER) {
                                        $MAX_ORDER = $alice_quest_area_group['characterOrderNo'];
                                    }
                                }
                                // 檢查重複的ORDER
                                foreach ($CHARACTER_ORDERS as $characterUniqueId => $characterOrderNo) {
                                    // 先檢查角色order
                                    if (isset($CHARACTERS[$characterOrderNo]) && in_array($questMapMstId, $MANY_CHAR_MID)) {
                                        $MAX_ORDER++;
                                        $CHARACTERS[$MAX_ORDER] = $characterUniqueId;
                                        $CHARACTER_ORDERS[$characterUniqueId] = $MAX_ORDER;
                                    } else {
                                        $CHARACTERS[$characterOrderNo] = $characterUniqueId;
                                    }
                                }
                                // 處理quest area
                                foreach ($alice_quest_area_groups as $alice_quest_area_group) {
                                    // 重設order
                                    $alice_quest_area_group['characterOrderNo'] = $CHARACTER_ORDERS[$alice_quest_area_group['characterUniqueId']];

                                    if ($alice_quest_area_group['questAreaNo'] > $MAX_AREA_NO) {
                                        $MAX_AREA_NO = $alice_quest_area_group['questAreaNo'];
                                    }
                                    if (!isset($AREAS[$alice_quest_area_group['questAreaNo']])) {
                                        $AREAS[$alice_quest_area_group['questAreaNo']] = [];
                                    }
                                    $AREAS[$alice_quest_area_group['questAreaNo']][] = $alice_quest_area_group;
                                    usort($AREAS[$alice_quest_area_group['questAreaNo']], 'cmp');
                                }
                                // echo json_encode($CHARACTER_ORDERS);
                                //  echo json_encode($CHARACTER_GROUP_BY_UIDS);
                                foreach ($AREAS as $area_no => $_areas) {
                                    $_groupby_map = [];
                                    $_groupby_order = [];
                                    foreach ($_areas as $_area) {
                                        $_groupby_order[$_area['characterOrderNo']] = $_area;
                                        if (!isset($_groupby_map[$_area['questAreaMstId']])) {
                                            $_groupby_map[$_area['questAreaMstId']] = [];
                                        }
                                        $_groupby_map[$_area['questAreaMstId']][] = $_area;
                                    }
                                    $AREA_GROUP_BY_MAPS[$area_no] = $_groupby_map;
                                    $AREA_GROUP_BY_ORDERS[$area_no] = $_groupby_order;
                                }

                                $STAGE_NAMES_BY_ORDER = [
                                    1 => '第一章',
                                    2 => '第二章',
                                    3 => '第三章',
                                    4 => '第四章',
                                    5 => '第五章',
                                    6 => '第六章',
                                    7 => '終章',
                                ];
                                ksort($CHARACTERS);
                                if ($MIN_ORDER > $MAX_ORDER) {
                                    // 1 -> 5 // 3
                                    // 2 -> 6 // 3, 4
                                    // 3 -> 5 // 2, 3, 4
                                    // 4 -> 6 // 2, 3, 4, 5
                                    $FIXED_ORDER_DIFF = $MIN_ORDER - $MAX_ORDER;
                                    $FIXED_ORDER = $MAX_ORDER % 2 == 1 ? 5 : 6;
                                    $FIXED_ORDER_COL = in_array($MAX_ORDER, [1, 2]) ? 2 : 1;
                                    $MAX_ORDER += $FIXED_ORDER - 1;
                                }
                            @endphp
                            <div class="chapter_group" style="--area-group-count:{{ $MAX_ORDER }};">
                                {!! '<div class="chapter_group_scroller" style="--area-group-count:' .
                                    $MAX_ORDER .
                                    ';"><div class="chapter_group_scroll" style="--area-group-count:' .
                                    $MAX_ORDER .
                                    ';">' !!}
                                <div class="chapter_group_scroll"
                                    style="--area-group-count: {{ $FIXED_ORDER }};grid-column: span {{ $MAX_ORDER }};">
                                    @foreach ($CHARACTERS as $CHARACTER_NO => $CHARACTER_UID)
                                        @php
                                            $character_boss_img = $AliceHelper->GetQuestCharacterImage($questMapMstId, $CHARACTER_UID);
                                        @endphp

                                        <root_tree data-order="{{ $CHARACTER_NO }}"
                                            style="grid-column: {{ $CHARACTER_NO + $FIXED_ORDER_COL }};">
                                            <frame_bg>
                                            </frame_bg>
                                            <chara_frame>
                                            </chara_frame>
                                            <chara style="background-image: url({!! $character_boss_img !!})">
                                            </chara>
                                        </root_tree>
                                    @endforeach
                                </div>
                                <div class="chapter_group_scroll"
                                    style="--area-group-count: {{ $FIXED_ORDER }};grid-column: span {{ $MAX_ORDER }};">
                                    @foreach ($CHARACTERS as $CHARACTER_NO => $CHARACTER_UID)
                                        @php
                                            $G_ORDER = $AREA_GROUP_BY_ORDERS[1];
                                        @endphp
                                        @if (isset($G_ORDER[$CHARACTER_NO]))
                                            <root_line_header style="grid-column: {{ $CHARACTER_NO + $FIXED_ORDER_COL }};">
                                            </root_line_header>
                                        @else
                                            <div style="grid-column: {{ $CHARACTER_NO + $FIXED_ORDER_COL }};"></div>
                                        @endif
                                    @endforeach
                                </div>
                                @for ($AREA_NO = 1; $AREA_NO <= $MAX_AREA_NO; $AREA_NO++)
                                    @if ($AREA_NO == $MAX_AREA_NO)
                                        {!! '</div></div>' !!}
                                    @endif
                                    @php
                                        $G_MAP = $AREA_GROUP_BY_MAPS[$AREA_NO];
                                        $G_ORDER = $AREA_GROUP_BY_ORDERS[$AREA_NO];
                                        $G_ORDER_NEXT = isset($AREA_GROUP_BY_ORDERS[$AREA_NO + 1]) ? $AREA_GROUP_BY_ORDERS[$AREA_NO + 1] : null;
                                    @endphp
                                    @for ($CURR_ORDER = 1; $CURR_ORDER <= $MAX_ORDER; $CURR_ORDER += 1 + $FIXED_ORDER_DIFF)
                                        @if (isset($G_ORDER[$CURR_ORDER]))
                                            @php
                                                $AREA = $G_ORDER[$CURR_ORDER];
                                                // $AliceQuestAreaData = $AliceHelper->GetAliceQuestAreaById($AREA['questAreaMstId']);
                                                $G_START = -1;
                                                $G_END = -1;
                                                foreach ($G_MAP[$AREA['questAreaMstId']] as $_area) {
                                                    // 抓開始和結束
                                                    if ($G_START == -1) {
                                                        $G_START = $_area['characterOrderNo'];
                                                        $G_END = $_area['characterOrderNo'];
                                                    } else {
                                                        if ($G_START > $_area['characterOrderNo']) {
                                                            $G_START = $_area['characterOrderNo'];
                                                        }
                                                        if ($G_END < $_area['characterOrderNo']) {
                                                            $G_END = $_area['characterOrderNo'];
                                                        }
                                                    }
                                                }
                                                $G_COUNT = $G_END - $G_START + 1;
                                                $CURR_ORDER += $G_COUNT - 1;
                                            @endphp
                                            <div class="chapter"
                                                style="--area-group-col-start:{{ $G_COUNT + $FIXED_ORDER_DIFF }};--area-group-col-end:{{ $G_COUNT + $FIXED_ORDER_DIFF }};">
                                                @if (isset($STAGE_NAMES_BY_ORDER[$AREA_NO]))
                                                    {{ $STAGE_NAMES_BY_ORDER[$AREA_NO] }}
                                                @else
                                                    第{{ $AREA_NO }}章
                                                @endif
                                            </div>
                                        @else
                                            <div></div>
                                        @endif
                                    @endfor
                                    @if ($G_ORDER_NEXT != null)
                                        @for ($CURR_ORDER = 1; $CURR_ORDER + $FIXED_ORDER_DIFF <= $MAX_ORDER; $CURR_ORDER += 1 + $FIXED_ORDER_DIFF)
                                            @php
                                                $LINE_RENDED = false;
                                                $LINE_RENDER = [
                                                    365 => [
                                                        2 => [1, 2],
                                                        3 => [1, 4],
                                                        4 => [1, 4],
                                                    ],
                                                    487 => [
                                                        4 => [1, 2],
                                                        5 => [1, 4],
                                                    ],
                                                    664 => [
                                                        1 => [1, 2],
                                                        2 => [1, 4],
                                                        3 => [1, 4],
                                                    ],
                                                ];
                                            @endphp
                                            @if (isset($LINE_RENDER[$questMapMstId]))
                                                @if (isset($LINE_RENDER[$questMapMstId][$AREA_NO]))
                                                    @php
                                                        $LINE_RENDED = true;
                                                        [$LINE_COUNT, $LINE_SPAN] = $LINE_RENDER[$questMapMstId][$AREA_NO];
                                                        if (isset($G_ORDER[$CURR_ORDER])) {
                                                            $AREA = $G_ORDER[$CURR_ORDER];

                                                            $G_START = -1;
                                                            $G_END = -1;
                                                            foreach ($G_MAP[$AREA['questAreaMstId']] as $_area) {
                                                                // 抓開始和結束
                                                                if ($G_START == -1) {
                                                                    $G_START = $_area['characterOrderNo'];
                                                                    $G_END = $_area['characterOrderNo'];
                                                                } else {
                                                                    if ($G_START > $_area['characterOrderNo']) {
                                                                        $G_START = $_area['characterOrderNo'];
                                                                    }
                                                                    if ($G_END < $_area['characterOrderNo']) {
                                                                        $G_END = $_area['characterOrderNo'];
                                                                    }
                                                                }
                                                            }
                                                            $LINE_SPAN = $G_END - $G_START + 1 + $FIXED_ORDER_DIFF;
                                                        }
                                                    @endphp
                                                    @if (isset($G_ORDER_NEXT[$CURR_ORDER]))
                                                        @php
                                                            $CURR_ORDER += $LINE_SPAN - 1;
                                                        @endphp
                                                        <div class="chapter_group"
                                                            style="--area-group-count: 1;grid-column: span {{ $LINE_SPAN }};">
                                                            <root_line></root_line>
                                                        </div>
                                                    @else
                                                        <div></div>
                                                    @endif
                                                @endif
                                            @endif
                                            @if (!$LINE_RENDED)
                                                @if (isset($G_ORDER_NEXT[$CURR_ORDER]) && isset($G_ORDER[$CURR_ORDER]))
                                                    <root_line></root_line>
                                                @else
                                                    <div></div>
                                                @endif
                                            @endif
                                        @endfor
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
