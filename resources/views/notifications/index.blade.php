@extends('layouts.app')

@section('title', 'Notifikasi')
@section('header', 'Notifikasi')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
        <h2 class="text-sm font-semibold text-slate-800">Pemberitahuan & Peringatan</h2>
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button type="submit" class="text-xs text-rose-600 hover:underline font-medium">Tandai semua sudah dibaca</button>
        </form>
    </div>
    <div class="divide-y divide-slate-100">
        @forelse($notifications as $notif)
            <div class="p-4 flex items-start justify-between gap-4 {{ $notif->read_at ? 'bg-white' : 'bg-rose-50/40' }}">
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 text-[11px] rounded font-semibold bg-slate-100 text-slate-700">{{ $notif->type }}</span>
                        <span class="text-sm font-semibold text-slate-900">{{ $notif->title }}</span>
                    </div>
                    <p class="text-xs text-slate-600">{{ $notif->message }}</p>
                    <div class="text-[11px] text-slate-400">
                        {{ $notif->created_at->diffForHumans() }}
                        @if($notif->shipment)
                            &bull; <a href="{{ route('shipments.show', $notif->shipment_id) }}" class="text-rose-600 hover:underline">Lihat {{ $notif->shipment->shipment_number }}</a>
                        @endif
                    </div>
                </div>
                @if(!$notif->read_at)
                    <form method="POST" action="{{ route('notifications.read', $notif) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="px-2.5 py-1 rounded border border-slate-300 text-xs hover:bg-slate-50">Tandai dibaca</button>
                    </form>
                @endif
            </div>
        @empty
            <div class="p-8 text-center text-sm text-slate-400">Belum ada notifikasi.</div>
        @endforelse
    </div>
    <div class="px-4 py-3 border-t border-slate-200">
        {{ $notifications->links() }}
    </div>
</div>
@endsection
