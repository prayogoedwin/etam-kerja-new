@php
    $linkDokumen = $ajuan->link_gdrive_dokumen8;
@endphp

@if (is_string($linkDokumen) && preg_match('~^https?://~i', $linkDokumen) && filter_var($linkDokumen, FILTER_VALIDATE_URL))
    <a href="{{ $linkDokumen }}" target="_blank" rel="noopener noreferrer">{{ $linkDokumen }}</a>
@else
    {{ $linkDokumen ?: '-' }}
@endif
