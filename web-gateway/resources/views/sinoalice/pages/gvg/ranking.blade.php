@extends('sinoalice.app')

@section('title', $title ?? '成員列表')
@section('SOAPP', 'GvG Ranking')

@section('javascript_headers')
    <script src="/web/js/bootstrap-notify.js"></script>
    <script src="/web/js/jquery.subscribe.js"></script>
@endsection

@section('content')
    <div class="text-center">
        <h1>{{ $title }}</h1>
    </div>
    <section>
        @if (isset($status['currentCampaignId']))
            @if (isset($status['gvgEventScheduleData']))
                <div class="alert alert-success" role="alert">
                    <h4 class="alert-heading">
                        {{ __('soa.gvg-page--info-view--title', ['eventId' => $status['currentCampaignId']]) }}</h4>
                    <p>
                        {{ __('soa.gvg-page--info-view--notice-title') }} : <span
                            class="border border-primary">{{ date('Y/m/d H:i:s', $status['gvgEventScheduleData']['noticeStartDate']) }}
                            ~ {{ date('Y/m/d H:i:s', $status['gvgEventScheduleData']['noticeEndDate']) }}</span>
                    </p>
                    <p>
                        {{ __('soa.gvg-page--info-view--selection-title') }} :
                        <span
                            class="border border-primary">{{ date('Y/m/d H:i:s', $status['gvgEventScheduleData']['selectionStartDate']) }}
                            ~ {{ date('Y/m/d H:i:s', $status['gvgEventScheduleData']['selectionEndDate']) }}</span>
                    </p>
                    <p>
                        {{ __('soa.gvg-page--info-view--dispRanking-title') }}:
                        <span class="border border-primary">
                            {{ date('Y/m/d H:i:s', $status['gvgEventScheduleData']['dispRankingStartDate']) }}
                            ~ {{ date('Y/m/d H:i:s', $status['gvgEventScheduleData']['dispRankingEndDate']) }}</span>
                    </p>
                    <p>
                        {{ __('soa.gvg-page--info-view--ultimateBattle-title') }}:
                        <span
                            class="border border-primary">{{ date('Y/m/d H:i:s', $status['gvgEventScheduleData']['ultimateBattleStartDate']) }}
                            ~ {{ date('Y/m/d H:i:s', $status['gvgEventScheduleData']['ultimateBattleEndDate']) }}</span>
                    </p>
                    <hr>
                    <p class="mb-0 d-flex" style="justify-content: space-between;">
                        <span>{{ __('soa.gvg-page--info-view--extra-foter') }}</span>
                        <span class="mx-2">
                            <a href="{{ base_url() }}/db/sinoalice/webhooks.php" data-turbolinks="false">
                                <button type="button" class="btn btn-outline-dark btn-sm">DC Notify</button>
                            </a>
                            <a href="https://discord.com/api/v9/oauth2/authorize?client_id=487206754900377621&scope=applications.commands%20bot"
                                data-turbolinks="false" target="_blank">
                                <button type="button" class="btn btn-warning btn-sm">DC BoT(Dev-1.0)</button>
                            </a>
                        </span>
                    </p>
                </div>
            @endif
        @else
            <div class="alert alert-danger" role="alert">
                <h4 class="alert-heading">Server Down</h4>
                <p>
                    plz report DeachSword's <a href="https://www.facebook.com/DeachSword.tw/">Facebook page</a>.
                </p>
            </div>
        @endif
    </section>
    <section>
        @if (isset($countdown))
            <div class='js-react--countdownTimer' data-deadline='{{ $countdown }}'></div>
        @endif
        <div class="js-react--gvg-ranking"></div>
    </section>
@endsection

@section('javascript_end')
    @if (isset($jsonData4Js))
        <script id="json-gvg-ranking" type="application/json">
            {!! $jsonData4Js !!}
        </script>

        <div class="d-none js-react-turbolinks--script" data-src="{!! unmix4GwAssetsSea('js/soa-gvg-ranking.js') !!}"></div>
    @endif
@endsection
