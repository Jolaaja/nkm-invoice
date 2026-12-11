@extends('layouts.app')

@section('title', $invoice->exists ? 'Lanjutkan invoice' : 'Buat invoice')
@section('page-class', 'page-shell-wide')
@section('body-class', 'invoice-editor-page')

@php
    $itemRows = old('items');
    $templateOptions = [
        'classic' => ['title' => 'NKM Klasik', 'description' => 'Warna hijau dan tabel yang jelas.'],
        'modern' => ['title' => 'Modern', 'description' => 'Tampilan lapang dengan aksen hijau.'],
        'minimal' => ['title' => 'Sederhana', 'description' => 'Tampilan bersih dan hemat tinta.'],
    ];
    $selectedTemplate = old('template', $invoice->template ?: 'classic');
    if (! is_string($selectedTemplate) || ! array_key_exists($selectedTemplate, $templateOptions)) {
        $selectedTemplate = 'classic';
    }
    $selectedDocumentLanguage = old('document_language', $invoice->document_language ?: 'id');
    if (! in_array($selectedDocumentLanguage, ['id', 'en'], true)) {
        $selectedDocumentLanguage = 'id';
    }
    $categoryOptions = trans('invoice.document.categories', [], 'id');
    $selectedInvoiceCategory = old('invoice_category', $invoice->invoice_category ?: 'general');
    if (! is_string($selectedInvoiceCategory) || ! array_key_exists($selectedInvoiceCategory, $categoryOptions)) {
        $selectedInvoiceCategory = 'general';
    }
    $previewLabelsByLanguage = [
        'id' => trans('invoice.document', [], 'id'),
        'en' => trans('invoice.document', [], 'en'),
    ];
    $companyLogo = $company?->logo_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($company->logo_path)
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($company->logo_path)
        : asset('images/nkm-logo-mark.png');
    $customerSnapshot = $invoice->customer_snapshot?->getArrayCopy() ?? [];
    if (! is_array($itemRows)) {
        $itemRows = $invoice->exists
            ? $invoice->items->map(fn ($item) => ['description' => $item->description, 'quantity' => $item->quantity, 'unit' => $item->unit, 'unit_price' => $item->unit_price])->all()
                : [['description' => '', 'quantity' => '1', 'unit' => '', 'unit_price' => '']];
    }
@endphp

@section('content')
    <div class="page-heading compact-heading editor-heading">
        <div>
            <a class="editor-back-link" href="{{ route('invoices.index') }}">← Kembali ke daftar invoice</a>
            <p class="eyebrow">PEMBUATAN INVOICE NKM</p>
            <h1>{{ $invoice->exists ? 'Lanjutkan invoice' : 'Buat invoice baru' }}</h1>
            <p class="muted">Isi pelanggan dan rincian invoice, simpan sebagai draft, lalu terbitkan setelah diperiksa.</p>
        </div>
        <div class="heading-actions">
            <div class="invoice-language-control">
                <label for="document_language">Bahasa invoice</label>
                <select id="document_language" name="document_language" form="invoice-editor-form" required aria-describedby="document-language-help">
                    <option value="id" @selected($selectedDocumentLanguage === 'id')>Bahasa Indonesia</option>
                    <option value="en" @selected($selectedDocumentLanguage === 'en')>English</option>
                </select>
                <span id="document-language-help" class="sr-only">Bahasa yang digunakan pada pratinjau dan PDF.</span>
                @error('document_language')<span class="field-help" role="alert">{{ $message }}</span>@enderror
            </div>
            <span class="status status-draft">{{ $invoice->exists ? 'Belum diterbitkan' : 'Invoice baru' }}</span>
        </div>
    </div>
    <nav class="invoice-flow" aria-label="Langkah pembuatan invoice">
        <a href="#customer-section"><span>1</span><span><strong>Pelanggan</strong><small>Nama dan tanggal</small></span></a>
        <span class="invoice-flow-line" aria-hidden="true"></span>
        <a href="#items-section"><span>2</span><span><strong>Rincian</strong><small>Barang atau jasa</small></span></a>
        <span class="invoice-flow-line" aria-hidden="true"></span>
        <a href="#invoice-review-panel" data-preview-step><span>3</span><span><strong>Periksa</strong><small>Preview dan simpan</small></span></a>
    </nav>
    <div class="editor-view-toggle" role="tablist" aria-label="Tampilan editor invoice">
        <button id="editor-tab-form" class="button button-secondary is-active" type="button" role="tab" aria-selected="true" aria-controls="invoice-editor-form">Form invoice</button>
        <button id="editor-tab-preview" class="button button-quiet" type="button" role="tab" aria-selected="false" aria-controls="invoice-preview-panel">Pratinjau</button>
    </div>
    <div class="invoice-workspace" id="invoice-workspace" data-mobile-view="form">
    <form id="invoice-editor-form" method="POST" action="{{ $invoice->exists ? route('invoices.update', $invoice) : route('invoices.store') }}" class="stack-form invoice-form">
        @csrf
        @if ($invoice->exists) @method('PUT') @endif
        <section class="panel form-panel seller-summary-panel">
            <div class="section-title"><div><h2>Informasi penerbit</h2><p class="muted">Profil ini akan dicantumkan pada dokumen invoice.</p></div></div>
            @if ($company)
                <div class="seller-summary">
                    <img src="{{ $companyLogo }}" alt="Logo {{ $company->name }}">
                    <div class="seller-summary-copy">
                        <strong>{{ $company->name }}</strong>
                        <span>{{ $company->business_description ?: \App\Models\CompanyProfile::DEFAULT_BUSINESS_DESCRIPTION }}</span>
                        <span>{{ $company->address }}</span>
                        <span>{{ collect([$company->email, $company->phone])->filter()->implode(' · ') }}</span>
                    </div>
                    <a class="text-link" href="{{ route('admin.company.edit') }}">Ubah profil</a>
                </div>
            @else
                <div class="alert alert-warning">Profil perusahaan belum diatur. Lengkapi profil sebelum menerbitkan invoice. <a href="{{ route('admin.company.edit') }}">Buka profil perusahaan</a></div>
            @endif
        </section>
        <section class="panel form-panel" id="customer-section">
            <div class="section-title"><span class="section-number">01</span><div><h2>Pelanggan dan tanggal</h2><p class="muted">Isi siapa penerima invoice dan kapan invoice berlaku.</p></div></div>
            <div class="form-grid form-grid-three">
                <div class="field-span-two"><label for="customer_name">Nama pelanggan atau perusahaan <span class="required">*</span></label><input id="customer_name" name="customer_name" type="text" maxlength="255" value="{{ old('customer_name', $customerSnapshot['name'] ?? $invoice->customer?->name) }}" autocomplete="organization" required></div>
                <div><label for="customer_email">Email pelanggan</label><input id="customer_email" name="customer_email" type="email" maxlength="255" value="{{ old('customer_email', $customerSnapshot['email'] ?? $invoice->customer?->email) }}" autocomplete="email"></div>
                <div><label for="customer_phone">Nomor telepon</label><input id="customer_phone" name="customer_phone" type="text" maxlength="100" value="{{ old('customer_phone', $customerSnapshot['phone'] ?? $invoice->customer?->phone) }}" autocomplete="tel"></div>
                <div class="field-span-two"><label for="customer_address">Alamat pelanggan</label><textarea id="customer_address" name="customer_address" rows="2" maxlength="2000" autocomplete="street-address">{{ old('customer_address', $customerSnapshot['address'] ?? $invoice->customer?->address) }}</textarea></div>
                <div><label for="issued_at">Tanggal invoice <span class="required">*</span></label><input id="issued_at" name="issued_at" type="date" value="{{ old('issued_at', optional($invoice->issued_at)->format('Y-m-d')) }}" required></div>
                <div><label for="due_at">Jatuh tempo</label><input id="due_at" name="due_at" type="date" value="{{ old('due_at', optional($invoice->due_at)->format('Y-m-d')) }}"><span class="field-help">Bawaan 14 hari; boleh dikosongkan.</span></div>
                <div class="field-span-two"><label for="purchase_order_number">Referensi tambahan (opsional)</label><input id="purchase_order_number" name="purchase_order_number" type="text" maxlength="100" value="{{ old('purchase_order_number', $invoice->purchase_order_number) }}" placeholder="Ketik nomor kontrak atau keterangan lain"><span class="field-help">Ketik nomor kontrak atau keterangan lain jika diperlukan.</span></div>
            </div>
        </section>
        <section class="panel form-panel" id="items-section">
            <div class="section-title"><span class="section-number">02</span><div><h2>Rincian barang atau jasa</h2><p class="muted">Tambahkan barang atau jasa. Isi jumlah dan harga; total setiap baris dihitung otomatis.</p></div></div>
            <div id="invoice-items" class="invoice-items">
                @foreach ($itemRows as $index => $item)
                    <div class="item-row" data-item-row>
                        <div class="item-description"><label for="item-description-{{ $index }}">Nama barang atau pekerjaan <span class="required">*</span></label><input id="item-description-{{ $index }}" name="items[{{ $index }}][description]" value="{{ $item['description'] ?? '' }}" maxlength="255" placeholder="Contoh: Jasa angkut batu bara — lokasi kerja" required></div>
                        <div><label for="item-quantity-{{ $index }}">Jumlah</label><input id="item-quantity-{{ $index }}" name="items[{{ $index }}][quantity]" type="number" min="0.001" max="1000000" step="0.001" value="{{ $item['quantity'] ?? '1' }}" data-quantity required></div>
                        <div class="item-unit"><label for="item-unit-{{ $index }}">Satuan</label><input id="item-unit-{{ $index }}" name="items[{{ $index }}][unit]" value="{{ $item['unit'] ?? '' }}" maxlength="30" placeholder="ton" data-unit></div>
                        <div><label for="item-price-{{ $index }}">Harga per satuan (Rp)</label><input id="item-price-{{ $index }}" name="items[{{ $index }}][unit_price]" type="number" min="0" max="1000000000" step="1" value="{{ $item['unit_price'] ?? '' }}" data-price required></div>
                        <div class="item-total"><span>Jumlah harga</span><strong data-line-total>Rp 0</strong><button class="button button-quiet button-small remove-item" type="button" aria-label="Hapus rincian ini">Hapus</button></div>
                    </div>
                @endforeach
            </div>
            <template id="item-template"><div class="item-row" data-item-row>
                <div class="item-description"><label for="item-description-__INDEX__">Nama barang atau pekerjaan <span class="required">*</span></label><input id="item-description-__INDEX__" name="items[__INDEX__][description]" maxlength="255" placeholder="Contoh: Jasa angkut batu bara — lokasi kerja" required></div>
                <div><label for="item-quantity-__INDEX__">Jumlah</label><input id="item-quantity-__INDEX__" name="items[__INDEX__][quantity]" type="number" min="0.001" max="1000000" step="0.001" value="1" data-quantity required></div>
                <div class="item-unit"><label for="item-unit-__INDEX__">Satuan</label><input id="item-unit-__INDEX__" name="items[__INDEX__][unit]" maxlength="30" placeholder="ton" data-unit></div>
                <div><label for="item-price-__INDEX__">Harga per satuan (Rp)</label><input id="item-price-__INDEX__" name="items[__INDEX__][unit_price]" type="number" min="0" max="1000000000" step="1" data-price required></div>
                <div class="item-total"><span>Jumlah harga</span><strong data-line-total>Rp 0</strong><button class="button button-quiet button-small remove-item" type="button" aria-label="Hapus rincian ini">Hapus</button></div>
            </div></template>
            <button id="add-item" class="button button-secondary" type="button">＋ Tambah baris</button>
            <div class="total-preview"><span>Perkiraan total <small>(dihitung ulang di server)</small></span><strong id="invoice-total">Rp 0</strong></div>
        </section>
        <section class="panel form-panel">
            <div class="section-title"><div><h2>Catatan tambahan <span class="optional-label">Opsional</span></h2><p class="muted">Isi jika ada syarat pembayaran atau pesan khusus untuk pelanggan.</p></div></div>
            <label for="payment_terms">Syarat pembayaran</label><textarea id="payment_terms" name="payment_terms" rows="2" maxlength="1000">{{ old('payment_terms', $invoice->payment_terms) }}</textarea>
            <label for="notes">Catatan</label><textarea id="notes" name="notes" rows="3" maxlength="2000">{{ old('notes', $invoice->notes) }}</textarea>
        </section>
        <details class="panel form-panel template-picker-panel document-settings" @if ($errors->hasAny(['invoice_category', 'template'])) open @endif>
            <summary><span><strong>Pengaturan dokumen</strong><small>Jenis dan desain invoice</small></span><span class="settings-chevron" aria-hidden="true">⌄</span></summary>
            <div class="section-title"><div><h2>Sesuaikan dokumen</h2><p class="muted">Pilihan ini opsional. Pengaturan bawaan sudah siap digunakan.</p></div></div>
            <div class="document-settings-grid">
                <div class="document-language-field">
                    <label for="invoice_category">Jenis invoice</label>
                    <select id="invoice_category" name="invoice_category" required>
                        @foreach ($categoryOptions as $value => $label)
                            <option value="{{ $value }}" @selected($selectedInvoiceCategory === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <span class="field-help">Pilih Umum, Jasa, Barang, atau Proyek. Semua pilihan tetap berupa invoice komersial.</span>
                </div>
            </div>
            <fieldset class="template-picker">
                <legend class="sr-only">Pilihan desain invoice</legend>
                <div class="template-options">
                    @foreach ($templateOptions as $value => $option)
                        <label class="template-option">
                            <input type="radio" name="template" value="{{ $value }}" @checked($selectedTemplate === $value) required>
                            <span class="template-card">
                                <span class="template-preview template-preview--{{ $value }}" aria-hidden="true">
                                    <span class="template-preview-top"></span>
                                    <span class="template-preview-lines"><i></i><i></i><i></i></span>
                                    <span class="template-preview-table"></span>
                                </span>
                                <span class="template-card-copy"><strong>{{ $option['title'] }}</strong><small>{{ $option['description'] }}</small></span>
                                <span class="template-choice-mark">Dipilih</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        </details>
        <div class="form-actions sticky-actions invoice-editor-mobile-actions" id="invoice-review"><div class="save-hint"><strong>{{ $invoice->exists ? 'Perubahan belum tersimpan' : 'Simpan dulu sebagai draft' }}</strong><span>Invoice baru diterbitkan dari halaman berikutnya setelah Anda periksa.</span></div><a class="button button-quiet" href="{{ route('invoices.index') }}">Batal</a><button class="button button-primary" type="submit">{{ $invoice->exists ? 'Simpan perubahan' : 'Simpan draft' }}</button></div>
    </form>
    <aside id="invoice-preview-panel" class="panel live-preview-panel" role="tabpanel" aria-labelledby="editor-tab-preview">
        <div class="live-preview-toolbar" id="invoice-review-panel">
            <div><p class="eyebrow">PRATINJAU LANGSUNG</p><h2>Dokumen invoice</h2><p class="muted">Perubahan pada form akan tampil di sini.</p></div>
            <span class="preview-format-badge"><span aria-hidden="true"></span>A4 · Live</span>
        </div>
        @unless ($company)
            <div class="alert alert-warning preview-profile-warning">
                Profil perusahaan belum diatur; bagian penjual akan tampil setelah Admin melengkapinya.
            </div>
        @endunless
        <article class="invoice-paper live-invoice-paper invoice-template-{{ $selectedTemplate }}" lang="{{ $selectedDocumentLanguage }}" data-template="{{ $selectedTemplate }}" aria-label="Pratinjau dokumen invoice">
            <header class="invoice-head">
                <div class="invoice-title-block">
                    <span class="eyebrow">CV NADIA KARYA MANDIRI</span>
                    <h2 id="preview-document-title">INVOICE KOMERSIAL</h2>
                </div>
                <div class="invoice-number-block">
                    <span id="preview-invoice-number-label" class="eyebrow">Nomor invoice</span>
                    <strong>Belum diterbitkan</strong>
                    <span id="preview-invoice-category" class="invoice-category-badge">{{ $previewLabelsByLanguage[$selectedDocumentLanguage]['categories'][$selectedInvoiceCategory] }}</span>
                    <span id="preview-number-assigned" class="muted">Nomor dibuat saat diterbitkan</span>
                    <span class="muted"><span id="preview-issue-date-label">Tanggal</span>: <span id="preview-issued-at"></span></span>
                    <span class="muted" id="preview-due-wrap"><span id="preview-due-date-label">Jatuh tempo</span>: <span id="preview-due-at"></span></span>
                </div>
            </header>
            <section class="invoice-parties">
                <div class="invoice-party invoice-party-seller">
                    <span id="preview-from-label" class="eyebrow">DARI</span>
                    <img id="preview-company-logo" class="company-logo-screen" src="{{ $companyLogo }}" alt="Logo CV Nadia Karya Mandiri">
                    <h3 id="preview-company-name">{{ $company?->name ?: 'CV Nadia Karya Mandiri' }}</h3>
                    <p id="preview-company-business-description" class="company-description">{{ $company?->business_description ?: \App\Models\CompanyProfile::DEFAULT_BUSINESS_DESCRIPTION }}</p>
                    <p id="preview-company-address">{{ $company?->address ?: 'Alamat perusahaan' }}</p>
                    <p id="preview-company-email" @if (! $company?->email) hidden @endif>{{ $company?->email }}</p>
                    <p id="preview-company-phone" @if (! $company?->phone) hidden @endif>{{ $company?->phone }}</p>
                    <p id="preview-company-website" @if (! $company?->website) hidden @endif>{{ $company?->website }}</p>
                    <p id="preview-company-tax-id" @if (! $company?->tax_id) hidden @endif>NPWP: {{ $company?->tax_id }}</p>
                    <p id="preview-company-registration" @if (! $company?->business_registration_number) hidden @endif>NIB: {{ $company?->business_registration_number }}</p>
                </div>
                <div class="invoice-party bill-to">
                    <span id="preview-billed-to-label" class="eyebrow">PENERIMA</span>
                    <h3 id="preview-customer-name">Nama pelanggan</h3>
                    <p id="preview-customer-address" hidden></p>
                    <p id="preview-customer-email" hidden></p>
                    <p id="preview-customer-phone" hidden></p>
                </div>
            </section>
            <p id="preview-purchase-order-wrap" class="purchase-order-preview" hidden><span id="preview-purchase-order-label">Referensi</span>: <strong id="preview-purchase-order-number"></strong></p>
            <div class="invoice-lines">
                <table>
                    <thead><tr><th id="preview-description-label">Deskripsi</th><th id="preview-quantity-label" class="number-cell">Jumlah</th><th id="preview-unit-label">Satuan</th><th id="preview-unit-price-label" class="number-cell">Harga per satuan</th><th id="preview-amount-label" class="number-cell">Jumlah harga</th></tr></thead>
                    <tbody id="preview-items"></tbody>
                </table>
            </div>
            <div class="invoice-total">
                <div class="total-row"><span id="preview-subtotal-label">Subtotal</span><strong id="preview-subtotal">Rp 0</strong></div>
                <div class="total-row grand-total"><span id="preview-total-label">Total</span><strong id="preview-total">Rp 0</strong></div>
            </div>
            <section class="invoice-notes">
                <div id="preview-terms-wrap" hidden><h4 id="preview-terms-label">Syarat pembayaran</h4><p id="preview-terms"></p></div>
                <div id="preview-payment-wrap" @if (! ($company?->bank_name || $company?->bank_account_number || $company?->bank_account_name || $company?->payment_instructions)) hidden @endif>
                    <h4 id="preview-payment-label">Informasi pembayaran</h4>
                    <p id="preview-bank-row" @if (! $company?->bank_name) hidden @endif><span id="preview-bank-label">Bank</span>: {{ $company?->bank_name }}</p>
                    <p id="preview-account-row" @if (! $company?->bank_account_number) hidden @endif><span id="preview-account-number-label">Nomor rekening</span>: {{ $company?->bank_account_number }}</p>
                    <p id="preview-account-name-row" @if (! $company?->bank_account_name) hidden @endif><span id="preview-account-name-label">Atas nama</span>: {{ $company?->bank_account_name }}</p>
                    <p id="preview-payment" @if (! $company?->payment_instructions) hidden @endif>{{ $company?->payment_instructions }}</p>
                </div>
                <div id="preview-notes-wrap" hidden><h4 id="preview-notes-label">Catatan</h4><p id="preview-notes"></p></div>
            </section>
            <footer class="invoice-footer"><span id="preview-thank-you">Terima kasih atas kepercayaan Anda.</span><span>Pratinjau · NKM</span></footer>
        </article>
        <p class="preview-footnote">Nilai pratinjau adalah perkiraan; server menghitung ulang saat menyimpan. Cetak tersedia di sini, sedangkan unduh PDF tersedia setelah invoice diterbitkan.</p>
        <button id="print-invoice-preview" class="button button-secondary preview-print-button" type="button">Cetak pratinjau</button>
        <button class="button button-secondary preview-back-button" type="button">Kembali ke form</button>
        <button class="button button-primary preview-save-button" type="submit" form="invoice-editor-form">{{ $invoice->exists ? 'Simpan perubahan' : 'Simpan draft' }}</button>
    </aside>
    </div>
    <script>
        (() => {
            const list = document.getElementById('invoice-items');
            const template = document.getElementById('item-template');
            const total = document.getElementById('invoice-total');
            const previewItems = document.getElementById('preview-items');
            const previewPaper = document.querySelector('.live-invoice-paper');
            const availableTemplates = ['classic', 'modern', 'minimal'];
            const labelsByLanguage = @json($previewLabelsByLanguage);
            const documentLanguage = () => document.getElementById('document_language').value === 'en' ? 'en' : 'id';
            const format = (amount) => {
                const language = documentLanguage();
                const number = new Intl.NumberFormat(language === 'en' ? 'en-US' : 'id-ID', { maximumFractionDigits: 0 }).format(Math.round(amount));

                return language === 'en' ? `IDR ${number}` : `Rp ${number}`;
            };
            const applyTemplate = () => {
                const selectedTemplate = document.querySelector('input[name="template"]:checked')?.value;
                const templateName = availableTemplates.includes(selectedTemplate) ? selectedTemplate : 'classic';
                previewPaper.classList.remove(...availableTemplates.map((name) => `invoice-template-${name}`));
                previewPaper.classList.add(`invoice-template-${templateName}`);
                previewPaper.dataset.template = templateName;
            };
            const setText = (selector, value, fallback = '—') => {
                document.querySelector(selector).textContent = value?.trim() || fallback;
            };
            const setOptionalText = (selector, value, wrapper = selector) => {
                const element = document.querySelector(selector);
                element.textContent = value?.trim() || '';
                element.hidden = !value?.trim();
                if (wrapper !== selector) {
                    document.querySelector(wrapper).hidden = !value?.trim();
                }
            };
            const formatDate = (value) => {
                if (!value) {
                    return '';
                }
                const [year, month, day] = value.split('-').map(Number);
                return new Intl.DateTimeFormat(documentLanguage() === 'en' ? 'en-US' : 'id-ID', {
                    day: '2-digit',
                    month: 'long',
                    year: 'numeric',
                    timeZone: 'Asia/Jakarta',
                }).format(new Date(Date.UTC(year, month - 1, day, 7)));
            };
            const applyDocumentLanguage = () => {
                const labels = labelsByLanguage[documentLanguage()];
                previewPaper.lang = documentLanguage();
                const category = document.getElementById('invoice_category').value;
                document.getElementById('preview-invoice-category').textContent = labels.categories[category] || labels.categories.general;
                const previewLabels = {
                    '#preview-document-title': 'commercial_title',
                    '#preview-invoice-number-label': 'invoice_number',
                    '#preview-number-assigned': 'number_assigned_on_issue',
                    '#preview-issue-date-label': 'issue_date',
                    '#preview-due-date-label': 'due_date',
                    '#preview-from-label': 'from',
                    '#preview-billed-to-label': 'billed_to',
                    '#preview-purchase-order-label': 'purchase_order',
                    '#preview-description-label': 'description',
                    '#preview-quantity-label': 'quantity',
                    '#preview-unit-label': 'unit',
                    '#preview-unit-price-label': 'unit_price',
                    '#preview-amount-label': 'amount',
                    '#preview-subtotal-label': 'subtotal',
                    '#preview-total-label': 'total',
                    '#preview-terms-label': 'payment_terms',
                    '#preview-payment-label': 'payment_information',
                    '#preview-notes-label': 'notes',
                    '#preview-bank-label': 'bank',
                    '#preview-account-number-label': 'account_number',
                    '#preview-account-name-label': 'account_name',
                    '#preview-thank-you': 'thank_you',
                };
                Object.entries(previewLabels).forEach(([selector, key]) => {
                    document.querySelector(selector).textContent = labels[key];
                });
            };
            const appendCell = (row, value, className = '') => {
                const cell = document.createElement('td');
                cell.textContent = value;
                if (className) {
                    cell.className = className;
                }
                row.appendChild(cell);
            };
            const recalculate = () => {
                applyDocumentLanguage();
                let sum = 0;
                previewItems.replaceChildren();
                list.querySelectorAll('[data-item-row]').forEach((row) => {
                    const quantityInput = row.querySelector('[data-quantity]').value;
                    const quantity = Number(quantityInput) || 0;
                    const unit = row.querySelector('[data-unit]').value.trim();
                    const price = Number(row.querySelector('[data-price]').value) || 0;
                    const amount = Math.round(quantity * price);
                    row.querySelector('[data-line-total]').textContent = format(amount);
                    sum += amount;

                    const previewRow = document.createElement('tr');
                    appendCell(previewRow, row.querySelector('.item-description input').value.trim() || 'Rincian barang/jasa');
                    appendCell(previewRow, quantity.toLocaleString(documentLanguage() === 'en' ? 'en-US' : 'id-ID', { maximumFractionDigits: 3 }), 'number-cell');
                    appendCell(previewRow, unit || '—');
                    appendCell(previewRow, format(price), 'number-cell');
                    appendCell(previewRow, format(amount), 'number-cell');
                    previewItems.appendChild(previewRow);
                });
                const invoiceTotal = sum;
                total.textContent = format(invoiceTotal);
                document.getElementById('preview-subtotal').textContent = format(sum);
                document.getElementById('preview-total').textContent = format(invoiceTotal);
                setText('#preview-issued-at', formatDate(document.getElementById('issued_at').value), '—');

                const dueDate = document.getElementById('due_at').value;
                document.getElementById('preview-due-wrap').hidden = !dueDate;
                setText('#preview-due-at', formatDate(dueDate));

                setText('#preview-customer-name', document.getElementById('customer_name').value, 'Nama pelanggan');
                setOptionalText('#preview-customer-address', document.getElementById('customer_address').value);
                setOptionalText('#preview-customer-email', document.getElementById('customer_email').value);
                setOptionalText('#preview-customer-phone', document.getElementById('customer_phone').value);
                setOptionalText('#preview-purchase-order-number', document.getElementById('purchase_order_number').value, '#preview-purchase-order-wrap');
                setOptionalText('#preview-terms', document.getElementById('payment_terms').value, '#preview-terms-wrap');
                setOptionalText('#preview-notes', document.getElementById('notes').value, '#preview-notes-wrap');
            };
            document.getElementById('document_language').addEventListener('change', recalculate);
            document.getElementById('add-item').addEventListener('click', () => {
                const index = Math.max(-1, ...Array.from(list.querySelectorAll('[name^="items["]'), (input) => {
                    const match = input.name.match(/^items\[(\d+)\]/);
                    return match ? Number(match[1]) : -1;
                })) + 1;
                list.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(index)));
                recalculate();
            });
            document.getElementById('invoice-editor-form').addEventListener('input', recalculate);
            document.getElementById('invoice-editor-form').addEventListener('change', () => {
                recalculate();
                applyTemplate();
            });
            list.addEventListener('click', (event) => {
                if (event.target.closest('.remove-item') && list.querySelectorAll('[data-item-row]').length > 1) {
                    event.target.closest('[data-item-row]').remove();
                    recalculate();
                    applyTemplate();
                }
            });

            const workspace = document.getElementById('invoice-workspace');
            const formTab = document.getElementById('editor-tab-form');
            const previewTab = document.getElementById('editor-tab-preview');
            const selectView = (view) => {
                workspace.dataset.mobileView = view;
                const showPreview = view === 'preview';
                formTab.setAttribute('aria-selected', String(!showPreview));
                previewTab.setAttribute('aria-selected', String(showPreview));
                formTab.classList.toggle('is-active', !showPreview);
                previewTab.classList.toggle('is-active', showPreview);
            };
            document.querySelector('[data-preview-step]').addEventListener('click', () => {
                if (window.matchMedia('(max-width: 1279px)').matches) {
                    selectView('preview');
                }
            });
            formTab.addEventListener('click', () => selectView('form'));
            previewTab.addEventListener('click', () => selectView('preview'));
            document.querySelector('.preview-back-button').addEventListener('click', () => selectView('form'));
            document.getElementById('print-invoice-preview').addEventListener('click', () => window.print());

            recalculate();
        })();
    </script>
@endsection
