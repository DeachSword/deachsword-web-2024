@extends('pjsk.layouts.app')

@section('title', $title ?? '未知的活動')
@section('subTitle', '世界區域')

@section('PRSKAPP', '世界區域資料')

@inject('SekaiHelper', 'App\Models\pjsk\SekaiHelper')
@inject('ProjectSekai', 'App\Models\pjsk\ProjectSekai')

@php
    $imgs = $SekaiHelper->GetAreaImages($Area);
    $AreaItems = $SekaiHelper->GetAreaItems($Area);
    $ActionSets = $SekaiHelper->GetAreaActionSetsByAreaId($Area['id'])->whereNotNull("scenarioId");

    // 將所有 ActionSets 的 characterIds 欄位合併成一個陣列
    $ActionCharacters = collect($ActionSets)
        ->pluck('characterIds')
        ->flatten()
        ->unique()
        ->values();

    // 依 characterId 建立 ActionSetByCharacterId
    $ActionSetByCharacterId = [];
    foreach ($ActionSets as $set) {
        if (!empty($set['characterIds'])) {
            foreach ($set['characterIds'] as $cid) {
                if (!isset($ActionSetByCharacterId[$cid])) {
                    $ActionSetByCharacterId[$cid] = collect();
                }
                $ActionSetByCharacterId[$cid]->push($set);
            }
        }
    }
    // {"id":2458,"areaId":26,"scriptId":"as_ev_ensta_005","scenarioId":"areatalk_ev_ensta_005","isNextGrade":true,"characterIds":[289,912],"actionSetType":"limited","archiveDisplayType":"none","archivePublishedAt":1752390000000,"releaseConditionId":1
@endphp

@section('CONTENT_RAW')
    <section class="SekaiWorlds">
        <section class="SekaiWorld">
            <h1 class="text-center">{{ $title }}</h1>
            <div
                style="
                display: flex;
                flex-direction: column;
                align-items: center;
            ">
                <img data-src="{{ $imgs['worldmap'] }}" class="lazy" alt style="height: 6rem; padding: 0.25rem;width: auto;">
            </div>
        </section>
        @if ($AreaItems->count() > 0)
            <section class="SekaiWorld">
                <h3>區域物品</h3>
                <section class="ワールドイズマイン">
                    <div class="ふいに抱きしめられた">
                        <table class="SekaiTable">
                            <thead>
                                <tr>
                                    <th></th>
                                    <th class="SekaiSetting:main">物品效果</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($AreaItems as $_item)
                                    <tr>
                                        <td class="SekaiSetting:ts">
                                            <div
                                                style="
                                            display: flex;
                                            flex-direction: column;
                                            align-items: center;
                                        ">
                                                <img data-src="{{ $_item['image'] }}" class="lazy" alt
                                                    style="height: 6rem; padding: 0.25rem;width: auto;">
                                                {!! $_item['name'] !!}
                                            </div>
                                        </td>
                                        <td>
                                            @php
                                                $collapseId = 'collapse-' . \Illuminate\Support\Str::random(8);
                                                $count = $_item['levels']->count();
                                                // 取得所有等級的%數
                                                $percentMatches = [];
                                                foreach ($_item['levels'] as $_level) {
                                                    if (preg_match('/<color=[^>]+>([\d\.]+%)<\/color>/', $_level['sentence'], $match)) {
                                                        $percentMatches[$_level['level']] = $match[1];
                                                    }
                                                }

                                                // 取得最小與最大等級的%數
                                                $minLevel = $_item['levels']->min('level');
                                                $maxLevel = $_item['levels']->max('level');
                                                $minPercent = $percentMatches[$minLevel] ?? '';
                                                $maxPercent = $percentMatches[$maxLevel] ?? '';

                                                $percentRange = '';
                                                if ($minPercent && $maxPercent) {
                                                    if ($minPercent === $maxPercent) {
                                                        $percentRange = $minPercent;
                                                    } else {
                                                        $percentRange = $minPercent . ' ~ ' . $maxPercent;
                                                    }
                                                }

                                                // 取得摘要(去除%數)
                                                $firstSentence = $_item['levels']->first()->get('sentence');
                                                $buttonText = preg_replace('/<color=[^>]+>[\d\.]+%<\/color>/', '', $firstSentence);
                                                if ($percentRange) {
                                                    $buttonText = preg_replace('/<color=[^>]+>[\d\.]+%<\/color>/', '（' . $percentRange . '）', $firstSentence);
                                                }
                                                $buttonText = trim($buttonText, '。'); // 去除句尾句點

                                                // {"level":1,"sentence":"\u5929\u99ac\u53f8\u7684\u8868\u73fe\u529b\u63d0\u53472%<\/color>\u3002","areaItemId":13,"targetUnit":"any","targetCardAttr":"any","power1BonusRate":2,"power2BonusRate":2,"power3BonusRate":2,"targetGameCharacterId":13,"power1AllMatchBonusRate":2,"power2AllMatchBonusRate":2,"power3AllMatchBonusRate":2}

                                            @endphp
                                            <div class="">
                                                <button
                                                    class="btn btn-sm btn-outline-info w-100 text-start btn btn-sm btn-outline-info collapsed w-max"
                                                    type="button" data-bs-toggle="collapse"
                                                    data-bs-target="#{{ $collapseId }}" aria-expanded="false"
                                                    aria-controls="{{ $collapseId }}"
                                                    style="
                                                        text-wrap: initial;
                                                    ">
                                                    {{ $buttonText }}
                                                </button>
                                            </div>
                                            <div class="collapse visible" id="{{ $collapseId }}">
                                                <table class="SekaiTable table-hover table-sm mb-0">
                                                    <tbody>
                                                        @foreach ($_item['levels'] as $_level)
                                                            <tr>
                                                                <th class="align-middle" scope="row"
                                                                    style="width: 1%; white-space: nowrap;">
                                                                    Lv.{{ $_level['level'] }}</th>
                                                                <td class="align-middle p-0">{{ $_level['sentence'] }}</td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            </section>
        @endif
        <section class="SekaiWorld">
            <h3>區域角色</h3>
            <section class="ワールドイズマイン">
                <div class="ふいに抱きしめられた">
                    <div style="
                        display: flex;
                        flex-flow: wrap;
                        align-items: center;
                        justify-content: center;
                        align-content: stretch;
                        gap: 1rem 0.5rem;">
                        @foreach ($ActionCharacters as $_characterId)
                            <div
                                style="
                                    display: flex;
                                    flex-direction: column;
                                    align-items: center;
                                ">
                                <img data-src="{{ $SekaiHelper->GetCharacterIconByCharacter2dId($_characterId) }}"
                                    class="lazy" alt style="height: 6rem; padding: 0.25rem;width: auto;">
                                {{ $SekaiHelper->GetCharacterNameByCharacterId($_characterId) }}
                                <a
                                    href="{{ route('db.pjsk.areas.talks', ['areaId' => $Area['id'], 'character2dId' => $_characterId]) }}">
                                    <button class="btn btn-sm btn-outline-info">
                                        {{ $ActionSetByCharacterId[$_characterId]->count() }} 個對話
                                    </button>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        </section>
    </section>
@endsection
