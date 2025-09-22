@inject('Rollout', 'App\Models\Rollout')

@php
    $user = user();
    $userId = null;
    if($user){
        $userId = $user->id;
    }
    $isAreasEnabled = $Rollout->isFeatureEnabled('2025-07_pjsk_areas', $userId);
@endphp

<nav class="navbar navbar-expand-xl navbar-dark fixed-top" id="mainNav">
    <div class="container">
        <a class="navbar-brand" href={{ base_url() }}>
            <img class="img-fluid" src="/web/logo.png" alt="もう二度とは会えないってことを知ってたの?">
        </a>
        <!-- Collapsed Hamburger -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarResponsive"
            aria-expanded="false">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div id="navbarResponsive" class="collapse navbar-collapse">
            <!-- Left Side Of Navbar -->
            <ul class="navbar-nav">
                <li class="nav-item"><a href="{{ route('db.pjsk.home') }}" class="nav-link">首頁</a></li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="dropdown-gacha" role="button"
                        data-bs-toggle="dropdown" aria-expanded="false">
                        活動
                    </a>
                    <ul class="dropdown-menu dropdown-menu-dark" aria-labelledby="dropdown-gacha">
                        <li><a class="dropdown-item" href="{{ route('db.pjsk.event.list') }}">活動列表</a></li>
                        <li><a class="dropdown-item" href="{{ route('db.pjsk.event.unitBorders') }}">團體精彩時刻</a></li>
                    </ul>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="dropdown-gacha" role="button"
                        data-bs-toggle="dropdown" aria-expanded="false">
                        招募
                    </a>
                    <ul class="dropdown-menu dropdown-menu-dark" aria-labelledby="dropdown-gacha">
                        <li><a class="dropdown-item" href="{{ route('db.pjsk.gacha.list') }}">招募列表</a></li>
                        <li><a class="dropdown-item disabled" href="#">招募模擬器</a></li>
                    </ul>
                </li>
                <li class="nav-item"><a href="{{ route('db.pjsk.card.list') }}" class="nav-link">成員</a></li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="dropdown-gacha" role="button"
                        data-bs-toggle="dropdown" aria-expanded="false">
                        歌曲
                    </a>
                    <ul class="dropdown-menu dropdown-menu-dark" aria-labelledby="dropdown-gacha">
                        <li><a class="dropdown-item" href="{{ route('db.pjsk.music.list') }}">歌曲列表</a></li>
                        <li>
                            <a class="dropdown-item" href="{{ route('db.pjsk.music.clear') }}">譜面AP進度</a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="{{ route('db.pjsk.music.artists') }}">創作者</a>
                        </li>
                    </ul>
                </li>
                <li class="nav-item"><a href="{{ route('db.pjsk.rank-match.ranking') }}" class="nav-link">段位配對</a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="dropdown-gacha" role="button"
                        data-bs-toggle="dropdown" aria-expanded="false">
                        其他
                    </a>
                    <ul class="dropdown-menu dropdown-menu-dark" aria-labelledby="dropdown-gacha">
                        <li><a class="dropdown-item" href="{{ route('db.pjsk.honor.list') }}">稱號一覽</a></li>
                        @if ($isAreasEnabled)
                            <li><a class="dropdown-item" href="{{ route('db.pjsk.areas.list') }}">世界區域</a></li>
                        @endif
                    </ul>
                </li>
                <li class="nav-item">
                    <a href="{{ route('db.pjsk.contests.list') }}" class="nav-link">
                        投票
                    </a>
                </li>
            </ul>

            <!-- Right Side Of Navbar -->
            <ul class="navbar-nav ms-auto">
                <!-- Authentication Links -->
                <li class="nav-item"><a href="{{ route('db.pjsk.about') }}" class="nav-link">About</a></li>
                @if (Auth::guest())
                    <li class="nav-item">
                        <a href="/sso/login" class="nav-link" data-turbolinks="false">Login</a>
                    </li>
                @else
                    @php
                        $user = auth()->user();
                        $prskUser = $user->prskUser;
                    @endphp
                    @if ($prskUser)
                        <li class="nav-item dropdown">
                            <a class="nav-item dropdown-toggle btn btn-outline-success" href="#"
                                data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                {{ $prskUser->display_name }}
                            </a>
                            <div class="dropdown-menu dropdown-menu-dark" aria-labelledby="dropdownMenuLink">
                                <a class="dropdown-item"
                                    href=" {{ route('db.pjsk.player.info', ['playerId' => $prskUser->userId]) }}">
                                    個人資料
                                </a>
                                <button class="js-logout-link dropdown-item" type="button"
                                    data-url="{{ route('sso.logout') }}" data-confirm="確定登出嗎?" data-method="delete"
                                    data-remote="1">
                                    登出
                                </button>
                            </div>
                        </li>
                    @else
                        <li class="nav-item dropdown">
                            <a class="nav-item dropdown-toggle btn btn-outline-success" href="#"
                                data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                {{ $user->getName() }}
                            </a>
                            <div class="dropdown-menu dropdown-menu-dark" aria-labelledby="dropdownMenuLink">
                                <a class="dropdown-item" href="{{ route('db.pjsk.player.verify') }}">
                                    驗證
                                </a>
                                <button class="js-logout-link dropdown-item" type="button"
                                    data-url="{{ route('sso.logout') }}" data-confirm="確定登出嗎?" data-method="delete"
                                    data-remote="1">
                                    登出
                                </button>
                            </div>
                        </li>
                    @endif
                @endif
            </ul>
        </div>
    </div>
</nav>
<span class="fbg">
    <font color="#999999"><b>Passer in your life.</b></font>
</span>
