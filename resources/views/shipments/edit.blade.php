@extends('layouts.app')

@section('title', 'Ubah ' . $shipment->shipment_number)
@section('header', 'Ubah Pengiriman ' . $shipment->shipment_number)

@section('content')
<div class="max-w-2xl bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
    <form method="POST" action="{{ route('shipments.update', $shipment) }}" class="space-y-4">
        @csrf
        @method('PUT')
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Kurir / Carrier</label>
                <select name="carrier_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($carriers as $carrier)
                        <option value="{{ $carrier->id }}" @selected($shipment->carrier_id == $carrier->id)>{{ $carrier->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Status Saat Ini</label>
                <select name="current_status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($statuses as $status)
                        <option value="{{ $status }}" @selected($shipment->current_status === $status)>{{ $status }}</option>
                    @endforeach
                </select>
                <p class="text-xs text-slate-400 mt-1">Divalidasi oleh aturan transisi status di backend.</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Target Kedatangan (Expected)</label>
                <input type="datetime-local" name="expected_arrival_at" value="{{ $shipment->expected_arrival_at->format('Y-m-d\TH:i') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Perkiraan Tiba (ETA)</label>
                <input type="datetime-local" name="estimated_arrival_at" value="{{ $shipment->estimated_arrival_at?->format('Y-m-d\TH:i') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Catatan</label>
            <textarea name="notes" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $shipment->notes }}</textarea>
        </div>
        <div class="flex justify-end gap-3">
            <a href="{{ route('shipments.show', $shipment) }}" class="px-4 py-2 rounded-lg border border-slate-300 text-sm">Batal</a>
            <button type="submit" class="px-5 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-sm font-medium">Simpan Perubahan</button>
        </div>
    </form>
</div>
@endsection
