@extends('d4dj.app')

@section('title', $title ?? '成員列表')

@section('D4APP', 'Chara List')

@section('javascript_headers')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/clusterize.js/0.18.0/clusterize.css"
        integrity="sha512-EhS3ScT4pPbaBKduk1uogfaKwFP9LzodMlLzRMapRqJrhoOV6K/s6FMb00JlinE0xVUMVDS6BazFaUnlbIKXEw=="
        crossorigin="anonymous"
        referrerpolicy="no-referrer" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/clusterize.js/0.18.0/clusterize.min.js"
        integrity="sha512-J9kWigtolF+Ur3ozrZwj18sLPTeAFNiwLxFHaXtmjKao7MZ1g3UWnTn8y1ChS48V2JM7ErQV2r1uMeMaplN+EA=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="/web/js/bootstrap-notify.js"></script>
    <script src="/web/js/jquery.subscribe.js"></script>
@endsection


@section('content')
    <div class="text-center">
        <h1>{{ $title }}</h1>
    </div>
    @if (isset($characters) && count($characters) > 0)
        <section class="my-5">
            @inject('D4Helpers', 'App\Models\D4DJ\D4Helpers')
            <div class="js-react--chara-list-model"></div>
            <div class="my-3 row g-0 row-cols-2 row-cols-sm-3 row-cols-md-3 row-cols-lg-4 row-cols-xl-5 align-items-stretch">
                @foreach ($characters as $cId => $cData)
                    @if (!empty($cData[6]) && !in_array($cData[4], [8, 9]))
                        <div class="col mb-2">
                            {!! $D4Helpers::GenerateCharacterCard($cData) !!}
                        </div>
                    @endif
                @endforeach
            </div>
        </section>
    @else
        沒有任何資料どこ━━━━(゜∀゜三゜∀゜)━━━━!!??
    @endif
@endsection

@section('javascript_end')

    @if (isset($jsonData4Js))
        <script id="json-character-list" type="application/json">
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


    <div class="d-none js-react-turbolinks--script" data-src="{{ unmix4GwAssetsSea('js/d4dj-characters-list.js') }}"></div>
@endsection
