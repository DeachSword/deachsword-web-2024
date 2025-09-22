@php
    $region = request()->region;
@endphp

<nav class="navbar navbar-expand-lg navbar-dark fixed-top" id="mainNav">
    <div class="container">
        <a class="navbar-brand" href="{{ base_url() }}">
            <img class="img-fluid" src="/web/logo.png" alt="もう二度とは会えないってことを知ってたの?">
        </a>
        <!-- Collapsed Hamburger -->
        <button class="navbar-toggler collapsed" type="button" data-bs-toggle="collapse"
            data-bs-target="#navbarResponsive" aria-controls="navbarResponsive" aria-expanded="false"
            aria-label="Toggle navigation"><span class="navbar-toggler-icon"></span></button>
        <div id="navbarResponsive" class="collapse navbar-collapse">
            <!-- Left Side Of Navbar -->
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a href="{{ route('db.sinoalice.region.gvg.ranking', ['region' => $region]) }}"
                        class="nav-link">{{ __('soa.nav--gvg-ranking') }}</a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('db.sinoalice.region.chara.list', ['region' => $region]) }}"
                        class="nav-link">{{ __('soa.nav--chara') }}</a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('db.sinoalice.region.card.list', ['region' => $region]) }}"
                        class="nav-link">{{ __('soa.nav--card') }}</a>
                </li>
            </ul>

            <!-- Right Side Of Navbar -->
            <ul class="navbar-nav ms-auto">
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
                    </li>
                @endif
            </ul>
        </div>
    </div>
</nav>
<span class="fbg">
    <font color="#999999"><b>Passer in your life.</b></font>
</span>
