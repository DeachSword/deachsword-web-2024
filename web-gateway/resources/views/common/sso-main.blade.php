<?php
if (!isset($_GET['continue'])) {
    $previousUrl = url()->previous();
    if (!empty($previousUrl) && $previousUrl != url()->current()) {
        $_GET['continue'] = $previousUrl;
    } else {
        $_GET['continue'] = base_url();
    }
}
?>

<!doctype html>
<html lang="zh-TW" class="h-100">

<head>
    <title>登入 | DeachSword</title>
    <link rel="icon" href="/web/img/favicon.ico">

    <!-- Required meta tags -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="theme-color" content="#222222">

    <!-- Main -->
    <link href="/web/css/bs.css" rel="stylesheet">
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.7.2/css/all.css"
        integrity="sha384-fnmOCqbTlWIlj8LyTjo7mOUStjsKC4pOpQbqyi7RrhN7udi9RwhKkMHpvLbHG9Sr" crossorigin="anonymous">
    <link rel="stylesheet" type="text/css" href="/web/js/vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="/web/fonts/font-awesome-4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" type="text/css" href="/web/fonts/iconic/css/material-design-iconic-font.min.css">
    <link rel="stylesheet" type="text/css" href="/web/js/vendor/animate/animate.css">
    <link rel="stylesheet" type="text/css" href="/web/js/vendor/css-hamburgers/hamburgers.min.css">
    <link rel="stylesheet" type="text/css" href="/web/js/vendor/animsition/css/animsition.min.css?v=1">
    <link rel="stylesheet" type="text/css" href="/web/js/vendor/select2/select2.min.css">
    <link rel="stylesheet" type="text/css" href="/web/js/vendor/daterangepicker/daterangepicker.css">
    <link rel="stylesheet" type="text/css" href="/web/css/sso-util.css">
    <link rel="stylesheet" type="text/css" href="/web/css/sso-main.css">

</head>

<body id="app">
    <div class="limiter">
        <div class="container-login100">
            <div class="wrap-login100">
                <form class="login100-form validate-form">
                    <span class="login100-form-title">
                        <img class="ds-title mx-auto" src="/web/logo.png" alt="DeachSword"><br />
                    </span>
                    <span class="login100-form-title p-b-48">
                        <i class="zmdi zmdi-pin-account"></i>
                    </span>
                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">
                            <h4 class="alert-heading">Login Failed!</h4>
                            <p class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </p>
                        </div>
                    @endif
                    @php
                        $parameters = [
                            'response_type' => 'code',
                            'client_id' => '1532099724',
                            'redirect_uri' => 'https://yinmo.deachsword.com/sso/oauth2/line',
                            'state' => 'url:' . $_GET['continue'],
                            'scope' => 'openid profile',
                            'nonce' => 'DeachSword',
                            'bot_prompt' => 'normal',
                        ];

                        $loginUrl = 'https://access.line.me/oauth2/v2.1/authorize?' . http_build_query($parameters);
                    @endphp
                    <a href="{{ $loginUrl }}">
                        <div class="wrap-input100 btn btn-success login_btn">
                            <i class="fab fa-line"></i>
                            <span>LINE</span>
                        </div>
                    </a>

                    @php
                        $parameters = [
                            'response_type' => 'code',
                            'client_id' => '803628935774-urt1vl0hn0outlbtqodbvuqgt6oop52p.apps.googleusercontent.com',
                            'redirect_uri' => 'https://yinmo.deachsword.com/sso/oauth2/google',
                            'state' => 'url:' . $_GET['continue'],
                            'scope' => 'openid email profile',
                            'nonce' => 'DeachSword',
                            'bot_prompt' => 'normal',
                        ];

                        $loginUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($parameters);
                    @endphp
                    <a href="{{ $loginUrl }}">
                        <div class="wrap-input100 btn btn-danger login_btn">
                            <i class="fab fa-google"></i>
                            <span>GOOGLE</span>
                        </div>
                    </a>
                </form>
            </div>
        </div>
    </div>


    <div id="dropDownSelect1"></div>

    <script src="/web/js/vendor/jquery/jquery-3.2.1.min.js"></script>
    <script src="/web/js/vendor/animsition/js/animsition.min.js"></script>
    <script src="/web/js/vendor/bootstrap/js/popper.js"></script>
    <script src="/web/js/vendor/bootstrap/js/bootstrap.min.js"></script>
    <script src="/web/js/vendor/select2/select2.min.js"></script>
    <script src="/web/js/vendor/daterangepicker/moment.min.js"></script>
    <script src="/web/js/vendor/daterangepicker/daterangepicker.js"></script>
    <script src="/web/js/vendor/countdowntime/countdowntime.js"></script>
    <script src="/web/js/sso-main.js"></script>
    <script src="https://cdn.tailwindcss.com" data-turbolinks-track="reload"></script>
    <script>
        tailwind.config = {
            important: "#app",
        }
    </script>
    <style>
        .ds-title {
            filter: invert(100%);
        }

        .divider {
            position: relative;
            text-align: center;
            height: 1.5rem;
            margin: 1rem 0;
        }

        .divider:before {
            content: '';
            display: block;
            height: 1px;
            width: 100%;
            background-color: rgba(0, 0, 0, 0.1);
            position: absolute;
            left: 0;
            top: 50%
        }

        .login_btn {
            height: 48px;
            display: flex;
            justify-content: flex-start;
            align-items: center;
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 8px !important;
            font-weight: 500;
            font-size: 16px;
            line-height: 19px;
            color: #fff;
            position: relative;
        }

        .login_btn .fab {
            margin-right: 16px;
            position: absolute;
            left: 16px;
            font-size: 20px;
        }

        .login_btn span {
            width: 80%;
            margin: 0 auto;
        }
    </style>
</body>

</html>
