@extends('d4dj.app')

@section('title', $title ?? '成員列表')
@section('subTitle', $subtitle ?? '活動排名')

@section('D4APP', 'Gacha Detail')

@section('javascript_headers')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/clusterize.js/0.18.0/clusterize.css"
        integrity="sha512-EhS3ScT4pPbaBKduk1uogfaKwFP9LzodMlLzRMapRqJrhoOV6K/s6FMb00JlinE0xVUMVDS6BazFaUnlbIKXEw=="
        crossorigin="anonymous"
        referrerpolicy="no-referrer" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/clusterize.js/0.18.0/clusterize.min.js"
        integrity="sha512-J9kWigtolF+Ur3ozrZwj18sLPTeAFNiwLxFHaXtmjKao7MZ1g3UWnTn8y1ChS48V2JM7ErQV2r1uMeMaplN+EA=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>
@endsection


@section('content')
    <div class="text-center">
        <h1>{{ $title }}</h1>
    </div>
    @if (isset($gacha['id']))
        @inject('D4Helpers', 'App\Models\D4DJ\D4Helpers')
        <section class="my-5">
            <div class="m-3">
                <div class="row justify-content-center">
                    <div class="col-12 col-md-6">
                        <div class="card bg-dark">
                            <img data-src="{{ url('db/d4dj/images/4' . request()->region . '/ab/gacha_banner/' . $gacha['id'] . '.png') }}"
                                class="lazy img-fluid w-100 h-100" style="">
                        </div>
                    </div>
                </div>
                <pre class="text-dark">{{ $gacha['summary'] }}</pre>
                @php
                    $otherCardDate = isset($gacha['otherCardDate']) ? $gacha['otherCardDate'] : -1;
                    $StartDate = $gacha['startDate'];
                    $EndDate = $gacha['endDate'];
                    $Tables = $D4Helpers::GetGachaTables($gacha['tableIds'], $gacha['gachaCardAttribute'], $StartDate, $EndDate, $otherCardDate);
                    $Raritys = [];
                    $RarityWeights = [];
                    $CardWeights = [];
                    foreach ($Tables as $_Table) {
                        if ($_Table == null || $_Table[2] == 0) {
                            continue;
                        }
                        $_CardData = $D4Helpers::GetCardDataById($_Table[2]);
                        $_CardRarity = $D4Helpers::GetSerializationRarityPrimaryKey($_CardData[1]);
                        if (!isset($Raritys[$_CardRarity])) {
                            $Raritys[$_CardRarity] = [];
                        }
                        if (!isset($RarityWeights[$_CardRarity])) {
                            $RarityWeights[$_CardRarity] = 0;
                        }
                        if (!isset($CardWeights[$_CardData[0]])) {
                            $CardWeights[$_CardData[0]] = 0;
                        }
                        $Raritys[$_CardRarity][] = $_CardData;
                        $RarityWeights[$_CardRarity] += $_Table[3];
                        $CardWeights[$_CardData[0]] = $_Table[3];
                    }
                    $FocusCards = [];
                    if (count($CardWeights) > 0) {
                        // $MaxWeight = max(array_values($CardWeights));
                        $MaxWeight = 0;
                        $MaxRarityKey = max(array_keys($Raritys));
                        $MaxCardDatas = $Raritys[$MaxRarityKey];
                        /*
                        foreach ($CardWeights as $_CardId => $_CardWeight) {
                            if ($_CardWeight < $MaxWeight) {
                                continue;
                            }
                            if (count($FocusCards) == 5) {
                                continue;
                            }
                            $FocusCards[] = $_CardId;
                        }*/
                        foreach ($MaxCardDatas as $_Card) {
                            if ($CardWeights[$_Card[0]] > $MaxWeight) {
                                $MaxWeight = $CardWeights[$_Card[0]];
                                $FocusCards = []; // reset.
                            } elseif ($CardWeights[$_Card[0]] < $MaxWeight) {
                                continue;
                            }
                            if (count($FocusCards) == 5) {
                                continue;
                            }
                            $FocusCards[] = $_Card[0];
                        }
                    }
                @endphp
                <table class="table table-dark table-sm">
                    <caption></caption>
                    <tbody>
                        @if ($StartDate != 1546300800)
                            <tr>
                                <th scope="row">開始時間</th>
                                <td>{{ date('Y/m/d H:i:s', $StartDate) }}</td>
                            </tr>
                        @else
                            從遠古時期就存在了
                        @endif
                        @if ($EndDate != 4117996800)
                            <tr>
                                <td>結束時間</td>
                                <td>{{ date('Y/m/d H:i:s', $EndDate) }}</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
                <h3>焦點成員</h3>
                <div class="row row-cols-3 row-cols-lg-5 ms-4 mb-3">
                    @if (count($FocusCards) > 0)
                        @foreach ($FocusCards as $_CardId)
                            @break($loop->index >= 5)
                            <div class="col">
                                {!! $D4Helpers::IssueCardIconByCardId($_CardId) !!}
                            </div>
                        @endforeach
                    @else
                        沒有
                    @endif
                </div>

                <h3>轉蛋資訊</h3>
                <div class="accordion ms-4 mb-3">
                    @foreach ($gacha['TableRatesPrimaryKey'] as $TableRatesPrimaryKey)
                        @php
                            $tableRate = $D4Helpers::GetGachaTableRate($TableRatesPrimaryKey);
                            if ($tableRate == null) {
                                continue;
                            }
                            $Rates = $tableRate[1];

                            $HashKeyId = '_' . md5("TableRatesPrimaryKey_{$TableRatesPrimaryKey}_ep");
                            $HashValId = '_' . md5("TableRatesPrimaryVal_{$TableRatesPrimaryKey}_ep");
                            $HashNavId = '_' . md5("Nav_{$TableRatesPrimaryKey}_ep");
                            $HashKeyId2 = "TRPK_{$TableRatesPrimaryKey}_ep";
                            $HashValId2 = "TRPV_{$TableRatesPrimaryKey}_ep";
                        @endphp
                        @if (isset($tableRate))
                            @php
                                $Rates = $tableRate[1];
                                $RarityIds = $tableRate[2];
                                $TabName = $tableRate[3];
                                $Description = $tableRate[4];
                            @endphp
                            <div class="card bg-dark">
                                <div class="card-header">
                                    <h3 class="mb-0" id="{{ $HashKeyId }}">
                                        <button class="btn btn-link w-100 text-start" type="button"
                                            data-bs-toggle="collapse" data-bs-target="#{{ $HashValId }}">
                                            {{ $tableRate[3] }}
                                        </button>
                                    </h3>
                                </div>
                                <div id="{{ $HashValId }}" class="accordion-collapse collapse">
                                    <div class="accordion-body">
                                        <div class="">
                                            <pre class="text-dark mb-3">{{ $Description }}</pre>
                                            <h4>稀有度提供機率</h4>
                                            <ol class="list-group list-group-numbered ms-3 mb-3">
                                                @foreach ($RarityIds as $_index => $_RarityId)
                                                    @continue($Rates[$_index] === 0)
                                                    <li
                                                        class="list-group-item d-flex justify-content-between align-items-start list-group-item-dark">
                                                        <div class="ms-2 me-auto">
                                                            <div class="fw-bold">{{ $_RarityId }}星</div>
                                                            @php
                                                                $TotalR = array_sum($Rates);
                                                                $CurrR = ($Rates[$_index] / $TotalR) * 100;
                                                            @endphp
                                                            {{ $CurrR }}%
                                                        </div>
                                                        <span
                                                            class="badge bg-primary rounded-pill">{{ isset($Raritys[$_RarityId]) ? count($Raritys[$_RarityId]) : 0 }}</span>
                                                    </li>
                                                @endforeach
                                            </ol>
                                            <h4>提供成員一覽</h4>
                                            <div class="row">
                                                <div class="col-4">
                                                    <nav id="{{ $HashNavId }}"
                                                        class="navbar navbar-light bg-dark flex-column align-items-stretch p-3"
                                                        style="height: 350px;">
                                                        <ul class="nav nav-pills flex-column">
                                                            @foreach ($RarityIds as $_index => $_RarityId)
                                                                @continue($Rates[$_index] === 0)
                                                                <a class="nav-link"
                                                                    href="#{{ $HashNavId }}-{{ $_RarityId }}"
                                                                    data-turbolinks="false">{{ $_RarityId }}星</a>
                                                            @endforeach
                                                        </ul>
                                                    </nav>
                                                </div>
                                                <div class="col-8">
                                                    <div data-bs-spy="scroll" data-bs-target="#{{ $HashNavId }}"
                                                        data-bs-offset="0" data-bs-method="position" tabindex="0"
                                                        style="height: 350px;position: relative;overflow: auto;">
                                                        @foreach ($RarityIds as $_index => $_RarityId)
                                                            @continue($Rates[$_index] === 0)
                                                            <h5 id="{{ $HashNavId }}-{{ $_RarityId }}">
                                                                {{ $_RarityId }}星</h5>
                                                            <p>
                                                                @continue(!isset($Raritys[$_RarityId]))
                                                            <table class="table table-dark table-striped">
                                                                <thead>
                                                                    <tr>
                                                                        <th scope="col">#</th>
                                                                        <th scope="col">概率</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody>
                                                                    @php
                                                                        $TotalR = array_sum($Rates);
                                                                        $CurrR = ($Rates[$_index] / $TotalR) * 100;
                                                                    @endphp
                                                                    @foreach ($Raritys[$_RarityId] as $_CardData)
                                                                        <tr>
                                                                            <th scope="row" class="w-50">
                                                                                {!! $D4Helpers::IssueCardIconByCardId($_CardData[0]) !!}
                                                                            </th>
                                                                            <td>{{ round(($CurrR / $RarityWeights[$_RarityId]) * $CardWeights[$_CardData[0]], 3) }}%
                                                                            </td>
                                                                        </tr>
                                                                    @endforeach
                                                                </tbody>
                                                            </table>
                                                            </p>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>

                <div class="js-react--gacha-detail"></div>

            </div>
        </section>
    @else
        這裡沒有任何資料ρ(・ω・、)
    @endif
@endsection

@section('javascript_end')
    @if (isset($jsonData4Js))
        <script id="json-gacha-detail" type="application/json">
            {!! $jsonData4Js !!}
        </script>
    @endif
    <script>
        $(function() {
            var fixedScrollSpy = function(el) {
                var scrollSpy = bootstrap.ScrollSpy.getInstance(el)
                var dataSpyList = [].slice.call(document.querySelectorAll('[data-bs-spy="scroll"]'))
                if (dataSpyList) {
                    dataSpyList.forEach(function(dataSpyEl) {
                        var _ins = bootstrap.ScrollSpy.getInstance(dataSpyEl);
                        if (_ins) {
                            _ins.refresh()
                        }

                    })
                }

            }
            var lazyLoadInstance = new LazyLoad({
                // Your custom settings go here
                callback_loaded: fixedScrollSpy
            });

            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
            var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl)
            })
        })
    </script>

    <div class="d-none js-react-turbolinks--script" data-src="{{ unmix4GwAssetsSea('js/d4dj-gacha-detail.js') }}"></div>
@endsection
