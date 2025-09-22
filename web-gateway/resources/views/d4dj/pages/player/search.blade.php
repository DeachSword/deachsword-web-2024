@extends('d4dj.app')

@section('title', $title ?? '成員列表')

@if (isset($APP_NAME))
    @section('APP_NAME', $APP_NAME)
@endif

@section('javascript_headers')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/clusterize.js/0.18.0/clusterize.css"
        integrity="sha512-EhS3ScT4pPbaBKduk1uogfaKwFP9LzodMlLzRMapRqJrhoOV6K/s6FMb00JlinE0xVUMVDS6BazFaUnlbIKXEw=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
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
    <section class="my-5">
        @if (isset($errMsg) && !empty($errMsg))
            <div class="alert alert-danger">
                {!! $errMsg !!}
            </div>
        @endif
        <form>
            <div class="input-group mb-3">
                <span class="input-group-text">User ID</span>
                <input type="text" class="form-control" placeholder="輸入玩家Id進行搜尋吧!" aria-label="UserId" name='playerId'
                    value="{{ $playerId }}">
            </div>
            <button type="submit" class="btn btn-primary">查詢</button>
        </form>
    </section>
@endsection

@section('javascript_end')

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
