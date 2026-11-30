@extends('layouts.app')

@section('title', 'Debug Columns')

@section('content')
<div style="padding: 2rem;">
@foreach($tables as $tbl)
    @if(isset($errors[$tbl]))
        <b>{{ $tbl }} ERROR:</b> {{ $errors[$tbl] }}<br><br>
    @else
        <b>{{ $tbl }}:</b> {{ implode(', ', $output[$tbl]) }}<br><br>
    @endif
@endforeach
</div>
@endsection
