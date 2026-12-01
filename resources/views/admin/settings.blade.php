@extends('layouts.app')

@section('title', 'Pengaturan Keterlambatan')
@section('header', 'Konfigurasi Sistem & Aturan Keterlambatan')

@section('content')
<div class="max-w-xl bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm space-y-4">
    <p class="text-xs text-slate-500">
        Atur ambang batas keterlambatan (dalam jam) yang digunakan oleh <code>EtaService</code>. Menyimpan pengaturan ini akan langsung mengevaluasi ulang seluruh pengiriman di database.
    </p>
    <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-4 text-sm">
        @csrf
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Nama Skenario Kelompok</label>
            <input type="text" name="group_scenario_name" value="{{ old('group_scenario_name', $scenarioName) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Ambang Batas Keterlambatan (Jam)</label>
            <input type="number" step="0.5" min="0" max="168" name="delay_threshold_hours" value="{{ old('delay_threshold_hours', $delayThreshold) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <p class="text-xs text-slate-400 mt-1">Default: 12 jam (Severity: 0–6 jam LOW, &gt;6–24 jam MEDIUM, &gt;24 jam HIGH).</p>
        </div>
        <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-medium">Simpan & Evaluasi Ulang Pengiriman</button>
    </form>
</div>
@endsection
