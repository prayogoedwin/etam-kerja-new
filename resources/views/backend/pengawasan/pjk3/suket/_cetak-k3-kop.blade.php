@php
    $logoKaltim = $logoKaltim ?? asset('assets/etam_fe/images/logo/logo_kaltim.png');
@endphp
<table class="kop">
    <tr>
        <td class="kop-logo">
            <img src="{{ $logoKaltim }}" alt="Lambang Kalimantan Timur">
        </td>
        <td class="kop-text">
            <p class="pemda">PEMERINTAH PROVINSI KALIMANTAN TIMUR</p>
            <p class="dinas">DINAS TENAGA KERJA DAN TRANSMIGRASI</p>
            <p class="alamat">
                Jalan Kemakmuran No. 02, Samarinda, Kalimantan Timur 75117<br>
                Telepon (0541) 767242/767241, Faksimile (0541) 735973<br>
                Pos-el disnakertrans@kaltimprov.go.id; Laman https://disnakertrans.kaltimprov.go.id/
            </p>
        </td>
    </tr>
</table>
<hr class="kop-garis">
