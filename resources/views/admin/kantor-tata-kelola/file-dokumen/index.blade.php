@extends('layouts.app')

@section('title', 'File & Dokumen Kantor')
@section('breadcrumb', 'Kantor & Tata Kelola / File & Dokumen Kantor')
@section('page_title', 'Manajemen File & Dokumen Kantor')

@section('content')
<div class="space-y-5">
    {{-- Top Toolbar --}}
    <div class="bg-white rounded-2xl border border-zinc-200/80 p-4 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('admin.documents.index') }}" class="flex flex-wrap items-center gap-2 text-xs flex-1">
            @if($currentFolder)
                <input type="hidden" name="folder" value="{{ $currentFolder->id }}">
            @endif
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama file atau laporan..." class="w-full sm:w-64 rounded-xl border border-zinc-200 px-3 py-2 text-xs focus:border-zinc-900 focus:outline-none">
            <select name="division" onchange="this.form.submit()" class="rounded-xl border border-zinc-200 px-3 py-2 text-xs">
                <option value="">Semua Divisi</option>
                @foreach($divisions as $div)
                    <option value="{{ $div }}" {{ $selectedDivision === $div ? 'selected' : '' }}>{{ $div }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-zinc-900 text-white font-semibold hover:bg-zinc-800 cursor-pointer">Cari</button>
            @if($search || $selectedDivision || $currentFolder)
                <a href="{{ route('admin.documents.index') }}" class="px-3 py-2 rounded-xl bg-zinc-100 text-zinc-700 font-semibold hover:bg-zinc-200">Reset</a>
            @endif
        </form>

        <div class="flex items-center gap-2 text-xs">
            <button type="button" onclick="openFmModal('fm-folder-modal')" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-zinc-300 bg-white text-zinc-800 font-semibold hover:bg-zinc-50 cursor-pointer">
                + Buat Folder
            </button>
            <button type="button" onclick="openFmModal('fm-upload-modal')" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-zinc-900 text-white font-semibold hover:bg-zinc-800 cursor-pointer">
                ↑ Upload File
            </button>
        </div>
    </div>

    {{-- 2-Pane File Explorer --}}
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-5 items-start">
        {{-- Left Pane: Hierarchical Folder Tree (Drag & Drop Enabled) --}}
        <div class="bg-white rounded-2xl border border-zinc-200/80 p-4 shadow-xs lg:sticky lg:top-20">
            <div class="flex items-center justify-between pb-2 mb-2 border-b border-zinc-100">
                <div>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-zinc-500">Hirarki Folder</h2>
                    <p class="text-[10px] text-zinc-400 mt-0.5">Tarik &amp; lepas untuk pindah / buat sub</p>
                </div>
                <span class="text-[11px] text-zinc-400">{{ count($treeFolders) }} folder</span>
            </div>

            @php
                $leftByParent = [];
                foreach ($treeFolders as $n) {
                    $pid = (int) ($n['folder']->parent_id ?? 0);
                    $leftByParent[$pid][] = $n;
                }
                $renderSidebarTree = function (int $parentId, int $depth) use (&$renderSidebarTree, $leftByParent, $currentFolder, $selectedDivision): string {
                    $items = $leftByParent[$parentId] ?? [];
                    if (empty($items)) return '';
                    $html = '';
                    foreach ($items as $node) {
                        $f = $node['folder'];
                        $childrenHtml = $renderSidebarTree((int) $f->id, $depth + 1);
                        $folderFiles = $f->relationLoaded('files') ? $f->files : collect();
                        $hasChildren = $childrenHtml !== '' || $folderFiles->isNotEmpty();
                        $isActive = $currentFolder && $currentFolder->id === $f->id;
                        $padLeft = 8 + ($depth * 14);
                        $url = route('admin.documents.index', array_filter(['folder' => $f->id, 'division' => $selectedDivision]));

                        $html .= '<div class="tree-node">';
                        $html .= '<div draggable="true" data-drag-type="folder" data-folder-id="' . e($f->id) . '" data-parent-id="' . e($f->parent_id ?? '') . '" ondragstart="fmDragStart(event)" ondragover="fmFolderDragOver(event)" ondragleave="fmDragLeave(event)" ondrop="fmFolderDrop(event, ' . e($f->id) . ', ' . e($f->parent_id ?? 'null') . ')" style="padding-left:' . $padLeft . 'px" class="fm-drop-target flex items-center justify-between pr-2 py-1.5 rounded-xl transition cursor-grab active:cursor-grabbing ' . ($isActive ? 'bg-zinc-100 text-zinc-900 font-semibold ring-1 ring-zinc-200/80' : 'text-zinc-600 hover:bg-zinc-100/70 hover:text-zinc-900') . '">';
                        $html .= '<span class="flex items-center gap-1 min-w-0 flex-1">';
                        if ($hasChildren) {
                            $html .= '<button type="button" onclick="toggleTreeBranch(this)" class="p-0.5 rounded hover:bg-zinc-200/70 text-zinc-400 transition-transform duration-150 rotate-90 cursor-pointer shrink-0"><svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg></button>';
                        } else {
                            $html .= '<span class="w-4 shrink-0"></span>';
                        }
                        $html .= '<a href="' . e($url) . '" draggable="false" class="flex items-center gap-1.5 min-w-0 flex-1">';
                        $html .= '<svg class="w-3.5 h-3.5 shrink-0 text-amber-500" fill="currentColor" viewBox="0 0 20 20"><path d="M2 6a2 2 0 012-2h5l2 2h5a2 2 0 012 2v6a2 2 0 01-2 2H4a2 2 0 01-2-2V6z"/></svg>';
                        $html .= '<span class="truncate">' . e($f->name) . '</span>';
                        $html .= '</a></span>';
                        $html .= '<span class="text-[10px] px-1.5 py-0.5 rounded-md shrink-0 ml-1 ' . ($isActive ? 'bg-white text-zinc-700 ring-1 ring-zinc-200/80' : 'bg-zinc-100 text-zinc-500') . '">' . e($f->files_count) . '</span>';
                        $html .= '</div>';

                        if ($hasChildren) {
                            $html .= '<div class="tree-children space-y-0.5 mt-0.5">';
                            $html .= $childrenHtml;
                            $filePad = $padLeft + 20;
                            foreach ($folderFiles as $fl) {
                                $fileUrl = $fl->isPreviewable() ? route('admin.documents.preview', $fl) : route('admin.documents.download', $fl);
                                $targetAttr = $fl->isPreviewable() ? ' target="_blank"' : '';
                                $html .= '<div draggable="true" data-drag-type="file" data-file-id="' . e($fl->id) . '" ondragstart="fmDragStart(event)" style="padding-left:' . $filePad . 'px" class="flex items-center gap-1.5 pr-2 py-1 rounded-lg text-[11px] text-zinc-500 hover:bg-zinc-100/80 hover:text-zinc-900 cursor-grab active:cursor-grabbing">';
                                $html .= '<svg class="w-3.5 h-3.5 shrink-0 text-zinc-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>';
                                $html .= '<a href="' . e($fileUrl) . '"' . $targetAttr . ' draggable="false" class="truncate flex-1">' . e($fl->original_name) . '</a>';
                                $html .= '</div>';
                            }
                            $html .= '</div>';
                        }

                        $html .= '</div>';
                    }
                    return $html;
                };
            @endphp

            <div class="space-y-0.5 max-h-[65vh] overflow-y-auto text-xs">
                <a href="{{ route('admin.documents.index', $selectedDivision ? ['division' => $selectedDivision] : []) }}"
                   ondragover="fmDragOver(event)" ondragleave="fmDragLeave(event)" ondrop="fmDropOnFolder(event, null)"
                   class="fm-drop-target flex items-center justify-between px-2.5 py-2 rounded-xl transition {{ !$currentFolder ? 'bg-zinc-100 text-zinc-900 font-semibold ring-1 ring-zinc-200/80' : 'text-zinc-600 hover:bg-zinc-100/70 hover:text-zinc-900' }}">
                    <span class="flex items-center gap-2 truncate">
                        <svg class="w-4 h-4 shrink-0 text-zinc-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        <span>Root Kantor</span>
                    </span>
                </a>

                {!! $renderSidebarTree(0, 0) !!}
            </div>
        </div>

        {{-- Right Pane: Breadcrumb + Subfolders + Files + Logs --}}
        <div class="lg:col-span-3 space-y-5">
            {{-- Breadcrumb Bar --}}
            <div class="bg-white rounded-2xl border border-zinc-200/80 px-4 py-3 shadow-xs flex flex-wrap items-center justify-between gap-2 text-xs">
                <div class="flex flex-wrap items-center gap-1.5 text-zinc-500">
                    <a href="{{ route('admin.documents.index') }}" class="font-semibold text-zinc-800 hover:underline">Root Kantor</a>
                    @foreach($breadcrumbs as $bc)
                        <span>/</span>
                        @if($currentFolder && $bc->id === $currentFolder->id)
                            <span class="font-bold text-zinc-900">{{ $bc->name }}</span>
                            <span class="ml-1 px-2 py-0.5 rounded-full bg-zinc-100 text-[10px] font-semibold text-zinc-600">{{ $bc->division }}</span>
                        @else
                            <a href="{{ route('admin.documents.index', ['folder' => $bc->id]) }}" class="hover:text-zinc-900 hover:underline">{{ $bc->name }}</a>
                        @endif
                    @endforeach
                </div>

                @if($currentFolder)
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="openRenameFolderModal({{ $currentFolder->id }}, @js($currentFolder->name), @js($currentFolder->division))" class="text-[11px] font-semibold text-zinc-600 hover:text-zinc-900 cursor-pointer">
                            Ubah Nama
                        </button>
                        <form method="POST" action="{{ route('admin.documents.folders.destroy', $currentFolder) }}" onsubmit="return confirm('Hapus folder ini beserta seluruh file dan subfolder di dalamnya?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-[11px] font-semibold text-rose-600 hover:underline cursor-pointer">Hapus Folder</button>
                        </form>
                    </div>
                @endif
            </div>

            {{-- Subfolders in Current Directory --}}
            @if(!$search)
                <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
                    <div class="flex items-center justify-between pb-3 border-b border-zinc-100">
                        <h3 class="text-sm font-bold text-zinc-900">
                            {{ $currentFolder ? "Subfolder di {$currentFolder->name}" : 'Folder Utama' }} ({{ $folders->count() }})
                        </h3>
                    </div>

                    <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
                        @forelse($folders as $folder)
                            <div draggable="true"
                                 data-drag-type="folder"
                                 data-folder-id="{{ $folder->id }}"
                                 ondragstart="fmDragStart(event)"
                                 ondragover="fmDragOver(event)"
                                 ondragleave="fmDragLeave(event)"
                                 ondrop="fmDropOnFolder(event, {{ $folder->id }})"
                                 class="fm-drop-target group rounded-xl border border-zinc-200/80 p-3.5 hover:border-zinc-400 hover:bg-zinc-50/50 transition flex items-start justify-between gap-2 cursor-grab active:cursor-grabbing">
                                <a href="{{ route('admin.documents.index', ['folder' => $folder->id]) }}" draggable="false" class="flex items-start gap-3 min-w-0 flex-1">
                                    <svg class="w-8 h-8 text-amber-500 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path d="M2 6a2 2 0 012-2h5l2 2h5a2 2 0 012 2v6a2 2 0 01-2 2H4a2 2 0 01-2-2V6z"/></svg>
                                    <div class="min-w-0">
                                        <div class="font-bold text-xs text-zinc-900 group-hover:underline truncate">{{ $folder->name }}</div>
                                        <div class="text-[11px] text-zinc-500 mt-0.5">{{ $folder->files_count }} file &bull; {{ $folder->children_count }} subfolder</div>
                                        <span class="inline-block mt-1.5 px-2 py-0.5 rounded-full bg-zinc-100 text-[10px] font-semibold text-zinc-600">{{ $folder->division }}</span>
                                    </div>
                                </a>
                                <button type="button" onclick="openRenameFolderModal({{ $folder->id }}, @js($folder->name), @js($folder->division))" title="Ubah folder" class="text-zinc-400 hover:text-zinc-700 p-1 cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                </button>
                            </div>
                        @empty
                            <div class="col-span-full py-4 text-center text-xs text-zinc-400">
                                Tidak ada subfolder di direktori ini. Klik <strong>+ Buat Folder</strong> untuk menambah subfolder.
                            </div>
                        @endforelse
                    </div>
                </div>
            @endif

            {{-- Files List --}}
            <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
                <div class="flex items-center justify-between pb-3 border-b border-zinc-100">
                    <h3 class="text-sm font-bold text-zinc-900">
                        {{ $search ? "Hasil Pencarian: \"{$search}\"" : ($currentFolder ? "Dokumen di {$currentFolder->name}" : 'Dokumen Terbaru') }} ({{ $files->count() }})
                    </h3>
                </div>
                <div class="mt-3 overflow-x-auto">
                    <table data-sortable class="w-full text-left text-xs">
                        <thead class="text-zinc-500 border-b border-zinc-200">
                            <tr>
                                <th class="py-2.5 pr-3">Nama File</th>
                                <th class="py-2.5 pr-3">Lokasi Folder</th>
                                <th class="py-2.5 pr-3">Ukuran</th>
                                <th class="py-2.5 pr-3">Uploader</th>
                                <th data-no-sort class="py-2.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100">
                            @forelse($files as $file)
                                <tr draggable="true"
                                    data-drag-type="file"
                                    data-file-id="{{ $file->id }}"
                                    ondragstart="fmDragStart(event)"
                                    class="hover:bg-zinc-50/70 cursor-grab active:cursor-grabbing">
                                    <td class="py-2.5 pr-3 font-semibold text-zinc-900">
                                        <span class="inline-flex items-center gap-1.5">
                                            <span class="px-1.5 py-0.5 rounded bg-zinc-100 text-[10px] font-bold uppercase text-zinc-600">{{ $file->extension ?: 'FILE' }}</span>
                                            <span>{{ $file->original_name }}</span>
                                        </span>
                                    </td>
                                    <td class="py-2.5 pr-3 text-zinc-500">{{ $file->folder?->name ?? '-' }}</td>
                                    <td class="py-2.5 pr-3 text-zinc-500 whitespace-nowrap">{{ $file->formattedSize() }}</td>
                                    <td class="py-2.5 pr-3 text-zinc-500 whitespace-nowrap">{{ $file->uploader?->name ?? '-' }}</td>
                                    <td class="py-2.5 text-right whitespace-nowrap space-x-2">
                                        @if($file->isPreviewable())
                                            <a href="{{ route('admin.documents.preview', $file) }}" target="_blank" class="text-zinc-900 hover:underline font-semibold">Buka / Preview</a>
                                        @endif
                                        <a href="{{ route('admin.documents.download', $file) }}" class="text-emerald-700 hover:underline font-semibold">Unduh</a>
                                        <button type="button" onclick="openMoveFileModal({{ $file->id }}, @js($file->original_name), {{ $file->folder_id }})" class="text-sky-700 hover:underline font-semibold cursor-pointer">Pindah</button>
                                        <form method="POST" action="{{ route('admin.documents.destroy', $file) }}" class="inline" onsubmit="return confirm('Hapus file ini?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="text-rose-600 hover:underline font-semibold cursor-pointer">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="py-8 text-center text-zinc-400">Belum ada file di direktori ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Compact Activity Log --}}
            <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
                <h3 class="text-sm font-bold text-zinc-900 mb-3">Log Aktivitas Dokumen</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 max-h-60 overflow-y-auto">
                    @forelse($logs as $log)
                        <div class="p-2.5 rounded-xl bg-zinc-50 border border-zinc-100 text-xs">
                            <div class="flex justify-between items-center">
                                <span class="font-semibold text-zinc-800">{{ $log->admin_name }}</span>
                                <span class="uppercase text-[10px] font-bold px-1.5 py-0.5 rounded bg-zinc-200 text-zinc-700">{{ $log->action }}</span>
                            </div>
                            <div class="text-zinc-600 truncate mt-0.5">{{ $log->file_name }}</div>
                            <div class="text-[10px] text-zinc-400 mt-0.5">{{ \App\Support\DateId::tanggalJam($log->created_at) }}</div>
                        </div>
                    @empty
                        <div class="text-xs text-zinc-400">Belum ada log aktivitas.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Buat Folder (dengan pilihan Induk Folder Hirarki) --}}
<div id="fm-folder-modal" style="z-index: 9990;" class="fixed inset-0 hidden items-center justify-center bg-zinc-900/50 p-4">
    <div class="w-full max-w-md rounded-2xl bg-white p-5 shadow-xl border border-zinc-200">
        <h3 class="text-sm font-bold text-zinc-900 mb-3">Buat Folder Baru</h3>
        <form method="POST" action="{{ route('admin.documents.folders.store') }}" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-zinc-700 mb-1">Lokasi Induk (Parent Folder)</label>
                @include('admin.kantor-tata-kelola.file-dokumen._tree-picker', [
                    'pickerId' => 'fm-create-picker',
                    'inputName' => 'parent_id',
                    'selectedId' => $currentFolder?->id,
                    'allowRoot' => true,
                    'treeFolders' => $allTreeFolders,
                ])
            </div>
            <div>
                <label class="block font-semibold text-zinc-700 mb-1">Nama Folder *</label>
                <input type="text" name="name" required placeholder="Contoh: Desember 2026" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold text-zinc-700 mb-1">Divisi *</label>
                <select name="division" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                    @foreach($divisions as $div)
                        <option value="{{ $div }}" {{ ($currentFolder?->division === $div) ? 'selected' : '' }}>{{ $div }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeFmModal('fm-folder-modal')" class="rounded-xl border border-zinc-200 px-4 py-2 font-semibold text-zinc-700 cursor-pointer">Batal</button>
                <button type="submit" class="rounded-xl bg-zinc-900 px-4 py-2 font-semibold text-white cursor-pointer">Buat Folder</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Upload File --}}
<div id="fm-upload-modal" style="z-index: 9990;" class="fixed inset-0 hidden items-center justify-center bg-zinc-900/50 p-4">
    <div class="w-full max-w-md rounded-2xl bg-white p-5 shadow-xl border border-zinc-200">
        <h3 class="text-sm font-bold text-zinc-900 mb-3">Unggah Dokumen</h3>
        <form method="POST" action="{{ route('admin.documents.upload') }}" enctype="multipart/form-data" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-zinc-700 mb-1">Simpan ke Folder *</label>
                @include('admin.kantor-tata-kelola.file-dokumen._tree-picker', [
                    'pickerId' => 'fm-upload-picker',
                    'inputName' => 'folder_id',
                    'selectedId' => $currentFolder?->id ?? ($allTreeFolders[0]['folder']->id ?? null),
                    'allowRoot' => false,
                    'treeFolders' => $allTreeFolders,
                ])
            </div>
            <div>
                <label class="block font-semibold text-zinc-700 mb-1">Pilih File *</label>
                <input type="file" name="file" required class="w-full rounded-xl border border-zinc-200 px-3 py-2 bg-zinc-50">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeFmModal('fm-upload-modal')" class="rounded-xl border border-zinc-200 px-4 py-2 font-semibold text-zinc-700 cursor-pointer">Batal</button>
                <button type="submit" class="rounded-xl bg-zinc-900 px-4 py-2 font-semibold text-white cursor-pointer">Upload File</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Rename Folder --}}
<div id="fm-rename-modal" style="z-index: 9990;" class="fixed inset-0 hidden items-center justify-center bg-zinc-900/50 p-4">
    <div class="w-full max-w-md rounded-2xl bg-white p-5 shadow-xl border border-zinc-200">
        <h3 class="text-sm font-bold text-zinc-900 mb-3">Ubah Nama / Divisi Folder</h3>
        <form id="fm-rename-form" method="POST" action="" class="space-y-3 text-xs">
            @csrf @method('PUT')
            <div>
                <label class="block font-semibold text-zinc-700 mb-1">Nama Folder *</label>
                <input id="fm-rename-name" type="text" name="name" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold text-zinc-700 mb-1">Divisi *</label>
                <select id="fm-rename-div" name="division" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                    @foreach($divisions as $div)
                        <option value="{{ $div }}">{{ $div }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeFmModal('fm-rename-modal')" class="rounded-xl border border-zinc-200 px-4 py-2 font-semibold text-zinc-700 cursor-pointer">Batal</button>
                <button type="submit" class="rounded-xl bg-zinc-900 px-4 py-2 font-semibold text-white cursor-pointer">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Pindah File --}}
<div id="fm-move-modal" style="z-index: 9990;" class="fixed inset-0 hidden items-center justify-center bg-zinc-900/50 p-4">
    <div class="w-full max-w-md rounded-2xl bg-white p-5 shadow-xl border border-zinc-200">
        <h3 class="text-sm font-bold text-zinc-900 mb-1">Pindahkan File</h3>
        <p id="fm-move-filename" class="text-xs text-zinc-500 mb-3"></p>
        <form id="fm-move-form" method="POST" action="" class="space-y-3 text-xs">
            @csrf @method('PATCH')
            <div>
                <label class="block font-semibold text-zinc-700 mb-1">Pilih Folder Tujuan</label>
                @include('admin.kantor-tata-kelola.file-dokumen._tree-picker', [
                    'pickerId' => 'fm-move-picker',
                    'inputName' => 'target_folder_id',
                    'selectedId' => $currentFolder?->id ?? ($allTreeFolders[0]['folder']->id ?? null),
                    'allowRoot' => false,
                    'treeFolders' => $allTreeFolders,
                ])
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeFmModal('fm-move-modal')" class="rounded-xl border border-zinc-200 px-4 py-2 font-semibold text-zinc-700 cursor-pointer">Batal</button>
                <button type="submit" class="rounded-xl bg-zinc-900 px-4 py-2 font-semibold text-white cursor-pointer">Pindahkan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openFmModal(id) {
        const el = document.getElementById(id);
        if (el) { el.classList.remove('hidden'); el.classList.add('flex'); }
    }
    function closeFmModal(id) {
        const el = document.getElementById(id);
        if (el) { el.classList.add('hidden'); el.classList.remove('flex'); }
    }
    function openRenameFolderModal(id, name, div) {
        document.getElementById('fm-rename-form').action = '/kantor/dokumen/folders/' + id;
        document.getElementById('fm-rename-name').value = name;
        document.getElementById('fm-rename-div').value = div;
        openFmModal('fm-rename-modal');
    }
    function openMoveFileModal(id, name, currentFolderId) {
        document.getElementById('fm-move-form').action = '/kantor/dokumen/' + id + '/move';
        document.getElementById('fm-move-filename').textContent = name;
        const row = document.querySelector('#fm-move-picker-box .tree-row[data-folder-id="' + currentFolderId + '"]');
        if (row) selectTreePickerNode('fm-move-picker', currentFolderId, row);
        openFmModal('fm-move-modal');
    }
    function toggleTreeBranch(btn) {
        const node = btn.closest('.tree-node');
        const children = node?.querySelector(':scope > .tree-children');
        if (!children) return;
        const hidden = children.classList.toggle('hidden');
        btn.classList.toggle('rotate-90', !hidden);
    }
    function selectTreePickerNode(pickerId, folderId, rowEl) {
        const input = document.getElementById(pickerId + '-input');
        if (input) input.value = folderId;
        const box = document.getElementById(pickerId + '-box');
        if (!box) return;
        box.querySelectorAll('.tree-row').forEach(r => {
            const active = r === rowEl;
            r.classList.toggle('bg-zinc-100', active);
            r.classList.toggle('text-zinc-900', active);
            r.classList.toggle('font-semibold', active);
            r.classList.toggle('ring-1', active);
            r.classList.toggle('ring-zinc-200/80', active);
            r.classList.toggle('text-zinc-600', !active);
            r.classList.toggle('hover:bg-zinc-100/70', !active);
        });
    }

    let fmDragPayload = null;
    function fmDragStart(e) {
        e.stopPropagation();
        const el = e.currentTarget;
        fmDragPayload = {
            type: el.dataset.dragType,
            folderId: el.dataset.folderId || null,
            fileId: el.dataset.fileId || null,
        };
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', JSON.stringify(fmDragPayload));
    }

    function fmClearDropStyles(el) {
        el.classList.remove('ring-2', 'ring-amber-400', 'bg-amber-50/70', 'border-t-2', 'border-b-2', 'border-amber-500');
        delete el.dataset.dropPos;
    }

    function fmDragOver(e) {
        if (!fmDragPayload) return;
        e.preventDefault();
        e.dataTransfer.dropEffect = 'move';
        e.currentTarget.classList.add('ring-2', 'ring-amber-400', 'bg-amber-50/70');
    }

    function fmFolderDragOver(e) {
        if (!fmDragPayload) return;
        e.preventDefault();
        e.dataTransfer.dropEffect = 'move';
        const el = e.currentTarget;
        fmClearDropStyles(el);

        if (fmDragPayload.type === 'file') {
            el.dataset.dropPos = 'inside';
            el.classList.add('ring-2', 'ring-amber-400', 'bg-amber-50/70');
            return;
        }

        const rect = el.getBoundingClientRect();
        const ratio = (e.clientY - rect.top) / Math.max(rect.height, 1);
        if (ratio < 0.28) {
            el.dataset.dropPos = 'before';
            el.classList.add('border-t-2', 'border-amber-500');
        } else if (ratio > 0.72) {
            el.dataset.dropPos = 'after';
            el.classList.add('border-b-2', 'border-amber-500');
        } else {
            el.dataset.dropPos = 'inside';
            el.classList.add('ring-2', 'ring-amber-400', 'bg-amber-50/70');
        }
    }

    function fmDragLeave(e) {
        fmClearDropStyles(e.currentTarget);
    }

    async function fmFolderDrop(e, targetFolderId, targetParentId) {
        e.preventDefault();
        e.stopPropagation();
        const el = e.currentTarget;
        const pos = el.dataset.dropPos || 'inside';
        fmClearDropStyles(el);

        const payload = fmDragPayload;
        fmDragPayload = null;
        if (!payload) return;

        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

        if (payload.type === 'folder' && payload.folderId) {
            if (String(payload.folderId) === String(targetFolderId)) return;

            let bodyData;
            if (pos === 'before' || pos === 'after') {
                bodyData = {
                    parent_id: targetParentId,
                    position: pos,
                    reference_id: targetFolderId,
                };
            } else {
                bodyData = {
                    parent_id: targetFolderId,
                    position: 'inside',
                };
            }

            const res = await fetch('/kantor/dokumen/folders/' + encodeURIComponent(payload.folderId) + '/move', {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify(bodyData),
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok || !data.ok) {
                alert(data.error || 'Gagal memindahkan folder.');
                return;
            }
            window.location.reload();
        } else if (payload.type === 'file' && payload.fileId && targetFolderId) {
            await fmMoveFileTo(payload.fileId, targetFolderId, csrf);
        }
    }

    async function fmDropOnFolder(e, targetFolderId) {
        e.preventDefault();
        e.stopPropagation();
        fmClearDropStyles(e.currentTarget);

        const payload = fmDragPayload;
        fmDragPayload = null;
        if (!payload) return;

        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

        if (payload.type === 'folder' && payload.folderId) {
            if (String(payload.folderId) === String(targetFolderId)) return;
            const res = await fetch('/kantor/dokumen/folders/' + encodeURIComponent(payload.folderId) + '/move', {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ parent_id: targetFolderId, position: 'inside' }),
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok || !data.ok) {
                alert(data.error || 'Gagal memindahkan folder.');
                return;
            }
            window.location.reload();
        } else if (payload.type === 'file' && payload.fileId && targetFolderId) {
            await fmMoveFileTo(payload.fileId, targetFolderId, csrf);
        }
    }

    async function fmMoveFileTo(fileId, targetFolderId, csrf) {
        const res = await fetch('/kantor/dokumen/' + encodeURIComponent(fileId) + '/move', {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify({ target_folder_id: targetFolderId }),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || !data.ok) {
            alert(data.error || 'Gagal memindahkan file.');
            return;
        }
        window.location.reload();
    }
</script>
@endsection
