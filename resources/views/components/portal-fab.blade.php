{{-- Floating CTA: Portal Etam Kerja (pojok kanan bawah) --}}
<div id="ekPortal" class="ek-portal" aria-live="polite">
    {{-- Kartu popup --}}
    <div class="ek-portal__card" id="ekPortalCard" role="dialog" aria-labelledby="ekPortalTitle" aria-hidden="true">
        <button type="button" class="ek-portal__close" id="ekPortalClose" aria-label="Tutup">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2"
                stroke-linecap="round">
                <path d="M6 6l12 12M18 6L6 18" />
            </svg>
        </button>

        <div class="ek-portal__head">
            <span class="ek-portal__icon">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="7" height="7" rx="1.5" />
                    <rect x="14" y="3" width="7" height="7" rx="1.5" />
                    <rect x="3" y="14" width="7" height="7" rx="1.5" />
                    <rect x="14" y="14" width="7" height="7" rx="1.5" />
                </svg>
            </span>
            <div>
                <span class="ek-portal__badge"><i></i> Layanan Terpadu</span>
                <h5 class="ek-portal__title" id="ekPortalTitle">Portal Etam Kerja</h5>
            </div>
        </div>

        <p class="ek-portal__text">
            Akses seluruh layanan ketenagakerjaan Disnakertrans Kaltim dalam satu pintu.
        </p>

        <a href="https://etamkerja.kaltimprov.go.id/portal" class="ek-portal__cta" id="ekPortalCta">
            Buka Portal
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2"
                stroke-linecap="round" stroke-linejoin="round">
                <path d="M5 12h14M13 6l6 6-6 6" />
            </svg>
        </a>
    </div>

    {{-- Tombol melayang --}}
    <button type="button" class="ek-portal__fab" id="ekPortalFab" aria-controls="ekPortalCard" aria-expanded="false">
        <span class="ek-portal__pulse"></span>
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"
            stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="3" width="7" height="7" rx="1.5" />
            <rect x="14" y="3" width="7" height="7" rx="1.5" />
            <rect x="3" y="14" width="7" height="7" rx="1.5" />
            <rect x="14" y="14" width="7" height="7" rx="1.5" />
        </svg>
        <span class="ek-portal__fab-label">Portal</span>
    </button>
</div>

<style>
    .ek-portal {
        --ek-green: #57B33E;
        --ek-green-dark: #3f8f2b;
        --ek-ink: #0f1a12;
        position: fixed;
        right: 24px;
        bottom: 24px;
        z-index: 9990;
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 14px;
        font-family: inherit;
    }

    /* ---------- Card ---------- */
    .ek-portal__card {
        position: relative;
        width: 320px;
        max-width: calc(100vw - 32px);
        padding: 22px 22px 20px;
        border-radius: 18px;
        background: #fff;
        box-shadow: 0 24px 48px -12px rgba(15, 26, 18, .28), 0 0 0 1px rgba(15, 26, 18, .06);
        overflow: hidden;
        opacity: 0;
        transform: translateY(16px) scale(.96);
        transform-origin: bottom right;
        pointer-events: none;
        visibility: hidden;
        transition: opacity .35s ease, transform .45s cubic-bezier(.2, .9, .3, 1.2), visibility 0s linear .45s;
    }

    .ek-portal__card::before {
        content: "";
        position: absolute;
        inset: 0 0 auto 0;
        height: 4px;
        background: linear-gradient(90deg, var(--ek-green), #9bd77f, var(--ek-green-dark));
    }

    .ek-portal__card::after {
        content: "";
        position: absolute;
        right: -60px;
        top: -60px;
        width: 160px;
        height: 160px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(87, 179, 62, .14), transparent 70%);
        pointer-events: none;
    }

    .ek-portal.is-open .ek-portal__card {
        opacity: 1;
        transform: none;
        pointer-events: auto;
        visibility: visible;
        transition-delay: 0s;
    }

    .ek-portal__close {
        position: absolute;
        top: 12px;
        right: 12px;
        width: 28px;
        height: 28px;
        display: grid;
        place-items: center;
        border: 0;
        border-radius: 8px;
        background: transparent;
        color: #8a948c;
        cursor: pointer;
        transition: background .2s, color .2s;
        z-index: 1;
    }

    .ek-portal__close:hover {
        background: #f1f4f1;
        color: var(--ek-ink);
    }

    .ek-portal__head {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 12px;
        padding-right: 24px;
    }

    .ek-portal__icon {
        flex: none;
        width: 44px;
        height: 44px;
        display: grid;
        place-items: center;
        border-radius: 12px;
        color: #fff;
        background: linear-gradient(135deg, var(--ek-green), var(--ek-green-dark));
        box-shadow: 0 8px 16px -6px rgba(87, 179, 62, .6);
    }

    .ek-portal__badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 11px;
        font-weight: 600;
        letter-spacing: .04em;
        text-transform: uppercase;
        color: var(--ek-green-dark);
    }

    .ek-portal__badge i {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: var(--ek-green);
        box-shadow: 0 0 0 3px rgba(87, 179, 62, .2);
    }

    .ek-portal__title {
        margin: 2px 0 0;
        font-size: 17px;
        font-weight: 700;
        line-height: 1.25;
        color: var(--ek-ink);
    }

    .ek-portal__text {
        margin: 0 0 16px;
        font-size: 14px;
        line-height: 1.55;
        color: #5b665e;
    }

    .ek-portal__cta {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: 100%;
        padding: 12px 16px;
        border-radius: 12px;
        font-size: 15px;
        font-weight: 600;
        color: #fff !important;
        text-decoration: none !important;
        background: linear-gradient(135deg, var(--ek-green), var(--ek-green-dark));
        box-shadow: 0 10px 20px -8px rgba(63, 143, 43, .7);
        transition: transform .2s, box-shadow .2s;
    }

    .ek-portal__cta svg {
        transition: transform .2s;
    }

    .ek-portal__cta:hover {
        transform: translateY(-1px);
        box-shadow: 0 14px 24px -8px rgba(63, 143, 43, .8);
    }

    .ek-portal__cta:hover svg {
        transform: translateX(3px);
    }

    /* ---------- FAB ---------- */
    .ek-portal__fab {
        position: relative;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        height: 54px;
        padding: 0 22px 0 18px;
        border: 0;
        border-radius: 999px;
        color: #fff;
        font-size: 15px;
        font-weight: 600;
        cursor: pointer;
        background: linear-gradient(135deg, var(--ek-green), var(--ek-green-dark));
        box-shadow: 0 14px 28px -10px rgba(63, 143, 43, .75), 0 0 0 1px rgba(255, 255, 255, .15) inset;
        transition: transform .2s, box-shadow .2s;
    }

    .ek-portal__fab:hover {
        transform: translateY(-2px);
        box-shadow: 0 18px 32px -10px rgba(63, 143, 43, .85);
    }

    .ek-portal__fab:focus-visible,
    .ek-portal__cta:focus-visible,
    .ek-portal__close:focus-visible {
        outline: 3px solid rgba(87, 179, 62, .45);
        outline-offset: 2px;
    }

    .ek-portal__pulse {
        position: absolute;
        inset: 0;
        border-radius: inherit;
        border: 2px solid var(--ek-green);
        animation: ekPulse 2.2s ease-out infinite;
        pointer-events: none;
    }

    .ek-portal.is-open .ek-portal__pulse {
        animation: none;
        opacity: 0;
    }

    @keyframes ekPulse {
        0% {
            transform: scale(1);
            opacity: .7;
        }

        100% {
            transform: scale(1.35, 1.6);
            opacity: 0;
        }
    }

    @media (max-width: 576px) {
        .ek-portal {
            right: 16px;
            bottom: 16px;
        }

        .ek-portal__fab {
            height: 50px;
            padding: 0 18px 0 15px;
        }
    }

    @media (prefers-reduced-motion: reduce) {

        .ek-portal__card,
        .ek-portal__fab,
        .ek-portal__cta,
        .ek-portal__cta svg {
            transition: none;
        }

        .ek-portal__pulse {
            animation: none;
        }
    }
</style>

<script>
    (function() {
        var root = document.getElementById('ekPortal');
        if (!root) return;
        var card = document.getElementById('ekPortalCard');
        var fab = document.getElementById('ekPortalFab');
        var closeBtn = document.getElementById('ekPortalClose');
        var KEY = 'ekPortalDismissed';

        function setOpen(open) {
            root.classList.toggle('is-open', open);
            card.setAttribute('aria-hidden', open ? 'false' : 'true');
            fab.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        fab.addEventListener('click', function() {
            setOpen(!root.classList.contains('is-open'));
        });

        closeBtn.addEventListener('click', function() {
            setOpen(false);
            try {
                sessionStorage.setItem(KEY, '1');
            } catch (e) {}
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && root.classList.contains('is-open')) setOpen(false);
        });

        // Tampilkan popup otomatis sekali per sesi, setelah 2 detik
        var dismissed = false;
        try {
            dismissed = sessionStorage.getItem(KEY) === '1';
        } catch (e) {}
        if (!dismissed) {
            setTimeout(function() {
                setOpen(true);
            }, 2000);
        }
    })();
</script>
