@php
    $subTitle = isset(View::getSections()['subTitle']) ? View::getSections()['subTitle'] . ' ' : '';
    $HTML_TITLE = View::getSections()['title'] . ' | ' . $subTitle . '世界計畫 繁中服資料庫 - DeachSword';
    $APP_NAME = isset(View::getSections()['PRSKAPP']) ? View::getSections()['PRSKAPP'] : $HTML_TITLE;
    $HTML_ICON_URL = isset(View::getSections()['image_url']) ? View::getSections()['image_url'] : base_url() . '/db/pjsk/images/ab/character/member_cutout/res017_no005/normal.png';
    $HTML_DESCRIPTION = isset(View::getSections()['description']) ? View::getSections()['description'] : '《世界計畫 繽紛舞台！ feat.初音未來》資料庫';

    $userId = -1;
    $avatar_url = '';
    $username = null;
    if (auth()->user()) {
        $userId = auth()
            ->user()
            ->getUserId();
        $avatar_url = auth()
            ->user()
            ->getAvatar();
        $username = auth()
            ->user()
            ->getName();
    }
    //$udp = new app\Transformers\UserCompactTransformer();
    //$userData = json_encode($udp->transform(auth()->user()));

    $APP_NAME = $APP_NAME . ' | PRSK';
@endphp
@section('title', $HTML_TITLE)
@section('subTitle', $subTitle)
@section('subTitlePrefix', '世界計畫 繁中服資料庫')
@section('description', $HTML_DESCRIPTION)
@section('APP_NAME', $APP_NAME)
@section('image_url', $HTML_ICON_URL)
@section('NAVBAR', 'pjsk.inc.navbar')

@inject('SekaiHelper', 'App\Models\pjsk\SekaiHelper')
@inject('SekaiAnnounce', 'App\Models\pjsk\SekaiAnnounce')
@inject('Rollout', 'App\Models\Rollout')


@section('APP_LEGY', 'PJSK')

@section('CSS_SCDN')
    @parent

    <link rel="stylesheet" media="all" href="{{ unmix4GwAssetsSea('css/pjsk.css') }}" data-turbolinks-track="reload">
@endsection

@section('SIDE_POST_CONTENT')
    <div class="w-100 card bg-dark">
        <div class="m-3">
            <h4 class="title text-nowrap">Discord機器人</h4>
            <img class="rounded-circle mb-2" src="/web/img/icon.webp" style="width:100%" alt="Discord Bot">
            <h5 class="title text-nowrap"><b>DekimasenShikyo</b></h5>
            <div class="text-end"><a href="{{ route('blog.post.postById', ['postId' => '49']) }}"
                    class="btn btn-success">這是甚麼</a>
            </div>
        </div>
    </div>
@endsection

@section('EXT_MESSAGE')
    @php
        $contests = $SekaiHelper->GetAvailableContests()->filter(function ($item) {
            return !empty($item->image_url);
        });

        //$isAreasEnabled = $Rollout->isFeatureEnabled('2025-07_pjsk_areas');
        $announcements = $SekaiAnnounce->available()->get();
        /* if($isAreasEnabled){
          $announcements = $announcements->push($SekaiAnnounce->firstWhere("id", 2)); 
        } */
        $announcements = json_encode($announcements);
    @endphp
    @if ($contests)
        <div id="SekaiContestStageEntitys" class="carousel slide" data-bs-ride="carousel"
            style="width: auto;margin: 0 auto;max-width: 28rem;">
            <div class="carousel-indicators">
                @foreach ($contests as $contest)
                    <button type="button" data-bs-target="#SekaiContestStageEntitys" data-bs-slide-to="{{ $loop->index }}"
                        class="{{ $loop->first ? 'active' : null }}" aria-current="{{ $loop->first ? 'true' : 'false' }}"
                        aria-label="Slide {{ $loop->index }}"></button>
                @endforeach
            </div>
            <div class="carousel-inner">
                @foreach ($contests as $contest)
                    <div class="carousel-item{{ $loop->first ? ' active' : null }}">
                        <a href="{{ $contest->url }}">
                            <img src="{{ $contest->image_url }}" class="d-block w-100" alt>
                        </a>
                    </div>
                @endforeach
            </div>
            <button class="carousel-control-prev" type="button" data-bs-target="#SekaiContestStageEntitys"
                data-bs-slide="prev">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Previous</span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#SekaiContestStageEntitys"
                data-bs-slide="next">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Next</span>
            </button>
        </div>
    @endif

    <script id="json-sekai-announcements" type="application/json">
        {!! $announcements !!}
    </script>

    @php
        $targetDate = \Illuminate\Support\Carbon::create(2025, 5, 24);
        $today = \Illuminate\Support\Carbon::today();
    @endphp

    @if ($today->lessThan($targetDate))
        <div class="alert alert-warning mx-auto px-4">
            <h4 class="alert-heading">
                <i class="fa-sharp fa-solid fa-circle-info"></i> 2025/05/21
            </h4>
            今日(5/21)上午約11:50因伺服器上的遊戲資料異常損毀(原因未知), 導致部分頁面無法瀏覽. <br>
            此問題在同日約17:20開始調查原因並著手修復, 修復手段為使用鏡像資料. <br>
            最後, 因快取問題, 最快需要等待1小時才能正常瀏覽頁面~!!! <br><br>
            題外話: 其實第一時間就收到錯誤報告了, 但人剛好在外面沒辦法即時修復qwq
        </div>
    @endif
    <div class="d-none js-react--pjsk-common"></div>
@endsection

@section('EXT_MESSAGE_FOOTER')
    <div class="alert alert-info mx-auto px-4">
        <h4 class="alert-heading">
            <i class="fa-sharp fa-solid fa-circle-info"></i> 2024/06/25
        </h4>
        本站與《世界計畫》沒有直接關係，並不會主動索取你的個人隱私訊息，也不會透過任何方式主動詢問包括但不限於《世界計畫》或本站相關的帳號訊息。
        <hr class="my-2">
        ※ 另外，本站的資料來源均來自《世界計畫》的遊戲伺服器，這些資料僅供參考用途，《世界計畫》官方擁有最終修改的權力，敬請不要以本站資料作為來源依據。 <br>
        ※
        再者，本站的<b>玩家驗證</b>功能需要玩家提供遊戲內的UID（即玩家識別符），此類功能均為本站特設機能，與《世界計畫》官方沒有任何合作關係，並且使用者悉知後才主動提供UID來完成驗證步驟，通常僅用於獲取遊戲內玩家資料（包括但不限於玩家名稱、簽名、稱號及等級），並不會對使用者的遊戲帳號直接的造成影響。<br>
    </div>
    <div class="d-none js-react-turbolinks--script" data-src="{!! unmix4GwAssetsSea('js/pjsk-common.js') !!}"></div>
@endsection


@extends('layouts.app')
