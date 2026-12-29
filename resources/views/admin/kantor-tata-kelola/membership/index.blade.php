@extends('layouts.app')

@section('title', 'Anggota Member')
@section('breadcrumb', 'Membership / Anggota Member')
@section('page_title', 'Anggota Member')

@section('content')
<div class="space-y-6">
    @if (session('status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        {{-- Form Tambah Member --}}
        <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
            <h2 class="text-sm font-bold text-zinc-900">Tambah Member</h2>
            <p class="text-xs text-zinc-500 mt-0.5 mb-4">Cukup masukkan nama dan nomor HP member.</p>

            <form method="POST" action="{{ route('admin.membership.store') }}" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label for="member-name" class="block font-semibold text-zinc-700 mb-1">Nama Member *</label>
                    <input id="member-name" type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Budi Santoso" class="w-full rounded-xl border border-zinc-200 px-3 py-2 text-zinc-900 focus:border-zinc-900 focus:outline-none">
                </div>
                <div>
                    <label for="member-phone" class="block font-semibold text-zinc-700 mb-1">No. HP *</label>
                    <input id="member-phone" type="text" name="phone" value="{{ old('phone') }}" required placeholder="Contoh: 081234567890" class="w-full rounded-xl border border-zinc-200 px-3 py-2 text-zinc-900 focus:border-zinc-900 focus:outline-none">
                </div>
                <button type="submit" class="w-full rounded-xl bg-zinc-900 py-2.5 font-semibold text-white hover:bg-zinc-800 transition cursor-pointer">
                    Simpan Member
                </button>
            </form>
        </div>

        {{-- Daftar Member --}}
        <div class="lg:col-span-2 bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-zinc-100">
                <div>
                    <h2 class="text-sm font-bold text-zinc-900">Daftar Member ({{ $totalMembers }})</h2>
                    <p class="text-xs text-zinc-500 mt-0.5">Kelola data nama dan nomor HP member.</p>
                </div>
                <form method="GET" action="{{ route('admin.membership.index') }}" class="flex items-center gap-2 text-xs">
                    <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama atau no HP..." class="w-48 sm:w-56 rounded-xl border border-zinc-200 px-3 py-1.5 text-zinc-900 focus:border-zinc-900 focus:outline-none">
                    <button type="submit" class="rounded-xl bg-zinc-900 px-3 py-1.5 font-semibold text-white hover:bg-zinc-800 cursor-pointer">Cari</button>
                    @if($search !== '')
                        <a href="{{ route('admin.membership.index') }}" class="rounded-xl bg-zinc-100 px-3 py-1.5 font-semibold text-zinc-700 hover:bg-zinc-200">Reset</a>
                    @endif
                </form>
            </div>

            <div class="overflow-x-auto">
                <table data-sortable class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-zinc-200 text-[11px] uppercase tracking-wider text-zinc-500">
                            <th class="py-2.5 pr-3 w-10">No</th>
                            <th class="py-2.5 pr-4">Nama</th>
                            <th class="py-2.5 pr-4">No. HP</th>
                            <th class="py-2.5 pr-4 text-right">Transaksi</th>
                            <th class="py-2.5 pr-4 text-right">Total Belanja</th>
                            <th data-no-sort class="py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @forelse($members as $idx => $m)
                            @php
                                $spent = (int) ($m->transactions_sum_amount ?? 0);
                                $visits = (int) ($m->transactions_count ?? 0);
                            @endphp
                            <tr class="hover:bg-zinc-50/70">
                                <td class="py-2.5 pr-3 text-zinc-400">{{ $idx + 1 }}</td>
                                <td class="py-2.5 pr-4 font-semibold text-zinc-900">{{ $m->name }}</td>
                                <td class="py-2.5 pr-4 text-zinc-700 font-mono">{{ $m->phone }}</td>
                                <td class="py-2.5 pr-4 text-right font-semibold text-zinc-800">{{ $visits }}x</td>
                                <td class="py-2.5 pr-4 text-right font-bold text-zinc-900 whitespace-nowrap">Rp {{ number_format($spent, 0, ',', '.') }}</td>
                                <td class="py-2.5 text-right whitespace-nowrap space-x-2">
                                    <a href="{{ route('admin.membership.riwayat', ['member_id' => $m->id]) }}" class="font-semibold text-sky-700 hover:underline">
                                        Riwayat
                                    </a>
                                    <button type="button" onclick="openEditMember({{ $m->id }}, @js($m->name), @js($m->phone))" class="font-semibold text-zinc-800 hover:underline cursor-pointer">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('admin.membership.destroy', $m) }}" class="inline" onsubmit="return confirm('Hapus member ini beserta riwayat transaksinya?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="font-semibold text-rose-600 hover:underline cursor-pointer">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-zinc-400">Belum ada data member.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Modal Edit Member --}}
<div id="edit-member-modal" style="z-index: 9990;" class="fixed inset-0 hidden items-center justify-center bg-zinc-900/50 p-4">
    <div class="w-full max-w-md rounded-2xl bg-white p-5 shadow-xl border border-zinc-200">
        <h3 class="text-sm font-bold text-zinc-900 mb-3">Edit Member</h3>
        <form id="edit-member-form" method="POST" action="" class="space-y-3 text-xs">
            @csrf
            @method('PUT')
            <div>
                <label class="block font-semibold text-zinc-700 mb-1">Nama Member *</label>
                <input id="em-name" type="text" name="name" required class="w-full rounded-xl border border-zinc-200 px-3 py-2 text-zinc-900">
            </div>
            <div>
                <label class="block font-semibold text-zinc-700 mb-1">No. HP *</label>
                <input id="em-phone" type="text" name="phone" required class="w-full rounded-xl border border-zinc-200 px-3 py-2 text-zinc-900">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeEditMember()" class="rounded-xl border border-zinc-200 px-4 py-2 font-semibold text-zinc-700 cursor-pointer">Batal</button>
                <button type="submit" class="rounded-xl bg-zinc-900 px-4 py-2 font-semibold text-white hover:bg-zinc-800 cursor-pointer">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openEditMember(id, name, phone) {
        document.getElementById('edit-member-form').action = '/kantor/membership/' + id;
        document.getElementById('em-name').value = name || '';
        document.getElementById('em-phone').value = phone || '';
        const m = document.getElementById('edit-member-modal');
        m.classList.remove('hidden');
        m.classList.add('flex');
    }
    function closeEditMember() {
        const m = document.getElementById('edit-member-modal');
        m.classList.add('hidden');
        m.classList.remove('flex');
    }
</script>
@endsection
