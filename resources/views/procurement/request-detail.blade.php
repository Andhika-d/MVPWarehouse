<x-layout>
    <x-slot:title>{{ __('Detail Riwayat') }} — THI2-WAREHOUSE</x-slot:title>
    <x-slot:headerTitle>{{ __('Detail Riwayat Request') }}</x-slot:headerTitle>

    @php
        $itemName = $request->item?->name ?? $request->item_name ?? __('Barang');
        $sisa = max(0, $request->quantity - $request->received_quantity);
    @endphp

    <div class="space-y-4">

        {{-- Back link --}}
        <a href="{{ route('procurement-notes.show', $procurementNote) . '#request-' . $request->id }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-slate-700 transition-all">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
            {{ __('Kembali ke') }} {{ $procurementNote->number }}
        </a>

        {{-- Header card --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="text-lg font-bold text-slate-900">
                        {{ $itemName }}
                        @if($request->isOther())<span class="ml-1 text-[10px] font-semibold uppercase tracking-wide text-amber-600 bg-amber-50 px-1.5 py-0.5 rounded">{{ __('Lainnya') }}</span>@endif
                    </h2>
                    <x-status-badge domain="request" :status="$request->status" />
                    @if($request->overReceivedQuantity() > 0)
                    <span class="inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">
                        {{ __('Kelebihan') }}: {{ $request->overReceivedQuantity() }} {{ $request->unit }}
                    </span>
                    @endif
                </div>
                @if(auth()->user()->role === 'hr')
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @if($request->isActionable())
                    <button type="button" data-action="{{ url('/hr/requests/' . $request->id . '/approve') }}" data-name="{{ $itemName }}" data-quantity="{{ $request->quantity }}" data-unit="{{ $request->unit }}" onclick="openApproveModal(this); return false;" class="btn btn--success">{{ __('Terima') }}</button>
                    <button type="button" data-action="{{ url('/hr/requests/' . $request->id . '/reject') }}" data-name="{{ $itemName }}" onclick="openRejectModal(this)" class="btn btn--danger">{{ __('Tolak') }}</button>
                    <button type="button" data-action="{{ url('/hr/requests/' . $request->id . '/delay') }}" data-name="{{ $itemName }}" onclick="openDelayModal(this)" class="btn btn--warning">{{ __('Tunda') }}</button>
                    @elseif($request->canClose())
                    <x-hr-request-close-button :request="$request" class="whitespace-nowrap" />
                    @endif
                </div>
                @endif
            </div>
            <p class="text-sm text-slate-500 mt-1.5">{{ $procurementNote->number }} &middot; {{ $procurementNote->request_date->translatedFormat('d F Y') }} &middot; {{ __('Permintaan') }} #{{ $request->id }} &middot; {{ $request->created_at->translatedFormat('d M Y, H:i') }}</p>

            {{-- Info row --}}
            <div class="mt-4 pt-4 border-t border-slate-100 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 text-sm">
                <div>
                    <p class="text-xs text-slate-500">{{ __('Diminta') }}</p>
                    <p class="font-semibold text-slate-900 mt-0.5">{{ $request->quantity }} {{ $request->unit }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">{{ __('Diterima') }}</p>
                    <p class="font-semibold text-slate-900 mt-0.5">{{ $request->received_quantity }} {{ $request->unit }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">{{ __('Sisa') }}</p>
                    <p class="font-semibold text-slate-900 mt-0.5">{{ $sisa }} {{ $request->unit }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">{{ __('Pemohon') }}</p>
                    <p class="font-semibold text-slate-900 mt-0.5">{{ $request->user?->name ?? __('Gudang') }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">{{ __('Ukuran') }}</p>
                    <p class="font-semibold text-slate-900 mt-0.5">{{ $request->sizeLabel() }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">{{ __('Prioritas') }}</p>
                    <p class="mt-0.5"><x-status-badge domain="priority" :status="$request->priority" /></p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">{{ __('Kode Tag') }}</p>
                    <p class="font-semibold text-slate-900 mt-0.5 font-mono text-xs whitespace-nowrap">{{ $request->item?->storageLocation?->code ?? '—' }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">{{ __('Lokasi Rak') }}</p>
                    <p class="font-semibold text-slate-900 mt-0.5">{{ $request->item?->storageLocation?->rack ?? '—' }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">{{ __('Sub Lokasi') }}</p>
                    <p class="font-semibold text-slate-900 mt-0.5 font-mono text-xs">{{ $request->item?->storageLocation?->sub_location ?? '—' }}</p>
                </div>
            </div>

            @if($request->approved_at)
            <div class="mt-4 pt-4 border-t border-slate-100 grid grid-cols-2 gap-4 text-sm">
                <div>
                    <p class="text-xs text-slate-500">{{ __('Disetujui oleh') }}</p>
                    <p class="font-semibold text-slate-900 mt-0.5">{{ $request->reviewedBy?->name ?? '—' }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">{{ __('Waktu Persetujuan') }}</p>
                    <p class="font-semibold text-slate-900 mt-0.5">{{ $request->approved_at->translatedFormat('d M Y, H:i') }}</p>
                </div>
            </div>
            @endif

            @if($request->isClosed() && $request->closed_at)
            <div class="mt-4 pt-4 border-t border-slate-100 grid grid-cols-2 gap-4 text-sm">
                <div>
                    <p class="text-xs text-slate-500">{{ __('Ditutup oleh') }}</p>
                    <p class="font-semibold text-slate-900 mt-0.5">{{ $request->closedBy?->name ?? '—' }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">{{ __('Waktu Penutupan') }}</p>
                    <p class="font-semibold text-slate-900 mt-0.5">{{ $request->closed_at->translatedFormat('d M Y, H:i') }}</p>
                </div>
            </div>
            @endif

            @if($request->review_note)
            <div class="mt-4 pt-4 border-t border-slate-100">
                <p class="text-xs text-slate-500">{{ __('Catatan Review') }}</p>
                <p class="text-sm text-slate-700 mt-0.5">{{ \App\Support\StoredText::translate($request->review_note) }}</p>
            </div>
            @endif

            @if($request->close_note)
            <div class="mt-4 pt-4 border-t border-slate-100">
                <p class="text-xs text-slate-500">{{ __('Alasan Penutupan') }}</p>
                <p class="text-sm text-slate-700 mt-0.5">{{ \App\Support\StoredText::translate($request->close_note) }}</p>
            </div>
            @endif

            @if($request->reason)
            <div class="mt-4 pt-4 border-t border-slate-100">
                <p class="text-xs text-slate-500">{{ __('Alasan') }}</p>
                <p class="text-sm text-slate-700 mt-0.5">{{ \App\Support\StoredText::translate($request->reason) }}</p>
            </div>
            @endif

            @if($request->attachment_path)
            <div class="mt-4 pt-4 border-t border-slate-100">
                <a href="{{ Storage::disk('public')->url($request->attachment_path) }}" target="_blank" class="inline-flex items-center gap-1.5 text-sm font-medium text-corpblue-500 hover:text-corpblue-700">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    {{ __('Lihat Lampiran') }}
                </a>
            </div>
            @endif
        </div>

        {{-- Timeline --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h3 class="text-sm font-semibold text-slate-900 mb-4">{{ __('Timeline Status') }}</h3>
            <div class="space-y-3">
                @foreach($timeline as $event)
                @php
                    $eventLabel = match ($event['status']) {
                        'Pending' => 'Permintaan Ditunda',
                        'Disetujui' => 'Disetujui HR',
                        'Ditolak' => 'Ditolak HR',
                        'Sebagian Diterima' => 'Penerimaan Sebagian',
                        'Diterima Penuh' => 'Penerimaan Penuh',
                        'Ditutup Sebagian' => 'Sisa Request Ditutup',
                        'Dibatalkan' => 'Request Dibatalkan',
                        default => 'Permintaan Dibuat',
                    };
                    $eventDot = match ($event['status']) {
                        'Pending' => 'bg-amber-500',
                        'Sebagian Diterima' => 'bg-indigo-500',
                        'Diterima Penuh' => 'bg-emerald-500',
                        'Ditolak', 'Dibatalkan' => 'bg-red-500',
                        'Ditutup Sebagian' => 'bg-slate-500',
                        'Disetujui' => 'bg-blue-500',
                        default => 'bg-corpblue-500',
                    };
                @endphp
                <div class="flex gap-3">
                    <div class="flex flex-col items-center">
                        <span class="h-2.5 w-2.5 shrink-0 rounded-full {{ $eventDot }}"></span>
                        @if(!$loop->last)
                            <span class="w-px flex-1 bg-slate-200 my-1"></span>
                        @endif
                    </div>
                    <div class="pb-4">
                        <p class="text-sm font-medium text-slate-900">{{ __($eventLabel) }}</p>
                        @if($event['note'])
                            <p class="text-sm text-slate-600 mt-0.5 whitespace-pre-line">{{ \App\Support\StoredText::translate($event['note']) }}</p>
                        @endif
                        <p class="mt-1 text-xs text-slate-500">{{ $event['user'] ?? __('Sistem') }} &middot; {{ \Illuminate\Support\Carbon::parse($event['time'])->translatedFormat('d M Y, H:i') }}</p>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

    </div>

    <x-slot:modals>
        <x-hr-approve-modal />
        <x-hr-request-close-modal />
        <x-hr-reject-modal />
        <x-hr-delay-modal />
    </x-slot:modals>
</x-layout>