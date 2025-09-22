@php
    $subTitle = isset(View::getSections()['subTitle']) && !empty(View::getSections()['subTitle']) ? View::getSections()['subTitle'] . ' - ' : '';
    $subTitlePrefix = isset(View::getSections()['subTitlePrefix']) ? View::getSections()['subTitlePrefix'] : 'DeachSword';
    $HTML_TITLE = View::getSections()['title'] . ' | ' . $subTitle . "{$subTitlePrefix}";
    $APP_NAME = isset(View::getSections()['APP_NAME']) ? View::getSections()['APP_NAME'] : $HTML_TITLE;
    // $HTML_ICON_URL = isset(View::getSections()['image_url']) ? View::getSections()['image_url'] : base_url() . '/db/pjsk/images/ab/character/member_cutout/res017_no005/normal.png'; 《世界計畫 繽紛舞台！ feat.初音未來》資料庫
    $HTML_ICON_URL = isset(View::getSections()['image_url']) ? View::getSections()['image_url'] : base_url() . '/web/img/favicon.webp';
    $HTML_DESCRIPTION = isset(View::getSections()['description']) ? View::getSections()['description'] : '《DeachSword》人生過客 | Web';

    $NAVBAR = isset(View::getSections()['NAVBAR']) ? View::getSections()['NAVBAR'] : 'inc.navbar';

    $DS_LEGY = isset(View::getSections()['APP_LEGY']) ? View::getSections()['APP_LEGY'] : 'gateway';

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
    } elseif (isset($_SERVER['REMOTE_ADDR']) && $_SERVER['REMOTE_ADDR'] == '::1') {
        $userId = 4;
    }
    //$udp = new app\Transformers\UserCompactTransformer();
    //$userData = json_encode($udp->transform(auth()->user()));

    $currentLocale = app()->getLocale();
    $currentLocaleMeta = locale_meta($currentLocale);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="h-100">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="manifest" href="/site.webmanifest">
    <meta name="description" content="{{ $HTML_DESCRIPTION }}">
    @if (isset($_SERVER['HTTP_HOST']))
        <meta property="og:url" content="https://<?php echo $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']; ?>" />
        <meta name="twitter:url" content="https://<?php echo $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']; ?>" />
    @endif
    <meta property="og:type" content="website" />
    <meta property="fb:app_id" content="595986227257647" />
    <meta property="og:title" content="<?php echo $HTML_TITLE; ?>" />
    <meta property="og:description" content="{{ $HTML_DESCRIPTION }}" />
    <meta property="og:locale" content="zh-TW" />
    <meta property="og:site_name" content="@DeachSword" />
    <meta property="og:site" content="@DeachSword" />
    <meta name="twitter:card" content="summary" />
    <meta name="twitter:title" content="<?php echo $HTML_TITLE; ?>" />
    <meta name="twitter:description" content="{{ $HTML_DESCRIPTION }}" />
    <?php
    if (!empty($HTML_ICON_URL)) {
        echo '<meta property="og:image" content="' . $HTML_ICON_URL . '" /><meta name="twitter:image" content="' . $HTML_ICON_URL . '" /><link rel="icon" href="' . $HTML_ICON_URL . '">';
    }
    ?>
    <meta http-equiv="Content-Language" content="{{ app()->getLocale() }}">

    <meta name="theme-color" content="#222222">
    <meta name="apple-mobile-web-app-status-bar-style" content="#222222" />
    <meta name="apple-mobile-web-app-capable" content="yes" />
    <meta name="mobile-web-app-capable" content="yes" />
    <meta name="turbolinks-cache-control" content="no-preview">

    <!-- CSRF Token -->
    <meta name="csrf-param" content="_token">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $HTML_TITLE }}</title>

    <!-- Styles -->
    <link rel="stylesheet" media="all" href="/web/css/bs.css?v=202312080239" data-turbolinks-track="reload">
    <script src="/web/js/jquery-3.7.1.min.js" data-turbolinks-track="reload"></script>
    <script async defer src="/web/js/jquery.subscribe.js" data-turbolinks-track="reload"></script>

    @yield('javascript_headers')

    <meta name="turbolinks-cache-control" content="no-preview">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-1BmE4kWBq78iYhFldvKuhfTAU6auU8tT94WrHftjDbrCEXSU1oBoqyl2QvZ6jIW3" crossorigin="anonymous"
        data-turbolinks-track="reload">
    <link rel="stylesheet" media="all" href="{{ unmix4GwAssetsSea('css/app.css') }}" data-turbolinks-track="reload">
    <script src="{{ unmix4GwAssetsSea('js/runtime.js') }}" data-turbolinks-eval="false"></script>
    <script src="{{ unmix4GwAssetsSea('js/vendor.js') }}" data-turbolinks-eval="false"></script>
    <script src="{{ unmix4GwAssetsSea('js/commons.js') }}" data-turbolinks-eval="false"></script>
    <script src="{{ unmix4GwAssetsSea('js/app.js') }}" data-turbolinks-eval="false"></script>
    @yield('main_js_headers')

    <script async defer src="/web/js/bootstrap-notify.js" data-turbolinks-track="reload"></script>

    @hasSection('CSS_SCDN')
        @yield('CSS_SCDN')
    @else
    @endif

    <script 
        src="{{ unmix4GwAssetsSea("js/moment-locales/{$currentLocaleMeta->moment()}.js") }}"
        data-turbo-eval="false"
        data-turbolinks-eval="false"
    ></script>

    <!-- Init -->
    @if (request()->getHost() != 'localhost')
        <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-8903262899674676"
            crossorigin="anonymous" data-turbolinks-track="reload"></script>
        <!-- Google tag (gtag.js) -->
        <script async src="https://www.googletagmanager.com/gtag/js?id=G-0NJNZESH4M" data-turbolinks-track="reload"></script>
        <script>
            window.dataLayer = window.dataLayer || [];

            function gtag() {
                dataLayer.push(arguments);
            }
            gtag('js', new Date());

            gtag('config', 'G-0NJNZESH4M', {
                'page_title': '{{ $HTML_TITLE }}',
                'content_group': '{{ $APP_NAME }}',
                'app_name': '{{ $APP_NAME }}',
                'screen_name': '{{ $APP_NAME }}'
            });

            // ds-legy
            gtag('event', 'ds_legy', {
                'method': '{{ $DS_LEGY }}',
                'event_category': 'navigation',
                'event_label': '{{ $APP_NAME }}',
                'page_location': window.location.href,
                'page_title': '{{ $HTML_TITLE }}'
            });
        </script>
    @endif
    <meta name="google-site-verification" content="F6JbHT5LXbjhKTtN4phm6gXJGafyYmO26DOnEGaw8ec" />

    <script class="js-current-user">
        var currentUser = {
            "avatar_url": "{{ $avatar_url }}",
            "country_code": "TW",
            "default_group": "default",
            "id": {{ $userId }},
            "is_active": true,
            "is_bot": false,
            "is_online": true,
            "is_supporter": false,
            "username": "{{ $username }}",
            "country": {
                "code": "TW",
                "name": "Taiwan"
            },
            "cover": {
                "custom_url": "",
                "url": "",
                "id": null
            },
            "is_admin": false
        };
        $('.js-current-user').remove();
    </script>

    <script data-turbolinks-eval="always">
        var csrf = "{{ csrf_token() }}";
    </script>
    <script src="https://cdn.jsdelivr.net/npm/vanilla-lazyload@19.1.3/dist/lazyload.min.js"></script>
    <script async src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-ka7Sk0Gln4gmtz2MlQnikT1wXgYsOg+OMhuP+IlRH9sENBO0LRn5q+8nbTov4+1p" crossorigin="anonymous">
    </script>

    <script async defer src="https://kit.fontawesome.com/7e32a4d4b7.js" crossorigin="anonymous"></script>

    <style>
        img,
        .lazy,
        .card-img-overlay {
            pointer-events: none;
        }

        ::-webkit-scrollbar-track {
            background: #00000011;
        }
    </style>
</head>

<body class="d-flex flex-column bg-dark" style=""">
    <header>
        @include($NAVBAR)
    </header>
    <main role="main" class="MySword">
        <article class="Bone">
            @include('inc.messages')
            @hasSection('CONTENT_RAW')
                @yield('CONTENT_RAW')
            @else
                <div class="post-flow" id="columns">
                    <div class="post-main" id="primary">
                        <div class="DSMainContents">
                            @yield('content')
                        </div>
                    </div>
                    <div class="post-other" id="secondary">
                        @yield('SIDE_POST_CONTENT')
                        <section class="card text-center"><a class="text-muted" href="https://discord.gg/vQrMbjA"
                                target="_blank" rel="noopener">
                                <img src="/web/discord.svg" alt><br>Discord</a>
                        </section>
                        @if (request()->getHost() != 'localhost')
                            <ins class="adsbygoogle" style="display:block" data-ad-client="ca-pub-8903262899674676"
                                data-ad-slot="8490823520" data-ad-format="auto" data-full-width-responsive="true"></ins>
                            <script defer>
                                (adsbygoogle = window.adsbygoogle || []).push({});
                            </script>
                        @endif
                        <section class="text-end">
                            <div class="line-it-button float-end" data-lang="en" data-type="share-a" data-env="REAL"
                                data-url="{{ request()->url() }}" data-color="default" data-size="large"
                                data-count="true" data-ver="3" style="display: none;"></div>
                        </section>
                    </div>
                </div>
            @endif
            @if (request()->getHost() != 'localhost')
                <ins class="adsbygoogle" style="display:block" data-ad-client="ca-pub-8903262899674676"
                    data-ad-slot="2408613361" data-ad-format="auto" data-full-width-responsive="true">
                    <script>
                        (adsbygoogle = window.adsbygoogle || []).push({});
                    </script>
                </ins>
            @endif
            @hasSection('EXT_MESSAGE_FOOTER')
                @yield('EXT_MESSAGE_FOOTER')
            @else
            @endif
        </article>
    </main>


    <footer class="footer mt-auto py-3">
        <div class="container">
            <div class="row row-cols-auto justify-content-center">
                <a class="col" href="mailto:support@deachsword.com" target="_blank">Contact</a>
                <a class="col" href="https://github.com/deachsword" target="_blank">Source</a>
            </div>
            <small class="text-muted" id="db">© DeachSword 2016 - {{ date('Y') }} 強權世代<br>Passer in your
                life.</small><br>
            <small class="text-muted">本站原由DeachSword架設，目前已轉移為YinMo個人出資營運，網站提供之內容均免費瀏覽，請勿聽信任何付費指示。<br>本站使用之素材均不代表本站最終立場，特設之部分站點包括但不限於如db等均為學術研究之途，提供之資料僅參考用敬請見諒。<br>舊有之部分站點包括但不限於如dearsakura、voter等暫不考慮重新上線，若有任何疑問請透過mail來信。</small>
        </div>
    </footer>
    @yield('javascript_end')
    <script defer data-turbolinks-eval="always" data-turbolinks-permanent>
        lazyLoadInstance = new LazyLoad({
            elements_selector: "img[data-src]"
        });
        lazyLoad4SvgInstance = new LazyLoad({
            elements_selector: 'image[data-href]',
            callback_enter: function(element) {
                let _href = element.getAttribute('data-href');
                element.setAttribute('href', _href);
                element.setAttributeNS('http://www.w3.org/1999/xlink', 'href', _href);
            }
        });
    </script>
</body>

</html>
