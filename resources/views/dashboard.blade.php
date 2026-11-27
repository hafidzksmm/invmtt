<x-app-layout>
    @php
        $currentYear = now()->year;
        $years = [
            $currentYear,
            $currentYear - 1,
            $currentYear - 2,
        ];
        $totalItems = (int) $countProjek + (int) $countInventaris + (int) $countAssetjual + (int) $countDocumentation;
        $pendingDeleteCount = auth()->user()->isDeleteApprover() ? auth()->user()->pendingDeleteRequestsCount() : 0;
    @endphp

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet">

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg overflow-hidden">
        <x-app.navbar />

        <!-- 📊 DASHBOARD WRAPPER -->
        <div class="dash-wrap">

            <!-- HEADER -->
            <div class="dash-header">
                <div class="dash-brand">
                    <!-- 👋 GREETING USER + DROPDOWN -->
                    <div class="dash-greeting" id="greetingDropdownWrap">
                        <button type="button" class="greeting-trigger" id="greetingTrigger"
                            onclick="toggleGreetingDropdown(event)">
                            <div class="greeting-avatar">
                                {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                            </div>
                            <div class="greeting-text">
                                <span class="greeting-hello">Hallo, {{ auth()->user()->name ?? 'User' }}</span>
                                <span class="greeting-role">{{ ucfirst(auth()->user()->role ?? 'User') }}</span>
                            </div>
                            <svg class="greeting-chevron" viewBox="0 0 24 24" fill="none" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="6 9 12 15 18 9" />
                            </svg>
                        </button>

                        <!-- DROPDOWN MENU: UBAH PASSWORD + LOG OUT -->
                        <div class="greeting-dropdown" id="greetingDropdown">
                            <button type="button" class="dropdown-item" onclick="openChangePasswordModal()">
                                <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                                </svg>
                                <span>Ubah Password</span>
                            </button>

                            <form method="POST" action="{{ route('logout') }}" style="width:100%; margin:0;">
                                @csrf
                                <button type="submit" class="dropdown-item" style="width:100%;">
                                    <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                                        <polyline points="16 17 21 12 16 7" />
                                        <line x1="21" y1="12" x2="9" y2="12" />
                                    </svg>
                                    <span>Log out</span>
                                </button>
                            </form>

                            {{-- 🌗 DARK MODE / LIGHT MODE --}}
                            <button type="button" class="dropdown-item" id="themeToggleBtn" onclick="toggleTheme()">
                                <svg id="themeIconMoon" viewBox="0 0 24 24" fill="none" stroke-width="2"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z" />
                                </svg>
                                <svg id="themeIconSun" viewBox="0 0 24 24" fill="none" stroke-width="2"
                                    stroke-linecap="round" stroke-linejoin="round" style="display:none;">
                                    <circle cx="12" cy="12" r="4" />
                                    <path d="M12 2v2" />
                                    <path d="M12 20v2" />
                                    <path d="m4.93 4.93 1.41 1.41" />
                                    <path d="m17.66 17.66 1.41 1.41" />
                                    <path d="M2 12h2" />
                                    <path d="M20 12h2" />
                                    <path d="m6.34 17.66-1.41 1.41" />
                                    <path d="m19.07 4.93-1.41 1.41" />
                                </svg>
                                <span id="themeLabel">Mode Gelap</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- 🔺 URUTAN: NOTIFIKASI → ACTIVITY LOG → REGISTER USER -->
                <div class="dash-actions">
                    {{-- 👤 REGISTER USER — superadmin only --}}
                    @if (auth()->user()->role === 'superadmin')
                        <a href="{{ route('users.register') }}" class="btn-register-user">
                            <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                <circle cx="9" cy="7" r="4" />
                                <line x1="19" y1="8" x2="19" y2="14" />
                                <line x1="22" y1="11" x2="16" y2="11" />
                            </svg>
                            <span>Register User</span>
                        </a>
                    @endif
                    {{-- 🔔 NOTIFIKASI (dulu "Delete Requests") — hanya untuk andi, ridhon, superadmin --}}

                    {{-- 🕘 ACTIVITY LOG — superadmin only --}}
                    @if (auth()->user()->role === 'superadmin')
                        <a href="{{ route('activity-log') }}" class="btn-logout" style="text-decoration:none;">
                            <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round">
                                <path d="M3 3v5h5" />
                                <path d="M3.05 13A9 9 0 1 0 6 5.3" />
                                <polyline points="12 7 12 12 16 14" />
                            </svg>
                            <span>Activity Log</span>
                        </a>
                    @endif
                    @if (auth()->user()->isDeleteApprover())
                        @php $pendingDeleteCount = auth()->user()->pendingDeleteRequestsCount(); @endphp
                        <a href="{{ route('delete-requests.index') }}" class="btn-logout"
                            style="text-decoration:none; position:relative;">
                            <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round">
                                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" />
                                <path d="M13.73 21a2 2 0 0 1-3.46 0" />
                            </svg>
                            <span>Notifikasi</span>
                            @if($pendingDeleteCount > 0)
                                <span style="
                                        position:absolute; top:-6px; right:-6px;
                                        background:#E11D2E; color:#fff;
                                        font-size:11px; font-weight:700;
                                        min-width:18px; height:18px; border-radius:999px;
                                        display:flex; align-items:center; justify-content:center;
                                        padding:0 4px;
                                        box-shadow:0 2px 6px rgba(225,29,46,0.4);
                                    ">{{ $pendingDeleteCount }}</span>
                            @endif
                        </a>
                    @endif

                    {{-- 🤖 Tanya MTT --}}
                    <button type="button" class="btn-logout" id="aiFab" onclick="toggleAiPanel()">
                        <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"
                            stroke-linejoin="round">
                            <path
                                d="M12 2a4 4 0 0 1 4 4v1h1a3 3 0 0 1 3 3v1a3 3 0 0 1-2 2.83V17a3 3 0 0 1-3 3h-1v1a2 2 0 0 1-4 0v-1H9a3 3 0 0 1-3-3v-3.17A3 3 0 0 1 4 11v-1a3 3 0 0 1 3-3h1V6a4 4 0 0 1 4-4z" />
                            <circle cx="9" cy="12" r="1" />
                            <circle cx="15" cy="12" r="1" />
                        </svg>
                        <span>Tanya MTT</span>
                    </button>

                </div>
            </div>

            <!-- CENTER: CHART + LOGO -->
            <div class="panel center-panel">
                <div class="chart-wrap">
                    <div class="chart-center">
                        <img id="dashLogo" src="{{ asset('assets/img/logo.png') }}"
                            data-logo-light="{{ asset('assets/img/logo.png') }}"
                            data-logo-dark="{{ asset('assets/img/logo-white.png') }}" alt="Logo" class="dash-logo">
                    </div>
                </div>

                <!-- ICON ROW — HORIZONTAL, TANPA JUDUL SECTION -->
                <div class="icon-row">

                    @if (in_array(auth()->user()->role, ['admin', 'superadmin', 'user']))
                        <div class="icon-col" onclick="window.location.href='{{ route('view-ws') }}'">
                            <div class="icon-tile tile-workshop" style="background-color: #dc3545;">
                                <svg viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <path d="M3 21h18" />
                                    <path d="M5 21V7l8-4v18" />
                                    <path d="M19 21V11l-6-4" />
                                    <line x1="9" y1="9" x2="9" y2="9.01" />
                                    <line x1="9" y1="13" x2="9" y2="13.01" />
                                </svg>
                            </div>
                            <span class="icon-label">Workshop</span>
                        </div>
                    @endif

                    @if (in_array(auth()->user()->role, ['admin', 'superadmin', 'user']))
                        <div class="icon-col" onclick="window.location.href='{{ route('view-projek') }}'">
                            <div class="icon-tile tile-project" style="background-color: #dc3545;">
                                <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <path
                                        d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z" />
                                    <polyline points="3.27 6.96 12 12.01 20.73 6.96" />
                                    <line x1="12" y1="22.08" x2="12" y2="12" />
                                </svg>
                            </div>
                            <span class="icon-label">Project</span>
                        </div>
                    @endif

                    @if (in_array(auth()->user()->role, ['admin', 'superadmin']))
                        <div class="icon-col" onclick="window.location.href='{{ route('view-aset') }}'">
                            <div class="icon-tile tile-asset" style="background-color: #dc3545;">
                                <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                                    <polyline points="14 2 14 8 20 8" />
                                    <line x1="9" y1="15" x2="15" y2="15" />
                                    <line x1="9" y1="11" x2="15" y2="11" />
                                </svg>
                            </div>
                            <span class="icon-label">Selling Assets</span>
                        </div>
                    @endif

                    @if (in_array(auth()->user()->role, ['admin', 'superadmin', 'user']))
                        <div class="icon-col" onclick="openYearModal()">
                            <div class="icon-tile tile-files" style="background-color: #dc3545;">
                                <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z" />
                                </svg>
                            </div>
                            <span class="icon-label">Project Files</span>
                        </div>
                    @endif
                    <div class="icon-col" onclick="window.location.href='{{ route('view-training-certification') }}'">
                        <div class="icon-tile tile-activity" style="background-color: #dc3545;">
                            <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round">
                                <path d="M3 3v18h18" />
                                <path d="M18 17V9" />
                                <path d="M13 17V5" />
                                <path d="M8 17v-3" />
                            </svg>
                        </div>
                        <span class="icon-label">Training <br>Certification</span>
                    </div>

                    <div class="icon-col" onclick="window.open('http://monitoring.mttech.co.id:8080/', '_blank')">
                        <div class="icon-tile tile-company" style="background-color: #dc3545;">
                            <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10" />
                                <line x1="2" y1="12" x2="22" y2="12" />
                                <path
                                    d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z" />
                            </svg>
                        </div>
                        <span class="icon-label">IP <br>Monitoring</span>
                    </div>

                </div>
            </div>
        </div>

        <x-app.footer />
    </main>

    <!-- YEAR SELECT MODAL -->
    <div id="yearModal" class="year-modal" onclick="if(event.target === this) closeYearModal()">
        <div class="year-modal-box">
            <h5 class="year-modal-title">Pilih Tahun</h5>
            <div class="year-modal-options">
                @foreach ($years as $year)
                    <a href="{{ route('view-do', $year) }}" class="year-pill">{{ $year }}</a>
                @endforeach
            </div>
        </div>
    </div>
    <!-- 🚧 UNDER CONSTRUCTION MODAL -->
    <div id="underConstructionModal" class="year-modal">
        <div class="year-modal-box">
            <div
                style="width:56px;height:56px;border-radius:50%;background:var(--red-light);display:flex;align-items:center;justify-content:center;margin:0 auto;">
                <svg viewBox="0 0 24 24" fill="none" stroke="#B0121F" stroke-width="2" stroke-linecap="round"
                    stroke-linejoin="round" style="width:28px;height:28px;">
                    <path d="M12 9v4" />
                    <path d="M12 17h.01" />
                    <path
                        d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
                </svg>
            </div>
            <h5 class="year-modal-title">This page is under construction</h5>
            <p style="font-size:13.5px;color:var(--muted);margin:-6px 0 0;">Fitur Training Certification sedang dalam
                pengembangan.</p>
            <button onclick="closeUnderConstructionModal()" class="year-cancel"
                style="background:var(--red);color:#fff;padding:10px 22px;border-radius:999px;font-weight:600;">
                Tutup
            </button>
        </div>
    </div>

    <!-- 🔑 CHANGE PASSWORD MODAL -->
    <div id="changePasswordModal" class="year-modal">
        <div class="year-modal-box" style="text-align:left; min-width:320px;">
            <div style="display:flex; align-items:center; justify-content:space-between; width:100%;">
                <h5 class="year-modal-title" style="margin:0;">Ubah Password</h5>
                <button type="button" onclick="closeChangePasswordModal()"
                    style="background:none;border:none;cursor:pointer;color:var(--muted);font-size:20px;line-height:1;padding:0;">&times;</button>
            </div>

            <form method="POST" action="{{ route('password.change') }}"
                style="width:100%; display:flex; flex-direction:column; gap:14px;">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="cp-label">Password Saat Ini</label>
                    <input type="password" id="current_password" name="current_password" class="cp-input" required
                        autocomplete="current-password">
                </div>

                <div>
                    <label for="new_password" class="cp-label">Password Baru</label>
                    <input type="password" id="new_password" name="new_password" class="cp-input" required minlength="8"
                        autocomplete="new-password">
                </div>

                <div>
                    <label for="new_password_confirmation" class="cp-label">Konfirmasi Password Baru</label>
                    <input type="password" id="new_password_confirmation" name="new_password_confirmation"
                        class="cp-input" required minlength="8" autocomplete="new-password">
                </div>

                @if ($errors->any())
                    <div
                        style="background:var(--red-light); color:var(--red-dark); padding:10px 14px; border-radius:10px; font-size:12.5px;">
                        <ul style="margin:0; padding-left:16px;">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div style="display:flex; gap:10px; justify-content:flex-end; margin-top:4px;">
                    <button type="button" onclick="closeChangePasswordModal()"
                        class="btn-pill-outline-modal">Batal</button>
                    <button type="submit" class="btn-pill-red-modal">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ================================================= -->
    <!-- 🤖 FITUR BARU: Tanya MTT — PANEL CHAT               -->
    <!-- (tombol pemicu sudah dipindah ke dash-actions)     -->
    <!-- ================================================= -->

    <!-- CHAT PANEL -->
    <div class="ai-panel" id="aiPanel">
        <div class="ai-panel-header">
            <div class="ai-panel-avatar">
                <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path
                        d="M12 2a4 4 0 0 1 4 4v1h1a3 3 0 0 1 3 3v1a3 3 0 0 1-2 2.83V17a3 3 0 0 1-3 3h-1v1a2 2 0 0 1-4 0v-1H9a3 3 0 0 1-3-3v-3.17A3 3 0 0 1 4 11v-1a3 3 0 0 1 3-3h1V6a4 4 0 0 1 4-4z" />
                    <circle cx="9" cy="12" r="1" />
                    <circle cx="15" cy="12" r="1" />
                </svg>
            </div>
            <div>
                <div class="ai-panel-title">Asisten AI</div>
                <div class="ai-panel-status"><span class="dot"></span> Online — siap bantu</div>
            </div>
            <button class="ai-panel-close" onclick="closeAiPanel()" type="button">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                    stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </div>

        <div class="ai-panel-body" id="aiBody">
            <div class="ai-msg bot">
                <div class="ai-msg-avatar">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round">
                        <path
                            d="M12 2a4 4 0 0 1 4 4v1h1a3 3 0 0 1 3 3v1a3 3 0 0 1-2 2.83V17a3 3 0 0 1-3 3h-1v1a2 2 0 0 1-4 0v-1H9a3 3 0 0 1-3-3v-3.17A3 3 0 0 1 4 11v-1a3 3 0 0 1 3-3h1V6a4 4 0 0 1 4-4z" />
                    </svg>
                </div>
                <div>
                    <div class="ai-bubble">Halo 👋 Aku asisten AI dashboard invmtt. Aku bisa bantu cari data inventory,
                        status project, atau jelasin fitur di sistem ini. Mau tanya apa?</div>
                    <div class="ai-suggestions">
                        <button class="ai-suggestion-btn" onclick="sendSuggestion(this)" type="button">Berapa jumlah
                            item workshop bulan ini?</button>
                        <button class="ai-suggestion-btn" onclick="sendSuggestion(this)" type="button">Apa merk mobil
                            MTT?</button>
                        <button class="ai-suggestion-btn" onclick="sendSuggestion(this)" type="button">Berapa jumlah
                            Kabel UTP?</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="ai-panel-footer">
            <textarea class="ai-input" id="aiInput" rows="1" placeholder="Tulis pertanyaan..."
                onkeydown="handleAiKeydown(event)" oninput="autoGrow(this)"></textarea>
            <button class="ai-send-btn" id="aiSendBtn" onclick="sendAiMessage()" type="button">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                    stroke-linejoin="round">
                    <line x1="22" y1="2" x2="11" y2="13" />
                    <polygon points="22 2 15 22 11 13 2 9 22 2" />
                </svg>
            </button>
        </div>
    </div>

    <!-- 📦 CHART.JS -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const ctx = document.getElementById('inventoryChart');
            if (!ctx) return;

            const chartCtx = ctx.getContext('2d');

            const labels = ['Inventory Project', 'Inventory Workshop', 'Asset Jual', 'Documentation'];
            const dataValues = [{{ $countProjek }}, {{ $countInventaris }}, {{ $countAssetjual }}, {{ $countDocumentation }}];
            const colors = ['#E11D2E', '#F1637A', '#FBD3D9', '#A8D5FF'];
            const labelTextColors = ['#FFFFFF', '#FFFFFF', '#7A1420', '#1A5299'];

            const isPrivileged = {{ in_array(auth()->user()->role, ['admin', 'superadmin']) ? 'true' : 'false' }};

            const chart = new Chart(chartCtx, {
                type: 'doughnut',
                data: {
                    labels: labels,
                    datasets: [{
                        data: dataValues,
                        backgroundColor: colors,
                        borderColor: '#FFFFFF',
                        borderWidth: 5,
                        borderRadius: 14,
                        hoverOffset: 10,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '68%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            enabled: true,
                            callbacks: {
                                label: function (context) {
                                    return context.chart.data.labels[context.dataIndex];
                                }
                            },
                            backgroundColor: '#17181A',
                            titleColor: '#fff',
                            bodyColor: '#fff',
                            titleFont: { size: 13, weight: 'bold' },
                            bodyFont: { size: 12 },
                            padding: 10,
                            cornerRadius: 8
                        }
                    },
                    onClick: (event, elements) => {
                        if (!elements.length) return;
                        const index = elements[0].index;
                        if (!isPrivileged) return;

                        if (index === 0) {
                            window.location.href = "{{ route('view-projek') }}";
                        } else if (index === 1) {
                            window.location.href = "{{ route('view-ws') }}";
                        } else if (index === 2) {
                            window.location.href = "{{ route('view-aset') }}";
                        } else if (index === 3) {
                            openYearModal();
                        }
                    },
                    onHover: (event, elements) => {
                        const canvas = event.native ? event.native.target : event.target;
                        const clickable = elements.length && isPrivileged;
                        canvas.style.cursor = clickable ? 'pointer' : 'default';
                    }
                },
                plugins: [{
                    id: 'valueLabels',
                    afterDraw(chart) {
                        const { ctx, data } = chart;
                        const meta = chart.getDatasetMeta(0);
                        ctx.save();
                        ctx.font = "700 22px 'Space Grotesk', sans-serif";
                        ctx.textAlign = 'center';
                        ctx.textBaseline = 'middle';
                        meta.data.forEach((element, index) => {
                            const pos = element.tooltipPosition();
                            const value = data.datasets[0].data[index];
                            ctx.fillStyle = labelTextColors[index] || '#fff';
                            ctx.fillText(value, pos.x, pos.y);
                        });
                        ctx.restore();
                    }
                }]
            });
        });

        function openYearModal() {
            document.getElementById('yearModal').style.display = 'flex';
        }

        function closeYearModal() {
            document.getElementById('yearModal').style.display = 'none';
        }

        function openUnderConstructionModal() {
            document.getElementById('underConstructionModal').style.display = 'flex';
        }

        function closeUnderConstructionModal() {
            document.getElementById('underConstructionModal').style.display = 'none';
        }

        function toggleGreetingDropdown(event) {
            event.stopPropagation();
            const dropdown = document.getElementById('greetingDropdown');
            const wrap = document.getElementById('greetingDropdownWrap');
            dropdown.classList.toggle('show');
            wrap.classList.toggle('open');
        }

        document.addEventListener('click', function (event) {
            const wrap = document.getElementById('greetingDropdownWrap');
            const dropdown = document.getElementById('greetingDropdown');
            if (wrap && !wrap.contains(event.target)) {
                dropdown.classList.remove('show');
                wrap.classList.remove('open');
            }
        });

        function openChangePasswordModal() {
            document.getElementById('greetingDropdown').classList.remove('show');
            document.getElementById('greetingDropdownWrap').classList.remove('open');
            document.getElementById('changePasswordModal').style.display = 'flex';
        }

        function closeChangePasswordModal() {
            document.getElementById('changePasswordModal').style.display = 'none';
        }

        /* ===================================================== */
        /* 🌗 FITUR BARU: DARK MODE / LIGHT MODE                   */
        /* ===================================================== */

        function applyTheme(isDark) {
            if (isDark) {
                document.documentElement.setAttribute('data-theme', 'dark');
            } else {
                document.documentElement.removeAttribute('data-theme');
            }
            const iconMoon = document.getElementById('themeIconMoon');
            const iconSun = document.getElementById('themeIconSun');
            const label = document.getElementById('themeLabel');
            if (iconMoon && iconSun && label) {
                iconMoon.style.display = isDark ? 'none' : '';
                iconSun.style.display = isDark ? '' : 'none';
                label.textContent = isDark ? 'Mode Terang' : 'Mode Gelap';
            }

            const logo = document.getElementById('dashLogo');
            if (logo) {
                const target = isDark ? logo.getAttribute('data-logo-dark') : logo.getAttribute('data-logo-light');
                if (target && logo.getAttribute('src') !== target) {
                    logo.setAttribute('src', target);
                }
            }
        }

        function toggleTheme() {
            const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
            const next = !isDark;
            applyTheme(next);
            try {
                localStorage.setItem('invmtt_theme', next ? 'dark' : 'light');
            } catch (e) { /* localStorage tidak tersedia, abaikan */ }
        }

        (function initTheme() {
            let saved = null;
            try {
                saved = localStorage.getItem('invmtt_theme');
            } catch (e) { /* localStorage tidak tersedia, abaikan */ }

            const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            const isDark = saved ? saved === 'dark' : prefersDark;
            applyTheme(isDark);
        })();

        document.addEventListener('DOMContentLoaded', function () {
            applyTheme(document.documentElement.getAttribute('data-theme') === 'dark');
        });


        /* ===================================================== */
        /* 🤖 FITUR BARU: Tanya MTT — LOGIC PANEL CHAT              */
        /* ===================================================== */

        function openAiPanel() {
            document.getElementById('aiPanel').classList.add('show');
            document.getElementById('aiFab').classList.add('active');
            document.getElementById('aiInput').focus();
        }
        function closeAiPanel() {
            document.getElementById('aiPanel').classList.remove('show');
            document.getElementById('aiFab').classList.remove('active');
        }
        function toggleAiPanel() {
            const panel = document.getElementById('aiPanel');
            if (panel.classList.contains('show')) {
                closeAiPanel();
            } else {
                openAiPanel();
            }
        }
        function autoGrow(el) {
            el.style.height = 'auto';
            el.style.height = Math.min(el.scrollHeight, 90) + 'px';
        }
        function handleAiKeydown(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendAiMessage();
            }
        }
        function sendSuggestion(btn) {
            const text = btn.textContent;
            pushUserMessage(text);
            callTanyaMttApi(text);
        }
        function sendAiMessage() {
            const input = document.getElementById('aiInput');
            const text = input.value.trim();
            if (!text) return;
            pushUserMessage(text);
            input.value = '';
            input.style.height = 'auto';
            callTanyaMttApi(text);
        }

        function pushUserMessage(text) {
            const body = document.getElementById('aiBody');
            const div = document.createElement('div');
            div.className = 'ai-msg user';
            div.innerHTML = `
        <div class="ai-msg-avatar">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
        </div>
        <div class="ai-bubble">${escapeHtmlAi(text)}</div>
    `;
            body.appendChild(div);
            body.scrollTop = body.scrollHeight;
        }

        function showTypingIndicator() {
            const body = document.getElementById('aiBody');
            const typing = document.createElement('div');
            typing.className = 'ai-msg bot';
            typing.id = 'typingIndicator';
            typing.innerHTML = `
        <div class="ai-msg-avatar">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a4 4 0 0 1 4 4v1h1a3 3 0 0 1 3 3v1a3 3 0 0 1-2 2.83V17a3 3 0 0 1-3 3h-1v1a2 2 0 0 1-4 0v-1H9a3 3 0 0 1-3-3v-3.17A3 3 0 0 1 4 11v-1a3 3 0 0 1 3-3h1V6a4 4 0 0 1 4-4z"/></svg>
        </div>
        <div class="ai-bubble ai-typing"><span></span><span></span><span></span></div>
    `;
            body.appendChild(typing);
            body.scrollTop = body.scrollHeight;
        }

        function pushBotMessage(text) {
            const body = document.getElementById('aiBody');
            const typingEl = document.getElementById('typingIndicator');
            if (typingEl) typingEl.remove();

            const reply = document.createElement('div');
            reply.className = 'ai-msg bot';
            reply.innerHTML = `
        <div class="ai-msg-avatar">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a4 4 0 0 1 4 4v1h1a3 3 0 0 1 3 3v1a3 3 0 0 1-2 2.83V17a3 3 0 0 1-3 3h-1v1a2 2 0 0 1-4 0v-1H9a3 3 0 0 1-3-3v-3.17A3 3 0 0 1 4 11v-1a3 3 0 0 1 3-3h1V6a4 4 0 0 1 4-4z"/></svg>
        </div>
        <div class="ai-bubble">${escapeHtmlAi(text)}</div>
    `;
            body.appendChild(reply);
            body.scrollTop = body.scrollHeight;
        }

        async function callTanyaMttApi(userText) {
            showTypingIndicator();

            const sendBtn = document.getElementById('aiSendBtn');
            sendBtn.disabled = true;

            try {
                const response = await fetch("{{ route('tanya-mtt.chat') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ message: userText })
                });

                if (!response.ok) {
                    pushBotMessage('Maaf, terjadi kesalahan di server (kode ' + response.status + ').');
                    return;
                }

                const data = await response.json();
                pushBotMessage(data.reply || 'Maaf, tidak ada respon dari AI.');
            } catch (err) {
                pushBotMessage('Maaf, gagal terhubung ke server. Cek koneksi internet kamu.');
            } finally {
                sendBtn.disabled = false;
            }
        }

        function escapeHtmlAi(str) {
            const div = document.createElement('div');
            div.textContent = str;
            return div.innerHTML;
        }
    </script>

    <!-- 🎨 STYLING — MINIMALIS PUTIH-MERAH -->
    <style>
        :root {
            --bg: #FAFAFA;
            --surface: #FFFFFF;
            --border: #ECECEC;
            --red: #E11D2E;
            --red-dark: #B0121F;
            --red-light: #FBD3D9;
            --text: #17181A;
            --muted: #8A8F98;
            --shadow: 0 1px 2px rgba(16, 16, 16, 0.04), 0 8px 24px rgba(16, 16, 16, 0.04);
        }

        /* ===================================================== */
        /* 🌗 FITUR BARU: PALET DARK MODE                          */
        /* ===================================================== */
        html[data-theme="dark"] {
            --bg: #121316;
            --surface: #1C1D21;
            --border: #2E2F34;
            --red: #FF4D5E;
            --red-dark: #FF7986;
            --red-light: #3A1E22;
            --text: #F2F2F3;
            --muted: #9A9DA6;
            --shadow: 0 1px 2px rgba(0, 0, 0, 0.3), 0 8px 24px rgba(0, 0, 0, 0.35);
        }

        html[data-theme="dark"] .cp-input {
            color-scheme: dark;
        }

        html[data-theme="dark"] .icon-tile::before {
            background: linear-gradient(180deg, rgba(0, 0, 0, 0.25), rgba(0, 0, 0, 0.6));
        }

        html[data-theme="dark"] .greeting-avatar,
        html[data-theme="dark"] .ai-panel-avatar,
        html[data-theme="dark"] .btn-register-user {
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.4);
        }

        #themeToggleBtn svg {
            width: 16px;
            height: 16px;
            stroke: var(--red);
            flex-shrink: 0;
        }

        html,
        body,
        main {
            width: 100%;
            overflow-x: hidden;
        }

        .main-content {
            background: var(--bg) !important;
            transition: background-color .25s ease;
        }

        body {
            transition: background-color .25s ease, color .25s ease;
        }

        .dash-wrap,
        .panel,
        .greeting-dropdown,
        .year-modal-box,
        .ai-panel,
        .btn-logout,
        .ai-bubble {
            transition: background-color .25s ease, border-color .25s ease, color .25s ease;
        }

        .dash-wrap {
            max-width: 1420px;
            margin: 0 auto;
            padding: 34px 32px 70px;
            font-family: 'Inter', sans-serif;
            color: var(--text);
        }

        .dash-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 32px;
            flex-wrap: wrap;
            gap: 16px;
        }

        .dash-brand {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .dash-greeting {
            position: relative;
            display: inline-block;
        }

        .greeting-trigger {
            display: flex;
            align-items: center;
            gap: 14px;
            background: none;
            border: none;
            padding: 6px 10px 6px 6px;
            border-radius: 16px;
            cursor: pointer;
            transition: .15s ease;
        }

        .greeting-trigger:hover {
            background: var(--red-light);
        }

        .dash-greeting.open .greeting-trigger {
            background: var(--red-light);
        }

        .greeting-avatar {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            background: var(--red);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 700;
            font-size: 19px;
            flex-shrink: 0;
            box-shadow: 0 4px 10px rgba(225, 29, 46, 0.25);
        }

        .greeting-text {
            display: flex;
            flex-direction: column;
            line-height: 1.3;
            text-align: left;
        }

        .greeting-hello {
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 700;
            font-size: 18px;
            color: var(--text);
        }

        .greeting-role {
            font-size: 13.5px;
            color: var(--muted);
            text-transform: capitalize;
        }

        .greeting-chevron {
            width: 16px;
            height: 16px;
            stroke: var(--muted);
            flex-shrink: 0;
            transition: transform .18s ease;
        }

        .dash-greeting.open .greeting-chevron {
            transform: rotate(180deg);
            stroke: var(--red-dark);
        }

        .greeting-dropdown {
            position: absolute;
            top: calc(100% + 8px);
            left: 0;
            min-width: 200px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            box-shadow: 0 12px 30px rgba(16, 16, 16, 0.12);
            padding: 6px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-6px);
            transition: .15s ease;
            z-index: 1000;
        }

        .greeting-dropdown.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .dropdown-item {
            width: 100%;
            display: flex;
            align-items: center;
            gap: 10px;
            background: none;
            border: none;
            padding: 10px 12px;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 600;
            color: var(--text);
            cursor: pointer;
            text-align: left;
            transition: .12s ease;
        }

        .dropdown-item:hover {
            background: var(--red-light);
            color: var(--red-dark);
        }

        .dropdown-item svg {
            width: 16px;
            height: 16px;
            stroke: var(--red);
            flex-shrink: 0;
        }

        .dash-brand-mark {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            background: var(--surface);
            border: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .dash-brand-mark img {
            width: 70%;
            height: 70%;
            object-fit: contain;
        }

        .dash-title {
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 700;
            font-size: 24px;
            letter-spacing: -0.4px;
            margin: 0;
        }

        .dash-subtitle {
            font-size: 12.5px;
            color: var(--muted);
        }

        .dash-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .btn-logout {
            display: flex;
            align-items: center;
            gap: 8px;
            background: var(--surface);
            border: 1px solid var(--border);
            padding: 12px 20px;
            border-radius: 999px;
            font-size: 13.5px;
            font-weight: 600;
            color: var(--text);
            cursor: pointer;
            box-shadow: var(--shadow);
            transition: .15s ease;
            white-space: nowrap;
        }

        .btn-logout:hover {
            background: var(--red-light);
            border-color: var(--red);
            color: var(--red-dark);
        }

        .btn-logout svg {
            width: 16px;
            height: 16px;
            stroke: var(--red);
            flex-shrink: 0;
        }

        .btn-register-user {
            display: flex;
            align-items: center;
            gap: 8px;
            background: var(--red);
            color: #fff;
            border: none;
            padding: 12px 20px;
            border-radius: 999px;
            font-size: 13.5px;
            font-weight: 700;
            font-family: 'Space Grotesk', sans-serif;
            text-decoration: none;
            cursor: pointer;
            box-shadow: 0 6px 16px rgba(225, 29, 46, 0.25);
            transition: .15s ease;
            white-space: nowrap;
        }

        .btn-register-user:hover {
            background: var(--red-dark);
            color: #fff;
        }

        .btn-register-user svg {
            width: 16px;
            height: 16px;
            stroke: #fff;
            flex-shrink: 0;
        }

        .stats-row {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }

        .stat-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 18px 20px;
            box-shadow: var(--shadow);
        }

        .stat-top {
            margin-bottom: 14px;
        }

        .stat-icon {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: var(--red-light);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .stat-icon svg {
            width: 17px;
            height: 17px;
            stroke: var(--red-dark);
        }

        .stat-value {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 26px;
            font-weight: 700;
            letter-spacing: -0.4px;
        }

        .stat-label {
            font-size: 12px;
            color: var(--muted);
            margin-top: 4px;
        }

        .panel {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 22px;
            box-shadow: var(--shadow);
        }

        .center-panel {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 48px 30px 40px;
        }

        .chart-wrap {
            position: relative;
            width: 100%;
            max-width: 220px;
            aspect-ratio: 1/1;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
        }

        .chart-center {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
        }

        .dash-logo {
            width: 100%;
            max-width: 180px;
            height: auto;
            object-fit: contain;
        }

        .legend {
            display: flex;
            flex-direction: column;
            gap: 10px;
            width: 100%;
            max-width: 250px;
            margin-bottom: 34px;
        }

        .legend-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12.5px;
        }

        .legend-left {
            display: flex;
            align-items: center;
            gap: 9px;
        }

        .dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            flex-shrink: 0;
        }

        .legend-value {
            font-weight: 700;
            font-family: 'Space Grotesk', sans-serif;
        }

        .icon-row {
            width: 100%;
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 34px;
            padding: 30px;
            border-top: 1px solid var(--border);
            background: url('{{ asset('assets/img/bgdashboard.jpg') }}') center center / cover no-repeat;
            border-radius: 20px;
            box-sizing: border-box;
        }

        .icon-col {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 14px;
            cursor: pointer;
        }

        .icon-tile {
            width: 84px;
            height: 84px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            background-size: cover;
            background-position: center;
            background-color: #F4F4F5;
            position: relative;
            transition: transform .18s ease, box-shadow .18s ease;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
        }

        .icon-tile::before {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: 22px;
            background: linear-gradient(180deg, rgba(17, 18, 20, 0.15), rgba(17, 18, 20, 0.45));
        }

        .icon-tile svg {
            position: relative;
            z-index: 1;
            width: 32px;
            height: 32px;
            stroke: #FFFFFF;
        }

        .icon-col:hover .icon-tile {
            transform: translateY(-3px) scale(1.04);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.12);
        }

        .icon-label {
            font-size: 14.5px;
            font-weight: 600;
            color: #17181A !important;
            text-align: center;
        }

        .tile-workshop {
            background-image: url('{{ asset('assets/img/tiles/workshop.jpg') }}');
        }

        .tile-project {
            background-image: url('{{ asset('assets/img/tiles/project.jpg') }}');
        }

        .tile-asset {
            background-image: url('{{ asset('assets/img/tiles/asset.jpg') }}');
        }

        .tile-files {
            background-image: url('{{ asset('assets/img/tiles/files.jpg') }}');
        }

        .tile-activity {
            background-image: url('{{ asset('assets/img/tiles/activity.jpg') }}');
        }

        .tile-company {
            background-image: url('{{ asset('assets/img/tiles/company.jpg') }}');
        }

        .year-modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(23, 24, 26, 0.45);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }

        .year-modal-box {
            background: var(--surface);
            padding: 26px 30px;
            border-radius: 20px;
            text-align: center;
            min-width: 300px;
            max-width: 100%;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.15);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 16px;
            border: 1px solid var(--border);
        }

        .year-modal-title {
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 700;
            color: var(--text);
            margin: 0;
        }

        .year-modal-options {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
        }

        .year-pill {
            display: inline-block;
            padding: 10px 18px;
            border-radius: 999px;
            background: var(--red);
            color: #fff;
            text-decoration: none;
            font-weight: 600;
            font-size: 13.5px;
            transition: .2s;
        }

        .year-pill:hover {
            background: var(--red-dark);
            color: #fff;
        }

        .year-cancel {
            margin-top: 4px;
            background: none;
            border: none;
            color: var(--muted);
            font-size: 13px;
            cursor: pointer;
        }

        .cp-label {
            display: block;
            font-size: 12.5px;
            font-weight: 600;
            color: var(--text);
            margin-bottom: 6px;
        }

        .cp-input {
            width: 100%;
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 10px 14px;
            font-size: 13.5px;
            background: var(--bg);
            color: var(--text);
            outline: none;
            transition: .15s ease;
            box-sizing: border-box;
        }

        .cp-input:focus {
            border-color: var(--red);
            background: var(--surface);
            box-shadow: 0 0 0 0.15rem rgba(225, 29, 46, 0.15);
        }

        .btn-pill-outline-modal {
            padding: 10px 20px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 600;
            background: var(--surface);
            color: var(--text);
            border: 1px solid var(--border);
            cursor: pointer;
            transition: .15s ease;
        }

        .btn-pill-outline-modal:hover {
            background: var(--red-light);
            border-color: var(--red);
            color: var(--red-dark);
        }

        .btn-pill-red-modal {
            padding: 10px 22px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 700;
            background: var(--red);
            color: #fff;
            border: none;
            cursor: pointer;
            box-shadow: 0 6px 16px rgba(225, 29, 46, 0.25);
            transition: .15s ease;
        }

        .btn-pill-red-modal:hover {
            background: var(--red-dark);
        }

        @media (max-width: 1100px) {
            .stats-row {
                grid-template-columns: repeat(3, 1fr);
            }

            .icon-tile {
                width: 92px;
                height: 92px;
            }

            .chart-wrap {
                max-width: 260px;
            }

            .dash-logo {
                max-width: 200px;
            }
        }

        @media (max-width: 640px) {
            .dash-wrap {
                padding: 20px 16px 50px;
            }

            .stats-row {
                grid-template-columns: repeat(2, 1fr);
            }

            .dash-header {
                gap: 12px;
                margin-bottom: 20px;
            }

            .dash-title {
                font-size: 20px;
            }

            .greeting-hello {
                font-size: 15px;
            }

            .greeting-avatar {
                width: 44px;
                height: 44px;
                font-size: 16px;
            }

            .greeting-trigger {
                padding: 4px 8px 4px 4px;
                gap: 10px;
            }

            .greeting-dropdown {
                min-width: 180px;
            }

            .dash-actions {
                width: 100%;
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(90px, 1fr));
                gap: 8px;
            }

            .btn-logout,
            .btn-register-user {
                flex-direction: column;
                justify-content: center;
                gap: 4px;
                padding: 10px 8px;
                font-size: 11.5px;
                text-align: center;
                white-space: normal;
            }

            .btn-logout svg,
            .btn-register-user svg {
                width: 18px;
                height: 18px;
            }

            .dash-actions form {
                width: 100%;
            }

            .dash-actions form .btn-logout {
                width: 100%;
            }

            .center-panel {
                padding: 28px 16px 28px;
            }

            .chart-wrap {
                max-width: 150px;
                margin-bottom: 18px;
            }

            .dash-logo {
                max-width: 130px;
            }

            .icon-row {
                gap: 16px;
                padding: 20px 14px;
                border-radius: 16px;
            }

            .icon-tile {
                width: 64px;
                height: 64px;
                border-radius: 16px;
            }

            .icon-tile svg {
                width: 26px;
                height: 26px;
            }

            .icon-label {
                font-size: 12px;
            }

            .icon-col {
                gap: 8px;
                width: calc(33.333% - 11px);
            }
        }

        @media (max-width: 380px) {
            .chart-wrap {
                max-width: 120px;
            }

            .dash-logo {
                max-width: 100px;
            }

            .icon-tile {
                width: 56px;
                height: 56px;
            }

            .icon-tile svg {
                width: 22px;
                height: 22px;
            }

            .icon-col {
                width: calc(33.333% - 8px);
            }

            .icon-row {
                gap: 12px;
            }
        }

        /* ===================================================== */
        /* 🤖 FITUR BARU: Tanya MTT — STYLING TOMBOL + PANEL CHAT   */
        /* ===================================================== */

        /* Tombol Tanya MTT sekarang memakai class .btn-logout (sejajar header),
       jadi styling khusus tombol tidak diperlukan lagi — cukup state aktif berikut: */
        #aiFab {
            position: relative;
            z-index: 0;
        }

        #aiFab.active {
            background: var(--red-light);
            border-color: transparent;
            color: var(--red-dark);
        }

        #aiFab.active svg {
            stroke: var(--red-dark);
        }

        #aiFab::before {
            content: "";
            position: absolute;
            inset: -2px;
            border-radius: 999px;
            padding: 2px;
            background: conic-gradient(from 0deg, #E11D2E, #FF7A45, #FFD23F, #2FBF71, #2FA3FF, #A45CFF, #E11D2E);
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor;
            mask-composite: exclude;
            opacity: 0;
            z-index: -1;
            transition: opacity .2s ease;
        }

        #aiFab:hover::before,
        #aiFab:focus-visible::before,
        #aiFab.active::before {
            opacity: 1;
            animation: aiRainbowSpin 2.5s linear infinite;
        }

        #aiFab:hover,
        #aiFab:focus-visible,
        #aiFab.active {
            outline: none;
            box-shadow: 0 0 14px rgba(225, 29, 46, 0.25), 0 0 26px rgba(164, 92, 255, 0.18);
        }

        @keyframes aiRainbowSpin {
            to {
                filter: hue-rotate(360deg);
            }
        }

        @media (prefers-reduced-motion: reduce) {
            #aiFab::before {
                animation: none !important;
            }
        }

        .ai-panel {
            position: fixed;
            top: 96px;
            right: 32px;
            z-index: 1000;
            width: 380px;
            max-width: calc(100vw - 32px);
            height: 560px;
            max-height: calc(100vh - 130px);
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 22px;
            box-shadow: 0 24px 60px rgba(16, 16, 16, 0.18);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px) scale(0.97);
            transition: .2s ease;
            transform-origin: top right;
        }

        .ai-panel.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0) scale(1);
        }

        .ai-panel-header {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 16px 18px;
            border-bottom: 1px solid var(--border);
            background: var(--surface);
            flex-shrink: 0;
        }

        .ai-panel-avatar {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            background: var(--red);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 4px 10px rgba(225, 29, 46, 0.25);
        }

        .ai-panel-avatar svg {
            width: 19px;
            height: 19px;
            stroke: #fff;
        }

        .ai-panel-title {
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 700;
            font-size: 15px;
            line-height: 1.2;
        }

        .ai-panel-status {
            font-size: 11.5px;
            color: var(--muted);
            display: flex;
            align-items: center;
            gap: 5px;
            margin-top: 2px;
        }

        .ai-panel-status .dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #2FBF71;
            display: inline-block;
        }

        .ai-panel-close {
            margin-left: auto;
            background: none;
            border: none;
            cursor: pointer;
            color: var(--muted);
            width: 30px;
            height: 30px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: .15s ease;
        }

        .ai-panel-close:hover {
            background: var(--red-light);
            color: var(--red-dark);
        }

        .ai-panel-close svg {
            width: 16px;
            height: 16px;
        }

        .ai-panel-body {
            flex: 1;
            overflow-y: auto;
            padding: 18px;
            display: flex;
            flex-direction: column;
            gap: 14px;
            background: var(--bg);
        }

        .ai-msg {
            display: flex;
            gap: 10px;
            max-width: 88%;
        }

        .ai-msg.bot {
            align-self: flex-start;
        }

        .ai-msg.user {
            align-self: flex-end;
            flex-direction: row-reverse;
        }

        .ai-msg-avatar {
            width: 26px;
            height: 26px;
            border-radius: 8px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .ai-msg.bot .ai-msg-avatar {
            background: var(--red);
        }

        .ai-msg.bot .ai-msg-avatar svg {
            width: 13px;
            height: 13px;
            stroke: #fff;
        }

        .ai-msg.user .ai-msg-avatar {
            background: var(--red-light);
        }

        .ai-msg.user .ai-msg-avatar svg {
            width: 13px;
            height: 13px;
            stroke: var(--red-dark);
        }

        .ai-bubble {
            padding: 10px 14px;
            border-radius: 14px;
            font-size: 13.5px;
            line-height: 1.5;
        }

        .ai-msg.bot .ai-bubble {
            background: var(--surface);
            border: 1px solid var(--border);
            border-top-left-radius: 4px;
        }

        .ai-msg.user .ai-bubble {
            background: var(--red);
            color: #fff;
            border-top-right-radius: 4px;
        }

        .ai-suggestions {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-top: 2px;
        }

        .ai-suggestion-btn {
            text-align: left;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 9px 12px;
            font-size: 12.5px;
            font-weight: 600;
            color: var(--text);
            cursor: pointer;
            transition: .15s ease;
        }

        .ai-suggestion-btn:hover {
            background: var(--red-light);
            border-color: var(--red);
            color: var(--red-dark);
        }

        .ai-typing {
            display: flex;
            align-items: center;
            gap: 4px;
            padding: 12px 14px;
        }

        .ai-typing span {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--muted);
            animation: aiTyping 1.1s infinite ease-in-out;
        }

        .ai-typing span:nth-child(2) {
            animation-delay: .15s;
        }

        .ai-typing span:nth-child(3) {
            animation-delay: .3s;
        }

        @keyframes aiTyping {

            0%,
            60%,
            100% {
                transform: translateY(0);
                opacity: .4;
            }

            30% {
                transform: translateY(-4px);
                opacity: 1;
            }
        }

        .ai-panel-footer {
            padding: 12px 14px;
            border-top: 1px solid var(--border);
            background: var(--surface);
            display: flex;
            align-items: flex-end;
            gap: 8px;
            flex-shrink: 0;
        }

        .ai-input {
            flex: 1;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 10px 14px;
            font-size: 13.5px;
            font-family: 'Inter', sans-serif;
            resize: none;
            outline: none;
            max-height: 90px;
            background: var(--bg);
            color: var(--text);
            transition: .15s ease;
        }

        .ai-input:focus {
            border-color: var(--red);
            background: var(--surface);
            box-shadow: 0 0 0 3px rgba(225, 29, 46, 0.1);
        }

        .ai-send-btn {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            background: var(--red);
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
            transition: .15s ease;
        }

        .ai-send-btn:hover {
            background: var(--red-dark);
        }

        .ai-send-btn:disabled {
            background: var(--border);
            cursor: not-allowed;
        }

        .ai-send-btn svg {
            width: 16px;
            height: 16px;
            stroke: #fff;
        }

        .ai-panel-hint {
            padding: 0 18px 12px;
            font-size: 10.5px;
            color: var(--muted);
            text-align: center;
            flex-shrink: 0;
        }

        @media (max-width: 460px) {
            .ai-panel {
                right: 16px;
                left: 16px;
                top: 110px;
                width: auto;
                max-width: none;
                height: calc(100vh - 150px);
            }
        }
    </style>

</x-app-layout>