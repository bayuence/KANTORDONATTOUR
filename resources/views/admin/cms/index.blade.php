@extends('layouts.app')

@section('title', 'Website')
@section('breadcrumb', 'Website')
@section('page_title', 'Monitoring Website donattour.com')

@section('content')
<!-- Live Website Monitor & Visual Preview -->
<div class="bg-white rounded-2xl border border-zinc-200/80 shadow-xs overflow-hidden">
    <div class="px-5 py-3 bg-zinc-50 border-b border-zinc-200/80 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold {{ $liveSite['online'] ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                <span class="w-1.5 h-1.5 rounded-full {{ $liveSite['online'] ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                {{ $liveSite['online'] ? 'Online (HTTP ' . $liveSite['status_code'] . ')' : 'Offline' }}
            </span>
            <span class="text-xs text-zinc-600 font-mono">{{ $liveSite['url'] }}</span>
            @if($liveSite['latency_ms'] > 0)
                <span class="text-[11px] text-zinc-400">&bull; {{ $liveSite['latency_ms'] }} ms</span>
            @endif
        </div>

        <div class="flex items-center gap-2 text-xs">
            <button type="button" onclick="setPreviewWidth('100%')" class="px-2.5 py-1 rounded-lg bg-white border border-zinc-200 text-zinc-700 hover:bg-zinc-100 font-medium cursor-pointer">Desktop</button>
            <button type="button" onclick="setPreviewWidth('390px')" class="px-2.5 py-1 rounded-lg bg-white border border-zinc-200 text-zinc-700 hover:bg-zinc-100 font-medium cursor-pointer">Mobile</button>
            <a href="{{ $liveSite['url'] }}" target="_blank" rel="noopener noreferrer" class="px-3.5 py-1.5 rounded-xl bg-zinc-900 text-white font-semibold hover:bg-zinc-800 transition">
                Buka Tab Baru &nearr;
            </a>
        </div>
    </div>

    <div class="bg-zinc-100/80 p-3 flex justify-center">
        <iframe
            id="website-preview-frame"
            src="{{ route('admin.cms.preview') }}"
            class="w-full h-[720px] rounded-xl border border-zinc-200 bg-white transition-all duration-200 shadow-xs"
        ></iframe>
    </div>
</div>
@endsection

@push('scripts')
<script>
function setPreviewWidth(width) {
    const frame = document.getElementById('website-preview-frame');
    if (frame) {
        frame.style.width = width;
    }
}
</script>
@endpush
