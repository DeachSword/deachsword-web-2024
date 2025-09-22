@extends('d4dj.app')

@section('title', $title ?? '成員列表')

@if (isset($subtitle))
    @section('subTitle', $subtitle ?? '活動排名')
@endif

@if (isset($APP_NAME))
    @section('APP_NAME', $APP_NAME)
@endif

@section('javascript_headers')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/clusterize.js/0.18.0/clusterize.css"
        integrity="sha512-EhS3ScT4pPbaBKduk1uogfaKwFP9LzodMlLzRMapRqJrhoOV6K/s6FMb00JlinE0xVUMVDS6BazFaUnlbIKXEw=="
        crossorigin="anonymous"
        referrerpolicy="no-referrer" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/clusterize.js/0.18.0/clusterize.min.js"
        integrity="sha512-J9kWigtolF+Ur3ozrZwj18sLPTeAFNiwLxFHaXtmjKao7MZ1g3UWnTn8y1ChS48V2JM7ErQV2r1uMeMaplN+EA=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="/web/js/jquery.subscribe.js"></script>
@endsection


@section('content')
    <div class="text-center">
        <h1>{{ $title }}</h1>
    </div>
    @if ($status == 404)
        {{ __('d4dj.player-detail--player-not-found') }}
    @elseif ($status == 401)
        {{ __('d4dj.player-detail--not-login.raw', [
            'login' => __('d4dj.player-detail--not-login.login-text'),
        ]) }}
    @elseif ($status == 403)
        <form method="GET">
            你需要完成 玩家驗證 才能夠訪問! <br />
            有些資料較為隱私, 故我們會要求使用者進行驗證, 以確保您是"玩家" <br />
            <hr>
            @if ($signCode)
                <div class="text-info">
                    ※{{ __('d4dj.player-detail--not-verify--desc.noti-region', [
                        'REGION' => request()->route('region'),
                    ]) }}
                </div>
                <div class="input-group mb-3">
                    <span class="input-group-text">Player ID</span>
                    <input type="text" class="form-control" value="{{ $uv_player_id }}" disabled>
                </div>
                <div class="input-group mb-3">
                    <span class="input-group-text">SignCode</span>
                    <input type="text" class="form-control" value="{{ $signCode }}" disabled>
                </div>
                <input type="hidden" value="{{ $uv_player_id }}" name="player_id">
                <input type="hidden" value="UV2" name="do">
                {{ __('d4dj.player-detail--not-verify--desc.sign-code-prod.change-you-comment') }}
                <div class="text-warning">
                    ※{!! __('d4dj.player-detail--not-verify--desc.sign-code-prod.verify-after-change') !!}
                </div>
            @else
                {{ __('d4dj.player-detail--not-verify--desc.need-player-id') }}
                <div class="text-info">
                    ※{{ __('d4dj.player-detail--not-verify--desc.noti-region', [
                        'REGION' => request()->route('region'),
                    ]) }}
                </div>
                首先, 請您在下方輸入您的<b>玩家ID</b>, 您可以在個人頁面上找到它 <br />
                <div class="input-group mb-3">
                    <span class="input-group-text">玩家ID</span>
                    <input type="text" class="form-control" placeholder="Ut8hd.." name="player_id">
                    <input type="hidden" value="UV1" name="do">
                </div>
            @endif

            當您輸入完後, 請點擊下方的驗證按鈕 <br />

            <button type="submit" class="btn btn-primary">驗證</button>
        </form>
    @else
        @inject('D4Helpers', 'App\Models\D4DJ\D4Helpers')
        @inject('D4Model', 'App\Models\D4DJ\D4Model')
        @php
            $DisplayName = '(無)';
            $DisplayHonors = '';
            $Level = 0;
            $Exp = 0;
            $Comment = '(無)';
            $DisplayProfileCard = '';
            $DisplayRankings = '';
            $DisplayCards = '';
            $DisplayClubEffectItems = '';

            if (isset($profile['Profile'])) {
                $Profile = $profile['Profile'];
                $DisplayName = isset($Profile['Nickname']) ? $Profile['Nickname'] : '(無)';
                $Level = isset($Profile['Level']['Value']) ? $Profile['Level']['Value'] : '(無)';
                $Exp = isset($Profile['Level']['Exp']) ? $Profile['Level']['Exp'] : '(無)';
                if (isset($Profile['Honors'])) {
                    foreach ($Profile['Honors'] as $honorId) {
                        $DisplayHonors .= '<div class="col">' . $D4Helpers::GenerateHonorDivById($honorId) . '</div>';
                    }
                }
                $DisplayHonors =
                    '<!-- 用戶稱號表示 -->
                        <div class="container">
                            <div class="row g-0 row-cols-2">
                                ' .
                    $DisplayHonors .
                    '
                            </div>
                    </div>';
                $Comment = isset($Profile['Comment']) ? $Profile['Comment'] : '(無)';
                if (isset($Profile['ProfileCard'])) {
                    $ProfileCard = $Profile['ProfileCard'];
                    $DisplayProfileCard = $D4Helpers::IssueCardIconByCardId($ProfileCard[0], $ProfileCard[1][0], $ProfileCard[2], $ProfileCard[3][0], $ProfileCard[4], $ProfileCard[7]);
                }
                if (isset($Profile['Id'])) {
                    $rankings = $D4Model::getAllEventRankings($Profile['Id']);
                }
            }
            if (isset($profile['Cards'])) {
                foreach ($profile['Cards'] as $Card) {
                    $DisplayCards .= '<div class="col">' . $D4Helpers::IssueCardIconByCardId($Card[0], $Card[1][0], $Card[2], $Card[3][0], $Card[4], $Card[7]) . '</div>';
                }
            }
        @endphp
        <div class="col-8 col-sm-6 col-lg-4 col-xl-5 my-auto mx-auto">
            {!! $DisplayProfileCard !!}
        </div>
        名稱: {!! $DisplayName !!} <br />
        等級: {!! $Level !!} (Exp: {!! $Exp !!}) <br />
        個簽:
        <pre class="text-dark" style="padding: 0 0 0 5px;margin: 0;">{!! $Comment !!} </pre><br />
        稱號: {!! $DisplayHonors !!} <br />

        <section>
            <h3>組合成員</h3>
            <div class="m-4">
                <div class="row g-1 row-cols-3 row-cols-lg-5 justify-content-center">
                    {!! $DisplayCards !!}
                </div>
            </div>
        </section>

        <section>
            <h3>活動排名</h3>
            <div class="m-4">
                @if (isset($rankings) && count($rankings) > 0)
                    @php
                        [$Events, $loginBonus_table] = $D4Model::GetMstV2("event_master");
                        [$EventMedleySetlist, $loginBonus_table] = $D4Model::GetMstV2("event_medley_setlist_master");
                    @endphp
                    <table class="table table-dark table-striped table-hover">
                        <caption>僅顯示本站紀錄的排名, 可能與實際有所差異</caption>
                        <thead>
                            <tr>
                                <th scope="col" style="max-width: 60%;">活動/分支</th>
                                <th scope="col">排名</th>
                                <th scope="col">得點</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rankings as $rkId => $rkInfo)
                                @php
                                    $_splitted = explode(':', $rkId);
                                    $eventId = isset($_splitted[0]) ? $_splitted[0] : 0;
                                    $EventAggregationBaseKeyId = isset($_splitted[1]) ? $_splitted[1] : 0;
                                    $EventAggregationBaseKeyVal = 0;
                                    $eventName = '';
                                    $eventAggregationName = '';
                                    if (strstr($EventAggregationBaseKeyId, '_')) {
                                        $_splitted2 = explode('_', $EventAggregationBaseKeyId);
                                        $EventAggregationBaseKeyId = $_splitted2[0];
                                        $EventAggregationBaseKeyVal = $_splitted2[1];
                                    }
                                    foreach ($Events as $event) {
                                        if ($event[0] != $eventId) {
                                            continue;
                                        }
                                        $eventName = $event[1];

                                        if ($event[2] == 2) {
                                            if (isset($EventMedleySetlist[$EventAggregationBaseKeyId])) {
                                                $eventAggregationName = $EventMedleySetlist[$EventAggregationBaseKeyId][1];
                                            }
                                        }
                                        if (empty($eventAggregationName)) {
                                            $Aggregations = $D4Helpers::GetEventAggregationBase($eventId);
                                            foreach ($Aggregations as $aggregation) {
                                                $AggregationPrimaryKey = $aggregation[0];
                                                if ($AggregationPrimaryKey != $EventAggregationBaseKeyId) {
                                                    continue;
                                                }
                                                $eventAggregationName = $aggregation[3];
                                            }
                                        }
                                    }
                                    if ($EventAggregationBaseKeyVal > 0) {
                                        $eventAggregationName .= '(第' . $EventAggregationBaseKeyVal . '天)';
                                    }

                                @endphp
                                <tr>
                                    <th scope="row">
                                        <div class="row row-cols-1 row-cols-lg-2">
                                            <div class="col">
                                                <a
                                                    href="{{ route('db.d4dj.web.event.rankings', ['region' => request()->region, 'eventId' => $eventId]) }}">
                                                    {{ $eventName }}
                                                </a>
                                            </div>
                                            <div class="col text-muted">
                                                {{ $eventAggregationName }}
                                            </div>
                                        </div>
                                    </th>
                                    <td>{{ $rkInfo[1] }}</td>
                                    <td>{{ $rkInfo[0] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    沒有任何排名紀錄
                @endif
            </div>
        </section>
        <div class="js-react--player-detail"></div>
    @endif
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
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
            var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl)
            })
        })
    </script>

    <div class="d-none js-react-turbolinks--script" data-src="{{ unmix4GwAssetsSea('js/d4dj-player-detail.js') }}"></div>
@endsection
