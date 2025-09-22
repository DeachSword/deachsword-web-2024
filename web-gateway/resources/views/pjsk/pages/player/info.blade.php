@extends('pjsk.layouts.app')

@section('title', $title ?? '玩家資料')
@section('PRSKAPP', '玩家資訊')

@section('javascript_headers')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/clusterize.js/0.18.0/clusterize.css"
        integrity="sha512-EhS3ScT4pPbaBKduk1uogfaKwFP9LzodMlLzRMapRqJrhoOV6K/s6FMb00JlinE0xVUMVDS6BazFaUnlbIKXEw=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/clusterize.js/0.18.0/clusterize.min.js"
        integrity="sha512-J9kWigtolF+Ur3ozrZwj18sLPTeAFNiwLxFHaXtmjKao7MZ1g3UWnTn8y1ChS48V2JM7ErQV2r1uMeMaplN+EA=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>

    <script src="https://unpkg.com/es-module-shims@1.6.3/dist/es-module-shims.js"></script>
    <script type="importmap">{
            "imports": {
            "three": "https://unpkg.com/three@0.155.0/build/three.module.js",
            "three/addons/": "https://unpkg.com/three@0.155.0/examples/jsm/"
            }
        }</script>
@endsection

@section('content')
    <div class="text-center">
        <h1>{{ $title }}</h1>
    </div>
    <section class="my-5">
        @if ($profile != null)
            @inject('SekaiHelper', 'App\Models\pjsk\SekaiHelper')
            @php
                $user_name = '未知';
                $user_id = '未知';
                $user_deck_count = '未知';
                $user_rank = '未知';
                $user_word = '未知';
                
                $user_honorId1 = null;
                $user_honorId2 = null;
                $user_honorId3 = null;
                
                $userDeck = null;
                $userCards = [];
                $userHonors = null;
                
                if (isset($profile['user'])) {
                    $user = $profile['user'];
                    if (isset($profile['user']['userGamedata'])) {
                        $user = $profile['user']['userGamedata'];
                    }
                    $user_name = @$user['name'];
                    $user_id = @$user['userId'];
                    $user_rank = @$user['rank'];
                }
                if (isset($profile['userProfile'])) {
                    $user_word = @$profile['userProfile']['word'];
                    $user_profileHonorType = [];
                    if (isset($profile['userProfileHonors'])) {
                        $userProfileHonors = $profile['userProfileHonors'];
                        $user_honorId1 = null;
                        $user_honorId2 = null;
                        $user_honorId3 = null;
                        $user_honorLevel1 = 1;
                        $user_honorLevel2 = 1;
                        $user_honorLevel3 = 1;
                        foreach ($userProfileHonors as $_userProfileHonor) {
                            $user_profileHonorType[$_userProfileHonor['seq']] = $_userProfileHonor['profileHonorType'];
                            switch ($_userProfileHonor['seq']) {
                                case 1:
                                    $user_honorId1 = @$honors[$_userProfileHonor['honorId']];
                                    $user_honorLevel1 = $_userProfileHonor['honorLevel'];
                                    break;
                                case 2:
                                    $user_honorId2 = @$honors[$_userProfileHonor['honorId']];
                                    $user_honorLevel2 = $_userProfileHonor['honorLevel'];
                                    break;
                                case 3:
                                    $user_honorId3 = @$honors[$_userProfileHonor['honorId']];
                                    $user_honorLevel3 = $_userProfileHonor['honorLevel'];
                                    break;
                
                                default:
                                    # code...
                                    break;
                            }
                        }
                    } else {
                        $user_honorId1 = @$honors[$profile['userProfile']['honorId1']];
                        $user_honorId2 = @$honors[$profile['userProfile']['honorId2']];
                        $user_honorId3 = @$honors[$profile['userProfile']['honorId3']];
                        $user_honorLevel1 = @$profile['userProfile']['honorLevel1'];
                        $user_honorLevel2 = @$profile['userProfile']['honorLevel2'];
                        $user_honorLevel3 = @$profile['userProfile']['honorLevel3'];
                    }
                }
                if (isset($profile['userDeck'])) {
                    $userDeck = @$profile['userDeck'];
                }
                if (isset($profile['userCards']) && count($profile['userCards']) > 0) {
                    foreach ($profile['userCards'] as $_ucd) {
                        $userCards[$_ucd['cardId']] = $_ucd;
                    }
                }
                if (isset($profile['userHonors'])) {
                    $userHonors = @$profile['userHonors'];
                    //$userHonors_sort = array_column($userHonors, 'obtainedAt');
                    //array_multisort($userHonors_sort, SORT_ASC, $userHonors);
                }
            @endphp
            <div>
                @section('title', $user_name)
            @section('subTitle', '玩家資料')
            @if ($isVerify)
                玩家名稱: {{ $user_name }} <br />
                等級: {{ $user_rank }} <br />
                當前稱號:
                <div class="d-flex g-0 justify-content-evenly">
                    @foreach ([[$user_honorId1, $user_honorLevel1, 1], [$user_honorId2, $user_honorLevel2, 2], [$user_honorId3, $user_honorLevel3, 3]] as $user_honor)
                        @if ($user_honor[0] != null)
                            @if (isset($honorGroups[$user_honor[0]['groupId']]))
                                {!! $SekaiHelper->issueHonorsByData($user_honor[0], $honorGroups[$user_honor[0]['groupId']]['honorType'], $user_honor[1]) !!}
                            @endif
                        @else
                            (無)
                        @endif
                    @endforeach
                </div>
                <section class="my-3">
                    主力隊伍:
                    <div class="my-3 row g-0 row-cols-3 row-cols-md-5 justify-content-evenly">
                        @if ($userDeck != null)
                            @foreach (['member1', 'member2', 'member3', 'member4', 'member5'] as $_dm)
                                <div class="col py-2">
                                    {!! $SekaiHelper->issueCardIconByCardId($userDeck[$_dm], $userCards[$userDeck[$_dm]]) !!}
                                </div>
                            @endforeach
                        @else
                            (無)
                        @endif
                    </div>
                </section>
                歷屆活動:
                <div class="ms-4" style="max-height: 480px;overflow-y: auto;">
                    @if ($rankings)
                        <table class="table table-dark">
                            <thead>
                                <tr>
                                    <th>
                                        活動
                                    </th>
                                    <th>
                                        排名
                                    </th>
                                    <th>
                                        玩家名
                                    </th>
                                    <th>
                                        積分
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rankings as $eventId => $ranking)
                                    <tr>
                                        <td>
                                            <a href="{{ route('db.pjsk.event.ranking', ['eventId' => $eventId]) }}">
                                                {{ $eventId }}
                                            </a>
                                        </td>
                                        <td>
                                            {{ $ranking['rank'] }}
                                        </td>
                                        <td>
                                            {{ $ranking['name'] }}
                                        </td>
                                        <td>
                                            {{ $ranking['score'] }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        排名紀錄更新中或者此玩家沒有參與任何活動
                    @endif
                </div>
                <section class="my-3">
                    擁有稱號 <span class="badge rounded-pill bg-primary">{{ count($userHonors) }}</span>
                    <div class="row g-0 row-cols-2 row-cols-md-3 row-cols-lg-4 row-cols-xl-5 row-cols-xxl-6 ms-3"
                        style="
                    max-height: 250px;
                    overflow-y: auto;
                    justify-content: space-around;">
                        @if ($userHonors != null)
                            @foreach ($userHonors as $userHonor)
                                @if (isset($honors[$userHonor['honorId']]))
                                    <div class="col" data-bs-toggle="tooltip" data-bs-placement="bottom"
                                        data-html="true">
                                        {!! $SekaiHelper->issueHonorsByData($honors[$userHonor['honorId']], $honorGroups[$honors[$userHonor['honorId']]['groupId']]['honorType'], $userHonor['level']) !!}
                                    </div>
                                @endif
                            @endforeach
                        @else
                            (無)
                        @endif
                    </div>
                </section>
                <div class="js-react--player-detail"></div>
        </div>
    @else
        <p class="text-center">
            您需要<a href="{{ route('db.pjsk.player.verify') }}">驗證</a>才可察看詳細內容
            <br />
            <br />
        </p>
    @endif
@else
    @if (auth()->user())
        @if ($isVerify)
            <div class="text-center">
                沒有此玩家 ﾚ(ﾟ∀ﾟ;)ﾍ=З=З=З
            </div>
        @else
            <p class="text-center">
                您需要<a href="{{ route('db.pjsk.player.verify') }}">驗證</a>才可察看詳細內容
                <br />
                <br />
            </p>
        @endif
    @else
        <p class="text-center">
            尚未登入, 請透過上方功能列進行登入
            <br />
            <br />
        </p>
    @endif
    @endif
</section>
@endsection

@section('javascript_end')
@if (isset($jsonData4Js))
    <script id="json-player-detail" type="application/json">
        {!! $jsonData4Js !!}
    </script>
@endif
<script>
    $(function() {
        var lazyLoadInstance = new LazyLoad({
            // Your custom settings go here
        });
        window.lazyLoadInstance = lazyLoadInstance;
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        })
    })
</script>
<div class="d-none js-react-turbolinks--script" data-src="{!! unmix4GwAssetsSea('js/pjsk-player-detail.js') !!}"></div>
@endsection
