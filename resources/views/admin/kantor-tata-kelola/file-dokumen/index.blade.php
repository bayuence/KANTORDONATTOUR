@extends('layouts.app')

@section('title', 'File & Dokumen Kantor')
@section('breadcrumb', 'File Manager')
@section('page_title', 'Manajemen File & Dokumen Kantor')

@section('content')
<!-- Search & Filter Bar -->
<div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex flex-wrap items-center justify-between gap-3">
    <form method="GET" action="{{ route('admin.documents.index') }}" class="flex flex-wrap items-center gap-2 text-xs flex-1">
        <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama file dokumen..." class="w-full sm:w-64 rounded-lg border border-slate-300 px-3 py-2">
        <select name="division" class="rounded-lg border border-slate-300 px-3 py-2">
            <option value="">Semua Divisi</option>
            @foreach($divisions as $div)
                <option value="{{ $div }}" {{ $selectedDivision === $div ? 'selected' : '' }}>{{ $div }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 text-white font-semibold hover:bg-slate-800">Cari</button>
        @if($search || $selectedDivision || $currentFolder)
            <a href="{{ route('admin.documents.index') }}" class="px-3 py-2 rounded-lg bg-slate-100 text-slate-700 font-semibold">Reset</a>
        @endif
    </form>
</div>

<!-- Create Folder & Upload File Forms -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900 mb-3">Buat Folder Baru</h2>
        <form method="POST" action="{{ route('admin.documents.folders.store') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs">
            @csrf
            <input type="hidden" name="parent_id" value="{{ $currentFolder?->id }}">
            <input type="text" name="name" placeholder="Nama Folder" required class="rounded-lg border border-slate-300 px-3 py-2">
            <select name="division" required class="rounded-lg border border-slate-300 px-3 py-2">
                @foreach($divisions as $div)
                    <option value="{{ $div }}" {{ ($currentFolder?->division === $div) ? 'selected' : '' }}>{{ $div }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg bg-slate-900 text-white font-semibold px-3 py-2 hover:bg-slate-800">+ Buat Folder</button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900 mb-3">Unggah Dokumen</h2>
        <form method="POST" action="{{ route('admin.documents.upload') }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs">
            @csrf
            <select name="folder_id" required class="rounded-lg border border-slate-300 px-3 py-2">
                @foreach($allFolders as $f)
                    <option value="{{ $f->id }}" {{ ($currentFolder?->id === $f->id) ? 'selected' : '' }}>[{{ $f->division }}] {{ $f->name }}</option>
                @endforeach
            </select>
            <input type="file" name="file" required class="rounded-lg border border-slate-300 px-2 py-1.5 bg-slate-50">
            <button type="submit" class="rounded-lg bg-amber-500 text-slate-950 font-bold px-3 py-2 hover:bg-amber-400">Upload File</button>
        </form>
    </div>
</div>

<!-- Folder Breadcrumb -->
@if($currentFolder)
    <div class="flex items-center gap-2 text-xs text-slate-600">
        <a href="{{ route('admin.documents.index') }}" class="font-semibold text-amber-600 hover:underline">Root Kantor</a>
        <span>/</span>
        @if($currentFolder->parent)
            <a href="{{ route('admin.documents.index', ['folder' => $currentFolder->parent->id]) }}" class="hover:underline">{{ $currentFolder->parent->name }}</a>
            <span>/</span>
        @endif
        <span class="font-bold text-slate-900">{{ $currentFolder->name }} ({{ $currentFolder->division }})</span>
    </div>
@endif

<!-- Folders Grid -->
@if(!$search)
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
    @forelse($folders as $folder)
        <a href="{{ route('admin.documents.index', ['folder' => $folder->id]) }}" class="group bg-white rounded-2xl border border-slate-200 p-4 hover:border-amber-400 hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <svg class="w-8 h-8 text-amber-500" fill="currentColor" viewBox="0 0 20 20"><path d="M2 6a2 2 0 012-2h5l2 2h5a2 2 0 012 2v6a2 2 0 01-2 2H4a2 2 0 01-2-2V6z"/></svg>
                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-[10px] font-semibold text-slate-600">{{ $folder->division }}</span>
            </div>
            <div class="mt-3 font-bold text-sm text-slate-900 group-hover:text-amber-700 truncate">{{ $folder->name }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">{{ $folder->files_count }} file &bull; {{ $folder->children_count }} subfolder</div>
        </a>
    @empty
        <div class="col-span-full text-xs text-slate-400">Tidak ada subfolder di direktori ini.</div>
    @endforelse
</div>
@endif

<!-- Files List & Activity Log -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900 mb-3">
            {{ $search ? "Hasil Pencarian: \"{$search}\"" : ($currentFolder ? "Daftar File di {$currentFolder->name}" : 'File Terbaru') }}
        </h2>
        <div class="overflow-x-auto">
            <table data-sortable class="w-full text-left text-xs">
                <thead class="text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2">Nama File</th>
                        <th class="py-2">Folder</th>
                        <th class="py-2">Ukuran</th>
                        <th class="py-2">Uploader</th>
                        <th data-no-sort class="py-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($files as $file)
                        <tr>
                            <td class="py-2.5 font-semibold text-slate-800">{{ $file->original_name }}</td>
                            <td class="py-2.5 text-slate-500">{{ $file->folder?->name ?? '-' }}</td>
                            <td class="py-2.5 text-slate-500">{{ $file->formattedSize() }}</td>
                            <td class="py-2.5 text-slate-500">{{ $file->uploader?->name ?? '-' }}</td>
                            <td class="py-2.5 text-right space-x-2">
                                @if($file->isPreviewableImage() || $file->isPdf())
                                    <a href="{{ route('admin.documents.preview', $file) }}" target="_blank" class="text-amber-600 hover:underline font-semibold">Preview</a>
                                @endif
                                <a href="{{ route('admin.documents.download', $file) }}" class="text-emerald-600 hover:underline font-semibold">Unduh</a>
                                <form method="POST" action="{{ route('admin.documents.destroy', $file) }}" class="inline" onsubmit="return confirm('Hapus file ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:underline">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-slate-400">Belum ada file di folder ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900 mb-3">Log Aktivitas File</h2>
        <div class="space-y-2.5 max-h-80 overflow-y-auto">
            @forelse($logs as $log)
                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100 text-xs">
                    <div class="flex justify-between">
                        <span class="font-semibold text-slate-800">{{ $log->admin_name }}</span>
                        <span class="uppercase text-[10px] font-bold px-1.5 py-0.5 rounded bg-amber-100 text-amber-800">{{ $log->action }}</span>
                    </div>
                    <div class="text-slate-600 truncate mt-0.5">{{ $log->file_name }}</div>
                    <div class="text-[10px] text-slate-400 mt-0.5">{{ \App\Support\DateId::tanggalJam($log->created_at) }}</div>
                </div>
            @empty
                <div class="text-xs text-slate-400">Belum ada log aktivitas.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
