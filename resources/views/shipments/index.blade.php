@extends('layouts.app')

@section('title', 'Daftar Pengiriman')
@section('header', 'Daftar Pengiriman')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm">
    <form method="GET" action="{{ route('shipments.index') }}" class="grid grid-cols-1 md:grid-cols-6 gap-3 text-sm">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nomor resi, kargo, pelanggan..."
               class="md:col-span-2 rounded-lg border border-slate-300 px-3 py-2">
        <select name="status" class="rounded-lg border border-slate-300 px-3 py-2">
            <option value="">Semua Status</option>
            @foreach($statuses as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
            @endforeach
        </select>
        <select name="carrier_id" class="rounded-lg border border-slate-300 px-3 py-2">
            <option value="">Semua Kurir</option>
            @foreach($carriers as $carrier)
                <option value="{{ $carrier->id }}" @selected((string) request('carrier_id') === (string) $carrier->id)>{{ $carrier->name }}</option>
            @endforeach
        </select>
        <select name="delayed" class="rounded-lg border border-slate-300 px-3 py-2">
            <option value="">Semua Jadwal</option>
            <option value="1" @selected(request('delayed') === '1')>Hanya Terlambat</option>
            <option value="0" @selected(request('delayed') === '0')>Tepat Waktu</option>
        </select>
        <div class="flex gap-2">
            <button type="submit" class="flex-1 rounded-lg bg-slate-900 hover:bg-slate-800 text-white px-3 py-2 font-medium">Filter</button>
            <a href="{{ route('shipments.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-slate-600 hover:bg-slate-50">Reset</a>
        </div>
    </form>
</div>

<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">No. Pengiriman</th>
                    <th class="px-4 py-3">Pelanggan</th>
                    <th class="px-4 py-3">Kurir</th>
                    <th class="px-4 py-3">Asal &rarr; Tujuan</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">ETA / Keterlambatan</th>
                    <th class="px-4 py-3">Exception</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($shipments as $shipment)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-semibold">
                            <a href="{{ route('shipments.show', $shipment) }}" class="text-rose-600 hover:underline">{{ $shipment->shipment_number }}</a>
                            <div class="text-xs font-normal text-slate-400">{{ $shipment->cargo_type }}</div>
                        </td>
                        <td class="px-4 py-3 text-slate-700">{{ $shipment->customer->name }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $shipment->carrier->name }}</td>
                        <td class="px-4 py-3 text-slate-600">
                            {{ $shipment->originLocation->city }} ({{ $shipment->originLocation->code }})
                            &rarr;
                            {{ $shipment->destinationLocation->city }} ({{ $shipment->destinationLocation->code }})
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2.5 py-0.5 text-xs rounded-full font-medium bg-slate-100 text-slate-800">{{ $shipment->current_status }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="text-xs text-slate-600">Target: {{ $shipment->expected_arrival_at->format('d M Y H:i') }}</div>
                            @if($shipment->is_delayed)
                                <span class="inline-block mt-0.5 px-2 py-0.5 text-xs rounded-full bg-rose-100 text-rose-700 font-medium">
                                    +{{ $shipment->delay_hours }}j ({{ $shipment->delay_severity }})
                                </span>
                            @else
                                <span class="inline-block mt-0.5 px-2 py-0.5 text-xs rounded-full bg-emerald-100 text-emerald-700 font-medium">Tepat Waktu</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if($shipment->open_exceptions_count > 0)
                                <span class="px-2 py-0.5 text-xs rounded-full bg-amber-100 text-amber-800 font-semibold">{{ $shipment->open_exceptions_count }} Aktif</span>
                            @else
                                <span class="text-xs text-slate-400">Tidak ada</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right space-x-2">
                            <a href="{{ route('shipments.show', $shipment) }}" class="text-rose-600 hover:underline font-medium">Lacak</a>
                            @if(auth()->user()->hasRole('admin', 'operator'))
                                <a href="{{ route('shipments.edit', $shipment) }}" class="text-slate-600 hover:underline">Ubah</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-8 text-center text-slate-400">Tidak ada pengiriman yang sesuai filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-4 py-3 border-t border-slate-200">
        {{ $shipments->links() }}
    </div>
</div>
@endsection
