@if (session('status'))
    <div class="no-print rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800">
        {{ session('status') }}
    </div>
@endif

@if (!empty($error))
    <div class="no-print rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-700">
        <strong>Koneksi Bridge Bermasalah:</strong> {{ $error }}
    </div>
@endif
