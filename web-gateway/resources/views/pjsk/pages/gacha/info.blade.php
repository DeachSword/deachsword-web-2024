@extends('pjsk.layouts.app')

@section('title', $title ?? '未知的活動')
@section('subTitle', $subTitle ?? '活動排名')
@section('PRSKAPP', '招募資訊')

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
    @if (isset($status) && $status != -1)
        @inject('ProjectSekai', 'App\Models\pjsk\ProjectSekai')
        @inject('SekaiHelper', 'App\Models\pjsk\SekaiHelper')
        @if ($status == 1 || $status == 2)
            @php
                $cardDB = $ProjectSekai::getMasterData('cards');
            @endphp
            <section class="my-5">
                @if (isset($info['gachaCardRarityRates']))
                    <table class="table table-dark table-striped table-hover table-sm">
                        <thead>
                            <tr>
                                <th colspan="2" class="text-center">中獎機率</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($info['gachaCardRarityRates'] as $gp)
                                <tr>
                                    <td>{{ $SekaiHelper->GetRatityByType($gp['cardRarityType'], 'str') }}</td>
                                    <td>{{ $gp['rate'] }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    Oops! 無法取得轉蛋機率!
                @endif
            </section>

            <section class="my-5">
                <h3>焦點成員</h3>
                <div class="d-flex">
                    @foreach ($info['gachaPickups'] as $gachaPickups)
                        @foreach ($cardDB as $card)
                            @if ($card['id'] == $gachaPickups['cardId'])
                                {!! $SekaiHelper->issueCardIconByCardData($card) !!}
                            @endif
                        @endforeach
                    @endforeach
                </div>
            </section>

            <section class="my-5">
                <h3>出現成員</h3>
                @php
                    $cardRarity = [];
                    foreach ($info['gachaDetails'] as $gd) {
                        $cardId = $gd['cardId'];
                        foreach ($cardDB as $card) {
                            if ($card['id'] == $cardId) {
                                $rarity = $SekaiHelper::GetRatityByType($card['cardRarityType'], 'str');
                                if (!isset($cardRarity[$rarity])) {
                                    $cardRarity[$rarity] = [];
                                }
                                $cardRarity[$rarity][] = $card;
                            }
                        }
                    }
                    krsort($cardRarity);
                @endphp
                @foreach ($cardRarity as $rarity => $cards)
                    <div class="accordion">
                        <div class="accordion-item">
                            <h5 class="accordion-header">
                                @php
                                    $targetUUid = 'cr' . md5(microtime() . $rarity);
                                @endphp
                                <button class="accordion-button collapsed bg-secondary" type="button"
                                    data-bs-toggle="collapse" data-bs-target="#{{ $targetUUid }}" aria-expanded="false">
                                    {{ $rarity }}
                                </button>
                            </h5>
                            <div id="{{ $targetUUid }}" class="accordion-collapse collapse">
                                <div class="accordion-body bg-dark row row-cols-5 row row-cols-lg-auto g-0">
                                    @foreach ($cards as $card)
                                        <div class="col">
                                            {!! $SekaiHelper->issueCardIconByCardData($card) !!}
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </section>

            <section class="my-5">
                <h3>招募選項</h3>
                @foreach ($info['gachaBehaviors'] as $gachaBehaviors)
                    <button class="btn btn-info mb-1" disabled>
                        @if ($gachaBehaviors['resourceCategory'] == 'free_resource')
                            免費
                        @else
                            使用 {{ $gachaBehaviors['costResourceQuantity'] }}
                            @switch($gachaBehaviors['costResourceType'])
                                @case('paid_jewel')
                                    付費水晶
                                @break

                                @case('jewel')
                                    水晶
                                @break

                                @case('gacha_ticket')
                                    招募票券
                                @break

                                @default
                                    {{ $gachaBehaviors['costResourceType'] }}
                            @endswitch
                        @endif
                        <br />
                        @switch($gachaBehaviors['gachaBehaviorType'])
                            @case('once_a_day')
                                招募{{ $gachaBehaviors['spinCount'] }}次(每日限定)
                                <br />
                            @break

                            @case('normal')
                                招募{{ $gachaBehaviors['spinCount'] }}次
                            @break

                            @case('over_rarity_3_once')
                                招募{{ $gachaBehaviors['spinCount'] }}次(保證3星以上)
                            @break

                            @case('over_rarity_4_once')
                                招募{{ $gachaBehaviors['spinCount'] }}次(保證4星以上)
                            @break

                            @default
                                未知
                        @endswitch
                    </button>
                @endforeach
            </section>
        @else
            該卡池暫未開放
        @endif
    @else
        沒有任何記錄！
    @endif
@endsection

@section('javascript_end')
    <script>
        $(function() {
            var lazyLoadInstance = new LazyLoad({
                // Your custom settings go here
            });
        })
    </script>
@endsection
