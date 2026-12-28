@extends('layouts.app')

@section('title', $unitTitle)
@section('breadcrumb', $unitBreadcrumb ?? ('Monitoring Kasir / ' . $unitTitle))
@section('page_title', $unitTitle)

@section('content')
<div class="bg-white rounded-2xl border border-zinc-200/80 p-10 shadow-xs flex flex-col items-center justify-center text-center min-h-[320px]">
    <div class="w-12 h-12 rounded-2xl bg-zinc-100 text-zinc-500 flex items-center justify-center mb-3">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
    </div>
    <h2 class="text-sm font-bold text-zinc-900">{{ $unitTitle }}</h2>
    <p class="text-xs text-zinc-500 mt-1">Sedang dikembangkan</p>
</div>
@endsection
