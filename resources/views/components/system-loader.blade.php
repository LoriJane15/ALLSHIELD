@props(['minDisplayMs' => 300, 'label' => 'Loading system…'])

<style>
    #systemLoader {
        position: fixed;
        inset: 0;
        z-index: 99999;
        background: radial-gradient(circle at 50% 42%, #FFFFFF 0%, #EFF5FC 58%, #DFECFA 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        transition: opacity 0.4s cubic-bezier(0.16, 1, 0.3, 1),
                    visibility 0.4s cubic-bezier(0.16, 1, 0.3, 1),
                    transform 0.4s cubic-bezier(0.16, 1, 0.3, 1);
    }

    #systemLoader.is-hidden {
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transform: scale(1.015);
    }

    .system-loader__card {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        padding: 32px 36px;
    }

    .system-loader__emblem {
        position: relative;
        width: 108px;
        height: 108px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 20px;
    }

    .system-loader__ring {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        transform: rotate(-90deg);
        animation: systemLoaderSpin 1.25s linear infinite;
    }

    .system-loader__ring-track {
        fill: none;
        stroke: rgba(11, 37, 69, 0.08);
        stroke-width: 3.5;
    }

    .system-loader__ring-arc {
        fill: none;
        stroke: #F5A623;
        stroke-width: 3.5;
        stroke-linecap: round;
        stroke-dasharray: 92 195;
    }

    .system-loader__crest-bg {
        width: 82px;
        height: 82px;
        border-radius: 50%;
        background: #FFFFFF;
        border: 1px solid #D8E4F2;
        box-shadow: 0 12px 30px rgba(11, 37, 69, 0.12);
        display: flex;
        align-items: center;
        justify-content: center;
        animation: systemLoaderPulse 2s ease-in-out infinite;
    }

    .system-loader__crest {
        width: 50px;
        height: 50px;
        object-fit: contain;
    }

    .system-loader__brand {
        font-family: 'Poppins', 'Nunito', system-ui, -apple-system, sans-serif;
        font-size: 24px;
        font-weight: 900;
        font-style: italic;
        letter-spacing: -0.02em;
        line-height: 1.1;
        margin-bottom: 14px;
    }

    .system-loader__brand .brand-all {
        color: #E5940E;
    }

    .system-loader__brand .brand-shield {
        color: #0B2545;
    }

    .system-loader__bar {
        position: relative;
        width: 180px;
        height: 4px;
        background: #DCE7F3;
        border-radius: 9999px;
        overflow: hidden;
        margin-bottom: 12px;
    }

    .system-loader__bar-fill {
        position: absolute;
        top: 0;
        left: -45%;
        width: 45%;
        height: 100%;
        border-radius: 9999px;
        background: linear-gradient(90deg, #0B2545 0%, #F5A623 55%, #0B2545 100%);
        animation: systemLoaderSlide 1.3s ease-in-out infinite;
    }

    .system-loader__text {
        font-family: 'Poppins', 'Nunito', system-ui, -apple-system, sans-serif;
        font-size: 12.5px;
        font-weight: 600;
        color: #475569;
        letter-spacing: 0.04em;
        margin: 0;
    }

    @keyframes systemLoaderSpin {
        0% { transform: rotate(-90deg); }
        100% { transform: rotate(270deg); }
    }

    @keyframes systemLoaderPulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.04); }
    }

    @keyframes systemLoaderSlide {
        0% { left: -45%; }
        100% { left: 100%; }
    }

    @media (prefers-reduced-motion: reduce) {
        .system-loader__ring,
        .system-loader__crest-bg,
        .system-loader__bar-fill {
            animation: none;
        }
    }
</style>

<div id="systemLoader" class="system-loader" role="status" aria-live="polite" aria-label="Loading ALLSHIELD">
    <div class="system-loader__card">
        <div class="system-loader__emblem">
            <svg class="system-loader__ring" viewBox="0 0 100 100" aria-hidden="true">
                <circle class="system-loader__ring-track" cx="50" cy="50" r="45"></circle>
                <circle class="system-loader__ring-arc" cx="50" cy="50" r="45"></circle>
            </svg>
            <div class="system-loader__crest-bg">
                <img src="{{ asset('landing/img/allshield_crest_center.png') }}" alt="ALLSHIELD Crest" class="system-loader__crest">
            </div>
        </div>
        <div class="system-loader__brand">
            <span class="brand-all">ALL</span><span class="brand-shield">SHIELD</span>
        </div>
        <div class="system-loader__bar" aria-hidden="true">
            <span class="system-loader__bar-fill"></span>
        </div>
        <p class="system-loader__text">{{ $label }}</p>
    </div>
</div>

<script>
    (function () {
        const loader = document.getElementById('systemLoader');
        if (!loader) return;

        const startTime = performance.now();
        const minDisplayMs = {{ (int) $minDisplayMs }};
        let dismissed = false;

        function hideLoader(immediate) {
            if (dismissed) return;
            dismissed = true;

            if (immediate) {
                loader.classList.add('is-hidden');
                loader.setAttribute('aria-hidden', 'true');
                loader.style.display = 'none';
                return;
            }

            const elapsed = performance.now() - startTime;
            const delay = Math.max(0, minDisplayMs - elapsed);

            window.setTimeout(function () {
                loader.classList.add('is-hidden');
                loader.setAttribute('aria-hidden', 'true');
                window.setTimeout(function () {
                    loader.style.display = 'none';
                }, 430);
            }, delay);
        }

        if (document.readyState === 'complete') {
            hideLoader(false);
        } else {
            window.addEventListener('load', function () {
                hideLoader(false);
            }, { once: true });
        }

        window.setTimeout(function () {
            hideLoader(false);
        }, 4000);

        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                hideLoader(true);
            }
        });
    })();
</script>
