@extends('layouts.app')

@section('title', 'Atur Reward Member')
@section('breadcrumb', 'Membership / Atur Reward')
@section('page_title', 'Atur Reward Member')

@section('content')
<div class="space-y-6">
    @if (session('status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        {{-- Form Tambah Aturan Reward --}}
        <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
            <h2 class="text-sm font-bold text-zinc-900">Tambah Aturan Reward</h2>
            <p class="text-xs text-zinc-500 mt-0.5 mb-4">Atur syarat transaksi atau total belanja dan hadiah yang didapat member.</p>

            <form method="POST" action="{{ route('admin.membership.reward.store') }}" class="space-y-3 text-xs">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-zinc-700 mb-1">Min. Transaksi (x)</label>
                        <input type="number" name="min_transactions" value="{{ old('min_transactions', 0) }}" min="0" placeholder="Contoh: 5" class="w-full rounded-xl border border-zinc-200 px-3 py-2 text-zinc-900">
                    </div>
                    <div>
                        <label class="block font-semibold text-zinc-700 mb-1">Min. Total Belanja (Rp)</label>
                        <input type="number" name="min_spent" value="{{ old('min_spent', 0) }}" min="0" placeholder="Contoh: 200000" class="w-full rounded-xl border border-zinc-200 px-3 py-2 text-zinc-900">
                    </div>
                </div>
                <p class="text-[11px] text-zinc-400">Isi salah satu atau keduanya (misal: 5x transaksi atau belanja Rp 200.000).</p>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block font-semibold text-zinc-700">Menu Hadiah (1 Kolom = 1 Menu) *</label>
                        <button type="button" onclick="addRewardItemRow('create-reward-items')" class="rounded-lg border border-zinc-200 bg-zinc-50 px-2 py-1 text-[11px] font-semibold text-zinc-700 hover:bg-zinc-100 cursor-pointer">
                            + Tambah Hadiah
                        </button>
                    </div>
                    <div id="create-reward-items" class="space-y-2">
                        @php $oldItems = old('reward_items', ['']); @endphp
                        @foreach($oldItems as $idx => $oldItem)
                            <div class="flex items-center gap-2 reward-item-row">
                                <input type="text" name="reward_items[]" value="{{ $oldItem }}" required placeholder="Contoh: Gratis 1 Box Donat Isi 6" class="w-full rounded-xl border border-zinc-200 px-3 py-2 text-zinc-900">
                                @if($idx > 0)
                                    <button type="button" onclick="this.closest('.reward-item-row').remove()" class="shrink-0 rounded-xl border border-rose-200 px-2.5 py-2 text-rose-600 hover:bg-rose-50 cursor-pointer" title="Hapus kolom">&times;</button>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Berlaku di Unit Bisnis *</label>
                    <select name="business_unit" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                        <option value="all" {{ old('business_unit', 'all') === 'all' ? 'selected' : '' }}>Semua Unit Bisnis</option>
                        @foreach($units as $uKey => $uLabel)
                            <option value="{{ $uKey }}" {{ old('business_unit') === $uKey ? 'selected' : '' }}>{{ $uLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <label class="flex items-center gap-2 font-semibold text-zinc-700 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" checked class="rounded border-zinc-300">
                    Aktifkan Reward Ini
                </label>

                <button type="submit" class="w-full rounded-xl bg-zinc-900 py-2.5 font-semibold text-white hover:bg-zinc-800 transition cursor-pointer">
                    Simpan Aturan Reward
                </button>
            </form>
        </div>

        {{-- Daftar Aturan Reward --}}
        <div class="lg:col-span-2 bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-4">
            <div class="pb-3 border-b border-zinc-100 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-zinc-900">Daftar Aturan Reward ({{ $rewards->count() }})</h2>
                    <p class="text-xs text-zinc-500 mt-0.5">Skema transaksi berapa dapat hadiah apa untuk member.</p>
                </div>
            </div>

            <div class="space-y-3">
                @forelse($rewards as $rw)
                    @php $itemList = $rw->rewardItemsList(); @endphp
                    <div class="rounded-xl border border-zinc-200/80 p-4 hover:bg-zinc-50/50 transition flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="space-y-1.5">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                @foreach($itemList as $item)
                                    <span class="rounded-lg bg-zinc-900 px-2.5 py-1 text-xs font-semibold text-white">{{ $item }}</span>
                                @endforeach
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $rw->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-zinc-100 text-zinc-500' }}">
                                    {{ $rw->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>
                            <div class="text-xs text-zinc-600 flex flex-wrap items-center gap-2">
                                @if($rw->min_transactions > 0)
                                    <span class="rounded-lg bg-zinc-100 px-2 py-0.5 font-semibold text-zinc-800">Min. {{ $rw->min_transactions }}x Transaksi</span>
                                @endif
                                @if($rw->min_spent > 0)
                                    <span class="rounded-lg bg-zinc-100 px-2 py-0.5 font-semibold text-zinc-800">Min. Belanja Rp {{ number_format($rw->min_spent, 0, ',', '.') }}</span>
                                @endif
                                <span class="text-zinc-500">&bull; Unit: <strong>{{ $rw->business_unit === 'all' ? 'Semua Unit Bisnis' : ($units[$rw->business_unit] ?? $rw->business_unit) }}</strong></span>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0 text-xs">
                            <button type="button" onclick="openEditReward(@js($rw))" class="rounded-lg border border-zinc-200 px-2.5 py-1 font-semibold text-zinc-800 hover:bg-zinc-100 cursor-pointer">
                                Edit
                            </button>
                            <form method="POST" action="{{ route('admin.membership.reward.toggle', $rw) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="rounded-lg border border-zinc-200 px-2.5 py-1 font-semibold text-zinc-700 hover:bg-zinc-100 cursor-pointer">
                                    {{ $rw->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.membership.reward.destroy', $rw) }}" onsubmit="return confirm('Hapus aturan reward ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="rounded-lg border border-zinc-200 px-2.5 py-1 font-semibold text-rose-600 hover:bg-rose-50 cursor-pointer">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="py-10 text-center text-xs text-zinc-400">Belum ada aturan reward yang dibuat.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

{{-- Modal Edit Reward --}}
<div id="edit-reward-modal" style="z-index: 9990;" class="fixed inset-0 hidden items-center justify-center bg-zinc-900/50 p-4">
    <div class="w-full max-w-md rounded-2xl bg-white p-5 shadow-xl border border-zinc-200">
        <h3 class="text-sm font-bold text-zinc-900 mb-3">Edit Aturan Reward</h3>
        <form id="edit-reward-form" method="POST" action="" class="space-y-3 text-xs">
            @csrf @method('PUT')
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Min. Transaksi (x)</label>
                    <input id="er-trx" type="number" name="min_transactions" min="0" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Min. Belanja (Rp)</label>
                    <input id="er-spent" type="number" name="min_spent" min="0" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
            </div>
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="block font-semibold text-zinc-700">Menu Hadiah (1 Kolom = 1 Menu) *</label>
                    <button type="button" onclick="addRewardItemRow('edit-reward-items')" class="rounded-lg border border-zinc-200 bg-zinc-50 px-2 py-1 text-[11px] font-semibold text-zinc-700 hover:bg-zinc-100 cursor-pointer">
                        + Tambah Hadiah
                    </button>
                </div>
                <div id="edit-reward-items" class="space-y-2 max-h-48 overflow-y-auto pr-1"></div>
            </div>
            <div>
                <label class="block font-semibold text-zinc-700 mb-1">Unit Bisnis *</label>
                <select id="er-unit" name="business_unit" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                    <option value="all">Semua Unit Bisnis</option>
                    @foreach($units as $uKey => $uLabel)
                        <option value="{{ $uKey }}">{{ $uLabel }}</option>
                    @endforeach
                </select>
            </div>
            <label class="flex items-center gap-2 font-semibold text-zinc-700 cursor-pointer">
                <input id="er-active" type="checkbox" name="is_active" value="1" class="rounded border-zinc-300">
                Reward Aktif
            </label>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeEditReward()" class="rounded-xl border border-zinc-200 px-4 py-2 font-semibold text-zinc-700 cursor-pointer">Batal</button>
                <button type="submit" class="rounded-xl bg-zinc-900 px-4 py-2 font-semibold text-white cursor-pointer">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function addRewardItemRow(containerId, value = '', removable = true) {
        const container = document.getElementById(containerId);
        const row = document.createElement('div');
        row.className = 'flex items-center gap-2 reward-item-row';

        const input = document.createElement('input');
        input.type = 'text';
        input.name = 'reward_items[]';
        input.required = true;
        input.value = value;
        input.placeholder = 'Contoh: Gratis 1 Menu Pilihan';
        input.className = 'w-full rounded-xl border border-zinc-200 px-3 py-2 text-zinc-900';
        row.appendChild(input);

        if (removable) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'shrink-0 rounded-xl border border-rose-200 px-2.5 py-2 text-rose-600 hover:bg-rose-50 cursor-pointer';
            btn.title = 'Hapus kolom';
            btn.innerHTML = '&times;';
            btn.onclick = () => row.remove();
            row.appendChild(btn);
        }

        container.appendChild(row);
    }

    function openEditReward(rw) {
        document.getElementById('edit-reward-form').action = '/kantor/membership/reward/' + rw.id;
        document.getElementById('er-trx').value = rw.min_transactions || 0;
        document.getElementById('er-spent').value = rw.min_spent || 0;
        document.getElementById('er-unit').value = rw.business_unit || 'all';
        document.getElementById('er-active').checked = !!rw.is_active;

        const container = document.getElementById('edit-reward-items');
        container.innerHTML = '';
        const items = (Array.isArray(rw.reward_items) && rw.reward_items.length)
            ? rw.reward_items
            : [rw.reward_name || ''];
        items.forEach((item, idx) => addRewardItemRow('edit-reward-items', item, idx > 0));

        const m = document.getElementById('edit-reward-modal');
        m.classList.remove('hidden');
        m.classList.add('flex');
    }
    function closeEditReward() {
        const m = document.getElementById('edit-reward-modal');
        m.classList.add('hidden');
        m.classList.remove('flex');
    }
</script>
@endsection
