@extends('pjsk.layouts.app')

@section('title', $title ?? '成員列表')

@if(isset($APP_NAME))
    @section('PRSKAPP', $APP_NAME)
@endif

@section('javascript_headers')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/clusterize.js/0.18.0/clusterize.css" integrity="sha512-EhS3ScT4pPbaBKduk1uogfaKwFP9LzodMlLzRMapRqJrhoOV6K/s6FMb00JlinE0xVUMVDS6BazFaUnlbIKXEw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/clusterize.js/0.18.0/clusterize.min.js" integrity="sha512-J9kWigtolF+Ur3ozrZwj18sLPTeAFNiwLxFHaXtmjKao7MZ1g3UWnTn8y1ChS48V2JM7ErQV2r1uMeMaplN+EA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
@endsection


@section('content')
    <div class="text-center">
        <h1>{{$title}}</h1>
    </div>

    @if(isset($musics) && count($musics) > 0)
        @inject('SekaiHelper', 'App\Models\pjsk\SekaiHelper')
        <section class="my-5">
            @php
                $clusterize_row_data = [];
                $characters_name = [];
                $musics_released = [];
                $musics_unreleased = [];
                $i = 0;
                foreach($musics as $music){
                    $musicId = $music['id'];
                    $music_name = $music['title'];
                    $releaseStatus = $music['publishedAt'] / 1000 < time() ? 'released' : 'unreleased';
                    if($music['publishedAt'] / 1000 < time()){
                        array_push($musics_released, $music);
                    }else {
                        array_push($musics_unreleased, $music);
                    }
                    array_push($clusterize_row_data, "<tr>
                        <td style=\"height: 132px;\">
                            ". $SekaiHelper->issueMusicCoverByData($music) ."
                        </td>
                        <td> 
                            {$music_name} 
                        </td>
                        <td class=\"d-none\"> 0 </td>
                        <td class=\"d-none\"> 0 </td>
                        <td class=\"d-none\"> 0 </td>
                        <td class=\"d-none\"> {$releaseStatus} </td>
                        <td> 0 </td>
                    </tr>");
                    $i++;
                }
                $musics_released_sort = array_column($musics_released, 'publishedAt');
                array_multisort($musics_released_sort, SORT_ASC, $musics_released);
                $musics_unreleased_sort = array_column($musics_unreleased, 'publishedAt');
                array_multisort($musics_unreleased_sort, SORT_ASC, $musics_unreleased);
            @endphp
            <section class="my-3">
                <h3>即將公開</h3>
                @if(count($musics_unreleased) > 0)
                    <div class="row row-cols-md-2 row-cols-lg-3 row-cols-xl-4">
                            @foreach($musics_unreleased as $_music)
                            <div class="mb-3">
                                {!! $SekaiHelper->issueMusicByData($_music) !!}
                            </div>
                        @endforeach
                    </div>
                @else
                    所有歌曲都已發布>w<
                @endif
            </section>
            
            <section class="my-3">
                <h3>已公開</h3>
                @if(count($musics_released) > 0)
                    <div class="row row-cols-md-2 row-cols-lg-3 row-cols-xl-4">
                            @foreach($musics_released as $_music)
                            <div class="mb-3">
                                {!! $SekaiHelper->issueMusicByData($_music) !!}
                            </div>
                        @endforeach
                    </div>
                @else
                    沒有資料;;
                @endif
            </section>
            
            <script>
                $(function() {
                    /*
                    * Fetch suitable rows
                    */
                    var filterRows = function(_rows) {
                        var results = [];
                        for(var i = 0, ii = _rows.length; i < ii; i++) {
                        if(clusterize_rows[i].active) results.push(clusterize_rows[i].markup)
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
                        for(var i = 0, ii = clusterize_rows.length; i < ii; i++) {
                            var suitable = false;
                            if(clusterize_rows[i].toString().indexOf(search.value) + 1){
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
                        for(var i = 0; i < clusterize_rows.length; i++) {
                            var rows = $(clusterize_rows[i]);
                            var scd = JSON.parse(rows.attr('data-scd') ?? '[]');
                            var canShow = true;
                            var _scd = scd.filter(
                                function(cdata){
                                    return cdata.v == scd_unit.v;
                                }
                            );
                            const index = scd.findIndex(x => 
                                x.k === scd_unit.k &&
                                x.v === scd_unit.v &&
                                x.t === scd_unit.t &&
                                x.g === scd_unit.g
                            );
                            if(index > -1) {
                                if(!sc) scd.splice(index, 1);
                            }else{
                                if(sc) scd.push(scd_unit);
                            }
                            if(scd.length > 0){
                                var canShow = false;
                                var isShow = rows.css('display') != 'none'
                                var groups = [];
                                var groups_valid = [];
                                scd.forEach(cdata => {
                                    var searchText = rows.find('td').eq(cdata.k).text().trim();
                                    if(groups.indexOf(cdata.g) == -1) groups.push(cdata.g);
                                    switch (cdata['t']) {
                                        case 0:
                                            if(searchText == cdata.v){
                                                canShow = true;
                                                if(groups_valid.indexOf(cdata.g) == -1) groups_valid.push(cdata.g);
                                            }
                                            break;
                                        case 1:
                                            if(searchText.indexOf(cdata.v) > -1){
                                                canShow = true;
                                                if(groups_valid.indexOf(cdata.g) == -1) groups_valid.push(cdata.g);
                                            }
                                            break;
                                    
                                        default:
                                            console.log(cdata['t']);
                                            break;
                                    }
                                });
                                if(groups.length != groups_valid.length){
                                    canShow = false;
                                }
                            }else{
                                canShow = true;
                            }
                            if(canShow){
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
        $(function () {
            var lazyLoadInstance = new LazyLoad({
                // Your custom settings go here
            });
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
            var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
            })
        })
    </script>
@endsection