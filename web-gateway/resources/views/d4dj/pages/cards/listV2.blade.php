@extends('d4dj.app')

@section('title', $title ?? '成員列表')

@section('D4APP', 'Card List')

@section('javascript_headers')
    <script src="/web/js/bootstrap-notify.js"></script>
    <script src="/web/js/jquery.subscribe.js"></script>
@endsection


@section('content')
    <div class="text-center">
        <h1>{{ $title }}</h1>
    </div>
    @inject('D4Helpers', 'App\Models\D4DJ\D4Helpers')
    <div class="js-react--card-list"></div>
    <ins class="adsbygoogle" style="display:block" data-ad-client="ca-pub-8903262899674676" data-ad-slot="2408613361"
        data-ad-format="auto" data-full-width-responsive="true"></ins>
    <script>
        (adsbygoogle = window.adsbygoogle || []).push({});
    </script>
@endsection

@section('javascript_end')

    @if (isset($jsonData4Js))
        <script id="json-card-list" type="application/json">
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

    <div class="d-none js-react-turbolinks--script" data-src="{{ unmix4GwAssetsSea('js/d4dj-cards-list-v2.js') }}"></div>
@endsection
