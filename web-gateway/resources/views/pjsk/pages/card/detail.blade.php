@extends('pjsk.layouts.app')

@section('title', $title ?? '未知的活動')

@if(isset($imageUrl))
    @section('image_url', $imageUrl)
@endif

@if(isset($APP_NAME))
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
    @if (isset($card) && $card != null)
        @inject('ProjectSekai', 'App\Models\pjsk\ProjectSekai')
        @inject('SekaiHelper', 'App\Models\pjsk\SekaiHelper')
        @section('subTitle', $subTitle ?? '成員資訊')
        <section>
            <div class="row align-items-center">
                <div class="col-auto">
                    {!! $SekaiHelper->issueCardIconByCardData($card) !!}
                </div>
                <div class="col-5 ms-auto">
                    <div class="row justify-content-end">
                        <div class="col-auto">
                            <img data-src="{{ url('images/ab/_/logo_' . $gameCharacter['unit'] . '.png') }}"
                                style="height: 66px;" class="lazy">
                        </div>
                    </div>
                    <div class="row justify-content-end">
                        <div class="col-auto">
                            {{ $title }}
                        </div>
                    </div>
                </div>
            </div>
            <div class="row align-content-stretch text-center my-3">
                <div class="col">
                    <table class="table table-dark table-striped table-hover table-bordered align-middle h-100">
                        <tbody>
                            <tr>
                                <th rowspan="2">
                                    等級
                                </th>
                                <td id="c_lv_output">
                                    1
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <input type="range" class="form-range" min="1" max="50" step="1" id="c_lv_input" value="1">
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    經驗
                                </th>
                                <td>
                                    0 / <span id="c_exp_output"> 3000 </span>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    技能
                                </th>
                                <td>
                                    {{ $card['cardSkillName'] }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="col">
                    <table class="table table-dark table-striped table-hover table-bordered h-100">
                        <tbody>
                            <tr>
                                <th scope="row">
                                    表演
                                </th>
                                <td id="c_param1_output">
                                    {{ $SekaiHelper->getCardParamPowerByLevel($card['cardParameters'], 'param1', 1) }}
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    技巧
                                </th>
                                <td id="c_param2_output">
                                    {{ $SekaiHelper->getCardParamPowerByLevel($card['cardParameters'], 'param2', 1) }}
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    耐力
                                </th>
                                <td id="c_param3_output">
                                    {{ $SekaiHelper->getCardParamPowerByLevel($card['cardParameters'], 'param3', 1) }}
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    綜合力
                                </th>
                                <td colspan="2" id="c_param_total_output">
                                    {{ $SekaiHelper->getCardTotalPowerByLevel($card['cardParameters'], 1) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            {{--
            @if(count($card['specialTrainingCosts']) > 0)
                <section>
                    <h3>特訓</h3>
                    @foreach($card['specialTrainingCosts'] as $specialTrainingCost)
                        ?
                    @endforeach
                </section>
            @endif
            --}}
            <div class="text-center my-3 p-5">
                {!! $SekaiHelper->issueCardCoverByCardData($card) !!}
            </div>
            <script>
                $(function () {
                    @php
                        $c_lv_data = [
                            [0, [0, 0, 0]]
                        ];
                        foreach ($card['cardParameters'] as $cardParameter){
                            $lv = $cardParameter['cardLevel'];
                            $type = [
                                'param1' => 0,
                                'param2' => 1,
                                'param3' => 2,
                                'param4' => 3,
                                'param5' => 4
                            ][$cardParameter['cardParameterType']];
                            if(!isset($c_lv_data[$lv])) $c_lv_data[$lv] = [$levels[$lv + 1]['totalExp'], []];
                            $c_lv_data[$lv][1][$type] = $cardParameter['power'];
                        }
                    @endphp
                    var c_lv_input = $("#c_lv_input");
                    var c_lv_output = $("#c_lv_output");
                    var c_lv_data = {!! json_encode($c_lv_data) !!};

                    var c_param1_output = $("#c_param1_output");
                    var c_param2_output = $("#c_param2_output");
                    var c_param3_output = $("#c_param3_output");
                    var c_param_total_output = $("#c_param_total_output");

                    var c_exp_output = $("#c_exp_output");

                    c_lv_input.on('input change touchmove', function(){
                        const _lv = $(this).val();
                        const _ev = c_lv_data[_lv][0];
                        const _pv = c_lv_data[_lv][1];
                        const _p1v = _pv[0];
                        const _p2v = _pv[1];
                        const _p3v = _pv[2];
                        const _ptv = _p1v + _p2v + _p3v;
                        c_lv_output.text(_lv);
                        c_exp_output.text(_ev);
                        c_param1_output.text(_p1v);
                        c_param2_output.text(_p2v);
                        c_param3_output.text(_p3v);
                        c_param_total_output.text(_ptv);
                    })
                })
            </script>
        </section>
    @else
        沒有任何記錄！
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
