@extends('layouts.app')

@section('title', 'Not Found')

@section('content')

<div class="ds-page ds-page--generic text-center">
    <p>
        {{ ds_gw_trans("common.errors.{$statusCode}.error") }}
    </p>

    <p>
        {!! ds_gw_trans("common.errors.{$statusCode}.description") !!}
    </p>

    @if (isset($exceptionMessage))
        <br />
        <p>{{ $exceptionMessage }}</p>
    @endif
</div>

@stop
