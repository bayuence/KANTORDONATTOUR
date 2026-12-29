@extends('layouts.app')

@section('title', $tabTitle . ' — Serba Baking')
@section('breadcrumb', 'Serba Baking / ' . $tabTitle)
@section('page_title', $tabTitle)

@section('content')
<div class="-m-4 sm:-m-6">
    <iframe
        src="{{ $embedUrl }}"
        title="{{ $tabTitle }}"
        class="w-full border-0 bg-white block"
        style="height: calc(100vh - 64px); min-height: 600px;"
        allow="clipboard-read; clipboard-write; camera"
    ></iframe>
</div>
@endsection
