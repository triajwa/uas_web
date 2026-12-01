@extends('layouts.app')

@section('title', 'Log Audit')
@section('header', 'Log Audit Sistem')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Waktu</th>
                    <th class="px-4 py-3">Aktor</th>
                    <th class="px-4 py-3">Aksi</th>
                    <th class="px-4 py-3">Entitas</th>
                    <th class="px-4 py-3">Perubahan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($logs as $log)
                    <tr>
                        <td class="px-4 py-3 text-slate-500 whitespace-nowrap">{{ $log->created_at->format('d M Y H:i:s') }}</td>
                        <td class="px-4 py-3 font-medium text-slate-800">{{ $log->user?->name ?? 'Sistem' }}</td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded bg-slate-100 font-mono">{{ $log->action }}</span></td>
                        <td class="px-4 py-3">{{ $log->entity_type }} #{{ $log->entity_id ?? '—' }}</td>
                        <td class="px-4 py-3 font-mono text-[11px] text-slate-500 max-w-md truncate">
                            {{ json_encode($log->new_values ?? $log->old_values) }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="px-4 py-3 border-t border-slate-200">
        {{ $logs->links() }}
    </div>
</div>
@endsection
