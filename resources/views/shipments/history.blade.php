@extends('layouts.app')

@section('title', 'Riwayat Selesai')
@section('header', 'Riwayat Pengiriman Selesai')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm">
    <form method="GET" action="{{ route('shipments.history') }}" class="flex flex-wrap gap-3 text-sm">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nomor resi, kargo, pelanggan..."
               class="flex-1 min-w-[220px] rounded-xl border border-slate-300 px-3.5 py-2">
        <button type="submit" class="px-5 py-2 rounded-full bg-zinc-900 hover:bg-zinc-800 text-white text-xs font-semibold">Cari</button>
        @if(request('search'))
            <a href="{{ route('shipments.history') }}" class="px-4 py-2 rounded-full border border-slate-300 text-xs text-slate-600 hover:bg-slate-50">Reset</a>
        @endif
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
                    <th class="px-4 py-3">Rute</th>
                    <th class="px-4 py-3">Status Akhir</th>
                    <th class="px-4 py-3">Waktu Selesai</th>
                    <th class="px-4 py-3">Ketepatan</th>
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
                            <span class="px-2.5 py-0.5 text-xs rounded-full font-semibold {{ $shipment->current_status === 'DELIVERED' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700' }}">
                                {{ $shipment->current_status }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-600">
                            {{ $shipment->actual_delivery_at?->format('d M Y H:i') ?? $shipment->updated_at->format('d M Y H:i') }}
                        </td>
                        <td class="px-4 py-3">
                            @if($shipment->is_delayed)
                                <span class="px-2 py-0.5 text-xs rounded-full bg-rose-100 text-rose-700 font-medium">Terlambat +{{ $shipment->delay_hours }}j</span>
                            @else
                                <span class="px-2 py-0.5 text-xs rounded-full bg-emerald-100 text-emerald-700 font-medium">Tepat Waktu</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('shipments.show', $shipment) }}" class="text-rose-600 hover:underline font-medium">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-8 text-center text-slate-400">Belum ada pengiriman yang selesai.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-4 py-3 border-t border-slate-200">
        {{ $shipments->links() }}
    </div>
</div>
@endsection
