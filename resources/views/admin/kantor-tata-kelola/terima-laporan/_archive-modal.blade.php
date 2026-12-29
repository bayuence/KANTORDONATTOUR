{{-- Modal Pilih Folder Hirarki (File Manager) --}}
<div id="archive-folder-modal" style="z-index: 9995;" class="fixed inset-0 hidden items-center justify-center bg-zinc-900/55 p-4 backdrop-blur-[1px]">
    <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl border border-zinc-200 overflow-hidden flex flex-col max-h-[85vh]">
        <div class="px-5 py-4 border-b border-zinc-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-zinc-900">Pilih Folder Tujuan di File Manager</h3>
                <p id="archive-modal-report-title" class="text-[11px] text-zinc-500 mt-0.5 truncate max-w-sm"></p>
            </div>
            <button type="button" onclick="closeArchiveModal()" class="rounded-lg p-1.5 text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700 cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form id="archive-modal-form" method="POST" action="" class="flex flex-col flex-1 min-h-0">
            @csrf
            <div class="p-4 border-b border-zinc-100">
                <input type="text" id="archive-folder-search" placeholder="Cari nama folder..." oninput="filterTreePicker('archive-picker', this.value)" class="w-full rounded-xl border border-zinc-200 px-3 py-2 text-xs text-zinc-900 focus:border-zinc-900 focus:outline-none">
            </div>

            <div class="p-4 overflow-y-auto flex-1">
                @if(!empty($archiveFolders))
                    @include('admin.kantor-tata-kelola.file-dokumen._tree-picker', [
                        'pickerId' => 'archive-picker',
                        'inputName' => 'folder_id',
                        'selectedId' => $defaultArchiveFolderId ?? null,
                        'allowRoot' => false,
                        'treeFolders' => $archiveFolders,
                    ])
                @else
                    <div class="py-8 text-center text-xs text-zinc-400">
                        Belum ada folder di File &amp; Dokumen Kantor. Silakan buat folder terlebih dahulu di menu <strong>File &amp; Dokumen Kantor</strong>.
                    </div>
                @endif
            </div>

            <div class="px-5 py-3.5 bg-zinc-50 border-t border-zinc-100 flex flex-wrap items-center justify-end gap-2">
                <button type="button" onclick="closeArchiveModal()" class="rounded-xl border border-zinc-200 bg-white px-3.5 py-2 text-xs font-semibold text-zinc-700 hover:bg-zinc-100 cursor-pointer">
                    Batal
                </button>
                <button type="submit" name="move" value="0" class="rounded-xl border border-emerald-600 bg-white px-3.5 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-50 cursor-pointer">
                    Simpan Salinan
                </button>
                <button type="submit" name="move" value="1" onclick="return confirm('Pindahkan laporan ini ke folder terpilih? (Laporan akan dipindah dari daftar Terima Laporan)')" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700 cursor-pointer">
                    Pindah ke Folder Ini
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openArchiveModal(actionUrl, reportTitle) {
        const modal = document.getElementById('archive-folder-modal');
        document.getElementById('archive-modal-form').action = actionUrl;
        document.getElementById('archive-modal-report-title').textContent = reportTitle || '';
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeArchiveModal() {
        const modal = document.getElementById('archive-folder-modal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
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

    function filterTreePicker(pickerId, q) {
        const needle = (q || '').toLowerCase().trim();
        const box = document.getElementById(pickerId + '-box');
        if (!box) return;
        box.querySelectorAll('.tree-node').forEach(node => {
            if (!needle) {
                node.style.display = '';
                return;
            }
            const match = node.innerText.toLowerCase().includes(needle);
            node.style.display = match ? '' : 'none';
            if (match) {
                node.querySelectorAll('.tree-children').forEach(c => c.classList.remove('hidden'));
            }
        });
    }

    document.getElementById('archive-folder-modal')?.addEventListener('click', function (e) {
        if (e.target === this) closeArchiveModal();
    });
</script>
