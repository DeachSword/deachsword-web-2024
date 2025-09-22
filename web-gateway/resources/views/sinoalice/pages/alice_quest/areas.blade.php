@extends('sinoalice.app')

@section('title', $title ?? '成員列表')
@section('subTitle', $subtitle ?? '活動排名')
@section('SOAPP', 'Card List')

@section('CSS_SCDN')
@parent
    <link rel="stylesheet" media="all" href="{{ unmix4GwAssetsSea('css/sinoalice--alice-quest.css') }}"
        data-turbolinks-track="reload">
@endsection

@section('content')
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
                    <section class="lib">
                        @php
                            $MapType = [
                                'RightBottom', // 1,
                                'LeftBottom',
                                'RightTop',
                                'LeftTop',
                            ];
                            $QuestMapType = ['Normal' => 0, 'Event' => 1, 'Test' => 9];
                            $QuestAreaType = ['None', 'Normal', 'CrossStory'];
                            $QuestMapGroupType = ['None', 'Impulse', 'Hatred', 'Real', 'Fusion', 'Selection', 'SelectionSecond', 'Author', 'SinoAlice'];
                            $QuestMapCategory = ['Normal', 'MapScroll', 'EventHotSpringTop', 'Map2D', 'CharaTalkEvent', 'Sunburn', 'Mystery', 'SchooolExam', 'OtomeGameEvent', 'Prison', 'SixthAnniversary', 'SummerFesEvent'];

                            // {"mapList": [{"questMapMstId": 1, "isView": true, "isNameChange": false}, {"questMapMstId": 2, "isView": false, "isNameChange": false}, {"questMapMstId": 3, "isView": false, "isNameChange": false}, {"questMapMstId": 4, "isView": false, "isNameChange": false}, {"questMapMstId": 59, "isView": false, "isNameChange": false}, {"questMapMstId": 173, "isView": false, "isNameChange": false}, {"questMapMstId": 187, "isView": false, "isNameChange": false}, {"questMapMstId": 206, "isView": false, "isNameChange": false}, {"questMapMstId": 363, "isView": false, "isNameChange": false}, {"questMapMstId": 365, "isView": false, "isNameChange": false}, {"questMapMstId": 487, "isView": false, "isNameChange": false}, {"questMapMstId": 576, "isView": false, "isNameChange": false}, {"questMapMstId": 582, "isView": false, "isNameChange": false}, {"questMapMstId": 605, "isView": false, "isNameChange": false}, {"questMapMstId": 630, "isView": false, "isNameChange": false}, {"questMapMstId": 639, "isView": false, "isNameChange": false}, {"questMapMstId": 664, "isView": false, "isNameChange": false}, {"questMapMstId": 681, "isView": false, "isNameChange": false}]}
                            $alice_map_ids = [1, 2, 3, 4, 59, 173, 187, 206, 363, 365, 487, 576, 582, 605, 630, 639, 664, 681];

                            $alice_quest_maps = [];
                            if (isset($alice_quest_map_mst) && $alice_quest_map_mst) {
                                foreach ($alice_quest_map_mst->data as $alice_quest_map) {
                                    if (/*$alice_quest_map['mapType'] == 0*/ in_array($alice_quest_map['questMapMstId'], $alice_map_ids) && $alice_quest_map['mapGroupLv'] == 1) {
                                        $alice_quest_maps[] = $alice_quest_map;
                                    }
                                }
                            }
                        @endphp
                        <pages>
                            @foreach ($alice_quest_maps as $_alice_quest_map)
                                @continue($_alice_quest_map['questMapMstId'] == 206)
                                <a
                                    href={{ route('db.sinoalice.region.quest.area', ['region' => 'jp', 'questMapMstId' => $_alice_quest_map['questMapMstId']]) }}>
                                    <page>
                                        <page_field>
                                            <sheen_{{ $_alice_quest_map['mapGroup'] }}>
                                                </sheen_{{ $_alice_quest_map['mapGroup'] }}>
                                        </page_field>
                                        <name_field>
                                            <name>{{ $_alice_quest_map['name'] }}</name>
                                        </name_field>
                                    </page>
                                </a>
                            @endforeach
                        </pages>
                    </section>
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
