@extends('layouts.app')

@section('title', 'Persetujuan invoice')

@section('content')
    <section class="page-heading"><div><p class="eyebrow">TINJAUAN ADMIN</p><h1>Permintaan perubahan</h1><p class="muted">Tinjau permintaan koreksi atau pembatalan. Invoice yang dibatalkan tetap tersimpan sebagai arsip.</p></div></section>
    @forelse ($requests as $changeRequest)
        <article class="panel review-card">
            <div class="review-heading"><div><span class="status status-{{ $changeRequest->type === 'correction' ? 'correction_pending' : 'cancellation_pending' }}">{{ $changeRequest->type === 'correction' ? 'Koreksi' : 'Pembatalan' }}</span><h2><a href="{{ route('invoices.show', $changeRequest->invoice) }}">{{ $changeRequest->invoice->number }}</a> · {{ data_get($changeRequest->invoice->customer_snapshot, 'name') ?: ($changeRequest->invoice->customer?->name ?? '—') }}</h2></div><span class="muted">Dikirim {{ $changeRequest->created_at->format('d/m/Y H:i') }}</span></div>
            <p class="review-reason">{{ $changeRequest->reason }}</p>
            <p class="muted">Pemohon: {{ $changeRequest->requester->name }}</p>
            <form method="POST" action="{{ route('admin.change-requests.update', $changeRequest) }}" class="review-form">
                @csrf @method('PUT')
                <div><label for="decision-note-{{ $changeRequest->id }}">Catatan untuk pemohon (opsional)</label><textarea id="decision-note-{{ $changeRequest->id }}" name="decision_note" rows="2" maxlength="1000"></textarea></div>
                <div class="form-actions">
                    <button class="button button-primary" name="decision" value="approve" type="submit" onclick="return confirm('Setujui permintaan ini?');">Setujui permintaan</button>
                    <button class="button button-secondary" name="decision" value="reject" type="submit">Tolak permintaan</button>
                </div>
            </form>
        </article>
    @empty
        <div class="panel empty-state"><span class="empty-icon">✓</span><h2>Tidak ada permintaan baru</h2><p>Permintaan koreksi atau pembatalan akan muncul di sini untuk ditinjau.</p></div>
    @endforelse
    @if ($requests->hasPages())<div class="pagination">{{ $requests->links() }}</div>@endif
@endsection
