@extends('pjsk.layouts.app')

@section('title', $title ?? '未知的活動')
@section('subTitle', $subTitle ?? '活動排名')

@section('javascript_headers')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/clusterize.js/0.18.0/clusterize.css" integrity="sha512-EhS3ScT4pPbaBKduk1uogfaKwFP9LzodMlLzRMapRqJrhoOV6K/s6FMb00JlinE0xVUMVDS6BazFaUnlbIKXEw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/clusterize.js/0.18.0/clusterize.min.js" integrity="sha512-J9kWigtolF+Ur3ozrZwj18sLPTeAFNiwLxFHaXtmjKao7MZ1g3UWnTn8y1ChS48V2JM7ErQV2r1uMeMaplN+EA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
@endsection

@section('content')
    <div class="text-center">
        <h1>{{$title}}</h1>
    </div>
    @if(isset($status) && $status != -1)
        @inject('ProjectSekai', 'App\Models\pjsk\ProjectSekai')
        @php
            $cardDB = $ProjectSekai::getMasterData('cards');
        @endphp
        <section class="my-5">
            <table class="table table-dark table-striped table-hover table-sm">
                <thead>
                    <tr>
                        <th colspan="2" class="text-center">中獎機率</th>
                    </tr>
                </thead>
                <tbody>
                @foreach ([5, 4, 3, 2, 1] as $rarity)
                    @if(isset($info["rarity{$rarity}Rate"]) && $info["rarity{$rarity}Rate"] != 0)
                        <tr>
                            <td>{{ str_repeat("★", $rarity) }}</td>
                            <td>{{ $info["rarity{$rarity}Rate"] }}%</td>
                        </tr>
                    @endif
                @endforeach
                </tbody>
            </table>
        </section>
        
        <section class="my-5">
            <h3>特色成員</h3>
            <div class="">
                @foreach($info['gachaPickups'] as $gachaPickups)
                    @foreach($cardDB as $card)
                        @if($card['id'] == $gachaPickups['cardId'])
                            <img srcset="{{ url('images/ab/character/\member_cutout/'. $card['assetbundleName'] . '/normal.png') }}" style="width: 128px">
                        @endif
                    @endforeach
                @endforeach
            </div>
        </section>

        <section class="my-5">
            <h3>出現成員</h3>
            @php
            $cardRarity = [];
            foreach($info['gachaDetails'] as $gd){
                $cardId = $gd['cardId'];
                foreach($cardDB as $card){
                    if($card['id'] == $cardId){
                        $rarity = (string) $card['rarity'];
                        if(!isset($cardRarity[$rarity])){
                            $cardRarity[$rarity] = [];
                        }
                        $cardRarity[$rarity][] = $card;
                    }
                }
            }
            krsort($cardRarity);
            @endphp
            @foreach($cardRarity as $rarity => $cards)
                <div class="accordion">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                @php
                                $targetUUid = 'cr'.md5(microtime().$rarity);
                                @endphp
                                <button class="btn btn-link btn-block text-left" type="button" data-toggle="collapse" data-target="#{{ $targetUUid }}">
                                    {{ str_repeat("★", $rarity) }} {{$rarity}}
                                </button>
                            </h5>
                        </div>
                        <div id="{{ $targetUUid }}" class="collapse">
                            <table class="table table-striped table-dark table-bordered" style="margin-bottom: 0;">
                                <tbody>
                                    @foreach($cards as $card)
                                        <tr>
                                            
                                            @if(isset($card['assetbundleName']))
                                                <img srcset="{{ url('images/ab/character/\member_cutout/'. $card['assetbundleName'] . '/normal.png') }}" style="width: 128px">
                                            @endif
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endforeach
        </section>
        
        <section class="my-5">
            <h3>招募選項</h3>
            @foreach($info['gachaBehaviors'] as $gachaBehaviors)
                <button class="btn btn-info" disabled>
                    使用
                    @switch($gachaBehaviors['costResourceType'])
                        @case("paid_jewel")
                            付費水晶
                            @break
                        @case("jewel")
                            水晶
                            @break
                        @case("gacha_ticket")
                            招募票券
                            @break
                        @default
                            {{ $gachaBehaviors['costResourceType'] }}
                    @endswitch
                    <br />
                    @switch($gachaBehaviors['gachaBehaviorType'])
                        @case("once_a_day")
                            招募{{ $gachaBehaviors['spinCount'] }}次(每日限定)
                            <br />
                            
                            @break
                        @case("normal")
                            招募{{ $gachaBehaviors['spinCount'] }}次
                            @break
                        @case("over_rarity_3_once")
                            招募{{ $gachaBehaviors['spinCount'] }}次(保證3星以上)
                            @break
                        @default
                            未知
                    @endswitch
                </button>
            @endforeach
        </section>
    @else
        沒有任何記錄！
    @endif
@endsection