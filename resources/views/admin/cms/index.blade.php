@extends('layouts.app')

@section('title', 'Website donattour.com')
@section('breadcrumb', 'CMS Website')
@section('page_title', 'Pengaturan Website Perusahaan (donattour.com)')

@section('content')
<div class="bg-slate-900 text-slate-100 rounded-2xl p-4 flex flex-wrap items-center justify-between gap-3">
    <div class="text-xs">
        <span class="font-bold text-amber-400">REST API Publik untuk donattour.com:</span>
        <code class="ml-2 bg-slate-800 px-2 py-1 rounded text-emerald-300">{{ url('/api/public/overview') }}</code>
    </div>
    <a href="{{ url('/api/public/overview') }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-amber-500 text-slate-950 text-xs font-bold hover:bg-amber-400">
        Test JSON API &nearr;
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <!-- Company Profile Form -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900 mb-3">Profil Perusahaan</h2>
        <form method="POST" action="{{ route('admin.cms.profile.update') }}" class="space-y-3 text-xs">
            @csrf
            @method('PUT')
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Nama Brand</label>
                <input type="text" name="company_name" value="{{ $profile->company_name ?? '' }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Tagline</label>
                <input type="text" name="tagline" value="{{ $profile->tagline ?? '' }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Tentang Perusahaan</label>
                <textarea name="about" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2">{{ $profile->about ?? '' }}</textarea>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Email</label>
                    <input type="email" name="email" value="{{ $profile->email ?? '' }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">WhatsApp</label>
                    <input type="text" name="whatsapp" value="{{ $profile->whatsapp ?? '' }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Alamat Kantor Pusat</label>
                <input type="text" name="address" value="{{ $profile->address ?? '' }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <label class="flex items-center gap-2 pt-1">
                <input type="checkbox" name="is_maintenance" value="1" {{ ($profile->is_maintenance ?? false) ? 'checked' : '' }} class="rounded border-slate-300">
                <span class="font-semibold text-slate-700">Aktifkan Mode Maintenance Website</span>
            </label>
            <button type="submit" class="w-full py-2 rounded-xl bg-slate-900 text-white font-semibold hover:bg-slate-800">Simpan Profil</button>
        </form>
    </div>

    <!-- Products & Outlets -->
    <div class="lg:col-span-2 space-y-5">
        <!-- Products -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <h2 class="text-sm font-bold text-slate-900 mb-3">Katalog Produk / Menu ({{ $products->count() }})</h2>
            <form method="POST" action="{{ route('admin.cms.products.store') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-2 mb-4 text-xs">
                @csrf
                <input type="text" name="name" placeholder="Nama Produk" required class="rounded-lg border border-slate-300 px-3 py-2">
                <input type="text" name="category" placeholder="Kategori (mis: Premium)" required class="rounded-lg border border-slate-300 px-3 py-2">
                <input type="number" name="price" placeholder="Harga (Rp)" required min="0" class="rounded-lg border border-slate-300 px-3 py-2">
                <button type="submit" class="rounded-lg bg-amber-500 text-slate-950 font-bold px-3 py-2 hover:bg-amber-400">+ Tambah Produk</button>
            </form>
            <div class="overflow-x-auto max-h-56">
                <table class="w-full text-left text-xs">
                    <thead class="text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="py-2">Produk</th>
                            <th class="py-2">Kategori</th>
                            <th class="py-2 text-right">Harga</th>
                            <th class="py-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($products as $product)
                            <tr>
                                <td class="py-2 font-semibold text-slate-800">{{ $product->name }}</td>
                                <td class="py-2 text-slate-500">{{ $product->category }}</td>
                                <td class="py-2 text-right">Rp {{ number_format($product->price, 0, ',', '.') }}</td>
                                <td class="py-2 text-right">
                                    <form method="POST" action="{{ route('admin.cms.products.destroy', $product) }}" class="inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-rose-600 hover:underline">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Outlets -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <h2 class="text-sm font-bold text-slate-900 mb-3">Daftar Outlet Website ({{ $outlets->count() }})</h2>
            <form method="POST" action="{{ route('admin.cms.outlets.store') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-2 mb-4 text-xs">
                @csrf
                <input type="text" name="name" placeholder="Nama Outlet" required class="rounded-lg border border-slate-300 px-3 py-2">
                <input type="text" name="city" placeholder="Kota" required class="rounded-lg border border-slate-300 px-3 py-2">
                <input type="text" name="address" placeholder="Alamat Lengkap" required class="rounded-lg border border-slate-300 px-3 py-2">
                <button type="submit" class="rounded-lg bg-slate-900 text-white font-semibold px-3 py-2 hover:bg-slate-800">+ Tambah Outlet</button>
            </form>
            <div class="space-y-2 text-xs">
                @foreach($outlets as $outlet)
                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                        <div>
                            <span class="font-semibold text-slate-800">{{ $outlet->name }}</span>
                            <span class="text-slate-400">({{ $outlet->city }})</span>
                            <div class="text-slate-500">{{ $outlet->address }}</div>
                        </div>
                        <form method="POST" action="{{ route('admin.cms.outlets.destroy', $outlet) }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-rose-600 hover:underline">Hapus</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

<!-- Promos & Announcements -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900 mb-3">Promo Aktif</h2>
        <form method="POST" action="{{ route('admin.cms.promos.store') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-2 mb-4 text-xs">
            @csrf
            <input type="text" name="title" placeholder="Judul Promo" required class="rounded-lg border border-slate-300 px-3 py-2">
            <input type="text" name="code" placeholder="Kode (opsional)" class="rounded-lg border border-slate-300 px-3 py-2">
            <button type="submit" class="rounded-lg bg-amber-500 text-slate-950 font-bold px-3 py-2">+ Terbitkan Promo</button>
        </form>
        <div class="space-y-2 text-xs">
            @foreach($promos as $promo)
                <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                    <div>
                        <span class="font-semibold">{{ $promo->title }}</span>
                        @if($promo->code)
                            <span class="ml-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 font-mono">{{ $promo->code }}</span>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('admin.cms.promos.destroy', $promo) }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-rose-600 hover:underline">Hapus</button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900 mb-3">Pengumuman Website</h2>
        <form method="POST" action="{{ route('admin.cms.announcements.store') }}" class="space-y-2 mb-4 text-xs">
            @csrf
            <div class="grid grid-cols-3 gap-2">
                <input type="text" name="title" placeholder="Judul Pengumuman" required class="col-span-2 rounded-lg border border-slate-300 px-3 py-2">
                <select name="type" class="rounded-lg border border-slate-300 px-3 py-2">
                    <option value="info">Info</option>
                    <option value="promo">Promo</option>
                    <option value="urgent">Urgent</option>
                </select>
            </div>
            <div class="flex gap-2">
                <input type="text" name="content" placeholder="Isi pengumuman singkat..." required class="flex-1 rounded-lg border border-slate-300 px-3 py-2">
                <button type="submit" class="rounded-lg bg-slate-900 text-white font-semibold px-4 py-2">+ Publikasi</button>
            </div>
        </form>
        <div class="space-y-2 text-xs">
            @foreach($announcements as $ann)
                <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                    <div>
                        <span class="font-semibold">{{ $ann->title }}</span>
                        <div class="text-slate-500">{{ $ann->content }}</div>
                    </div>
                    <form method="POST" action="{{ route('admin.cms.announcements.destroy', $ann) }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-rose-600 hover:underline">Hapus</button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
