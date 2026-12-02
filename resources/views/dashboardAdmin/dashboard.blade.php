<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token"content="{{ csrf_token() }}">
    <title>DashBoardAdmin</title>
        @vite(['resources/css/app.css'])
        @vite(['resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
    <x-navbar.navbar></x-navbar.navbar>

    <main class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <header class="mb-8">
            <p class="mb-2 text-sm font-semibold uppercase tracking-[0.2em] text-brand-blue">Pensmate</p>
            <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Dashboard Admin</h1>
            <p class="mt-2 text-slate-500">Kelola sesi absensi dan akses fitur administrasi.</p>
        </header>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1.5fr)_minmax(280px,0.8fr)]">
            <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 px-6 py-6 sm:px-8">
                    <div>
                        <p class="text-sm font-medium text-slate-500">PENGATURAN SESI</p>
                        <h2 class="mt-1 text-2xl font-bold text-slate-900">Kontrol Absensi</h2>
                        <p class="mt-2 text-sm text-slate-500">Buka sesi untuk membuat kode yang bisa digunakan peserta.</p>
                    </div>
                    <div id="statusAbsensi" class="inline-flex items-center gap-2 rounded-full bg-slate-100 px-3 py-1.5 text-sm font-semibold text-slate-600" aria-live="polite">
                        <span id="statusDot" class="h-2 w-2 rounded-full bg-slate-400"></span>
                        <span id="statusText">Memeriksa status...</span>
                    </div>
                </div>

                <div class="px-6 py-7 sm:px-8 sm:py-9">
                    <div class="rounded-2xl bg-slate-50 p-5 sm:p-7">
                        <div class="mb-4 flex items-center justify-between gap-3">
                            <label for="kode-absensi" class="text-sm font-semibold text-slate-700">Kode absensi aktif</label>
                            <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">Berlaku 10 menit</span>
                        </div>
                        <input
                            type="text"
                            name="kode"
                            placeholder="Belum ada kode aktif"
                            id="kode-absensi"
                            aria-label="Kode absensi aktif"
                            readonly
                            class="w-full rounded-xl border border-slate-200 bg-white px-4 py-6 text-center font-mono text-3xl font-bold tracking-[0.25em] text-brand-blue shadow-inner placeholder:font-sans placeholder:text-base placeholder:font-medium placeholder:tracking-normal placeholder:text-slate-400 focus:outline-none sm:text-4xl">
                        <p class="mt-3 text-center text-sm text-slate-500">Kode akan otomatis kedaluwarsa setelah 10 menit.</p>
                    </div>

                    <div class="mt-6 flex flex-col gap-3 sm:flex-row">
                        <button
                            type="button"
                            id="btnToggleAbsensi"
                            class="inline-flex min-h-12 flex-1 items-center justify-center rounded-xl bg-brand-blue px-6 py-3 font-semibold text-white shadow-sm transition hover:bg-blue-900 focus:outline-none focus:ring-4 focus:ring-blue-200">
                            Buka Absensi
                        </button>
                        <button
                            type="button"
                            id="btnRefreshCode"
                            class="inline-flex min-h-12 items-center justify-center rounded-xl border border-slate-300 bg-white px-6 py-3 font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-4 focus:ring-slate-200">
                            Buat Kode Baru
                        </button>
                    </div>
                    <p class="mt-4 text-center text-xs text-slate-400">Membuat kode baru akan mengganti kode absensi yang sedang aktif.</p>
                </div>
            </section>

            <aside class="grid gap-6 sm:grid-cols-2 lg:grid-cols-1">
                <button class="flex items-center justify-between gap-4 rounded-3xl border border-slate-200 bg-white-500 p-6 shadow-sm hover:bg-white-700" type="submit" 
                tabindex="0" data-modal-target="modalAnggota" >
                    <div>
                        <p class="text-sm font-medium text-slate-500">KELOLA DATA</p>
                        <h2 class="mt-1 text-xl font-bold">Anggota</h2>
                        <p class="mt-2 text-sm text-slate-500">Manajemen data anggota.</p>
                    </div>
                    <img src="{{ asset('img/manajemen.png') }}" alt="" class="h-16 w-16 object-contain">
                </button>
                <section class="flex items-center justify-between gap-4 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div>
                        <p class="text-sm font-medium text-slate-500">LAPORAN</p>
                        <h2 class="mt-1 text-xl font-bold">Rekap Absensi</h2>
                        <p class="mt-2 text-sm text-slate-500">Lihat ringkasan kehadiran.</p>
                    </div>
                    <img src="{{ asset('img/data.png') }}" alt="" class="h-16 w-16 object-contain">
                </section>
            </aside>
            <div id="modalAnggota" class="modal-backdrop" role="dialog" hidden>
                <div class="w-full max-w-2xl rounded-3xl bg-white p-6 shadow-xl modal-box">
                    <div id="modal-header" class="model-header">
                        <h3 id="tittleAnggota" class="modal-tittle">Data Anggota</h3>
                        <button type="submit" class="modal-close" data-modal-close="Tutup">&times;</button>
                    </div>
                    <div id="bodyAnggota" class="modal-body">
                        <p>Memuat Data...</p>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>

<script>

    //Logika modal button
   document.addEventListener('DOMContentLoaded', () => {
    const triggers = document.querySelectorAll('[data-modal-target]');
    const modals = document.querySelectorAll('[role="dialog"]');
    let activeModal = null;

    function openModal(modal) {
        if (!modal) return;
        if (activeModal && activeModal !== modal) {
            closeModal(activeModal);
        }
        modal.hidden = false;
        activeModal = modal;
        document.body.classList.add('no-scroll');

        if (modal.id === 'modalAnggota' && typeof loadAnggota === 'function') {
            loadAnggota();
        } else if (modal.id === 'modalRekap' && typeof loadRekap === 'function') {
            loadRekap();
        }
    }

    function closeModal(modal) {
        if (!modal) return;
        modal.hidden = true;
        if (activeModal === modal) {
            activeModal = null;
        }
        const stillOpen = Array.from(modals).some((m) => !m.hidden);
        if (!stillOpen) {
            document.body.classList.remove('no-scroll');
        }
    }

    triggers.forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetModal = document.getElementById(btn.dataset.modalTarget);
            openModal(targetModal);
        });
    });

    modals.forEach((modal) => {
        modal.querySelectorAll('[data-modal-close]').forEach((closeBtn) => {
            closeBtn.addEventListener('click', () => closeModal(modal));
        });
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                closeModal(modal);
            }
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && activeModal) {
            closeModal(activeModal);
        }
    });

    //Logika Absensi
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const inputKode = document.getElementById('kode-absensi');
    const btnToggle = document.getElementById('btnToggleAbsensi');
    const btnrefresh = document.getElementById('btnRefreshCode');
    const statusBadge = document.getElementById('statusAbsensi');
    const statusText = document.getElementById('statusText');
    const statusDot = document.getElementById('statusDot');

    let activeCode = null;
    let isOpen = false;

    function setButtonState (openState){
       isOpen = openState;
        btnToggle.textContent = isOpen ? 'Tutup Absensi' : 'Buka Absensi';
        btnToggle.classList.toggle('bg-red-500', isOpen);
        btnToggle.classList.toggle('bg-brand-blue', !isOpen);
        btnToggle.classList.toggle('hover:bg-blue-900', !isOpen);
        btnToggle.classList.toggle('hover:bg-red-600', isOpen);
        statusBadge.classList.toggle('bg-emerald-100', isOpen);
        statusBadge.classList.toggle('text-emerald-800', isOpen);
        statusBadge.classList.toggle('bg-slate-100', !isOpen);
        statusBadge.classList.toggle('text-slate-600', !isOpen);
        statusText.textContent = isOpen ? 'Absensi dibuka' : 'Absensi ditutup';
        statusDot.classList.toggle('bg-emerald-500', isOpen);
        statusDot.classList.toggle('bg-slate-400', !isOpen);
    }

    async function buatKodebaru() {
        const res = await fetch('/attedance-codes', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            credentials: 'same-origin',
            body: JSON.stringify({expires_in_minutes : 10}),
        });
        const data = await res.json();
        if (!res.ok){
            alert(data.message || 'Gagal Membuat Kode Absensi');
            return;
        }
        inputKode.value = data.code ?? '';
        activeCode = data.id ?? null;
        setButtonState(true);
                if (!activeCode){
            await cekKodeAktif();
        }
    }
    async function  tutupkode() {
        if (!activeCode){
            setButtonState(false);
            inputKode.value = '';
            return;
        }
        const res = await fetch(`/attedance-codes/${activeCode}/close`, {
            method: "GET",
            headers : {
                'Accept' : 'application/json',
            },
            credentials: 'same-origin'
        });
        const data = await res.json();
        if (!res.ok){
            alert(data.message || 'Gagal menutup absensi');
            return;
        }
        activeCode = null;
        inputKode.value = '';
        setButtonState(false);
    }
    async function cekKodeAktif() {
        const res = await fetch('/attedance-codes/active',{
            method: 'GET',
            headers: {
                'Accept': 'application/json',
            },
            credentials: 'same-origin',
        });
        const data = await res.json();
        if (res.ok && data.data){
            activeCode = data.data.id;
            inputKode.value = data.data.code;
            setButtonState(true); 
        }else{
            activeCode = null;
            inputKode.value = '';
            setButtonState(false)
        }
    }
    btnToggle.addEventListener('click',async() => {
        if (isOpen){
            await tutupkode();
        }else{
            await buatKodebaru();
        }
    });
    btnrefresh.addEventListener('click',async () => {
        await buatKodebaru();
    });
    cekKodeAktif()
   });
</script>
</html>