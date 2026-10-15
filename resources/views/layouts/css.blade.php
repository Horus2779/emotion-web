<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.0.12/index.css" integrity="sha256-tXJfXfp6Ewt1ilPzLDtQnJV4hclT9XuaZUKyUvmyr+Q=" crossorigin="anonymous" media="print" onload="this.media='all'"/>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.11.0/styles/overlayscrollbars.min.css" crossorigin="anonymous"/>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" crossorigin="anonymous"/>
<link rel="stylesheet" href="{{ asset('adminlte/css/adminlte.css') }}" />

{{-- Livewire 4 --}}
@livewireStyles

<style>
    /* ── Upload zone ─────────────────────────────────────────────── */
    .upload-zone {
        border: 2px dashed #495057;
        border-radius: 12px;
        padding: 2.5rem 1.5rem;
        text-align: center;
        cursor: pointer;
        transition: border-color 0.2s, background 0.2s;
        background: rgba(0,0,0,.03);
    }
    .upload-zone:hover,
    .upload-zone.dragover {
        border-color: #0d6efd;
        background: rgba(13,110,253,.06);
    }
    .upload-zone input[type="file"] {
        display: none;
    }

    /* ── Emotion badge ───────────────────────────────────────────── */
    .emotion-badge {
        width: 120px;
        height: 120px;
        border-radius: 50%;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
        font-weight: 700;
        color: #fff;
        text-shadow: 0 1px 3px rgba(0,0,0,.35);
        box-shadow: 0 4px 16px rgba(0,0,0,.18);
        flex-shrink: 0;
    }

    /* ── API status dots ─────────────────────────────────────────── */
    .status-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        display: inline-block;
        margin-right: 5px;
    }
    .dot-ok   { background: #198754; }
    .dot-warn { background: #ffc107; }
    .dot-off  { background: #dc3545; }

    /* ── Distribution bars (below chart) ────────────────────────── */
    .emo-bar-label { font-size: .82rem; }
    .emo-bar-pct   { font-size: .82rem; font-weight: 600; min-width: 40px; text-align:right; }
</style>
