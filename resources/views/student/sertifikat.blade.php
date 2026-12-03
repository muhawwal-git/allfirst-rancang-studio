<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sertifikat Kelulusan — {{ $sertifikat->nomor_sertifikat }} — {{ $sertifikat->user->name }}</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700;800&display=swap" rel="stylesheet">

    <!-- Vite Styles -->
    @vite(['resources/css/app.css'])

    <style>
        @page {
            size: A4 landscape;
            margin: 0;
        }
        @media print {
            html, body {
                width: 297mm;
                height: 210mm;
                margin: 0 !important;
                padding: 0 !important;
                background: white !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .no-print {
                display: none !important;
            }
            .certificate-stage {
                padding: 0 !important;
                margin: 0 !important;
                width: 297mm !important;
                height: 210mm !important;
                max-width: none !important;
            }
            .certificate-container {
                width: 297mm !important;
                height: 210mm !important;
                max-width: none !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                border: none !important;
            }
        }
    </style>
</head>
<body class="bg-[#F8FAFC] text-slate-900 min-h-screen flex flex-col items-center py-6 sm:py-8 px-4 sm:px-6 lg:px-8 antialiased">

    <!-- Header Bar (No Print) -->
    <div class="no-print w-full max-w-[1040px] mb-5 flex flex-col sm:flex-row items-center justify-between gap-4 p-4 rounded-2xl bg-white border border-[#E2E8F0] shadow-sm">
        <div class="flex items-center gap-3">
            @auth
                <a href="{{ route('student.dashboard') }}"
                   class="px-3.5 py-2 rounded-xl text-xs font-semibold text-[#0F172A] bg-white border border-[#E2E8F0] hover:bg-slate-50 transition-colors shadow-sm">
                    &larr; Kembali ke Dashboard
                </a>
            @else
                <a href="{{ route('home') }}"
                   class="px-3.5 py-2 rounded-xl text-xs font-semibold text-[#0F172A] bg-white border border-[#E2E8F0] hover:bg-slate-50 transition-colors shadow-sm">
                    &larr; Beranda Studio
                </a>
            @endauth
            <span class="text-xs font-semibold text-[#047857]">
                ✓ Sertifikat Resmi Digital &middot; Allfirst Rancang Studio
            </span>
        </div>

        <button type="button" onclick="window.print()"
                class="px-5 py-2.5 rounded-xl text-xs font-semibold text-white bg-gradient-to-r from-[#D11F2E] to-[#9E111B] hover:brightness-105 border border-[#BA151C] shadow-sm transition-all flex items-center gap-2 cursor-pointer">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
            </svg>
            <span>Unduh / Cetak Sertifikat (PDF)</span>
        </button>
    </div>

    <!-- SERTIFIKAT RESMI ALLFIRST RANCANG STUDIO (Template Asli A4 Landscape 1.414:1) -->
    <div class="certificate-stage w-full max-w-[1040px]">
        <div class="certificate-container relative w-full aspect-[1.4142/1] bg-white rounded-xl shadow-xl overflow-hidden select-none border border-[#E2E8F0]"
             style="container-type: inline-size;">

            <!-- Background Template Resmi dari Allfirst Rancang Studio -->
            <img src="{{ asset('images/template-sertifikat.jpg') }}"
                 alt="Template Sertifikat Allfirst Rancang Studio"
                 class="absolute inset-0 w-full h-full object-cover pointer-events-none">

            <!-- 1. Nama Lengkap Peserta -->
            <div class="absolute left-[10%] right-[10%] text-center" style="top: 38.5%;">
                <h1 class="font-heading font-extrabold text-[#1E293B] uppercase tracking-wide leading-tight"
                    style="font-size: clamp(14px, 3.15cqw, 36px);">
                    {{ strtoupper($sertifikat->user->name) }}
                </h1>
            </div>

            <!-- 2. Keterangan Program Pelatihan -->
            <div class="absolute left-[16%] right-[16%] text-center" style="top: 46.8%;">
                <p class="font-sans font-medium text-[#334155] leading-snug"
                   style="font-size: clamp(8px, 1.35cqw, 16px);">
                    Telah mengikuti Pelatihan Program <span class="font-semibold text-[#0F172A]">"{{ $sertifikat->kelas->judul }}"</span><br>
                    di Allfirst Rancang Studio, dengan hasil:
                </p>
            </div>

            <!-- 3. Predikat Kelulusan + Garis Merah -->
            <div class="absolute" style="left: 12.8%; top: 55.6%;">
                <div class="font-heading font-extrabold text-[#D11F2E] leading-none"
                     style="font-size: clamp(11px, 2.2cqw, 25px);">
                    {{ $sertifikat->predikat ?? 'Baik' }}
                </div>
                <div class="bg-[#D11F2E] rounded-full mt-[0.45cqw]"
                     style="width: 9.2cqw; height: 0.45cqw;"></div>
            </div>

            <!-- 4. Tanggal Terbit (Menyambung di sebelah kanan 'Makassar,') -->
            <div class="absolute font-sans font-bold text-[#1E293B] leading-none"
                 style="left: 72.1%; top: 65.1%; font-size: clamp(7px, 1.18cqw, 14px);">
                {{ ($sertifikat->tanggal_terbit ?? now())->translatedFormat('d F Y') }}
            </div>

            <!-- 5. Nomor Sertifikat (Menyambung di sebelah kanan 'Sertifikat Nomor :') -->
            <div class="absolute font-sans font-bold text-[#1E293B] leading-none"
                 style="left: 25.0%; top: 82.8%; font-size: clamp(7px, 1.22cqw, 14px);">
                {{ $sertifikat->nomor_sertifikat }}
            </div>

            <!-- 6. Stempel Studio & Tanda Tangan Pimpinan (Overlap ~40%) -->
            <div class="absolute pointer-events-none"
                 style="right: 11.2%; bottom: 15.8%; width: 25.5cqw; height: 10.5cqw;">
                <!-- Stempel Resmi (Layer Bawah) -->
                <img src="{{ asset('images/stempel-allfirst.png') }}"
                     alt="Stempel Allfirst Rancang Studio"
                     class="absolute left-0 bottom-[0.6cqw] w-[14.2cqw] h-auto object-contain opacity-90 mix-blend-multiply z-10 -rotate-2">

                <!-- Tanda Tangan Ir. Muhammad Asrul (Layer Atas, Menumpuk ~40% di atas Stempel) -->
                <img src="{{ asset('images/ttd-asrul.png') }}"
                     alt="Tanda Tangan Ir. Muhammad Asrul, ST., MOS"
                     class="absolute right-[1.2cqw] bottom-0 w-[16.5cqw] h-auto object-contain mix-blend-multiply z-20">
            </div>

        </div>
    </div>

</body>
</html>
