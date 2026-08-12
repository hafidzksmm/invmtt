{{--
    ============================================================
    🌗 THEME INIT — taruh file ini di:
       resources/views/partials/theme-init.blade.php
    lalu include di <head> layouts/app.blade.php PALING ATAS,
    sebelum <link rel="stylesheet"> lain, dengan:
       @include('partials.theme-init')
    ============================================================
--}}

{{-- 1) SCRIPT INI HARUS INLINE & PALING AWAL DI <head>,
       supaya tema langsung kepasang SEBELUM halaman sempat
       digambar (mencegah "flash" putih sekilas saat reload). --}}
<script>
    (function () {
        var saved = null;
        try { saved = localStorage.getItem('invmtt_theme'); } catch (e) {}
        var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
        var isDark = saved ? saved === 'dark' : prefersDark;
        if (isDark) document.documentElement.setAttribute('data-theme', 'dark');
    })();
</script>

{{-- 2) VARIABEL WARNA GLOBAL — dipakai semua halaman. --}}
<style>
    :root{
        --bg: #FAFAFA;
        --surface: #FFFFFF;
        --border: #ECECEC;
        --red: #E11D2E;
        --red-dark: #B0121F;
        --red-light: #FBD3D9;
        --text: #17181A;
        --muted: #8A8F98;
        --shadow: 0 1px 2px rgba(16,16,16,0.04), 0 8px 24px rgba(16,16,16,0.04);
    }
    html[data-theme="dark"]{
        --bg: #121316;
        --surface: #1C1D21;
        --border: #2E2F34;
        --red: #FF4D5E;
        --red-dark: #FF7986;
        --red-light: #3A1E22;
        --text: #F2F2F3;
        --muted: #9A9DA6;
        --shadow: 0 1px 2px rgba(0,0,0,0.3), 0 8px 24px rgba(0,0,0,0.35);
    }

    /* Terapkan ke elemen paling dasar supaya semua halaman ikut berubah
       walau CSS spesifik halaman belum di-refactor pakai var(). */
    html, body{
        background:var(--bg);
        color:var(--text);
        transition:background-color .25s ease, color .25s ease;
    }

    /* ============================================================
       ⬇️ FIX: WRAPPER/CONTAINER YANG MASIH PUTIH
       ============================================================ */
    html[data-theme="dark"],
    html[data-theme="dark"] body,
    html[data-theme="dark"] .main-content,
    html[data-theme="dark"] .container-fluid,
    html[data-theme="dark"] .wrapper,
    html[data-theme="dark"] #app,
    html[data-theme="dark"] .g-sidenav-show{
        background-color: var(--bg) !important;
        color: var(--text) !important;
    }

    /* ============================================================
       ⬇️ FIX: BOOTSTRAP & KOMPONEN UMUM (card, modal, dropdown, table)
       ============================================================ */
    html[data-theme="dark"] .card,
    html[data-theme="dark"] .modal-content,
    html[data-theme="dark"] .dropdown-menu,
    html[data-theme="dark"] .list-group-item{
        background-color: var(--surface) !important;
        border-color: var(--border) !important;
        color: var(--text) !important;
    }

    html[data-theme="dark"] .dropdown-item{
        color: var(--text) !important;
    }
    html[data-theme="dark"] .dropdown-item:hover{
        background-color: var(--bg) !important;
    }

    /* ============================================================
       ⬇️ FIX: HEADER JUDUL HALAMAN
       (Training Certification / Manajemen DO & BAST)
       ============================================================ */
    html[data-theme="dark"] .greeting-hello,
    html[data-theme="dark"] .greeting-hello *{
        color: var(--text) !important;
    }
    html[data-theme="dark"] .greeting-role{
        color: var(--muted) !important;
    }

    /* ============================================================
       ⬇️ FIX: JUDUL KOLOM TABEL (thead) — termasuk sel rowspan & bg-gray-100
       ============================================================ */
    html[data-theme="dark"] thead.bg-gray-100,
    html[data-theme="dark"] .bg-gray-100,
    html[data-theme="dark"] .table-scroll-wrap thead tr:first-child th,
    html[data-theme="dark"] .table-scroll-wrap thead tr:nth-child(2) th,
    html[data-theme="dark"] .table-scroll-wrap thead th[rowspan]{
        background: var(--surface) !important;
        color: var(--text) !important;
    }

    /* body tabel juga ikut, biar teks angka/isi kolom kebaca */
    html[data-theme="dark"] .table > :not(caption) > * > *{
        color: var(--text) !important;
        background-color: var(--surface) !important;
    }
    html[data-theme="dark"] .table-hover tbody tr:hover{
        background-color: rgba(255,255,255,0.04) !important;
        color: var(--text) !important;
    }

    /* ============================================================
       ⬇️ FIX: KHUSUS training.blade (provider & sertifikat grid)
       ============================================================ */
    html[data-theme="dark"] .provider-card,
    html[data-theme="dark"] .cert-card,
    html[data-theme="dark"] .app-toast{
        background: var(--surface) !important;
        border-color: var(--border) !important;
    }
    html[data-theme="dark"] .provider-logo-wrap,
    html[data-theme="dark"] .cert-thumb{
        background: #2A2B30 !important;
    }
    html[data-theme="dark"] .tool-btn{
        background: var(--surface) !important;
        color: var(--text) !important;
    }
    html[data-theme="dark"] .provider-name,
    html[data-theme="dark"] .cert-title{
        color: var(--text) !important;
    }
    html[data-theme="dark"] .provider-count,
    html[data-theme="dark"] .cert-date{
        color: var(--muted) !important;
    }

    /* ============================================================
       ⬇️ FIX: KHUSUS do.blade (lightbox)
       ============================================================ */
    html[data-theme="dark"] .lightbox-content{
        background: #0a0b0f !important;
    }

    /* ============================================================
       ⬇️ FIX: FORM ELEMENT (input, select) biar gak putih terang
       ============================================================ */
    html[data-theme="dark"] .form-control,
    html[data-theme="dark"] .form-select{
        background-color: var(--surface) !important;
        border-color: var(--border) !important;
        color: var(--text) !important;
    }
    html[data-theme="dark"] .form-control::placeholder{
        color: var(--muted) !important;
    }
</style>