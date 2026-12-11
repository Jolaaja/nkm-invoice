@extends('layouts.app')

@section('title', 'Pratinjau PDF · Invoice draft')

@section('content')
    <div class="pdf-preview-page">
        <header class="pdf-preview-toolbar">
            <a class="button button-secondary" href="{{ route('invoices.show', $invoice) }}">&larr; Kembali ke detail invoice</a>
            <div class="pdf-preview-heading">
                <p class="eyebrow">PRATINJAU PDF · DRAFT</p>
                <h1>Invoice belum diterbitkan</h1>
                <p class="muted">Ini masih draft dan belum memiliki nomor invoice resmi.</p>
            </div>
            <a class="button button-secondary" href="{{ route('invoices.pdf-preview.file', $invoice) }}" target="_blank" rel="noopener noreferrer">Buka PDF di tab baru</a>
        </header>
        <div class="pdf-preview-notice" role="status">
            <strong>Draft — belum resmi.</strong>
            Periksa tata letak dan rincian sebelum kembali ke detail invoice untuk menerbitkannya.
        </div>
        <section class="pdf-preview-frame" aria-label="Dokumen pratinjau invoice">
            <iframe
                src="{{ route('invoices.pdf-preview.file', $invoice) }}"
                title="Pratinjau PDF draft invoice"
                loading="eager"
            ></iframe>
        </section>
    </div>
@endsection
