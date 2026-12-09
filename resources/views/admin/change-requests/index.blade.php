@extends('layouts.app')

@section('title', 'Persetujuan invoice')

@section('content')
    <section class="page-heading"><div><p class="eyebrow">TINJAUAN ADMIN</p><h1>Permintaan invoice</h1><p class="muted">Koreksi membuat draft pengganti yang dapat ditinjau sebelum terbit. Pembatalan menandai invoice tanpa menghapus dokumen.</p></div></section>
    @forelse ($requests as $changeRequest)
        <article class="panel review-card">
            <div class="review-heading"><div><span class="status status-{{ $changeRequest->type === 'correction' ? 'correction_pending' : 'cancellation_pending' }}">{{ ucfirst($changeRequest->type) }}</span><h2><a href="{{ route('invoices.show', $changeRequest->invoice) }}">{{ $changeRequest->invoice->number }}</a> · {{ $changeRequest->invoice->customer->name }}</h2></div><span class="muted">Diajukan {{ $changeRequest->created_at->format('d/m/Y H:i') }}</span></div>
            <p class="review-reason">{{ $changeRequest->reason }}</p>
            <p class="muted">Pemohon: {{ $changeRequest->requester->name }}</p>
            <form method="POST" action="{{ route('admin.change-requests.update', $changeRequest) }}" class="review-form">
                @csrf @method('PUT')
                <div><label for="decision-note-{{ $changeRequest->id }}">Catatan keputusan (opsional)</label><textarea id="decision-note-{{ $changeRequest->id }}" name="decision_note" rows="2" maxlength="1000"></textarea></div>
                <div class="form-actions">
                    <button class="button button-primary" name="decision" value="approve" type="submit" onclick="return confirm('Setujui permintaan ini?');">Setujui</button>
                    <button class="button button-secondary" name="decision" value="reject" type="submit">Tolak</button>
                </div>
            </form>
        </article>
    @empty
        <div class="panel empty-state"><span class="empty-icon">✓</span><h2>Tidak ada permintaan tertunda</h2><p>Permintaan koreksi atau pembatalan akan tampil di sini.</p></div>
    @endforelse
    @if ($requests->hasPages())<div class="pagination">{{ $requests->links() }}</div>@endif
@endsection
