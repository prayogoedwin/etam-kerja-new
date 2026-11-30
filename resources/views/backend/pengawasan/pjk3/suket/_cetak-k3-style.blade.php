<style>
    @page {
        size: A4 portrait;
        margin: 12mm 16mm 22mm 16mm;
    }
    * { box-sizing: border-box; }
    html, body {
        background: #fff;
    }
    body {
        font-family: Arial, Helvetica, sans-serif;
        font-size: 11pt;
        color: #000;
        margin: 0;
        padding: 0 0 8mm;
        line-height: 1.45;
    }
    .kop {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 6px;
    }
    .kop td { vertical-align: middle; }
    .kop-logo { width: 22mm; padding-right: 4mm; }
    .kop-logo img { width: 20mm; height: auto; }
    .kop-text { text-align: center; }
    .kop-text .pemda {
        font-size: 14pt;
        font-weight: bold;
        letter-spacing: 0.3px;
        margin: 0;
        text-transform: uppercase;
    }
    .kop-text .dinas {
        font-size: 16pt;
        font-weight: bold;
        margin: 1px 0 3px;
        text-transform: uppercase;
    }
    .kop-text .alamat {
        font-size: 9pt;
        margin: 0;
        line-height: 1.35;
    }
    .kop-garis {
        border: none;
        border-top: 1px solid #000;
        border-bottom: 3px solid #000;
        margin: 4px 0 14px;
        height: 0;
    }
    .judul-dok {
        text-align: center;
        font-weight: bold;
        font-size: 12pt;
        text-transform: uppercase;
        margin: 12px 0 4px;
        line-height: 1.35;
    }
    .nomor {
        text-align: center;
        margin: 0 0 14px;
    }
    .yth { margin: 0 0 10px; }
    .yth .label { font-weight: bold; }
    p { text-align: justify; margin: 0 0 8px; }
    h4, .bagian {
        font-size: 11pt;
        font-weight: bold;
        margin: 12px 0 6px;
    }
    table.data { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
    table.data td { vertical-align: top; padding: 2px 0; }
    table.data td.label { width: 38%; }
    table.data td.sep { width: 4%; text-align: center; }
    table.grid { width: 100%; border-collapse: collapse; margin: 8px 0 10px; }
    table.grid th, table.grid td {
        border: 1px solid #000;
        padding: 4px 6px;
        font-size: 10pt;
        vertical-align: top;
    }
    table.grid th { text-align: center; font-weight: bold; }
    .hasil {
        font-size: 12pt;
        font-weight: bold;
        text-align: center;
        margin: 8px 0;
        text-transform: uppercase;
        line-height: 1.35;
    }
    .ttd-block {
        margin-top: 8px;
        page-break-inside: avoid;
    }
    .ttd-block .ttd-tanggal {
        text-align: center;
        margin: 0 0 4px;
    }
    .ttd-wrap {
        width: 78%;
        border-collapse: collapse;
        margin: 0 auto;
        table-layout: fixed;
    }
    .ttd-wrap.ttd-wrap-single {
        width: 42%;
        margin-left: auto;
        margin-right: 0;
    }
    .ttd-wrap td {
        width: 50%;
        text-align: center;
        vertical-align: middle;
        padding: 0 10px;
    }
    .ttd-wrap.ttd-wrap-single td {
        width: 100%;
    }
    .ttd-wrap td.ttd-jabatan {
        vertical-align: bottom;
        height: 28px;
        padding-bottom: 8px;
    }
    .ttd-wrap td.ttd-jabatan p {
        text-align: center;
        margin: 0;
        line-height: 1.3;
        min-height: 28px;
    }
    .ttd-wrap td.ttd-qr-cell {
        vertical-align: bottom;
        height: 28mm;
        padding: 6px 10px 2px;
    }
    .ttd-wrap td.ttd-nama-cell {
        vertical-align: top;
        padding-top: 6px;
    }
    .ttd-wrap td.ttd-nama-cell p { text-align: center; margin: 0; }
    .ttd-single {
        width: 48%;
        float: right;
        text-align: center;
        margin-top: 18px;
        page-break-inside: avoid;
    }
    .ttd-space {
        height: 26mm;
        min-height: 26mm;
        margin: 0 auto;
        text-align: center;
        overflow: hidden;
    }
    .ttd-space .ttd-qr-wrap {
        margin-top: 6mm;
    }
    .ttd-space p { text-align: center; margin: 0; }
    .ttd-nama {
        font-weight: bold;
        text-decoration: underline;
        margin: 0;
    }
    .ttd-meta { margin: 0; font-size: 10.5pt; }
    .tembusan { clear: both; margin-top: 10px; font-size: 10.5pt; }
    .tembusan ol, .tembusan ul { margin: 2px 0 0 18px; padding: 0; }
    .ttd-bsre-wrap, .ttd-qr-wrap {
        width: auto;
        border-collapse: collapse;
        margin: 0 auto;
    }
    .ttd-bsre-wrap td, .ttd-qr-wrap td {
        text-align: center;
        vertical-align: middle;
        padding: 0;
        border: 0;
    }
    .ttd-qr-wrap a {
        text-decoration: none;
        border: 0;
        outline: 0;
        color: inherit;
    }
    .ttd-bsre, .ttd-qr {
        width: 18mm;
        height: 18mm;
        display: block;
        margin: 0 auto;
        border: 0;
    }
    .watermark {
        position: fixed;
        top: 38%;
        left: 12%;
        font-size: 72pt;
        color: rgba(200, 0, 0, .18);
        transform: rotate(-24deg);
        z-index: 0;
        pointer-events: none;
        font-weight: bold;
    }
    .bsre-footer-wrap {
        position: fixed;
        left: 0;
        right: 0;
        bottom: -16mm;
        width: 100%;
        z-index: 10;
    }
    .bsre-footer {
        width: 100%;
        border-collapse: collapse;
        font-family: Arial, Helvetica, sans-serif;
        font-size: 7.5pt;
        line-height: 1.3;
        color: #222;
    }
    .bsre-footer .bsre-logo { width: 30mm; vertical-align: middle; padding-right: 6px; }
    .bsre-footer .bsre-logo img { width: 28mm; height: auto; }
    .bsre-footer .bsre-text { vertical-align: middle; text-align: left; }
    @media print {
        .no-print { display: none; }
        .watermark { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .bsre-footer { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
</style>
