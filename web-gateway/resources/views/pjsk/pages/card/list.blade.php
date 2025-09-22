@extends('pjsk.layouts.app')

@section('title', $title ?? '成員列表')

@if (isset($APP_NAME))
    @section('PRSKAPP', $APP_NAME)
@endif

@section('javascript_headers')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/clusterize.js/0.18.0/clusterize.css"
        integrity="sha512-EhS3ScT4pPbaBKduk1uogfaKwFP9LzodMlLzRMapRqJrhoOV6K/s6FMb00JlinE0xVUMVDS6BazFaUnlbIKXEw=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/clusterize.js/0.18.0/clusterize.min.js"
        integrity="sha512-J9kWigtolF+Ur3ozrZwj18sLPTeAFNiwLxFHaXtmjKao7MZ1g3UWnTn8y1ChS48V2JM7ErQV2r1uMeMaplN+EA=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>
@endsection


@section('content')
    <div class="text-center">
        <h1>{{ $title }}</h1>
    </div>
    {{-- @if (isset($characters) && count($characters) > 0)
        <section class="my-5">
            <h3>
                角色
            </h3>
            <nav>
                <div class="nav nav-tabs" id="nav-tab" role="tablist">
                    @foreach ($characters as $ck => $cv)
                        <button class="nav-link{{  $loop->first ? ' active' : '' }}" data-bs-toggle="tab" data-bs-target="#nav-characters-{{ $ck }}" type="button" role="tab" aria-selected="true">
                            {{ isset($gameCharacters[$ck]) ? 
                                (isset($gameCharacters[$ck]['firstName']) ? $gameCharacters[$ck]['firstName'] : '') . 
                                (isset($gameCharacters[$ck]['givenName']) ? $gameCharacters[$ck]['givenName'] : '') :
                            '???' }}
                        </button>
                    @endforeach
                </div>
            </nav>
            <div class="tab-content">
                @foreach ($characters as $ck => $cv)
                    <div class="tab-pane fade{{  $loop->first ? ' show active' : '' }}" id="nav-characters-{{ $ck }}" role="tabpanel" aria-labelledby="home-tab">
                        <table class="table table-dark">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>名前</th>
                                    <th>稀有度</th>
                                    <th>技能名</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($cv as $character)
                                    <tr>
                                        <td>
                                            <img srcset="{{ url('db/pjsk/images/ab/character/member_cutout/'. $character['assetbundleName'] . '/normal.png') }}" style="max-width: 128px">
                                        </td>
                                        <td>{{ $character['prefix'] }}</td>
                                        <td>{{ $character['rarity'] }}</td>
                                        <td>{{ $character['cardSkillName'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                         </table>
                    </div>
                @endforeach
            </div>
        </section>
    @else
        沒有任何資料どこ━━━━(゜∀゜三゜∀゜)━━━━!!??
    @endif --}}

    @if (isset($cards) && count($cards) > 0)
        @inject('SekaiHelper', 'App\Models\pjsk\SekaiHelper')
        <section class="my-5">
            @php
                $clusterize_row_data = [];
                $characters_name = [];
                $i = 0;
                foreach ($cards as $card) {
                    $characterId = $card['characterId'];
                    $gameCharacter = $gameCharacters[$card['characterId']];
                    $unitType = $gameCharacters[$characterId]['unit'];
                    $attrType = $card['attr'];
                    $supportUnitType = $card['supportUnit'] != 'none' ? ', ' . $card['supportUnit'] : '';
                    $character_name = (isset($gameCharacter['firstName']) ? $gameCharacter['firstName'] : '') . (isset($gameCharacter['givenName']) ? $gameCharacter['givenName'] : '');
                    if (!in_array($character_name, $characters_name)) {
                        $characters_name[] = $character_name;
                    }
                    $rarity = $SekaiHelper::GetRatityByType($card['cardRarityType']);
                    $releaseStatus = $card['archivePublishedAt'] / 1000 < time() ? 'released' : 'unreleased';
                    array_push(
                        $clusterize_row_data,
                        "<tr>
                            <td style=\"height: 132px;\">
                                " .
                            $SekaiHelper->issueCardIconByCardData($card) .
                            "
                                <br /> {$card['prefix']}
                            </td>
                            <td class=\"d-none\"> {$character_name} </td>
                            <td class=\"d-none\"> {$unitType} , {$supportUnitType} </td>
                            <td class=\"d-none\"> {$attrType} </td>
                            <td class=\"d-none\"> {$rarity} </td>
                            <td class=\"d-none\"> {$releaseStatus} </td>
                            <td> {$card['cardSkillName']} </td>
                        </tr>",
                    );
                    $i++;
                }
            @endphp
            <div class="my-3 row g-0 row-cols-2 row-cols-sm-3 row-cols-md-3 row-cols-lg-5 row-cols-xl-6">
                @foreach ($characters_name as $cn)
                    <div class="col">
                        <div class="form-check-inline form-switch">
                            <input class="form-check-input" type="checkbox" data-ds-search-key="1"
                                data-ds-search-value="{{ $cn }}" data-ds-search-group="character"
                                name="checkboxForSearchByDS">
                            <span class="form-check-label">{{ $cn }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="my-3 row g-0 row-cols-3 row-cols-lg-6">
                @foreach ($unitTypes as $utn => $utv)
                    <div class="col">
                        <div class="form-check-inline form-switch">
                            <input class="form-check-input align-middle" type="checkbox" data-ds-search-key="2"
                                data-ds-search-value="{{ $utn }}" data-ds-search-group="type"
                                data-ds-search-type="1" name="checkboxForSearchByDS">
                            <span class="form-check-label">
                                <img data-src="{{ url('db/pjsk/images/ab/_/logo_' . $utn . '.png') }}"
                                    style="height: 33px;" class="lazy">
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="my-3 row g-0 row-cols-5 row-cols-sm-5 row-cols-md-auto">
                @foreach ($attrTypes as $atn)
                    <div class="col">
                        <div class="form-check-inline form-switch">
                            <input class="form-check-input align-middle" type="checkbox" data-ds-search-key="3"
                                data-ds-search-value="{{ $atn }}" data-ds-search-group="attr"
                                data-ds-search-type="0" name="checkboxForSearchByDS">
                            <span class="form-check-label">
                                <img data-src="{{ url('db/pjsk/images/ab/_/icon_attribute_' . $atn . '.png') }}"
                                    style="height: 22px;" class="lazy">
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="my-3 text-end">
                @foreach ([1, 2, 3, 4, 7] as $rtn)
                    <div class="form-check-inline form-switch">
                        <input class="form-check-input align-middle" type="checkbox" data-ds-search-key="4"
                            data-ds-search-value="{{ $rtn }}" data-ds-search-group="rarity" data-ds-search-type="0"
                            name="checkboxForSearchByDS">
                        <span class="form-check-label">
                            @if ($rtn === 7)
                                生日限定
                            @else
                                ★{{ $rtn }}
                            @endif
                        </span>
                    </div>
                @endforeach
            </div>
            <div class="my-3 text-end d-none">
                @foreach (['released', 'unreleased'] as $retn)
                    <div class="form-check-inline form-switch">
                        <input class="form-check-input align-middle" type="checkbox" data-ds-search-key="5"
                            data-ds-search-value="{{ $retn }}" data-ds-search-group="release"
                            data-ds-search-type="0" name="checkboxForSearchByDS">
                        <span class="form-check-label">
                            {{ [
                                'released' => '已解放',
                                'unreleased' => '未解放',
                            ][$retn] }}
                        </span>
                    </div>
                @endforeach
            </div>
            <table class="table table-striped table-dark table-bordered w-100" style="margin-bottom: 0;"
                id="init_data_headers">
                <thead>
                    <tr>
                        <th> # </th>
                        <th class="d-none"></th>
                        <th class="d-none"></th>
                        <th class="d-none"></th>
                        <th class="d-none"></th>
                        <th class="d-none"></th>
                        <th> 技能名 </th>
                    </tr>
                </thead>
            </table>
            <div id="init_data_area" class="clusterize-scroll" style="max-height: 60vh;overflow-y: overlay;">
                <table class="table table-striped table-dark table-bordered w-100" style="margin-bottom: 0;">
                    <tbody id="init_data" class="clusterize-content">
                        <tr class="clusterize-no-data">
                            <td>載入資料中...ﾚ(ﾟ∀ﾟ;)ﾍ=З=З=З</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <script>
                $(function() {
                    /*
                     * Fetch suitable rows
                     */
                    var filterRows = function(_rows) {
                        var results = [];
                        for (var i = 0, ii = _rows.length; i < ii; i++) {
                            if (clusterize_rows[i].active) results.push(clusterize_rows[i].markup)
                        }
                        return results;
                    }

                    var fitHeaderColumns = (function() {
                        var prevWidth = [];
                        return function() {
                            var $firstRow = $contentArea.find('tr:not(.clusterize-extra-row):first');
                            var columnsWidth = [];
                            $firstRow.children().each(function() {
                                columnsWidth.push($(this).width());
                            });
                            //if (columnsWidth.toString() == prevWidth.toString()) return;
                            $headersArea.find('tr').children().each(function(i) {
                                $(this).width(columnsWidth[i]);
                            });
                            prevWidth = columnsWidth;
                        }
                    })();

                    /**
                     * Keep header equal width to tbody
                     */
                    var setHeaderWidth = function() {
                        $headersArea.width($contentArea.width());
                    }

                    /**
                     * Set left offset to header to keep equal horizontal scroll position
                     */
                    var setHeaderLeftMargin = function(scrollLeft) {
                        $headersArea.css('margin-left', -scrollLeft);
                    }
                    /**
                     * Init Clusterize
                     */
                    var $scrollArea = $("#init_data_area");
                    var $contentArea = $("#init_data");
                    var $headersArea = $("#init_data_headers");
                    var clusterize_rows = {!! json_encode($clusterize_row_data) !!};
                    var clusterize = new Clusterize({
                        rows: clusterize_rows,
                        scrollId: 'init_data_area',
                        contentId: 'init_data',
                        callbacks: {
                            clusterChanged: function() {
                                fitHeaderColumns();
                                setHeaderWidth();
                            }
                        }
                    });
                    onSearchName = function(search) {
                        var filterRows = []
                        for (var i = 0, ii = clusterize_rows.length; i < ii; i++) {
                            var suitable = false;
                            if (clusterize_rows[i].toString().indexOf(search.value) + 1) {
                                suitable = true;
                                filterRows.push(clusterize_rows[i]); // suitable
                            }
                        }
                        clusterize.update(filterRows);
                    }
                    var lazyLoadInstance = new LazyLoad({
                        // Your custom settings go here
                    });
                    $("input[name=checkboxForSearchByDS]").change(function() {
                        var sc = this.checked;
                        var sd = $('#init_data');
                        var sg = $(this).data('ds-search-group');
                        var sk = $(this).data('ds-search-key');
                        var sv = $(this).data('ds-search-value');
                        var st = $(this).data('ds-search-type') ?? 0;
                        var rowsLength = sd.find('tr:last').index() + 1;
                        var filterRows = [];
                        const scd_unit = {
                            "k": sk,
                            "v": sv,
                            "t": st,
                            "g": sg
                        };
                        for (var i = 0; i < clusterize_rows.length; i++) {
                            var rows = $(clusterize_rows[i]);
                            var scd = JSON.parse(rows.attr('data-scd') ?? '[]');
                            var canShow = true;
                            var _scd = scd.filter(
                                function(cdata) {
                                    return cdata.v == scd_unit.v;
                                }
                            );
                            const index = scd.findIndex(x =>
                                x.k === scd_unit.k &&
                                x.v === scd_unit.v &&
                                x.t === scd_unit.t &&
                                x.g === scd_unit.g
                            );
                            if (index > -1) {
                                if (!sc) scd.splice(index, 1);
                            } else {
                                if (sc) scd.push(scd_unit);
                            }
                            if (scd.length > 0) {
                                var canShow = false;
                                var isShow = rows.css('display') != 'none'
                                var groups = [];
                                var groups_valid = [];
                                scd.forEach(cdata => {
                                    var searchText = rows.find('td').eq(cdata.k).text().trim();
                                    if (groups.indexOf(cdata.g) == -1) groups.push(cdata.g);
                                    switch (cdata['t']) {
                                        case 0:
                                            if (searchText == cdata.v) {
                                                canShow = true;
                                                if (groups_valid.indexOf(cdata.g) == -1) groups_valid.push(
                                                    cdata.g);
                                            }
                                            break;
                                        case 1:
                                            if (searchText.indexOf(cdata.v) > -1) {
                                                canShow = true;
                                                if (groups_valid.indexOf(cdata.g) == -1) groups_valid.push(
                                                    cdata.g);
                                            }
                                            break;

                                        default:
                                            console.log(cdata['t']);
                                            break;
                                    }
                                });
                                if (groups.length != groups_valid.length) {
                                    canShow = false;
                                }
                            } else {
                                canShow = true;
                            }
                            if (canShow) {
                                filterRows.push(rows[0].outerHTML);
                            }
                            rows.attr('data-scd', JSON.stringify(scd));
                            clusterize_rows[i] = rows[0].outerHTML
                        }
                        clusterize.update(filterRows);
                        lazyLoadInstance.update();
                    });
                });
            </script>
        </section>
    @else
        沒有任何資料どこ━━━━(゜∀゜三゜∀゜)━━━━!!??
    @endif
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
