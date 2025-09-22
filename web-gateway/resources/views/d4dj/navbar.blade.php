@php
    $region = request()->region;

@endphp

<nav class="navbar navbar-expand-lg navbar-dark fixed-top flex-column" id="mainNav">
    <div class="container">
        <a class="navbar-brand" href={{ base_url() }}>
            <img class="img-fluid" src="/web/logo.png" alt="もう二度とは会えないってことを知ってたの?">
        </a>
        <!-- Collapsed Hamburger -->
        <button class="navbar-toggler collapsed" type="button" data-bs-toggle="collapse"
            data-bs-target="#navbarResponsive" aria-controls="navbarResponsive" aria-expanded="false"
            aria-label="Toggle navigation"><span class="navbar-toggler-icon"></span></button>
        <div id="navbarResponsive" class="collapse navbar-collapse">
            <!-- Left Side Of Navbar -->
            <ul class="navbar-nav flex-wrap">
                <li class="nav-item"><a href="{{ route('db.d4dj.web.home', ['region' => $region]) }}"
                        class="nav-link">{{ __('d4dj.nav_home') }}</a></li>
                <li class="nav-item"><a href="{{ route('db.d4dj.web.event.list', ['region' => $region]) }}"
                        class="nav-link">{{ __('d4dj.nav_event') }}</a></li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" data-bs-toggle="dropdown" href="#" role="button"
                        aria-expanded="false">{{ __('d4dj.nav_music') }}</a>
                    <ul class="dropdown-menu dropdown-menu-dark">
                        <li><a href="{{ route('db.d4dj.web.music.list', ['region' => $region]) }}"
                                class="dropdown-item">{{ __('d4dj.music-list_title') }}</a></li>
                        <li><a href="{{ route('db.d4dj.web.music.clear', ['region' => $region]) }}"
                                class="dropdown-item">{{ __('d4dj.music-clear--title') }}</a></li>
                    </ul>
                </li>
                <li class="nav-item"><a href="{{ route('db.d4dj.web.gachas.list', ['region' => $region]) }}"
                        class="nav-link">{{ __('d4dj.nav_gacha') }}</a></li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown"
                        aria-expanded="false">
                        {{ __('d4dj.nav_character') }}
                    </a>
                    <ul class="dropdown-menu dropdown-menu-dark">
                        <li>
                            <a href="{{ route('db.d4dj.web.cards.list', ['region' => $region]) }}"
                                class="dropdown-item">{{ __('d4dj.nav_card') }}</a>
                        </li>
                        <li>
                            <a href="{{ route('db.d4dj.web.characters.list', ['region' => $region]) }}"
                                class="dropdown-item">{{ __('d4dj.nav_character') }}</a>
                        </li>
                    </ul>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown"
                        aria-expanded="false">
                        {{ __('d4dj.nav_others') }}
                    </a>
                    <ul class="dropdown-menu dropdown-menu-dark">
                        <li>
                            <a href="{{ route('db.d4dj.web.player.search', ['region' => $region]) }}"
                                class="dropdown-item">{{ __('d4dj.nav_player') }}
                            </a>
                        </li>
                    </ul>
                </li>
            </ul>

            <!-- Right Side Of Navbar -->
            <ul class="navbar-nav ms-auto">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="D4ServerDropdown" role="button"
                        data-bs-toggle="dropdown" aria-expanded="false">
                        {{ __('d4dj.game-server--name') }}
                    </a>
                    <ul class="dropdown-menu dropdown-menu-dark" aria-labelledby="D4ServerDropdown">
                        @foreach ([['tw', 'zh-tw'], ['jp', 'ja-jp'], ['en', 'en']] as $other_region)
                            <li>
                                <a class="dropdown-item{{ request()->region == $other_region[0] ? ' disabled' : '' }}"
                                    href="{{ changeLocaleInRoute(Request::route(), $other_region[0]) }}">{{ __('d4dj.game-server--name', [], $other_region[1]) }}</a>
                            </li>
                        @endforeach
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li>
                            <a title="Crowdin" target="_blank" href="https://crowdin.com/project/deachsword"
                                class="dropdown-item"><img
                                    src="https://badges.crowdin.net/deachsword/localized.svg"></a>
                        </li>
                    </ul>
                </li>
                <!-- Authentication Links -->
                @if (Auth::guest())
                    <li class="nav-item">
                        <a href="/sso/login" class="nav-link" data-turbolinks="false">Login</a>
                    </li>
                @else
                    <li class="nav-item dropdown">
                        <a class="nav-item dropdown-toggle btn btn-outline-success" href="#"
                            data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            {{ Auth::user()->getName() }}
                        </a>
                        <div class="dropdown-menu dropdown-menu-dark" aria-labelledby="dropdownMenuLink">
                            <button class="js-logout-link dropdown-item" type="button"
                                data-url="{{ route('sso.logout') }}" data-confirm="確定登出嗎?" data-method="delete"
                                data-remote="1">
                                登出
                            </button>
                        </div>
                    </li>
                @endif
            </ul>
        </div>
    </div>
    <span class="fbg" style="position: relative;top:unset;">
        <font color="#999999"><b>Passer in your life.</b></font>
    </span>
</nav>
