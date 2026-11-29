<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Template {{ $judul }} — {{ $form->nama }}{{ ! empty($denganKunci) ? ' (Kunci)' : '' }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #111;
            line-height: 1.45;
        }

        h1 {
            font-size: 18px;
            margin: 0 0 6px;
        }

        .meta {
            color: #444;
            margin-bottom: 18px;
        }

        .meta div {
            margin-bottom: 2px;
        }

        .question {
            border: 1px solid #ccc;
            border-radius: 4px;
            padding: 10px 12px;
            margin-bottom: 12px;
            page-break-inside: avoid;
        }

        .question-title {
            font-weight: bold;
            margin-bottom: 8px;
        }

        .required {
            color: #c00;
        }

        .jenis {
            font-size: 10px;
            color: #666;
            font-weight: normal;
        }

        .blank-line {
            border-bottom: 1px solid #999;
            height: 22px;
            margin-top: 6px;
        }

        .blank-box {
            border: 1px solid #999;
            min-height: 56px;
            margin-top: 6px;
        }

        .option {
            margin: 4px 0 4px 4px;
        }

        .option.kunci {
            font-weight: bold;
            color: #0a7a2f;
        }

        .mark {
            display: inline-block;
            width: 12px;
            height: 12px;
            border: 1px solid #333;
            margin-right: 6px;
            vertical-align: middle;
        }

        .mark.round {
            border-radius: 50%;
        }

        .mark.filled {
            background: #0a7a2f;
            border-color: #0a7a2f;
        }

        .badge-kunci {
            display: inline-block;
            margin-left: 6px;
            padding: 1px 6px;
            font-size: 9px;
            font-weight: bold;
            color: #fff;
            background: #0a7a2f;
            border-radius: 3px;
        }
    </style>
</head>
<body>
    @php
        $denganKunci = ! empty($denganKunci);
    @endphp
    <h1>{{ $form->nama }}{{ $denganKunci ? ' (dengan kunci)' : '' }}</h1>
    <div class="meta">
        <div><strong>Jenis:</strong> {{ $judul }}</div>
        <div><strong>BLK:</strong> {{ $form->blk->nama_lembaga ?? '-' }}</div>
        @if ($form->deskripsi)
            <div><strong>Deskripsi:</strong> {{ $form->deskripsi }}</div>
        @endif
        @if ($denganKunci)
            <div><strong>Mode:</strong> PDF dengan kunci jawaban</div>
        @endif
    </div>

    @forelse ($form->pertanyaan as $index => $row)
        @php
            $jenisSoal = (int) $row->jenis_pertanyaan;
            $labelJenis = \App\Models\BLK\EtamBlkFormPertanyaan::jenisPertanyaanLabels()[$jenisSoal] ?? '-';
            $pilihan = $row->daftarPilihan();
            $kunci = (string) ($row->kunci ?? '');
        @endphp
        <div class="question">
            <div class="question-title">
                {{ $index + 1 }}. {{ $row->pertanyaan }}
                @if ((int) $row->wajib === 1)
                    <span class="required">*</span>
                @endif
                @if ($jenis !== 'cbt')
                    <span class="jenis">({{ $labelJenis }})</span>
                @endif
            </div>

            @if ($jenisSoal === \App\Models\BLK\EtamBlkFormPertanyaan::JENIS_TEKS)
                <div class="blank-line"></div>
            @elseif ($jenisSoal === \App\Models\BLK\EtamBlkFormPertanyaan::JENIS_PARAGRAF)
                <div class="blank-box"></div>
            @elseif (in_array($jenisSoal, [
                \App\Models\BLK\EtamBlkFormPertanyaan::JENIS_PILIHAN,
                \App\Models\BLK\EtamBlkFormPertanyaan::JENIS_CHECKBOX,
            ], true))
                @forelse ($pilihan as $opsi)
                    @php
                        $isKunci = $denganKunci && $kunci !== '' && (string) $opsi === $kunci;
                    @endphp
                    <div class="option {{ $isKunci ? 'kunci' : '' }}">
                        <span class="mark {{ $jenisSoal === \App\Models\BLK\EtamBlkFormPertanyaan::JENIS_PILIHAN ? 'round' : '' }} {{ $isKunci ? 'filled' : '' }}"></span>
                        {{ $opsi }}
                        @if ($isKunci)
                            <span class="badge-kunci">KUNCI</span>
                        @endif
                    </div>
                @empty
                    <div class="blank-line"></div>
                @endforelse
            @else
                <div class="blank-line"></div>
            @endif
        </div>
    @empty
        <p>Belum ada pertanyaan pada template ini.</p>
    @endforelse
</body>
</html>
