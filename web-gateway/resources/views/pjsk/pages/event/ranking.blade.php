@extends('pjsk.layouts.app')

@section('title', $title ?? '未知的活動')
@section('subTitle', $subTitle ?? '活動排名')
@section('APP_NAME', '活動排名')

@section('javascript_headers')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/clusterize.js/0.18.0/clusterize.css" integrity="sha512-EhS3ScT4pPbaBKduk1uogfaKwFP9LzodMlLzRMapRqJrhoOV6K/s6FMb00JlinE0xVUMVDS6BazFaUnlbIKXEw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/clusterize.js/0.18.0/clusterize.min.js" integrity="sha512-J9kWigtolF+Ur3ozrZwj18sLPTeAFNiwLxFHaXtmjKao7MZ1g3UWnTn8y1ChS48V2JM7ErQV2r1uMeMaplN+EA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
@endsection



@section('content')
    <div class="text-center">
        <h1>{{$title}}</h1>
    </div>
    @if(isset($rankings) && count($rankings) > 0)
        <div class="text-center mb-5">
            <font size=3px>共計 <font style="color:RED"> {{ count($rankings) }} </font> 位玩家參與此活動 </font><small class="text-muted">(因差異可能並非實際數字)</small>
        </div>
        
        <div class="text-end">
            <input class="form-control" type="text" id="init_data_search" placeholder="玩家名稱" onkeyup="onSearchName(this)"/>
        </div>
        <table class="table table-striped table-dark table-bordered w-100" style="margin-bottom: 0; overflow: hidden;" id="init_data_headers">
            <thead>
                <tr>
                    <th> # </th>
                    <th> 玩家 </th>
                    <th> 分數 </th>
                </tr>
            </thead>
        </table>
        <div id="init_data_area" class="clusterize-scroll" style="max-height: 60vh;overflow-y: overlay;">
            <table class="table table-striped table-dark table-bordered w-100" style="margin-bottom: 0;">
                <tbody id="init_data" class="clusterize-content">
                    <tr class="clusterize-no-data">
                        <td>載入資料中...ﾚ(ﾟ∀ﾟ;)ﾍ=З=З=З</td>
                    </tr>
                    @php
                        $clusterize_row_data = [];
                        $i = 0;
                        foreach($rankings as $rank){
                            if(empty($rank['name']) || ctype_space($rank['name'])){
                                $rank['name'] = '(這個是空白名然後被管理員強制設到一個長到靠北的名子)';
                            }
                            array_push($clusterize_row_data, "<tr>
                            <td> 
                                {$rank['rank']} 
                            </td>
                            <td> 
                                <a href=\"". route('db.pjsk.player.info', ['playerId' => $rank['userId']]) ."\">
                                    " . htmlentities($rank['name']) ."
                                </a>
                            </td>
                            <td> {$rank['score']} </td>
                        </tr>");
                            $i++;
                            if($i >= 10000){
                                break;
                            }
                        }
                    @endphp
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
                    console.log($firstRow);
                    //if (columnsWidth.toString() == prevWidth.toString()) return;
                    $headersArea.find('tr').children().each(function(i) {
                        console.log(columnsWidth[i]);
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
                    console.log(search.value);
                    filterRows = []
                    for(var i = 0, ii = clusterize_rows.length; i < ii; i++) {
                        var suitable = false;
                        if(clusterize_rows[i].toString().indexOf(search.value) + 1){
                            suitable = true;
                            filterRows.push(clusterize_rows[i]); // suitable
                        }
                    }
                    console.log(filterRows);
                    clusterize.update(filterRows);
                }
            });
        </script>
    @else
        沒有任何記錄！
    @endif
@endsection