<x-app-layout>
@php
    $canManage = auth()->check() && (isAdmin() || auth()->user()->role === 'superadmin');
    // ✅ hanya andi, ridhon, superadmin yang bisa hapus langsung / approve
    $isDeleteApprover = auth()->check() && auth()->user()->isDeleteApprover();
    $canUploadCert = auth()->check() && (isAdmin() || in_array(auth()->user()->role, ['superadmin', 'user']));
    // ✅ id principal yang masih punya permintaan hapus pending
    $pendingProviderDeleteIds = \App\Models\DeleteRequest::where('model_type', \App\Models\TrainingProvider::class)
        ->where('status', 'pending')
        ->pluck('model_id')
        ->toArray();
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

<main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
    <x-app.navbar />

    <div class="container-fluid py-4 px-5">

        {{-- ================= HEADER ================= --}}
        <div class="dash-header mt-4 mb-4">
            <div class="dash-brand">
                <div class="dash-greeting">
                    <div class="greeting-avatar">
                        <svg viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:26px;height:26px;">
                            <path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/>
                        </svg>
                    </div>
                    <div class="greeting-text">
                        <span class="greeting-hello">Training Certification</span>
                        <span class="greeting-role">Sertifikat & Pelatihan PT MTT</span>
                    </div>
                </div>
            </div>

            <div class="dash-actions">
                @if($canManage)
                <button class="btn-icon-nav btn-theme-solid"
                    data-bs-toggle="modal" data-bs-target="#addProviderModal">
                    <svg viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    <span>Tambah Principal</span>
                </button>
                @endif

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

        {{-- ================= GRID VENDOR ================= --}}
        <div class="row">
            <div class="col-12">
                <div class="card border shadow-xs mb-4">
                    <div class="card-body p-4">

                        @if($providers->isEmpty())
                            <p class="text-muted text-center py-5 mb-0">
                                Belum ada penyedia sertifikasi. @if($canManage) Klik "Tambah Principal" untuk menambahkan. @endif
                            </p>
                        @else
                            <div class="provider-grid" id="providerGrid">
                                @foreach($providers as $provider)
                                <div class="provider-card" data-id="{{ $provider->id }}">

@if($canManage || $canUploadCert || $isDeleteApprover)
<div class="provider-tools">
    @if($canManage)
    {{-- ✅ ADMIN & SUPERADMIN: semua aksi digabung di menu ••• --}}
    <div class="dropdown">
        <button type="button" class="tool-btn tool-menu" title="Menu"
            data-bs-toggle="dropdown" aria-expanded="false" onclick="event.stopPropagation()">
            •••
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
            @if($canUploadCert)
            <li>
                <a class="dropdown-item" href="#"
                   onclick="event.preventDefault(); openUploadFromProvider({{ $provider->id }}, '{{ addslashes($provider->name) }}')">
                    🟢 Upload Sertifikat
                </a>
            </li>
            @endif

            <li>
                <a class="dropdown-item" href="#"
                   data-id="{{ $provider->id }}"
                   data-name="{{ $provider->name }}"
                   onclick="event.preventDefault(); openEditProvider(this)">
                    🟡 Edit Principal
                </a>
            </li>

            <li><hr class="dropdown-divider"></li>

            @if(in_array($provider->id, $pendingProviderDeleteIds))
            <li>
                <span class="dropdown-item disabled text-warning">
                    🕓 Menunggu Persetujuan
                </span>
            </li>
            @elseif($isDeleteApprover)
            <li>
                <a class="dropdown-item text-danger" href="#"
                   onclick="event.preventDefault(); if(confirm('Hapus Principal ini beserta semua sertifikatnya? Tindakan tidak bisa dibatalkan.')) document.getElementById('deleteProviderForm{{ $provider->id }}').submit();">
                    🔴 Hapus Principal
                </a>
            </li>
            @else
            <li>
                <a class="dropdown-item text-danger" href="#"
                   onclick="event.preventDefault(); if(confirm('Ajukan permintaan hapus Principal ini ke Superadmin?')) document.getElementById('deleteProviderForm{{ $provider->id }}').submit();">
                    🟠 Ajukan Hapus
                </a>
            </li>
            @endif
        </ul>

        <form id="deleteProviderForm{{ $provider->id }}"
              action="{{ route('training-provider.destroy', $provider->id) }}" method="POST" class="d-none">
            @csrf @method('DELETE')
        </form>
    </div>

    @elseif($canUploadCert)
    {{-- ✅ USER BIASA: tetap tombol upload polos seperti sebelumnya, tanpa dropdown --}}
    <button type="button" class="tool-btn tool-upload"
        title="Upload Sertifikat"
        onclick="openUploadFromProvider({{ $provider->id }}, '{{ addslashes($provider->name) }}')">
        +
    </button>
    @endif
</div>
@endif
                                    <div class="provider-logo-wrap"
                                         onclick="openCertModal({{ $provider->id }}, '{{ addslashes($provider->name) }}')">
                                        @if($provider->logo_path)
                                            <img src="{{ asset('storage/'.$provider->logo_path) }}" class="provider-logo" alt="{{ $provider->name }}">
                                        @else
                                            <div class="provider-logo-fallback">{{ strtoupper(substr($provider->name,0,2)) }}</div>
                                        @endif
                                    </div>

                                    <div class="provider-name" onclick="openCertModal({{ $provider->id }}, '{{ addslashes($provider->name) }}')">
                                        {{ $provider->name }}
                                    </div>
                                    <div class="provider-count">
                                        {{ $provider->certificates_count }} sertifikat
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        @endif

                    </div>
                </div>
            </div>
        </div>

    </div>

    <x-app.footer />
</main>

{{-- ================= TOAST NOTIFICATION CONTAINER ================= --}}
<div id="appToastContainer" class="app-toast-container"></div>

{{-- ================= MODAL TAMBAH VENDOR ================= --}}
<div class="modal fade" id="addProviderModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('training-provider.store') }}" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header modal-header-theme">
                <h5>Tambah Penyedia Sertifikasi</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <label>Nama Principal</label>
                <input type="text" name="name" class="form-control mb-3" placeholder="Mis. Dell, Lenovo, D-Link, Sophos" required>

                <label>Logo Principal</label>
                <input type="file" name="logo" accept="image/*" class="form-control">
                <small class="text-muted d-block mt-1">Opsional. Format gambar, maksimal 3MB.</small>
            </div>
            <div class="modal-footer">
                <button class="btn btn-theme-solid">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- ================= MODAL EDIT VENDOR ================= --}}
<div class="modal fade" id="editProviderModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" id="editProviderForm" action="" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header modal-header-theme">
                <h5>Edit Penyedia Sertifikasi</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <label>Nama Principal</label>
                <input type="text" name="name" id="editProviderName" class="form-control mb-3" required>

                <label>Ganti Logo</label>
                <input type="file" name="logo" accept="image/*" class="form-control">
                <small class="text-muted d-block mt-1">Kosongkan jika tidak ingin mengganti logo.</small>
            </div>
            <div class="modal-footer">
                <button class="btn btn-theme-solid">Update</button>
            </div>
        </form>
    </div>
</div>

{{-- ================= MODAL SERTIFIKAT (GALERI FOTO SAJA) ================= --}}
<div class="modal fade" id="certModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="certModalTitle">Sertifikat</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">

                <div id="certGrid" class="cert-grid">
                    {{-- diisi via AJAX --}}
                </div>

                <p id="certEmptyMsg" class="text-muted text-center py-4" style="display:none;">
                    Belum ada sertifikat untuk principal ini.
                </p>

            </div>
        </div>
    </div>
</div>

{{-- ================= MODAL UPLOAD SERTIFIKAT (TERPISAH DARI GALERI) ================= --}}
@if($canUploadCert)
<div class="modal fade" id="uploadCertModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form id="uploadCertForm" method="POST" enctype="multipart/form-data" class="modal-content">
            @csrf
            <input type="hidden" name="provider_id" id="uploadCertProviderId">
            <div class="modal-header modal-header-theme">
                <h5 class="modal-title" id="uploadCertModalTitle">Upload Sertifikat</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="small fw-semibold">Judul Sertifikasi</label>
                        <input type="text" name="title" class="form-control" placeholder="Mis. Dell Certified Engineer">
                    </div>
                    <div class="col-md-6">
                        <label class="small fw-semibold">Nama Pemegang</label>
                        <input type="text" name="holder_name" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="small fw-semibold">Tanggal Terbit</label>
                        <input type="date" name="issued_date" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="small fw-semibold">Berlaku Sampai</label>
                        <input type="date" name="expired_date" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="small fw-semibold">File Gambar Sertifikat</label>
                        <input type="file" name="file" accept="image/*" class="form-control" required>
                        <small class="text-muted d-block mt-1">Maksimal ukuran file 3MB.</small>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-theme-solid" id="uploadCertSubmitBtn">Upload</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- ================= MODAL LIGHTBOX GAMBAR SERTIFIKAT ================= --}}
<div class="modal fade" id="certLightbox" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content bg-transparent border-0">
            <div class="modal-body text-center">
                <img id="lightboxImg" src="" style="max-width:100%; max-height:75vh; border-radius:12px; box-shadow:0 10px 30px rgba(0,0,0,0.4);">
                <div id="lightboxCaption" class="text-white mt-3"></div>
                <a id="lightboxDownload" href="" download class="btn btn-light btn-sm mt-3">⬇ Unduh</a>
            </div>
        </div>
    </div>
</div>

{{-- ================= SCRIPT ================= --}}
<script>
const canManage = @json($canManage);
const isDeleteApprover = @json($isDeleteApprover);
const canRequestDelete = @json($canManage);
const canUploadCert = @json($canUploadCert);
const csrfToken = "{{ csrf_token() }}";

let certModal, certLightbox, uploadCertModal;
let currentProviderId = null;
let currentProviderName = '';

document.addEventListener('DOMContentLoaded', function () {
    certModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('certModal'));
    certLightbox = bootstrap.Modal.getOrCreateInstance(document.getElementById('certLightbox'));
    const uploadModalEl = document.getElementById('uploadCertModal');
    if (uploadModalEl) {
        uploadCertModal = bootstrap.Modal.getOrCreateInstance(uploadModalEl);
    }
});

// ================= TOAST NOTIFICATION =================
function showToast(message, type = 'success') {
    const container = document.getElementById('appToastContainer');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = `app-toast app-toast-${type}`;

    const icon = type === 'success'
        ? `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>`
        : `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>`;

    toast.innerHTML = `
        <div class="app-toast-icon">${icon}</div>
        <div class="app-toast-msg">${message}</div>
        <button type="button" class="app-toast-close" aria-label="Tutup">&times;</button>
    `;

    container.appendChild(toast);

    toast.querySelector('.app-toast-close').addEventListener('click', () => dismissToast(toast));

    // trigger animasi masuk
    requestAnimationFrame(() => toast.classList.add('show'));

    // auto hilang setelah 3.5 detik (kecuali hover)
    let timeout = setTimeout(() => dismissToast(toast), 3500);

    toast.addEventListener('mouseenter', () => clearTimeout(timeout));
    toast.addEventListener('mouseleave', () => {
        timeout = setTimeout(() => dismissToast(toast), 1500);
    });
}

function dismissToast(toast) {
    if (!toast || toast.classList.contains('hide')) return;
    toast.classList.remove('show');
    toast.classList.add('hide');
    setTimeout(() => toast.remove(), 300);
}

// ================= EDIT PROVIDER =================
function openEditProvider(btn) {
    const id = btn.dataset.id;
    const name = btn.dataset.name;

    document.getElementById('editProviderForm').action = `/training-certification/provider/${id}`;
    document.getElementById('editProviderName').value = name;

    const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('editProviderModal'));
    modal.show();
}

// ================= BUKA MODAL GALERI SERTIFIKAT (VIEW ONLY) =================
function openCertModal(providerId, providerName) {
    currentProviderId = providerId;
    currentProviderName = providerName;

    document.getElementById('certModalTitle').textContent = 'Sertifikat — ' + providerName;

    loadCertificates(providerId);

    certModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('certModal'));
    certModal.show();
}

function loadCertificates(providerId) {
    const grid = document.getElementById('certGrid');
    const emptyMsg = document.getElementById('certEmptyMsg');
    grid.innerHTML = '<p class="text-muted text-center py-4 w-100">Memuat sertifikat...</p>';
    emptyMsg.style.display = 'none';

    fetch(`/training-certification/provider/${providerId}/certificates`)
        .then(res => res.json())
        .then(data => {
            grid.innerHTML = '';

            if (!data.certificates || data.certificates.length === 0) {
                emptyMsg.style.display = 'block';
                return;
            }

            data.certificates.forEach(cert => {
                const card = document.createElement('div');
                card.className = 'cert-card';
                card.dataset.id = cert.id;

                let caption = cert.title ? cert.title : 'Sertifikat';
                if (cert.holder_name) caption += ' — ' + cert.holder_name;

                let deleteBtnHtml = '';
                if (cert.pending_delete) {
                    deleteBtnHtml = `<span class="cert-delete-btn cert-pending" title="Menunggu Persetujuan">🕓</span>`;
                } else if (isDeleteApprover) {
                    deleteBtnHtml = `<button type="button" class="cert-delete-btn" onclick="deleteCertificate(${cert.id}, this)" title="Hapus">❌</button>`;
                } else if (canRequestDelete) {
                    deleteBtnHtml = `<button type="button" class="cert-delete-btn cert-request" onclick="deleteCertificate(${cert.id}, this)" title="Ajukan Hapus">❌</button>`;
                }

                card.innerHTML = `
                    <div class="cert-thumb" onclick="openLightbox('${cert.image_url}', '${(caption).replace(/'/g, "\\'")}')">
                        <img src="${cert.image_url}" alt="${caption}">
                    </div>
                    <div class="cert-info">
                        <div class="cert-title">${caption}</div>
                        ${cert.issued_date ? `<div class="cert-date">Terbit: ${cert.issued_date}</div>` : ''}
                        ${cert.expired_date ? `<div class="cert-date">Berlaku s/d: ${cert.expired_date}</div>` : ''}
                    </div>
                    ${deleteBtnHtml}
                `;

                grid.appendChild(card);
            });
        })
        .catch(() => {
            grid.innerHTML = '<p class="text-danger text-center py-4 w-100">Gagal memuat sertifikat.</p>';
        });
}

// ================= BUKA MODAL UPLOAD (DIPICU DARI TOMBOL DI PROVIDER CARD) =================
function openUploadFromProvider(providerId, providerName) {
    document.getElementById('uploadCertModalTitle').textContent = 'Upload Sertifikat — ' + providerName;
    document.getElementById('uploadCertProviderId').value = providerId;
    document.getElementById('uploadCertForm').action = `/training-certification/provider/${providerId}/certificates/add`;

    uploadCertModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('uploadCertModal'));
    uploadCertModal.show();
}

// ================= UPLOAD SERTIFIKAT (AJAX) =================
document.addEventListener('submit', function (e) {
    if (e.target.id === 'uploadCertForm') {
        e.preventDefault();

        const form = e.target;
        const formData = new FormData(form);
        const submitBtn = document.getElementById('uploadCertSubmitBtn');
        const providerId = document.getElementById('uploadCertProviderId').value;

        submitBtn.disabled = true;
        submitBtn.textContent = 'Mengupload...';

        fetch(form.action, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            body: formData
        })
        .then(async res => {
            let data;
            try {
                data = await res.json();
            } catch (e) {
                throw new Error('Response tidak valid dari server (status ' + res.status + ')');
            }

            if (!res.ok || data.success === false) {
                throw new Error(data.message || 'Upload gagal di server');
            }

            return data;
        })
        .then((data) => {
            form.reset();
            submitBtn.disabled = false;
            submitBtn.textContent = 'Upload';

            uploadCertModal.hide();

            // ✅ Notifikasi sukses
            showToast(data.message || 'Sertifikat berhasil diupload', 'success');

            if (currentProviderId == providerId) {
                loadCertificates(providerId);
            }
        })
        .catch(err => {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Upload';
            showToast(err.message || 'Gagal upload sertifikat', 'error');
        });
    }
});

// ================= HAPUS SERTIFIKAT =================
function deleteCertificate(certId, btn) {
    const confirmMsg = isDeleteApprover
        ? 'Hapus sertifikat ini? Tindakan tidak bisa dibatalkan.'
        : 'Ajukan permintaan hapus sertifikat ini ke Superadmin?';

    if (!confirm(confirmMsg)) return;

    fetch(`/training-certification/certificate/${certId}`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        },
        body: new URLSearchParams({ _method: 'DELETE' })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success && !data.pending) {
            // Approver: sertifikat langsung terhapus
            btn.closest('.cert-card').remove();
            showToast(data.message || 'Sertifikat berhasil dihapus', 'success');
        } else if (data.pending) {
            // Admin biasa: request diajukan (baru atau sudah ada) -> reload agar badge muncul
            showToast(data.message || 'Permintaan hapus dikirim ke Superadmin', 'success');
            if (currentProviderId) loadCertificates(currentProviderId);
        } else {
            showToast(data.message || 'Gagal menghapus sertifikat', 'error');
        }
    })
    .catch(() => showToast('Gagal menghapus sertifikat', 'error'));
}

// ================= LIGHTBOX =================
function openLightbox(url, caption) {
    document.getElementById('lightboxImg').src = url;
    document.getElementById('lightboxCaption').textContent = caption;
    document.getElementById('lightboxDownload').href = url;

    const lightboxEl = document.getElementById('certLightbox');
    certLightbox = bootstrap.Modal.getOrCreateInstance(lightboxEl);
    certLightbox.show();
}

// ================= DRAG REORDER VENDOR (opsional, admin only) =================
@if($canManage)
$(function () {
    if ($.fn.sortable) {
        $("#providerGrid").sortable({
            items: ".provider-card",
            placeholder: "provider-placeholder",
            update: function () {
                let order = [];
                $("#providerGrid .provider-card").each(function (index) {
                    order.push({ id: $(this).data("id"), position: index + 1 });
                });

                $.ajax({
                    url: "{{ route('training-provider.reorder') }}",
                    type: "POST",
                    data: { _token: csrfToken, order: order }
                });
            }
        });
    }
});
@endif


</script>

<style>
    .tool-btn.tool-pending{
    background:#FFF4D6; color:#8A6D00; cursor:default;
    font-size:12px;
}
.tool-btn.tool-request-delete{
    background:#F4F4F5; color:var(--header-text);
}
.cert-delete-btn.cert-pending{
    background:#FFF4D6; color:#8A6D00; cursor:default;
}
.cert-delete-btn.cert-request{
    background:rgba(255,255,255,0.9);
}
/* ================= HEADER STYLE (konsisten dengan halaman DO & BAST) ================= */
:root{
    --header-bg: #FFFFFF;
    --header-border: #ECECEC;
    --header-red: #E11D2E;
    --header-red-dark: #B0121F;
    --header-red-light: #FBD3D9;
    --header-text: #17181A;
    --header-muted: #8A8F98;
    --header-shadow: 0 1px 2px rgba(16,16,16,0.04), 0 8px 24px rgba(16,16,16,0.04);
}

.dash-header{
    display:flex; align-items:center; justify-content:space-between;
    flex-wrap:wrap; gap:16px;
}
.dash-brand{ display:flex; align-items:center; gap:14px; }
.dash-greeting{ display:flex; align-items:center; gap:14px; }
.greeting-avatar{
    width:52px; height:52px; border-radius:16px;
    background:var(--header-red); color:#fff;
    display:flex; align-items:center; justify-content:center;
    flex-shrink:0; box-shadow:0 4px 10px rgba(225,29,46,0.25);
}
.greeting-text{ display:flex; flex-direction:column; line-height:1.3; }
.greeting-hello{
    font-family:'Space Grotesk', sans-serif; font-weight:700;
    font-size:22px; color:var(--header-text); letter-spacing:-0.4px;
}
.greeting-role{ font-size:13.5px; color:var(--header-muted); }
.dash-actions{ display:flex; align-items:center; gap:12px; }

.btn-icon-nav{
    display:flex; align-items:center; gap:8px;
    background:var(--header-bg); border:1px solid var(--header-border);
    padding:12px 20px; border-radius:999px; font-size:14px; font-weight:600;
    color:var(--header-text); text-decoration:none; cursor:pointer;
    box-shadow:var(--header-shadow); transition:.15s ease;
}
.btn-icon-nav svg{ width:16px; height:16px; stroke:var(--header-red); }
.btn-icon-nav:hover{ background:var(--header-red-light); border-color:var(--header-red); color:var(--header-red-dark); }
.btn-icon-nav:hover svg{ stroke:var(--header-red-dark); }

/* ================= TOMBOL & HEADER BERTEMA (ganti-ganti hijau/biru default) ================= */
.btn-icon-nav.btn-theme-solid{
    background:var(--header-red); border-color:var(--header-red); color:#fff;
}
.btn-icon-nav.btn-theme-solid svg{ stroke:#fff; }
.btn-icon-nav.btn-theme-solid:hover{
    background:var(--header-red-dark); border-color:var(--header-red-dark); color:#fff;
}
.btn-icon-nav.btn-theme-solid:hover svg{ stroke:#fff; }

.btn.btn-theme-solid{
    background:var(--header-red); border-color:var(--header-red); color:#fff;
}
.btn.btn-theme-solid:hover{
    background:var(--header-red-dark); border-color:var(--header-red-dark); color:#fff;
}

.modal-header-theme{
    background:var(--header-red); color:#fff;
}
.modal-header-theme h5{ color:#fff; margin:0; }

/* ================= PROVIDER GRID ================= */
.provider-grid{
    display:grid;
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
    gap:28px;
}
.provider-card{
    position:relative;
    background:#fff;
    border:1px solid var(--header-border);
    border-radius:24px;
    padding:36px 20px 28px;
    text-align:center;
    box-shadow:var(--header-shadow);
    transition:.15s ease;
}
.provider-card:hover{ transform:translateY(-4px); box-shadow:0 14px 30px rgba(0,0,0,0.10); }

.provider-logo-wrap{
    width:150px; height:150px; margin:0 auto 20px;
    border-radius:22px; background:#F4F4F5;
    display:flex; align-items:center; justify-content:center;
    cursor:pointer; overflow:hidden;
}
.provider-logo{ width:100%; height:100%; object-fit:contain; padding:16px; }
.provider-logo-fallback{
    font-family:'Space Grotesk', sans-serif; font-weight:700; font-size:38px;
    color:var(--header-red);
}
.provider-name{
    font-weight:700; font-size:19px; color:var(--header-text);
    cursor:pointer; margin-bottom:6px;
}
.provider-count{ font-size:13.5px; color:var(--header-muted); }

.provider-tools{
    position:absolute; top:14px; right:14px;
    display:flex; gap:8px; z-index:5;
}
.tool-btn{
    width:32px; height:32px; border-radius:50%;
    border:none; background:#fff; box-shadow:0 1px 4px rgba(0,0,0,0.15);
    font-size:14px; cursor:pointer; display:flex; align-items:center; justify-content:center;
}
.tool-btn.tool-upload{ background:var(--header-red); color:#fff; }
.provider-placeholder{
    border:2px dashed #0d6efd; border-radius:16px; background:#f0f8ff;
}

/* ================= CERTIFICATE GRID (dalam modal galeri) ================= */
.cert-grid{
    display:grid;
    grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
    gap:18px;
}
.cert-card{
    position:relative;
    border:1px solid var(--header-border);
    border-radius:14px;
    overflow:hidden;
    background:#fff;
}
.cert-thumb{
    width:100%; height:140px; cursor:pointer; overflow:hidden; background:#F4F4F5;
}
.cert-thumb img{ width:100%; height:100%; object-fit:cover; transition:.2s ease; }
.cert-thumb:hover img{ transform:scale(1.06); }
.cert-info{ padding:10px 12px; }
.cert-title{ font-size:13px; font-weight:600; color:var(--header-text); }
.cert-date{ font-size:11px; color:var(--header-muted); margin-top:2px; }
.cert-delete-btn{
    position:absolute; top:8px; right:8px;
    width:26px; height:26px; border-radius:50%; border:none;
    background:rgba(255,255,255,0.9); box-shadow:0 1px 4px rgba(0,0,0,0.2);
    font-size:12px; cursor:pointer;
}

@media (max-width: 640px){
    .btn-icon-nav span{ display:none; }
    .btn-icon-nav{ padding:12px; }
    .greeting-hello{ font-size:18px; }
}

/* ================= TOAST NOTIFICATION ================= */
.app-toast-container{
    position:fixed;
    top:24px; right:24px;
    z-index:2000;
    display:flex; flex-direction:column;
    gap:12px;
    pointer-events:none;
}
.app-toast{
    pointer-events:auto;
    display:flex; align-items:center; gap:12px;
    min-width:280px; max-width:380px;
    background:#fff;
    border-radius:14px;
    padding:14px 16px;
    box-shadow:0 8px 24px rgba(16,16,16,0.12), 0 2px 6px rgba(16,16,16,0.08);
    border-left:4px solid var(--header-red);
    opacity:0; transform:translateX(40px) scale(0.96);
    transition:opacity .25s ease, transform .25s ease;
}
.app-toast.show{ opacity:1; transform:translateX(0) scale(1); }
.app-toast.hide{ opacity:0; transform:translateX(40px) scale(0.96); }

.app-toast-success{ border-left-color:#16a34a; }
.app-toast-success .app-toast-icon{ background:#dcfce7; color:#16a34a; }

.app-toast-error{ border-left-color:var(--header-red); }
.app-toast-error .app-toast-icon{ background:var(--header-red-light); color:var(--header-red); }

.app-toast-icon{
    flex-shrink:0;
    width:32px; height:32px; border-radius:50%;
    display:flex; align-items:center; justify-content:center;
}
.app-toast-icon svg{ width:18px; height:18px; }

.app-toast-msg{
    flex:1;
    font-size:13.5px; font-weight:600;
    color:var(--header-text);
    line-height:1.4;
}

.app-toast-close{
    flex-shrink:0;
    background:none; border:none;
    font-size:18px; line-height:1;
    color:var(--header-muted);
    cursor:pointer; padding:0 2px;
}
.app-toast-close:hover{ color:var(--header-text); }

@media (max-width: 640px){
    .app-toast-container{ left:16px; right:16px; top:16px; }
    .app-toast{ max-width:100%; min-width:0; }
}

</style>

<script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
</x-app-layout>