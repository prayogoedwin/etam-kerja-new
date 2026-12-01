<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Eksekutif - Ketenagakerjaan</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="icon" href="{{ asset('assets/etam_be/images/logo/icon_etam.png') }}" type="image/x-icon">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            min-height: 100vh;
            color: #fff;
            overflow-y: auto;
        }

        .dashboard {
            padding: 20px;
            min-height: 100vh;
        }

        /* Header */
        /* ===== Header ===== */
        .header {
            display: flex;
            flex-wrap: wrap;               /* ✅ agar turun baris di layar kecil */
            justify-content: space-between;
            align-items: center;
            gap: 12px 20px;                /* ✅ jarak antar item (row gap, column gap) */
            padding: 0 0 20px;
            border-bottom: 1px solid rgba(148, 163, 184, 0.15); /* opsional, biar rapi */
        }

        .header-title {
            font-size: 1.5rem;
            font-weight: 800;
            margin: 0;
            line-height: 1.3;
            background: linear-gradient(90deg, #60a5fa, #4ade80);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* Grup kanan: link + timestamp + logout */
        .header-actions {
            display: flex;
            flex-wrap: wrap;               /* ✅ ikut wrap di layar kecil */
            align-items: center;
            gap: 16px;
        }

        /* tautan navigasi di header dashboard */
        .header-nav-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            font-size: 0.875rem;
            font-weight: 600;
            color: #e2e8f0;
            background: linear-gradient(135deg, #3b82f6, #22c55e);
            border-radius: 8px;
            text-decoration: none;
            white-space: nowrap;           /* ✅ jangan pecah teks */
            transition: transform 0.15s ease, box-shadow 0.15s ease, opacity 0.15s ease;
        }

        .header-nav-link:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.35);
            opacity: 0.92;
            color: #fff;
            text-decoration: none;
        }

        .header-nav-link i {
            font-size: 0.9rem;
        }

        /* Timestamp */
        .header .timestamp {
            font-size: 0.75rem;
            color: #94a3b8;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .header .timestamp strong {
            color: #cbd5e1;
            font-weight: 600;
        }

        /* ✅ Tombol Logout */
        .header-logout {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            font-size: 0.8rem;
            font-weight: 600;
            color: #fecaca;
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.4);
            border-radius: 8px;
            text-decoration: none;
            white-space: nowrap;
            transition: background 0.15s ease, color 0.15s ease;
        }

        .header-logout:hover {
            background: rgba(239, 68, 68, 0.3);
            color: #fff;
            text-decoration: none;
        }

        /* Grid Layout - 4 columns */
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            align-items: start;
        }

        /* Column wrapper for stacked cards */
        .card-column {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        /* Cards */
        .card {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 16px;
            padding: 20px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            flex-direction: column;
        }

        .card-header {
            margin-bottom: 12px;
        }

        .card-title {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #94a3b8;
            font-weight: 600;
        }

        .card-body {
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        /* Big Numbers */
        .big-number {
            font-size: 2.5rem;
            font-weight: 800;
            line-height: 1;
            margin-bottom: 4px;
        }

        .subtitle {
            font-size: 0.7rem;
            color: #94a3b8;
            margin-bottom: 12px;
        }

        /* Card Pencari */
        .card-pencari {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.15), rgba(37, 99, 235, 0.05));
            border-color: rgba(59, 130, 246, 0.3);
        }

        .card-pencari .big-number {
            color: #60a5fa;
        }

        /* Card Diterima */
        .card-diterima {
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.15), rgba(22, 163, 74, 0.05));
            border-color: rgba(34, 197, 94, 0.3);
        }

        .card-diterima .big-number {
            color: #4ade80;
        }

        /* Card Ex-Tambang */
        .card-ex-tambang {
            background: linear-gradient(135deg, rgba(249, 115, 22, 0.15), rgba(234, 88, 12, 0.05));
            border-color: rgba(249, 115, 22, 0.3);
        }

        .card-ex-tambang .big-number {
            color: #fb923c;
        }

        .card-ex-tambang .kebutuhan-row {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        /* Card Penyedia */
        .card-penyedia {
            background: linear-gradient(135deg, rgba(14, 165, 233, 0.15), rgba(2, 132, 199, 0.05));
            border-color: rgba(14, 165, 233, 0.3);
        }

        .card-penyedia .big-number {
            color: #38bdf8;
        }

        /* Card Lowongan */
        .card-lowongan {
            background: linear-gradient(135deg, rgba(251, 191, 36, 0.15), rgba(245, 158, 11, 0.05));
            border-color: rgba(251, 191, 36, 0.3);
        }

        .card-lowongan .big-number {
            color: #fbbf24;
        }

        /* Card Sektor */
        .card-sektor {
            background: linear-gradient(135deg, rgba(236, 72, 153, 0.15), rgba(219, 39, 119, 0.05));
            border-color: rgba(236, 72, 153, 0.3);
        }

        .card-blk {
            background: linear-gradient(135deg, rgba(45, 212, 191, 0.15), rgba(13, 148, 136, 0.05));
            border-color: rgba(45, 212, 191, 0.3);
        }

        .card-blk .big-number {
            color: #2dd4bf;
        }

        .card-pp {
            background: linear-gradient(135deg, rgba(129, 140, 248, 0.15), rgba(99, 102, 241, 0.05));
            border-color: rgba(129, 140, 248, 0.3);
        }

        .card-pp .big-number {
            color: #a5b4fc;
        }

        .card-pjk3 {
            background: linear-gradient(135deg, rgba(244, 114, 182, 0.15), rgba(219, 39, 119, 0.05));
            border-color: rgba(244, 114, 182, 0.3);
        }

        .card-pjk3 .big-number {
            color: #f9a8d4;
        }

        .card-suket {
            background: linear-gradient(135deg, rgba(74, 222, 128, 0.15), rgba(22, 163, 74, 0.05));
            border-color: rgba(74, 222, 128, 0.3);
        }

        .card-suket .big-number {
            color: #86efac;
        }

        .card-integrasi {
            background: linear-gradient(135deg, rgba(168, 85, 247, 0.15), rgba(126, 34, 206, 0.05));
            border-color: rgba(168, 85, 247, 0.35);
            margin-bottom: 16px;
        }

        .integrasi-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .integrasi-item {
            padding: 12px 14px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            border: 1px solid rgba(168, 85, 247, 0.2);
        }

        .integrasi-head {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }

        .integrasi-head .rank {
            width: 20px;
            height: 20px;
            background: linear-gradient(135deg, #a855f7, #6366f1);
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.65rem;
            font-weight: 700;
            flex-shrink: 0;
        }

        .integrasi-head .name {
            flex: 1;
            font-size: 0.85rem;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .integrasi-head .meta {
            font-size: 0.7rem;
            color: #c4b5fd;
            font-weight: 500;
        }

        .integrasi-metrics {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
        }

        .integrasi-metric {
            text-align: center;
            padding: 8px 6px;
            background: rgba(15, 23, 42, 0.35);
            border-radius: 8px;
        }

        .integrasi-metric .value {
            display: block;
            font-size: 1.1rem;
            font-weight: 800;
            color: #c4b5fd;
            line-height: 1.1;
        }

        .integrasi-metric .label {
            display: block;
            margin-top: 2px;
            font-size: 0.55rem;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #94a3b8;
        }

        /* Gender Split */
        .gender-split {
            display: flex;
            gap: 12px;
            margin-bottom: 12px;
            padding-bottom: 12px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .gender-item {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .gender-icon {
            width: 24px;
            height: 24px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 0.75rem;
        }

        .male-icon {
            background: rgba(59, 130, 246, 0.3);
            color: #60a5fa;
        }

        .female-icon {
            background: rgba(236, 72, 153, 0.3);
            color: #f472b6;
        }

        .gender-number {
            font-size: 1rem;
            font-weight: 700;
        }

        .gender-label {
            font-size: 0.55rem;
            color: #94a3b8;
        }

        /* Section Title */
        .section-title {
            font-size: 0.6rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748b;
            margin-bottom: 8px;
            font-weight: 600;
        }

        /* Top List */
        .top-list {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .top-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 10px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 6px;
            font-size: 0.7rem;
        }

        .top-item .rank {
            width: 16px;
            height: 16px;
            background: linear-gradient(135deg, #60a5fa, #4ade80);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.55rem;
            font-weight: 700;
            margin-right: 8px;
            flex-shrink: 0;
        }

        .top-item .name {
            flex: 1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .top-item .count {
            font-weight: 700;
            color: #60a5fa;
            margin-left: 6px;
        }

        /* Kota List */
        .kota-list {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .kota-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 10px;
            background: rgba(34, 197, 94, 0.1);
            border-radius: 6px;
        }

        .kota-item .kota-rank {
            font-size: 0.6rem;
            color: #94a3b8;
            margin-right: 6px;
        }

        .kota-item .kota-name {
            flex: 1;
            font-size: 0.7rem;
            font-weight: 500;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .kota-item .kota-count {
            font-size: 0.9rem;
            font-weight: 700;
            color: #4ade80;
        }

        /* Kebutuhan */
        .kebutuhan-row {
            display: flex;
            gap: 10px;
            margin-bottom: 12px;
            padding-bottom: 10px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .kebutuhan-item {
            flex: 1;
            text-align: center;
            padding: 8px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 6px;
        }

        .kebutuhan-item .k-value {
            font-size: 1.1rem;
            font-weight: 700;
        }

        .kebutuhan-item .k-label {
            font-size: 0.55rem;
            color: #94a3b8;
        }

        .kebutuhan-item.pria .k-value {
            color: #60a5fa;
        }

        .kebutuhan-item.wanita .k-value {
            color: #f472b6;
        }

        /* Lamaran Stats */
        .lamaran-section {
            padding-top: 12px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            margin-top: 12px;
        }

        .lamaran-big {
            text-align: center;
            margin-bottom: 10px;
        }

        .lamaran-big .l-value {
            font-size: 1.8rem;
            font-weight: 800;
            color: #fbbf24;
        }

        .lamaran-big .l-label {
            font-size: 0.6rem;
            color: #94a3b8;
        }

        .lamaran-detail {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
        }

        .lamaran-badge {
            padding: 5px 8px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 4px;
            font-size: 0.6rem;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .lamaran-badge .badge-count {
            font-weight: 700;
            color: #fbbf24;
        }

        /* Stat Row */
        .stat-row {
            display: flex;
            gap: 12px;
            margin-bottom: 8px;
        }

        .stat-box {
            flex: 1;
            text-align: center;
            padding: 12px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
        }

        .stat-box .stat-value {
            font-size: 1.8rem;
            font-weight: 800;
            color: #4ade80;
        }

        .stat-box .stat-label {
            font-size: 0.6rem;
            color: #94a3b8;
            margin-top: 4px;
        }

        .stat-box.highlight .stat-value {
            color: #fbbf24;
        }

        /* Compact stat boxes (match kebutuhan-item size) */
        .stat-row.compact {
            gap: 10px;
        }

        .stat-row.compact .stat-box {
            padding: 8px;
            border-radius: 6px;
        }

        .stat-row.compact .stat-box .stat-value {
            font-size: 1.1rem;
            font-weight: 700;
        }

        .stat-row.compact .stat-box .stat-label {
            font-size: 0.55rem;
            margin-top: 2px;
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .cards-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 640px) {
            .cards-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <!-- Header -->
        <div class="header">
            <h1 class="header-title">📊 Dashboard Eksekutif Ketenagakerjaan</h1>

            <div class="header-actions">
                @if (Auth::user()?->adalahKepalaDinas())
                    <a class="header-nav-link" href="{{ route('tte.menunggu') }}">
                        <i class="feather icon-edit-3"></i> TTE
                    </a>
                @endif

                <div class="timestamp">
                    <span>Diperbarui:</span>
                    <strong>{{ $generated_at }}</strong>
                </div>

                <a href="{{ route('logout') }}" class="header-logout">
                    <i class="feather icon-lock"></i> Logout
                </a>
            </div>
        </div>

        <div class="card card-integrasi">
            <div class="card-header">
                <div class="card-title">🔗 Top 5 User Integrasi</div>
            </div>
            <div class="card-body">
                <div class="integrasi-list">
                    @forelse($top_integrasi as $index => $item)
                    <div class="integrasi-item">
                        <div class="integrasi-head">
                            <span class="rank">{{ $index + 1 }}</span>
                            <span class="name">
                                {{ $item->username }}{{ $item->keterangan ? ' — '.$item->keterangan : '' }}
                                <span class="meta">(#{{ $item->id }})</span>
                            </span>
                        </div>
                        <div class="integrasi-metrics">
                            <div class="integrasi-metric">
                                <span class="value">{{ number_format($item->pencari) }}</span>
                                <span class="label">Pencari Kerja</span>
                            </div>
                            <div class="integrasi-metric">
                                <span class="value">{{ number_format($item->perusahaan) }}</span>
                                <span class="label">Perusahaan</span>
                            </div>
                            <div class="integrasi-metric">
                                <span class="value">{{ number_format($item->lowongan) }}</span>
                                <span class="label">Lowongan</span>
                            </div>
                        </div>
                    </div>
                    @empty
                    <div class="integrasi-item">
                        <div class="integrasi-head">
                            <span class="name">Belum ada data user integrasi</span>
                        </div>
                    </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- 5 Cards Grid -->
        <div class="cards-grid">
            <!-- Column 1: Pencari Kerja -->
            <div class="card-column">
                <!-- Card: Pencari Kerja Aktif -->
                <div class="card card-pencari">
                    <div class="card-header">
                        <div class="card-title">👤 Pencari Kerja Aktif</div>
                    </div>
                    <div class="card-body">
                        <div class="big-number">{{ number_format($pencari['total']) }}</div>
                        <div class="subtitle">Belum diterima kerja</div>

                        <div class="gender-split">
                            <div class="gender-item">
                                <div class="gender-icon male-icon">♂</div>
                                <div>
                                    <div class="gender-number">{{ number_format($pencari['laki_laki']) }}</div>
                                    <div class="gender-label">Laki-laki</div>
                                </div>
                            </div>
                            <div class="gender-item">
                                <div class="gender-icon female-icon">♀</div>
                                <div>
                                    <div class="gender-number">{{ number_format($pencari['perempuan']) }}</div>
                                    <div class="gender-label">Perempuan</div>
                                </div>
                            </div>
                        </div>

                        <div class="section-title">♿ Status Disabilitas</div>
                        <div class="stat-row compact">
                            <div class="stat-box">
                                <div class="stat-value">{{ number_format($pencari['disabilitas_total']) }}</div>
                                <div class="stat-label">Disabilitas</div>
                            </div>
                            <div class="stat-box">
                                <div class="stat-value">{{ number_format($pencari['non_disabilitas_total']) }}</div>
                                <div class="stat-label">Bukan Disabilitas</div>
                            </div>
                        </div>
                        <div class="stat-row compact">
                            <div class="stat-box">
                                <div class="stat-value">{{ number_format($pencari['disabilitas_laki_laki']) }}</div>
                                <div class="stat-label">Laki-laki Disabilitas</div>
                            </div>
                            <div class="stat-box">
                                <div class="stat-value">{{ number_format($pencari['disabilitas_perempuan']) }}</div>
                                <div class="stat-label">Perempuan Disabilitas</div>
                            </div>
                        </div>

                        <div class="section-title">📍 Top 3 Kab/Kota</div>
                        <div class="kota-list">
                            @forelse($pencari['top_kota'] as $index => $kota)
                            <div class="kota-item">
                                <span class="kota-rank">#{{ $index + 1 }}</span>
                                <span class="kota-name">{{ $kota->nama }}</span>
                                <span class="kota-count">{{ number_format($kota->total) }}</span>
                            </div>
                            @empty
                            <div class="kota-item">
                                <span class="kota-name">Tidak ada data</span>
                            </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- Card: Ex-Tambang -->
                <div class="card card-ex-tambang">
                    <div class="card-header">
                        <div class="card-title">⛏️ Pencari Kerja Ex-Tambang</div>
                    </div>
                    <div class="card-body">
                        <div class="big-number">{{ number_format($ex_tambang['total']) }}</div>
                        <div class="subtitle">Total pencari ex-tambang</div>

                        <div class="kebutuhan-row">
                            <div class="kebutuhan-item pria">
                                <div class="k-value">{{ number_format($ex_tambang['laki_laki']) }}</div>
                                <div class="k-label">Laki-laki</div>
                            </div>
                            <div class="kebutuhan-item wanita">
                                <div class="k-value">{{ number_format($ex_tambang['perempuan']) }}</div>
                                <div class="k-label">Perempuan</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card: Pencari Diterima -->
                <div class="card card-diterima">
                    <div class="card-header">
                        <div class="card-title">✅ Pencari Sudah Bekerja</div>
                    </div>
                    <div class="card-body">
                        <div class="stat-row">
                            <div class="stat-box">
                                <div class="stat-value">{{ number_format($pencari_diterima['total_diterima']) }}</div>
                                <div class="stat-label">Total Diterima Kerja</div>
                            </div>
                        </div>
                        <div class="stat-row" style="display: none;">
                            <div class="stat-box highlight">
                                <div class="stat-value">{{ number_format($pencari_diterima['total_ditempatkan']) }}</div>
                                <div class="stat-label">Ditempatkan via Aplikasi</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card card-blk">
                    <div class="card-header">
                        <div class="card-title">🏫 Pelatihan BLK</div>
                    </div>
                    <div class="card-body">
                        <div class="big-number">{{ number_format($blk_pelatihan['total']) }}</div>
                        <div class="subtitle">Total pelatihan semua BLK</div>

                        <div class="section-title">Per lembaga BLK</div>
                        <div class="kota-list">
                            @forelse($blk_pelatihan['per_blk'] as $index => $blk)
                            <div class="kota-item">
                                <span class="kota-rank">#{{ $index + 1 }}</span>
                                <span class="kota-name">{{ $blk->nama }}</span>
                                <span class="kota-count">{{ number_format($blk->total) }}</span>
                            </div>
                            @empty
                            <div class="kota-item">
                                <span class="kota-name">Tidak ada data</span>
                            </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="card card-blk">
                    <div class="card-header">
                        <div class="card-title">👥 Peserta Pelatihan BLK</div>
                    </div>
                    <div class="card-body">
                        <div class="big-number">{{ number_format($blk_peserta['pendaftar']) }}</div>
                        <div class="subtitle">Total pendaftar semua pelatihan</div>

                        <div class="stat-row compact">
                            <div class="stat-box">
                                <div class="stat-value">{{ number_format($blk_peserta['diterima']) }}</div>
                                <div class="stat-label">Diterima</div>
                            </div>
                            <div class="stat-box highlight">
                                <div class="stat-value">{{ number_format($blk_peserta['lulus']) }}</div>
                                <div class="stat-label">Lulus / Selesai</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Column 2: Perusahaan -->
            <div class="card-column">
                <div class="card card-penyedia">
                    <div class="card-header">
                        <div class="card-title">🏢 Perusahaan Terdaftar</div>
                    </div>
                    <div class="card-body">
                        <div class="big-number">{{ number_format($penyedia['total']) }}</div>
                        <div class="subtitle">Total perusahaan</div>

                        <div class="section-title">📍 Top 10 Kab/Kota</div>
                        <div class="kota-list">
                            @forelse($penyedia['top_kota'] as $index => $kota)
                            <div class="kota-item">
                                <span class="kota-rank">#{{ $index + 1 }}</span>
                                <span class="kota-name">{{ $kota->nama }}</span>
                                <span class="kota-count">{{ number_format($kota->total) }}</span>
                            </div>
                            @empty
                            <div class="kota-item">
                                <span class="kota-name">Tidak ada data</span>
                            </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- Card: Top 5 Sektor Perusahaan -->
                <div class="card card-penyedia">
                    <div class="card-header">
                        <div class="card-title">🏭 Top 5 Sektor Perusahaan</div>
                    </div>
                    <div class="card-body">
                        <ul class="top-list">
                            @forelse($sektor_perusahaan as $index => $item)
                            <li class="top-item">
                                <span class="rank">{{ $index + 1 }}</span>
                                <span class="name">{{ $item->nama }}</span>
                                <span class="count">{{ number_format($item->total) }}</span>
                            </li>
                            @empty
                            <li class="top-item">
                                <span class="name">Tidak ada data</span>
                            </li>
                            @endforelse
                        </ul>
                    </div>
                </div>

                <div class="card card-pp">
                    <div class="card-header">
                        <div class="card-title">📄 Pengajuan PP</div>
                    </div>
                    <div class="card-body">
                        <div class="big-number">{{ number_format($pp['total']) }}</div>
                        <div class="subtitle">Total pengajuan Peraturan Perusahaan</div>

                        <div class="stat-row compact">
                            <div class="stat-box highlight">
                                <div class="stat-value">{{ number_format($pp['proses']) }}</div>
                                <div class="stat-label">Proses</div>
                            </div>
                            <div class="stat-box">
                                <div class="stat-value">{{ number_format($pp['terbit_sk']) }}</div>
                                <div class="stat-label">Terbit SK</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Column 3: Pendidikan & Jurusan -->
            <div class="card-column">
                <!-- Card: Top 5 Pendidikan -->
                <div class="card">
                    <div class="card-header">
                        <div class="card-title">🎓 Top 5 Pendidikan</div>
                    </div>
                    <div class="card-body">
                        <ul class="top-list">
                            @forelse($pendidikan as $index => $item)
                            <li class="top-item">
                                <span class="rank">{{ $index + 1 }}</span>
                                <span class="name">{{ $item->nama }}</span>
                                <span class="count">{{ number_format($item->total) }}</span>
                            </li>
                            @empty
                            <li class="top-item">
                                <span class="name">Tidak ada data</span>
                            </li>
                            @endforelse
                        </ul>
                    </div>
                </div>

                <!-- Card: Top 5 Jurusan -->
                <div class="card">
                    <div class="card-header">
                        <div class="card-title">📚 Top 5 Jurusan</div>
                    </div>
                    <div class="card-body">
                        <ul class="top-list">
                            @forelse($jurusan as $index => $item)
                            <li class="top-item">
                                <span class="rank">{{ $index + 1 }}</span>
                                <span class="name">{{ $item->nama }}</span>
                                <span class="count">{{ number_format($item->total) }}</span>
                            </li>
                            @empty
                            <li class="top-item">
                                <span class="name">Tidak ada data</span>
                            </li>
                            @endforelse
                        </ul>
                    </div>
                </div>

                <!-- Card: BKK Provinsi -->
                <div class="card card-penyedia">
                    <div class="card-header">
                        <div class="card-title">🏫 BKK Provinsi</div>
                    </div>
                    <div class="card-body">
                        <div class="big-number">{{ number_format($bkk['total']) }}</div>
                        <div class="subtitle">Total Jumlah BKK yang terdaftar</div>

                        <div class="section-title">📍 5 Kab/Kota dengan BKK Paling Banyak</div>
                        <div class="kota-list">
                            @forelse($bkk['top_kabkota'] as $index => $kabkota)
                            <div class="kota-item">
                                <span class="kota-rank">#{{ $index + 1 }}</span>
                                <span class="kota-name">{{ $kabkota->nama }}</span>
                                <span class="kota-count">{{ number_format($kabkota->total) }}</span>
                            </div>
                            @empty
                            <div class="kota-item">
                                <span class="kota-name">Tidak ada data</span>
                            </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="card card-pjk3">
                    <div class="card-header">
                        <div class="card-title">🛡️ PJK3</div>
                    </div>
                    <div class="card-body">
                        <div class="big-number">{{ number_format($pjk3['total']) }}</div>
                        <div class="subtitle">Total PJK3 terverifikasi</div>

                        <div class="stat-row compact">
                            <div class="stat-box">
                                <div class="stat-value">{{ number_format($pjk3['aktif']) }}</div>
                                <div class="stat-label">Aktif</div>
                            </div>
                            <div class="stat-box highlight">
                                <div class="stat-value">{{ number_format($pjk3['nonaktif']) }}</div>
                                <div class="stat-label">Nonaktif</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Column 4: Lowongan + Sektor Lowongan -->
            <div class="card-column">
                <div class="card card-lowongan">
                    <div class="card-header">
                        <div class="card-title">💼 Lowongan Aktif</div>
                    </div>
                    <div class="card-body">
                        <div class="big-number">{{ number_format($lowongan['total']) }}</div>
                        <div class="subtitle">Lowongan tersedia</div>

                        <div class="kebutuhan-row">
                            <div class="kebutuhan-item pria">
                                <div class="k-value">{{ number_format($lowongan['kebutuhan_pria']) }}</div>
                                <div class="k-label">Kebutuhan Pria</div>
                            </div>
                            <div class="kebutuhan-item wanita">
                                <div class="k-value">{{ number_format($lowongan['kebutuhan_wanita']) }}</div>
                                <div class="k-label">Kebutuhan Wanita</div>
                            </div>
                        </div>

                        <div class="section-title">📍 Top 5 Kab/Kota</div>
                        <div class="kota-list">
                            @forelse($lowongan['top_kota'] as $index => $kota)
                            <div class="kota-item">
                                <span class="kota-rank">#{{ $index + 1 }}</span>
                                <span class="kota-name">{{ $kota->nama }}</span>
                                <span class="kota-count">{{ number_format($kota->total) }}</span>
                            </div>
                            @empty
                            <div class="kota-item">
                                <span class="kota-name">Tidak ada data</span>
                            </div>
                            @endforelse
                        </div>

                        <div class="lamaran-section">
                            <div class="lamaran-big">
                                <div class="l-value">{{ number_format($lowongan['lamaran_proses']) }}</div>
                                <div class="l-label">Lamaran Dalam Proses</div>
                            </div>
                            @if($lowongan['lamaran_detail']->count() > 0)
                            <div class="lamaran-detail">
                                @foreach($lowongan['lamaran_detail'] as $detail)
                                <div class="lamaran-badge">
                                    <span>{{ $detail->status }}</span>
                                    <span class="badge-count">{{ number_format($detail->total) }}</span>
                                </div>
                                @endforeach
                            </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Card: Top 5 Sektor Lowongan -->
                <div class="card card-sektor">
                    <div class="card-header">
                        <div class="card-title">🏭 Top 5 Sektor Lowongan</div>
                    </div>
                    <div class="card-body">
                        <ul class="top-list">
                            @forelse($sektor as $index => $item)
                            <li class="top-item">
                                <span class="rank">{{ $index + 1 }}</span>
                                <span class="name">{{ $item->nama }}</span>
                                <span class="count">{{ number_format($item->total) }}</span>
                            </li>
                            @empty
                            <li class="top-item">
                                <span class="name">Tidak ada data</span>
                            </li>
                            @endforelse
                        </ul>
                    </div>
                </div>

                <div class="card card-suket">
                    <div class="card-header">
                        <div class="card-title">📑 Ajuan SUKET</div>
                    </div>
                    <div class="card-body">
                        <div class="big-number">{{ number_format($suket['total']) }}</div>
                        <div class="subtitle">Total ajuan SUKET K3</div>

                        <div class="stat-row compact">
                            <div class="stat-box highlight">
                                <div class="stat-value">{{ number_format($suket['proses']) }}</div>
                                <div class="stat-label">Menunggu / Proses</div>
                            </div>
                        </div>
                        <div class="stat-row compact">
                            <div class="stat-box">
                                <div class="stat-value">{{ number_format($suket['layak']) }}</div>
                                <div class="stat-label">Terbit Layak</div>
                            </div>
                            <div class="stat-box">
                                <div class="stat-value">{{ number_format($suket['tidak_layak']) }}</div>
                                <div class="stat-label">Terbit Tidak Layak</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Auto refresh setiap 5 menit
        setTimeout(function() {
            location.reload();
        }, 300000);
    </script>
</body>
</html>
