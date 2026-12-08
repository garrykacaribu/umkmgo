@extends('layouts.app')
@section('title', $title)
@section('content')
<div class="wrap page" style="max-width:820px">
    <x-crumbs :items="['Beranda' => route('home'), $title => '']" />
    <div class="page-head"><h1>{{ $title }}</h1></div>
    <div class="panel pad"><ul class="ticks">@foreach($points as $p)<li><x-icon name="check" /><span>{{ $p }}</span></li>@endforeach</ul></div>
</div>
@endsection
