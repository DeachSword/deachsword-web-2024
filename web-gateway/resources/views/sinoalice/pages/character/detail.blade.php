@extends('sinoalice.app')

@section('title', $title ?? '成員列表')
@section('SOAPP', 'Chara Detail')

@section('content')
    <div class="ds-com-page ds-com-page--generic">
        @if (isset($character))
            @inject('AliceHelper', 'App\Models\SINoALICE\AliceHelper')
            @php
                $characterId = $character['characterMstId'];
                $resourceName = $character['resourceName'];
            @endphp
            <section class="soa--chara-cover">
                <div class="border border-secondary rounded">
                    @if (isset($characterSpines) && $characterSpines)
                        <div id="soa_character_spine_view" class="carousel slide" data-bs-ride="carousel">
                            <div class="carousel-indicators">
                                <button type="button" data-bs-target="#soa_character_spine_view" data-bs-slide-to="0"
                                    class="active" aria-current="true" aria-label="Slide 1"></button>
                                @foreach ($characterSpines as $characterSpine)
                                    <button type="button" data-bs-target="#soa_character_spine_view"
                                        data-bs-slide-to="{{ $loop->index + 1 }}"
                                        aria-label="Slide {{ $loop->index + 2 }}"></button>
                                @endforeach
                            </div>
                            <div class="carousel-inner">
                                <div class="carousel-item active" data-mid="{{ $characterSpine['characterMstId'] }}">
                                    <img class="d-block w-100"
                                        src="{{ base_url() }}/db/sinoalice/jp/images/ab/csl2d_l/{{ $resourceName }}.png?v=104" />
                                </div>
                                @foreach ($characterSpines as $characterSpine)
                                    <div class="carousel-item" data-mid="{{ $characterSpine['characterMstId'] }}">
                                        <img class="d-block w-100"
                                            src="{{ base_url() }}/db/sinoalice/jp/images/ab/csl2d_l/{{ $characterSpine['resourceName'] }}.png?v=105" />
                                    </div>
                                @endforeach
                            </div>
                            <button class="carousel-control-prev" type="button" data-bs-target="#soa_character_spine_view"
                                data-bs-slide="prev">
                                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                <span class="visually-hidden">Previous</span>
                            </button>
                            <button class="carousel-control-next" type="button" data-bs-target="#soa_character_spine_view"
                                data-bs-slide="next">
                                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                <span class="visually-hidden">Next</span>
                            </button>
                        </div>
                    @else
                        <img class="w-100"
                            src="{{ base_url() }}/db/sinoalice/jp/images/ab/csl2d_l/{{ $resourceName }}.png?v=105" />
                    @endif
                </div>
                @section('image_url', $AliceHelper::GetSINoImageWithUrlPath('ab/character/' . $characterId . '/' .
                    $resourceName . '.png'))
                    <div class="alert alert-danger d-flex align-items-center my-2" role="alert">
                        <div>
                            {{ __('soa.character-detail--tip--chara-img-is-show') }}
                        </div>
                    </div>
                </section>
                @if (isset($characterAbility) && $characterAbility)
                    <!-- 職業能力開始 -->
                    <section class="soa--chara-ability">
                        <table class="table table-dark table-striped table-hover">
                            <thead>
                                <tr>
                                    <th scope="col" style="max-width: 60%;">
                                        {{ __('soa.character-detail--ability-lv') }}</th>
                                    <th scope="col">{{ __('soa.character-detail--ability-type') }}</th>
                                    <th scope="col">{{ __('soa.character-detail--ability-info') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($characterAbility as $_characterAbility)
                                    @php
                                        [$skillName, $skillColor] = $AliceHelper::GetCharacterAbilitySkillTypeName($_characterAbility['skillType']);
                                    @endphp
                                    <tr>
                                        <th scope="row">
                                            {{ $_characterAbility['releaseLevel'] }}
                                        </th>
                                        <td style="color:{{ $skillColor }}">{{ $skillName }}</td>
                                        <td>{{ $_characterAbility['name'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </section>
                    <!-- 職業能力結束 -->
                @endif

                @if (isset($characterStory) && $characterStory)
                    <!-- 職業故事開始 -->
                    <section class="soa--chara-story">
                        <h3>{!! __('soa.character-detail--story') !!}</h3>
                        <pre class="text-dark"
                            style="padding: 0 1.25rem;
                        margin-top: 1.25rem;
                        margin-bottom: 1.25rem;
                        border: 1px solid #eee;
                        border-left-width: .25rem;
                        border-radius: .25rem;
                        border-left-color: #5bc0de;
                        background-color: azure;
                        white-space: pre-wrap;">
                        @foreach ($characterStory as $_characterStory)
{!! "\n" . $_characterStory !!}
@endforeach
                    </pre>
                    </section>
                    <!-- 職業故事結束 -->
                @endif

                @if (isset($clearStory) && $clearStory)
                    <!-- 清除故事開始 -->
                    <section class="soa--chara-story">
                        <h3>{!! __('soa.character-detail--clean-story') !!}</h3>
                        <table class="table table-dark">
                            <tbody>
                                @foreach ($clearStory as $_clearStory)
                                    <tr>
                                        <td class="w-100">
                                            <div class="d-flex">
                                                <div class="d-flex" style="width: 70%;">
                                                    <div style="position: relative;width: 88px;height: 88px;">
                                                        <img src="{{ base_url() }}/db/sinoalice/jp/images/ab/_/CommonSpeechIconLeft002Image.png"
                                                            style="position: absolute;width: 88px;height: 88px;" />
                                                        <img src="{{ base_url() }}/db/sinoalice/jp/images/ab/{{ $_clearStory['assetBundleName'] }}/{{ $_clearStory['thumbResourceName'] }}.png"
                                                            style="width: 88px;height: 88px;-webkit-mask-image: url({{ base_url() }}/db/sinoalice/jp/images/ab/_/CommonSpeechIconLeft000Image.png?v4);
                                            mask-image: url({{ base_url() }}/db/sinoalice/jp/images/ab/_/CommonSpeechIconLeft000Image.png?v4);
                                            -webkit-mask-repeat: no-repeat;
                                            mask-repeat: no-repeat;-webkit-mask-repeat: round;" />
                                                        <img src="{{ base_url() }}/db/sinoalice/jp/images/ab/_/CommonSpeechIconLeft001Image.png"
                                                            style="position: absolute;width: 88px;height: 88px;right: 0;" />
                                                    </div>
                                                    <div style="position: relative;width: 100%;height: 88px;">
                                                        <img src="{{ base_url() }}/db/sinoalice/jp/images/ab/_/CommonSpeechBalloonLeft001Image.png"
                                                            style="position: absolute;width: 100%;height: 88px;right: 0;" />
                                                        <div
                                                            style="
                                                            position: absolute;
                                                            font-size: 0.8rem;
                                                            top: 19%;
                                                            left: 16%;
                                                            width: 77%;
                                                            line-height: 180%;
                                                            overflow-y: auto;
                                                            height: 55%;
                                                            font-weight: bold;
                                                    ">
                                                            {{ $_clearStory['storyText'] }}
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="d-flex" style="width: 30%;justify-content: center;">
                                                    <div class="js-audio--player w-100"
                                                        data-audio-url="{{ base_url() }}/database/sinoalice/_data/cri/{{ $_clearStory['voiceQueueSheet'] }}/{{ $_clearStory['voiceQueueName'] }}">
                                                        <div class="js-audio--play">
                                                            <div style="position: relative;width: 100%;height: 88px;">

                                                            </div>
                                                            <div class="music-div-container" style="background-color: unset;">
                                                                <div class="circular-progress circular-progress--jacket">
                                                                    <div class="music-div__play">
                                                                        <span class="play-button"></span>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </section>
                    <!-- 清除故事結束 -->
                @endif
                <div class="js-react--character-detail"></div>
            @else
                {{ __('soa.character-detail--not-found') }}
            @endif
        </div>
    @endsection

@section('javascript_end')
    @if (isset($jsonData4Js))
        <script id="json-character-detail" type="application/json">
            {!! $jsonData4Js !!}
        </script>

        <div class="d-none js-react-turbolinks--script" data-src="{!! unmix4GwAssetsSea('js/soa-character-detail.js') !!}"></div>
    @endif
@endsection
