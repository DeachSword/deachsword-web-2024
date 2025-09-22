@extends('pjsk.layouts.app')

@section('title', $title ?? '模擬招募')
@section('PRSKAPP', '模擬招募')

@inject('SekaiHelper', 'App\Models\pjsk\SekaiHelper')

@section('javascript_headers')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/clusterize.js/0.18.0/clusterize.css"
        integrity="sha512-EhS3ScT4pPbaBKduk1uogfaKwFP9LzodMlLzRMapRqJrhoOV6K/s6FMb00JlinE0xVUMVDS6BazFaUnlbIKXEw=="
        crossorigin="anonymous"
        referrerpolicy="no-referrer" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/clusterize.js/0.18.0/clusterize.min.js"
        integrity="sha512-J9kWigtolF+Ur3ozrZwj18sLPTeAFNiwLxFHaXtmjKao7MZ1g3UWnTn8y1ChS48V2JM7ErQV2r1uMeMaplN+EA=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>


    <!-- Latest compiled and minified CSS -->
    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta2/dist/css/bootstrap-select.min.css">

    <!-- Latest compiled and minified JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta2/dist/js/bootstrap-select.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.6.0/dist/chart.min.js"
        integrity="sha256-7lWo7cjrrponRJcS6bc8isfsPDwSKoaYfGIHgSheQkk=" crossorigin="anonymous"></script>
    <script src="https://unpkg.com/chart.js-plugin-labels-dv/dist/chartjs-plugin-labels.min.js"></script>


@endsection

@section('content')
    <div class="text-center">
        <h1>{{ $title }}</h1>
    </div>
    <section class="my-5">
        @if ($isViewOnly)
            @if (empty($record))
                查無資料
            @else
                @include('pjsk.pages.gacha.layout.simulation_body')
                <script>
                    $(function() {
                        var records = {!! json_encode($record) !!};
                        for (const gr in records) {
                            syncExecResult(gr, records[gr]);
                        }
                        updateShareLink('{{ $sesId }}');
                        $('.gacha-exec-btn-groups > .btn').prop('disabled', true);
                    })
                </script>
            @endif
        @elseif (empty($requestToken))
            你需要 <a href="{{ base_url() }}/serverbot/sso'">登入本站</a> 才可瀏覽此頁面
        @elseif (count($gachas) > 0)
            @include('pjsk.pages.gacha.layout.simulation_body')
        @else
            未找到任何可招募的資料
        @endif
    </section>
@endsection

@section('javascript_end')
    <script>
        var lazyLoadInstance = new LazyLoad({
            // Your custom settings go here
        });
        $(function() {
            $('[data-bs-toggle="tooltip"]').tooltip()

            $.ajaxSetup({
                headers: {
                    'Authorization': "Bearer {{ $requestToken }}"
                }
            });

            $('.selectpicker').change(function() {
                const gachaId = $(this).val();
                updateGachaDataById(gachaId);
            })
        });


        var gachaData = {};
        var gachaRarityCounter = {};
        var gachaExecTypeData = {!! json_encode($recordByExecType) !!};
        const rarityAllKey = [
            'rarity2', 'rarity3', 'rarity4'
        ];
        const isViewOnly = {{ $isViewOnly ? 1 : 0 }};
        var baseGachaData = {
                'rarity2': 0,
                'rarity3': 0,
                'rarity4': 0,
                'low-to-high': 0,
                'pick-up': 0,
                'total': 0,
            },
            baseGachaRarityCounterData = {
                'rarity2': 0,
                'rarity3': 0,
                'rarity4': 0,
                'rarity2-expected': 0,
                'rarity3-expected': 0,
                'rarity4-expected': 0,
            };
        var gachaChart = null,
            gachaRarityChart = null,
            gachaPickUpChart = null;
        var gachaColors = [
                'rgba(213, 199, 199, 1)',
                'rgba(54, 162, 235, 1)',
                'rgba(255, 206, 86, 1)',
                'rgba(75, 192, 192, 1)',
            ],
            gachaPickUpColors = [
                'rgba(153, 102, 255, 1)',
                'rgba(255, 159, 64, 1)'
            ];

        updateGachaDataById = function(gachaId) {
            if (!gachaData.hasOwnProperty(gachaId)) gachaData[gachaId] = Object.assign({}, baseGachaData);
            for (const grk in gachaData[gachaId]) {
                const _rkey = `gacha-${grk}-count`;
                const _rkey2 = `${grk}-expected`;
                const _rkey3 = `gacha-${_rkey2}-count`;
                $(`#${_rkey}`).html(gachaData[gachaId][grk]);
                if (gachaRarityCounter[gachaId].hasOwnProperty(_rkey2) && gachaData[gachaId][grk] > 0) {
                    const _dummyExpected = (gachaRarityCounter[gachaId][_rkey2] * 2 + gachaRarityCounter[
                        gachaId][grk]) / 2;
                    $(`#${_rkey3}`).html(Math.round(_dummyExpected * 100) / 100);
                }
            }
            if (gachaRarityChart === null) {
                gachaRarityChart = new Chart($('#gacha-rarity-chart'), {
                    type: 'doughnut',
                    data: {
                        labels: ['★★', '★★★', '★★★★'],
                        datasets: [{
                            label: '星級 #',
                            data: [],
                            backgroundColor: [
                                'rgba(213, 199, 199, 0.2)',
                                'rgba(54, 162, 235, 0.2)',
                                'rgba(255, 206, 86, 0.2)',
                                'rgba(75, 192, 192, 0.2)',
                                'rgba(153, 102, 255, 0.2)',
                                'rgba(255, 159, 64, 0.2)'
                            ],
                            borderColor: gachaColors,
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            title: {
                                display: true,
                                text: '招募詳情'
                            },
                            labels: {
                                render: 'percentage',
                                fontColor: gachaColors,
                                position: 'outside',
                                precision: 2
                            }

                        },

                        layout: {
                            padding: 20
                        }
                    },
                });
            }
            if (gachaPickUpChart === null) {
                gachaPickUpChart = new Chart($('#gacha-pickup-chart'), {
                    type: 'doughnut',
                    data: {
                        labels: ['非限定', '限定'],
                        datasets: [{
                            label: '星級 #',
                            data: [],
                            backgroundColor: [
                                'rgba(153, 102, 255, 0.2)',
                                'rgba(255, 159, 64, 0.2)'
                            ],
                            borderColor: gachaPickUpColors,
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            title: {
                                display: true,
                                text: 'PickUp詳情'
                            },
                            labels: {
                                render: 'percentage',
                                fontColor: gachaPickUpColors,
                                position: 'outside',
                                precision: 2
                            }
                        },
                        layout: {
                            padding: 20
                        }
                    },
                });
            }
            const gpData = [
                gachaData[gachaId]['rarity2'],
                gachaData[gachaId]['rarity3'],
                gachaData[gachaId]['rarity4']
            ];
            const gpPickUp = gachaData[gachaId]['pick-up'];
            const gpTotal = gachaData[gachaId]['total'];
            gachaRarityChart.data.datasets[0].data = gpData;
            gachaRarityChart.update();
            gachaPickUpChart.data.datasets[0].data = [
                gpTotal - gpPickUp,
                gpPickUp
            ];
            gachaPickUpChart.update();
        }

        syncExecResult = function(gachaId, gachaDetails) {
            if (!gachaData.hasOwnProperty(gachaId)) gachaData[gachaId] = Object.assign({},
                baseGachaData);
            if (!gachaRarityCounter.hasOwnProperty(gachaId)) gachaRarityCounter[gachaId] =
                Object.assign({},
                    baseGachaRarityCounterData);
            var gd = gachaData[gachaId],
                grc = gachaRarityCounter[gachaId];
            gachaDetails.forEach(detail => {
                const _key = `rarity${detail.cardRarity}`;
                gd[_key]++;
                gd['total']++;
                if (detail.isLowToHigh) gd['low-to-high']++;
                if (detail.isPickUp) gd['pick-up']++;
                rarityAllKey.forEach(rarityKey => {
                    const rarityKey2 = `${rarityKey}-expected`;
                    grc[rarityKey]++;
                    if (rarityKey != _key) {

                    } else {
                        if (grc[rarityKey2] == 0) grc[rarityKey2] = grc[
                            rarityKey];
                        grc[rarityKey2] = (grc[rarityKey2] + grc[rarityKey]) /
                            2;
                        grc[rarityKey] = 0;
                    }
                });
            });
            updateGachaDataById(gachaId);
            syncExecTypeCount();
        }

        syncExecTypeCount = function() {
            for (const gachaExecType in gachaExecTypeData) {
                const _rkey = `gacha-exec-type${gachaExecType}-count`;
                $(`#${_rkey}`).html(gachaExecTypeData[gachaExecType]);
            }
        }

        execGacha = function(type) {
            $('.gacha-exec-btn-groups > .btn').prop('disabled', true);
            if (isViewOnly) return;
            const gachaId = $('.selectpicker').val();
            const url = `{{ base_url() }}/db/pjsk/api/v1/gacha/${gachaId}/exec/${type}`;
            $.post(url, {
                '_token': "{{ Session::token() }}",
            }, result => {
                $('#gacha-result').html(result.result.gachaDetailsForHtml);
                lazyLoadInstance.update();
                syncExecResult(gachaId, result.result.gachaDetails);
                updateShareLink(result.result.sesId);
                setTimeout(() => {
                    $('.gacha-exec-btn-groups > .btn').prop('disabled', false);
                }, 500);
            }).fail(function(xhr, status, error) {
                $failback = "發生不明錯誤";
                switch (xhr.status) {
                    case 429:
                        $failback = "Oops!您已達模擬次數上限, 請嘗試重整頁面(將失去本次結果)";
                        break;
                    default:
                        break;
                }
                $('#gacha-result').html(
                    `<div class="alert alert-danger col-12" role="alert">${$failback}</div>`);
            });
        }

        updateShareLink = function(sesId) {
            $('#share-link').val(`{{ base_url() }}/db/pjsk/gacha/simulation/${sesId}`)
        }
    </script>
@endsection
