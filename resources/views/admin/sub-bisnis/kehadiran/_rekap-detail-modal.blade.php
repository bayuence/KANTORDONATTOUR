{{-- Modal Detail Angka Kehadiran (Hadir / Telat / Izin / Sakit / Alpha / OFF / Lembur) --}}
<div id="rekap-detail-modal" style="z-index: 9990;" class="fixed inset-0 hidden items-center justify-center bg-zinc-900/50 p-4 backdrop-blur-[1px]">
    <div class="w-full max-w-2xl rounded-2xl bg-white shadow-xl border border-zinc-200 overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b border-zinc-100">
            <div>
                <h3 id="rekap-modal-title" class="text-sm font-bold text-zinc-900">Detail Kehadiran</h3>
                <p id="rekap-modal-subtitle" class="text-xs text-zinc-500 mt-0.5"></p>
            </div>
            <button type="button" onclick="closeRekapDetailModal()" class="rounded-lg p-1.5 text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700 cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div id="rekap-modal-body" class="p-5 max-h-[65vh] overflow-y-auto text-xs"></div>
        <div class="px-5 py-3 bg-zinc-50 border-t border-zinc-100 flex justify-end">
            <button type="button" onclick="closeRekapDetailModal()" class="rounded-xl bg-zinc-900 px-4 py-2 text-xs font-semibold text-white hover:bg-zinc-800 transition cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>

<script>
    window.__rekapDetailsData = @json($rowDetails ?? []);

    function openRekapDetail(rowIdx, nama, category, label) {
        const modal = document.getElementById('rekap-detail-modal');
        const titleEl = document.getElementById('rekap-modal-title');
        const subEl = document.getElementById('rekap-modal-subtitle');
        const bodyEl = document.getElementById('rekap-modal-body');

        const userDetails = window.__rekapDetailsData[rowIdx] || {};
        const items = userDetails[category] || [];

        titleEl.textContent = label + ' — ' + nama;
        subEl.textContent = 'Total: ' + items.length + ' data pada periode terpilih';

        if (!items.length) {
            bodyEl.innerHTML = '<div class="py-8 text-center text-zinc-400">Tidak ada rincian data untuk kategori ini.</div>';
        } else {
            const headers = Object.keys(items[0]).filter(k => k !== 'has_photo' && k !== 'photo_url');
            let html = '<div class="overflow-x-auto"><table class="w-full text-left text-xs"><thead><tr class="border-b border-zinc-200 text-[11px] uppercase tracking-wider text-zinc-500">';
            html += '<th class="px-3 py-2">No</th>';
            headers.forEach(h => {
                html += '<th class="px-3 py-2">' + escapeHtml(h.replace(/_/g, ' ')) + '</th>';
            });
            if (category === 'izin' || category === 'sakit') {
                html += '<th class="px-3 py-2">Bukti Foto</th>';
            }
            html += '</tr></thead><tbody class="divide-y divide-zinc-100">';

            let totalSeconds = 0;
            items.forEach((item, i) => {
                html += '<tr class="hover:bg-zinc-50">';
                html += '<td class="px-3 py-2 text-zinc-400">' + (i + 1) + '</td>';
                headers.forEach(h => {
                    const val = String(item[h] ?? '-');
                    if (category === 'telat' && h === 'telat') {
                        totalSeconds += parseDurationSeconds(val);
                    } else if (category === 'lembur' && h === 'durasi') {
                        totalSeconds += parseDurationSeconds(val);
                    }
                    html += '<td class="px-3 py-2 text-zinc-800">' + escapeHtml(val) + '</td>';
                });
                if (category === 'izin' || category === 'sakit') {
                    if (item.has_photo && item.photo_url) {
                        html += '<td class="px-3 py-2 whitespace-nowrap"><button type="button" onclick="openLeavePhotoModal(\'' + escapeHtml(item.photo_url) + '\', \'' + escapeHtml(nama + ' (' + (item.tanggal || '') + ')') + '\')" class="inline-flex items-center rounded-lg bg-zinc-900 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-zinc-800 cursor-pointer">Lihat Foto</button></td>';
                    } else {
                        html += '<td class="px-3 py-2 text-zinc-400">Tidak ada foto</td>';
                    }
                }
                html += '</tr>';
            });

            html += '</tbody>';
            if (category === 'telat' || category === 'lembur') {
                const totalLabel = category === 'telat' ? 'Total Keterlambatan' : 'Total Lembur';
                const colCount = headers.length + 1;
                html += '<tfoot><tr class="border-t-2 border-zinc-200 bg-zinc-50 font-bold text-zinc-900">';
                html += '<td colspan="' + (colCount - 1) + '" class="px-3 py-2.5 text-right">' + totalLabel + '</td>';
                html += '<td class="px-3 py-2.5 whitespace-nowrap">' + escapeHtml(formatHMS(totalSeconds)) + '</td>';
                html += '</tr></tfoot>';
            }
            html += '</table></div>';
            bodyEl.innerHTML = html;
        }

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeRekapDetailModal() {
        const modal = document.getElementById('rekap-detail-modal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function escapeHtml(str) {
        return str.replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
    }

    function parseDurationSeconds(text) {
        const s = String(text || '').toLowerCase();
        let total = 0;
        const jMatch = s.match(/(\d+)\s*(?:jam|j)\b/);
        const mMatch = s.match(/(\d+)\s*(?:menit|m)\b/);
        const dMatch = s.match(/(\d+)\s*(?:detik|d|s)\b/);
        if (jMatch) total += parseInt(jMatch[1], 10) * 3600;
        if (mMatch) total += parseInt(mMatch[1], 10) * 60;
        if (dMatch) total += parseInt(dMatch[1], 10);
        return total;
    }

    function formatHMS(totalSec) {
        const sec = Math.max(0, Math.floor(totalSec));
        const h = Math.floor(sec / 3600);
        const m = Math.floor((sec % 3600) / 60);
        const s = sec % 60;
        return h + ' jam ' + m + ' menit ' + s + ' detik';
    }

    document.getElementById('rekap-detail-modal')?.addEventListener('click', function (e) {
        if (e.target === this) closeRekapDetailModal();
    });

    async function openLeavePhotoModal(url, label) {
        const modal = document.getElementById('rekap-photo-modal');
        const titleEl = document.getElementById('rekap-photo-title');
        const imgEl = document.getElementById('rekap-photo-img');
        const statusEl = document.getElementById('rekap-photo-status');

        titleEl.textContent = 'Foto Bukti — ' + (label || '');
        imgEl.classList.add('hidden');
        imgEl.src = '';
        statusEl.textContent = 'Memuat foto...';
        statusEl.classList.remove('hidden');

        modal.classList.remove('hidden');
        modal.classList.add('flex');

        try {
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            if (data && data.ok && data.photo) {
                imgEl.src = data.photo;
                imgEl.classList.remove('hidden');
                statusEl.classList.add('hidden');
            } else {
                statusEl.textContent = 'Foto tidak ditemukan atau gagal dimuat.';
            }
        } catch (err) {
            statusEl.textContent = 'Gagal memuat foto.';
        }
    }

    function closeLeavePhotoModal() {
        const modal = document.getElementById('rekap-photo-modal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.getElementById('rekap-photo-modal')?.addEventListener('click', function (e) {
        if (e.target === this) closeLeavePhotoModal();
    });
</script>

{{-- Modal Preview Foto Bukti --}}
<div id="rekap-photo-modal" style="z-index: 9999;" class="fixed inset-0 hidden items-center justify-center bg-zinc-900/75 p-4 backdrop-blur-[1px]">
    <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl border border-zinc-200 overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-zinc-100">
            <h3 id="rekap-photo-title" class="text-sm font-bold text-zinc-900">Foto Bukti</h3>
            <button type="button" onclick="closeLeavePhotoModal()" class="rounded-lg p-1.5 text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700 cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="p-4 flex items-center justify-center bg-zinc-50 min-h-[240px]">
            <div id="rekap-photo-status" class="text-xs text-zinc-500">Memuat foto...</div>
            <img id="rekap-photo-img" src="" alt="Foto Bukti" class="hidden max-h-[65vh] w-auto rounded-xl object-contain shadow-xs">
        </div>
        <div class="px-5 py-3 bg-white border-t border-zinc-100 flex justify-end">
            <button type="button" onclick="closeLeavePhotoModal()" class="rounded-xl bg-zinc-900 px-4 py-2 text-xs font-semibold text-white hover:bg-zinc-800 transition cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>
