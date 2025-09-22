@php
$subTitle = isset(View::getSections()['subTitle']) ? View::getSections()['subTitle'].' ' : '';
$HTML_TITLE = View::getSections()['title']." | ".$subTitle."世界計畫 繁中服資料庫 - DeachSword";
$APP_NAME = isset(View::getSections()['APP_NAME']) ? View::getSections()['APP_NAME'].'|世界計畫' : $HTML_TITLE;
$HTML_ICON_URL = isset(View::getSections()['image_url']) ? View::getSections()['image_url'] : base_url() . "/db/pjsk/images/ab/character/member_cutout/res017_no005/normal.png";
$HTML_DESCRIPTION = isset(View::getSections()['description']) ? View::getSections()['description'] : '《世界計畫 繽紛舞台！ feat.初音未來》資料庫';


$userId = -1;
$avatar_url = "";
$username = null;
if(auth()->user()){
    $userId = auth()->user()->getUserId();
    $avatar_url = auth()->user()->getAvatar();
    $username = auth()->user()->getName();
}
//$udp = new app\Transformers\UserCompactTransformer();
//$userData = json_encode($udp->transform(auth()->user()));

@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="h-100">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta property="og:url" content="https://<?php echo $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']; ?>" />
    <meta property="og:type" content="website" />
    <meta property="fb:app_id" content="595986227257647" />
    <meta property="og:title" content="<?php echo $HTML_TITLE; ?>" />
    <meta property="og:description" content="<?php echo $HTML_DESCRIPTION; ?>" />
    <meta property="og:locale" content="zh-TW" />
    <meta property="og:site_name" content="@DeachSword" />
    <meta property="og:site" content="@DeachSword" />
    <meta name="twitter:card" content="summary" />
    <meta name="twitter:title" content="<?php echo $HTML_TITLE; ?>" />
    <meta name="twitter:description" content="<?php echo $HTML_DESCRIPTION; ?>" />
    <?php
if (!empty($HTML_ICON_URL)) {
    echo '<meta property="og:image" content="' . $HTML_ICON_URL . '" />
            <meta name="twitter:image" content="' . $HTML_ICON_URL . '" />';
}
?>
    <meta http-equiv="Content-Language"  content="{{ app()->getLocale() }}">

    <meta name="twitter:url" content="https://<?php echo $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']; ?>" />
    <meta name="theme-color" content="#222222">
    <meta name="apple-mobile-web-app-status-bar-style" content="#222222" />
    <meta name="apple-mobile-web-app-capable" content="yes" />
    <meta name="mobile-web-app-capable" content="yes" />
    <meta name="turbolinks-cache-control" content="no-preview">

    <!-- CSRF Token -->
    <meta name="csrf-param" content="_token">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <div id="estimate-min-lines" class="estimate-min-lines" data-turbolinks-permanent>
        <div class="estimate-min-lines__content js-estimate-min-lines"></div>
    </div>

    <title>{{$HTML_TITLE}}</title>

    <!-- Styles -->
    <link href="/web/css/bs.css?v=202012232350" rel="stylesheet">
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.7.2/css/all.css" integrity="sha384-fnmOCqbTlWIlj8LyTjo7mOUStjsKC4pOpQbqyi7RrhN7udi9RwhKkMHpvLbHG9Sr" crossorigin="anonymous">
    <script src="/web/jquery-3.1.1.min.js"></script>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-1BmE4kWBq78iYhFldvKuhfTAU6auU8tT94WrHftjDbrCEXSU1oBoqyl2QvZ6jIW3" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-ka7Sk0Gln4gmtz2MlQnikT1wXgYsOg+OMhuP+IlRH9sENBO0LRn5q+8nbTov4+1p" crossorigin="anonymous"></script>

    @yield('javascript_headers')

    <script src="https://cdn.jsdelivr.net/npm/vanilla-lazyload@17.5.0/dist/lazyload.min.js"></script>
    <link href="{{ url('public/css/main.css?v=2') }}" rel="stylesheet">


    <!-- Init -->

    <script defer src="//pagead2.googlesyndication.com/pagead/js/adsbygoogle.js"></script>
    <script defer>
      (adsbygoogle = window.adsbygoogle || []).push({
        google_ad_client: "ca-pub-8903262899674676",
        enable_page_level_ads: true
      });
    </script>
    <!-- Global Site Tag (gtag.js) - Google Analytics -->
    <script defer src="https://www.googletagmanager.com/gtag/js?id=UA-113952669-1"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
      gtag('config', 'UA-113952669-1', {
        'page_title' : '{{$HTML_TITLE}}',
        'page_path': '{{$HTML_TITLE}}'
      });
      gtag('event', 'screen_view', {
        'app_name': '{{$APP_NAME}}',
        'screen_name' : '{{$HTML_TITLE}}'
      });
    </script>
    <meta name="google-site-verification" content="F6JbHT5LXbjhKTtN4phm6gXJGafyYmO26DOnEGaw8ec" />

    <script class="js-current-user">
        var currentUser = {"avatar_url":"{{$avatar_url}}","country_code":"TW","default_group":"default","id": {{$userId}} ,"is_active":true,"is_bot":false,"is_online":true,"is_supporter":false,"username":"{{$username}}","country":{"code":"TW","name":"Taiwan"},"cover":{"custom_url":"","url":"","id":null},"is_admin":false};
        $('.js-current-user').remove();
    </script>
    <style>
        :root {
            --base-hue: 200;
            --base-hue-deg: 200deg;
        }
        img, .lazy, .card-img-overlay {
            pointer-events: none;
        }
        ::-webkit-scrollbar-track {
            background: #00000011;
        }
    </style>
</head>
<body class="d-flex flex-column h-100 bg-dark">
    <header>
        @include('pjsk.inc.navbar')
    </header>
    <main role="main" class="flex-shrink-0 text-white">
        <div class="container">
            @include('pjsk.inc.messages')
            <div class="row">
                <div class="col-md-10 mx-auto">
                    @yield('content')
                </div>
                <div class="col-md-2 mx-auto post-other">
                    <ins class="adsbygoogle"
                        style="display:block"
                        data-ad-client="ca-pub-8903262899674676"
                        data-ad-slot="8490823520"
                        data-ad-format="auto"
                        data-full-width-responsive="true"></ins>
                    <script>
                        (adsbygoogle = window.adsbygoogle || []).push({});
                    </script>
                </div>
            </div>
        </div>
    </main>

    <footer class="footer mt-auto py-3">
    <div class="container">
        <span class="text-muted" id="db">© DeachSword 2016 - 2023 強權世代<br>Passer in your life.</span>
    </div>
    </footer>
    @yield('javascript_end')
</body>
</html>
