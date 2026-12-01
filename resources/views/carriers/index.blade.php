@extends('layouts.app')

@section('title', 'Kurir / Carrier')
@section('header', 'Daftar Kurir / Carrier')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="{{ auth()->user()->isAdmin() ? 'lg:col-span-2' : 'lg:col-span-3' }} bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Nama Kurir</th>
                    <th class="px-4 py-3">Kode</th>
                    <th class="px-4 py-3">Moda</th>
                    <th class="px-4 py-3">Kontak</th>
                    <th class="px-4 py-3">Pengiriman</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($carriers as $carrier)
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-900">{{ $carrier->name }}</td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $carrier->code }}</td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 text-xs rounded bg-slate-100">{{ $carrier->mode }}</span></td>
                        <td class="px-4 py-3 text-xs text-slate-500">{{ $carrier->contact_email ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $carrier->shipments_count }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>
    </div>

    @if(auth()->user()->isAdmin())
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm h-fit">
        <h2 class="text-sm font-semibold text-slate-800 mb-3">Tambah Kurir</h2>
        <form method="POST" action="{{ route('carriers.store') }}" class="space-y-3 text-sm">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Nama</label>
                <input type="text" name="name" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Kode</label>
                    <input type="text" name="code" required placeholder="contoh: COSCO" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Moda</label>
                    <select name="mode" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        <option value="SEA">SEA</option>
                        <option value="AIR">AIR</option>
                        <option value="LAND">LAND</option>
                        <option value="MULTIMODAL">MULTIMODAL</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Email Kontak</label>
                <input type="email" name="contact_email" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <button type="submit" class="w-full py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-medium text-xs">Simpan Kurir</button>
        </form>
    </div>
    @endif
</div>
@endsection
