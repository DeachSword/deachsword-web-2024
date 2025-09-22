@extends('pjsk.layouts.app')

@section('title', $title ?? '未知的活動')
@section('subTitle', $subTitle ?? '活動排名')
@section('PRSKAPP', '排位賽排名')

@section('javascript_headers')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/clusterize.js/0.18.0/clusterize.css"
        integrity="sha512-EhS3ScT4pPbaBKduk1uogfaKwFP9LzodMlLzRMapRqJrhoOV6K/s6FMb00JlinE0xVUMVDS6BazFaUnlbIKXEw=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/clusterize.js/0.18.0/clusterize.min.js"
        integrity="sha512-J9kWigtolF+Ur3ozrZwj18sLPTeAFNiwLxFHaXtmjKao7MZ1g3UWnTn8y1ChS48V2JM7ErQV2r1uMeMaplN+EA=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>
@endsection



@section('content')
    <div class="text-center">
        <h1>{{ $title }}</h1>
    </div>
    @inject('SekaiHelper', 'App\Models\pjsk\SekaiHelper')
    @if (isset($Rankings) && count($Rankings) > 0)
        <section class="my-4">
            <div class="my-3 row g-0 row-cols-1 row-cols-xl-2" role="row">
                @foreach ($Rankings as $rk)
                    <div class="col" role="cell">
                        <div class="container bg-dark{{ !$loop->last ? ' border-bottom border-secondary h-100' : '' }}">
                            <div class="row g-0 h-100 row-cols-1" role="rowgroup">
                                <div class="col my-auto" role="row">
                                    {!! $SekaiHelper->GenerateUserProfileBar($rk) !!}
                                </div>
                                <div class="col mb-3 mx-auto" role="row">
                                    <div class="text-center" role="cell">
                                        第 {{ $rk->rank }} 名 <br />
                                        {{ $rk->score }} 得點
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @else
        沒有任何記錄！
    @endif
@endsection

@section('javascript_end')
    @if (isset($jsonData4Js))
        <script id="json-event-rankings" type="application/json">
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

@endsection

