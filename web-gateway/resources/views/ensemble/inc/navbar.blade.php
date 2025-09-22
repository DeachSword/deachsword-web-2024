<nav class="navbar navbar-expand-xl navbar-dark fixed-top" id="mainNav">
    <div class="container">
        <a class="navbar-brand" href={{ base_url() }}>
            <img class="img-fluid" src="/web/logo.png" alt="もう二度とは会えないってことを知ってたの?">
        </a>
        <!-- Collapsed Hamburger -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarResponsive"
            aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div id="navbarResponsive" class="collapse navbar-collapse visible">
            <!-- Left Side Of Navbar -->
            <ul class="navbar-nav visible">
                <li class="nav-item">
                    <a href="{{ route('db.ensemble.song.artists') }}" class="nav-link">Artists</a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('db.ensemble.song.steam_banned_ids') }}" class="nav-link">Banned Users</a>
                </li>
            </ul>

            <!-- Right Side Of Navbar -->
            <ul class="navbar-nav ms-auto visible">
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
</nav>
<span class="fbg">
    <font color="#999999"><b>Passer in your life.</b></font>
</span>
