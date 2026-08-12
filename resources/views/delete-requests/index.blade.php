<x-app-layout>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

<main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg overflow-hidden">
    <x-app.navbar />

    <div class="dash-wrap">

        <!-- HEADER -->
        <div class="dash-header">
            <div class="dash-brand">
                <div class="dash-greeting">
                    <div class="greeting-avatar">
                        <svg viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:26px;height:26px;">
                            <path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                        </svg>
                    </div>
                    <div class="greeting-text">
                        <span class="greeting-hello">Permintaan Hapus Data</span>
                        <span class="greeting-role">Daftar permintaan hapus yang menunggu persetujuan</span>
                    </div>
                </div>
            </div>

            <div class="dash-actions">
                <a href="{{ route('dashboard') }}" class="btn-icon-nav" title="Home">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7"/><path d="M9 22V12h6v10"/><path d="M21 22H3V9"/></svg>
                    <span>Home</span>
                </a>
                <a href="javascript:history.back()" class="btn-icon-nav" title="Back">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                    <span>Back</span>
                </a>
            </div>
        </div>

        <!-- PANEL -->
        <div class="panel table-panel">

            @if(session('success'))
                <div class="dr-alert dr-alert-success">{{ session('success') }}</div>
            @endif

            @if($requests->isEmpty())
                <p class="text-center text-muted py-4">Tidak ada permintaan hapus yang menunggu persetujuan.</p>
            @endif

            @foreach($requests as $req)
                <div class="dr-card">
                    <div class="dr-card-left">
                        <div class="dr-card-icon">
                            <i class="bi bi-trash-fill"></i>
                        </div>
                        <div>
                            <div class="dr-card-title">{{ $req->modelLabel() }}</div>
                            <div class="dr-meta">
                                Diajukan oleh {{ $req->requestedBy->name ?? $req->requestedBy->username }}
                                · {{ $req->created_at->diffForHumans() }}
                            </div>
                        </div>
                    </div>
                    <div class="dr-actions">
                        <form action="{{ route('delete-requests.approve', $req->id) }}" method="POST">
                            @csrf
                            <button class="btn-pill btn-pill-red" onclick="return confirm('Yakin setujui hapus data ini? Data tidak bisa dikembalikan.')">
                                <i class="bi bi-check-lg"></i> Setujui &amp; Hapus
                            </button>
                        </form>
                        <form action="{{ route('delete-requests.reject', $req->id) }}" method="POST">
                            @csrf
                            <button class="btn-pill btn-pill-outline">
                                <i class="bi bi-x-lg"></i> Tolak
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach

        </div>
    </div>

    <x-app.footer />
</main>

<style>
    :root{
        --bg: #FAFAFA; --surface: #FFFFFF; --border: #ECECEC;
        --red: #E11D2E; --red-dark: #B0121F; --red-light: #FBD3D9;
        --green: #1FA97A; --green-light: #DFF5EC;
        --blue: #2F6FE4; --blue-light: #E6EEFF;
        --purple: #7C5CE0; --purple-light: #ECE6FB;
        --orange: #E8821A; --orange-light: #FCEBD7;
        --text: #17181A; --muted: #8A8F98;
        --shadow: 0 1px 2px rgba(16,16,16,0.04), 0 8px 24px rgba(16,16,16,0.04);
    }
    html, body, main { width:100%; overflow-x:hidden; }
    .main-content{ background:var(--bg) !important; }
    .dash-wrap{ max-width:1420px; margin:0 auto; padding:34px 32px 70px; font-family:'Inter', sans-serif; color:var(--text); }

    .dash-header{ display:flex; align-items:center; justify-content:space-between; margin-bottom:24px; flex-wrap:wrap; gap:16px; }
    .dash-brand{ display:flex; align-items:center; gap:14px; }
    .dash-greeting{ display:flex; align-items:center; gap:14px; }
    .greeting-avatar{ width:52px; height:52px; border-radius:16px; background:var(--red); color:#fff; display:flex; align-items:center; justify-content:center; flex-shrink:0; box-shadow:0 4px 10px rgba(225,29,46,0.25); }
    .greeting-text{ display:flex; flex-direction:column; line-height:1.3; }
    .greeting-hello{ font-family:'Space Grotesk', sans-serif; font-weight:700; font-size:22px; color:var(--text); letter-spacing:-0.4px; }
    .greeting-role{ font-size:13.5px; color:var(--muted); }
    .dash-actions{ display:flex; align-items:center; gap:12px; }

    .btn-icon-nav{ display:flex; align-items:center; gap:8px; background:var(--surface); border:1px solid var(--border); padding:12px 20px; border-radius:999px; font-size:14px; font-weight:600; color:var(--text); text-decoration:none; cursor:pointer; box-shadow:var(--shadow); transition:.15s ease; }
    .btn-icon-nav svg{ width:16px; height:16px; stroke:var(--red); }
    .btn-icon-nav:hover{ background:var(--red-light); border-color:var(--red); color:var(--red-dark); }
    .btn-icon-nav:hover svg{ stroke:var(--red-dark); }

    .panel{ background:var(--surface); border:1px solid var(--border); border-radius:22px; box-shadow:var(--shadow); }
    .table-panel{ padding:26px; }

    .dr-alert{ padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13.5px; }
    .dr-alert-success{ background:var(--green-light); color:#12692E; }

    .dr-card{
        display:flex; align-items:center; justify-content:space-between;
        gap:16px; flex-wrap:wrap;
        padding:16px 4px;
        border-bottom:1px solid var(--border);
    }
    .dr-card:last-child{ border-bottom:none; }

    .dr-card-left{ display:flex; align-items:center; gap:14px; min-width:0; }
    .dr-card-icon{
        width:38px; height:38px; border-radius:50%;
        background:var(--red); color:#fff;
        display:flex; align-items:center; justify-content:center;
        flex-shrink:0; font-size:14px;
    }
    .dr-card-title{ font-weight:700; font-family:'Space Grotesk', sans-serif; font-size:14.5px; }
    .dr-meta{ font-size:12.5px; color:var(--muted); margin-top:3px; }

    .dr-actions{ display:flex; align-items:center; gap:10px; flex-wrap:wrap; }

    .btn-pill{ display:inline-flex; align-items:center; gap:7px; padding:10px 20px; border-radius:999px; font-size:13.5px; font-weight:600; border:none; cursor:pointer; text-decoration:none; transition:.15s ease; white-space:nowrap; }
    .btn-pill-red{ background:var(--red); color:#fff; box-shadow:0 6px 16px rgba(225,29,46,0.25); }
    .btn-pill-red:hover{ background:var(--red-dark); color:#fff; }
    .btn-pill-outline{ background:var(--surface); color:var(--text); border:1px solid var(--border); box-shadow:var(--shadow); }
    .btn-pill-outline:hover{ background:var(--red-light); border-color:var(--red); color:var(--red-dark); }

    @media (max-width: 640px){
        .greeting-hello{ font-size:18px; }
        .btn-icon-nav span{ display:none; }
        .btn-icon-nav{ padding:12px; }
        .dr-card{ flex-direction:column; align-items:flex-start; }
        .dr-actions{ width:100%; }
        .dr-actions form{ flex:1; }
        .dr-actions button{ width:100%; justify-content:center; }
    }
</style>
</x-app-layout>