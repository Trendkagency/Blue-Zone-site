/**
 * BLUE ZONE Universal Request Lazy Loading & Page Navigation Spinner Engine
 * Automatically tracks Fetch requests, XHRs, form submissions, section navigation, and page redirects.
 */
(function() {
    'use strict';

    // 1. Inject Styles
    if (!document.getElementById('bz-request-loader-styles')) {
        const style = document.createElement('style');
        style.id = 'bz-request-loader-styles';
        style.textContent = `
            /* Top Slim Progress Bar */
            #bz-request-progress {
                position: fixed;
                top: 0;
                left: 0;
                width: 0%;
                height: 3.5px;
                background: linear-gradient(90deg, #0A4F78 0%, #2A8FC2 50%, #67B34A 100%);
                z-index: 99999999;
                transition: width 0.25s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.3s ease;
                pointer-events: none;
                box-shadow: 0 0 12px rgba(42, 143, 194, 0.8), 0 0 6px rgba(103, 179, 74, 0.6);
                opacity: 0;
            }
            [dir="rtl"] #bz-request-progress {
                left: auto;
                right: 0;
            }

            /* Full Page Centered Loading Spinner Overlay */
            #bz-global-page-spinner {
                position: fixed;
                inset: 0;
                z-index: 99999998;
                display: flex;
                align-items: center;
                justify-content: center;
                background-color: rgba(3, 24, 39, 0.45);
                backdrop-filter: blur(6px);
                -webkit-backdrop-filter: blur(6px);
                opacity: 0;
                visibility: hidden;
                pointer-events: none;
                transition: opacity 0.2s cubic-bezier(0.4, 0, 0.2, 1),
                            visibility 0.2s cubic-bezier(0.4, 0, 0.2, 1);
                font-family: 'Cairo', 'Mont Blanc', 'Montserrat', system-ui, -apple-system, sans-serif;
            }

            html.dark #bz-global-page-spinner,
            .dark #bz-global-page-spinner {
                background-color: rgba(2, 16, 28, 0.65);
            }

            #bz-global-page-spinner.is-active {
                opacity: 1;
                visibility: visible;
                pointer-events: auto;
            }

            .bz-spinner-card {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                gap: 1rem;
                padding: 1.75rem 2.5rem;
                min-width: 220px;
                background: rgba(255, 255, 255, 0.95);
                border: 1px solid rgba(226, 232, 240, 0.9);
                border-radius: 1.5rem;
                box-shadow: 0 20px 40px -15px rgba(0, 0, 0, 0.2),
                            0 0 1px 1px rgba(0, 0, 0, 0.05);
                transform: scale(0.94);
                transition: transform 0.2s cubic-bezier(0.34, 1.56, 0.64, 1);
            }

            html.dark .bz-spinner-card,
            .dark .bz-spinner-card {
                background: rgba(6, 43, 73, 0.95);
                border-color: rgba(42, 143, 194, 0.3);
                box-shadow: 0 25px 50px -15px rgba(0, 0, 0, 0.6),
                            0 0 1px 1px rgba(255, 255, 255, 0.05);
            }

            #bz-global-page-spinner.is-active .bz-spinner-card {
                transform: scale(1);
            }

            .bz-spinner-ring-wrapper {
                position: relative;
                width: 48px;
                height: 48px;
                display: flex;
                align-items: center;
                justify-content: center;
            }

            .bz-spinner-ring {
                width: 100%;
                height: 100%;
                border-radius: 50%;
                border: 3.5px solid rgba(10, 79, 120, 0.15);
                border-top-color: #0A4F78;
                border-right-color: #2A8FC2;
                animation: bz-orbital-spin 0.75s cubic-bezier(0.5, 0.1, 0.5, 0.9) infinite;
                will-change: transform;
            }

            html.dark .bz-spinner-ring,
            .dark .bz-spinner-ring {
                border-color: rgba(42, 143, 194, 0.2);
                border-top-color: #4FB0E6;
                border-right-color: #67B34A;
            }

            .bz-spinner-center-dot {
                position: absolute;
                width: 10px;
                height: 10px;
                border-radius: 50%;
                background-color: #0A4F78;
                animation: bz-pulse-dot 1.2s ease-in-out infinite;
            }

            html.dark .bz-spinner-center-dot,
            .dark .bz-spinner-center-dot {
                background-color: #4FB0E6;
            }

            .bz-spinner-text-group {
                display: flex;
                flex-direction: column;
                align-items: center;
                text-align: center;
                gap: 0.25rem;
            }

            .bz-spinner-title {
                font-size: 0.95rem;
                font-weight: 800;
                color: #031827;
                letter-spacing: -0.01em;
            }

            html.dark .bz-spinner-title,
            .dark .bz-spinner-title {
                color: #F6F5EF;
            }

            .bz-spinner-subtitle {
                font-size: 0.75rem;
                font-weight: 600;
                color: #64748b;
            }

            html.dark .bz-spinner-subtitle,
            .dark .bz-spinner-subtitle {
                color: #94A3B8;
            }

            .btn-is-loading {
                position: relative !important;
                pointer-events: none !important;
                opacity: 0.82 !important;
                cursor: wait !important;
            }

            .btn-loading-spinner {
                display: inline-block !important;
                width: 0.9em;
                height: 0.9em;
                border: 2px solid currentColor;
                border-right-color: transparent;
                border-radius: 50%;
                animation: bz-orbital-spin 0.65s linear infinite;
                vertical-align: -0.125em;
                margin-inline-end: 0.45em;
            }

            @keyframes bz-orbital-spin {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }

            @keyframes bz-pulse-dot {
                0%, 100% {
                    transform: scale(0.75);
                    opacity: 0.6;
                }
                50% {
                    transform: scale(1.15);
                    opacity: 1;
                }
            }
        `;
        document.head.appendChild(style);
    }

    // 2. Create Elements in DOM
    function ensureElements() {
        if (!document.getElementById('bz-request-progress')) {
            const pb = document.createElement('div');
            pb.id = 'bz-request-progress';
            if (document.body) document.body.appendChild(pb);
        }

        if (!document.getElementById('bz-global-page-spinner')) {
            const isRtl = document.documentElement.lang === 'ar' || document.documentElement.getAttribute('dir') === 'rtl';
            const spinnerOverlay = document.createElement('div');
            spinnerOverlay.id = 'bz-global-page-spinner';
            spinnerOverlay.setAttribute('aria-hidden', 'true');
            spinnerOverlay.setAttribute('dir', isRtl ? 'rtl' : 'ltr');
            spinnerOverlay.innerHTML = `
                <div class="bz-spinner-card">
                    <div class="bz-spinner-ring-wrapper">
                        <div class="bz-spinner-ring"></div>
                        <div class="bz-spinner-center-dot"></div>
                    </div>
                    <div class="bz-spinner-text-group">
                        <span class="bz-spinner-title">${isRtl ? 'جاري التحميل...' : 'Loading...'}</span>
                        <span class="bz-spinner-subtitle">${isRtl ? 'يرجى الانتظار لحين فتح القسم' : 'Please wait while redirecting...'}</span>
                    </div>
                </div>
            `;
            if (document.body) document.body.appendChild(spinnerOverlay);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', ensureElements);
    } else {
        ensureElements();
    }

    let activeRequests = 0;
    let progressTimer = null;
    let currentWidth = 0;
    let spinnerDelayTimer = null;
    let spinnerSafetyTimer = null;
    const SPINNER_DELAY_MS = 350;

    function getProgressBar() {
        return document.getElementById('bz-request-progress');
    }

    function getSpinnerOverlay() {
        return document.getElementById('bz-global-page-spinner');
    }

    function startProgress() {
        activeRequests++;
        const progressBar = getProgressBar();
        if (activeRequests === 1 && progressBar) {
            if (progressTimer) clearInterval(progressTimer);
            currentWidth = 15;
            progressBar.style.opacity = '1';
            progressBar.style.width = currentWidth + '%';

            progressTimer = setInterval(() => {
                if (currentWidth < 70) {
                    currentWidth += Math.random() * 12 + 5;
                } else if (currentWidth < 90) {
                    currentWidth += Math.random() * 3 + 1;
                }
                progressBar.style.width = currentWidth + '%';
            }, 200);
        }
    }

    function completeProgress() {
        activeRequests = Math.max(0, activeRequests - 1);
        const progressBar = getProgressBar();
        if (activeRequests === 0 && progressBar) {
            if (progressTimer) clearInterval(progressTimer);
            progressBar.style.width = '100%';
            setTimeout(() => {
                progressBar.style.opacity = '0';
                setTimeout(() => {
                    if (activeRequests === 0) {
                        progressBar.style.width = '0%';
                        currentWidth = 0;
                    }
                }, 300);
            }, 180);
        }
    }

    function activateOverlay() {
        const overlay = getSpinnerOverlay();
        if (overlay) {
            overlay.classList.add('is-active');
            overlay.setAttribute('aria-hidden', 'false');
        }
    }

    function showSpinner(immediate = false) {
        ensureElements();
        startProgress();

        if (spinnerDelayTimer) {
            clearTimeout(spinnerDelayTimer);
            spinnerDelayTimer = null;
        }

        if (immediate) {
            activateOverlay();
        } else {
            spinnerDelayTimer = setTimeout(() => {
                spinnerDelayTimer = null;
                activateOverlay();
            }, SPINNER_DELAY_MS);
        }

        if (spinnerSafetyTimer) clearTimeout(spinnerSafetyTimer);
        spinnerSafetyTimer = setTimeout(() => {
            hideSpinner();
        }, 10000);
    }

    function hideSpinner() {
        if (spinnerDelayTimer) {
            clearTimeout(spinnerDelayTimer);
            spinnerDelayTimer = null;
        }
        const overlay = getSpinnerOverlay();
        if (overlay) {
            overlay.classList.remove('is-active');
            overlay.setAttribute('aria-hidden', 'true');
        }
        completeProgress();
        if (spinnerSafetyTimer) {
            clearTimeout(spinnerSafetyTimer);
            spinnerSafetyTimer = null;
        }
    }

    window.BZ_REQUEST_LOADER = {
        start: startProgress,
        done: completeProgress,
        showSpinner: showSpinner,
        hideSpinner: hideSpinner
    };

    // 3. Intercept Fetch API globally
    if (window.fetch) {
        const nativeFetch = window.fetch;
        window.fetch = function(...args) {
            startProgress();
            return nativeFetch.apply(this, args)
                .then(response => {
                    completeProgress();
                    return response;
                })
                .catch(error => {
                    completeProgress();
                    throw error;
                });
        };
    }

    // 4. Intercept XMLHttpRequest globally
    if (window.XMLHttpRequest) {
        const origOpen = XMLHttpRequest.prototype.open;
        const origSend = XMLHttpRequest.prototype.send;

        XMLHttpRequest.prototype.open = function(...args) {
            this._tracked = true;
            return origOpen.apply(this, args);
        };

        XMLHttpRequest.prototype.send = function(...args) {
            if (this._tracked) {
                startProgress();
                const onDone = () => {
                    if (this._tracked) {
                        this._tracked = false;
                        completeProgress();
                    }
                };
                this.addEventListener('load', onDone);
                this.addEventListener('error', onDone);
                this.addEventListener('abort', onDone);
            }
            return origSend.apply(this, args);
        };
    }

    // 5. Automatic Form Submit Button Spinner & Full Page Spinner
    // Bubble phase so capture-phase validators / data-confirm dialogs can cancel first.
    document.addEventListener('submit', function(e) {
        if (e.defaultPrevented) return;
        const form = e.target;
        if (!form || form.getAttribute('data-no-loading') === 'true' || form.getAttribute('data-no-spinner') === 'true') return;
        if (form.hasAttribute('data-confirm') && form.dataset.bzConfirmed !== '1') return;
        if (form.target && form.target !== '_self') return;

        showSpinner();

        const submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
        if (submitBtn && !submitBtn.classList.contains('btn-is-loading')) {
            submitBtn.classList.add('btn-is-loading');
            submitBtn.setAttribute('data-original-html', submitBtn.innerHTML);

            const isRtl = document.documentElement.lang === 'ar' || document.documentElement.getAttribute('dir') === 'rtl';
            const loadingText = submitBtn.getAttribute('data-loading-text') || (isRtl ? 'جاري المعالجة...' : 'Processing...');
            
            submitBtn.innerHTML = `<span class="btn-loading-spinner"></span><span>${loadingText}</span>`;
            
            setTimeout(() => {
                if (submitBtn.classList.contains('btn-is-loading')) {
                    const original = submitBtn.getAttribute('data-original-html');
                    if (original) submitBtn.innerHTML = original;
                    submitBtn.classList.remove('btn-is-loading');
                    hideSpinner();
                }
            }, 8000);
        }
    }, false);

    // 6. Navigation progress and Spinner on Section / Link clicks
    document.addEventListener('click', function(e) {
        const link = e.target.closest('a');
        if (!link || !link.href) return;

        // Skip modified clicks (Ctrl, Cmd, Shift, Alt, middle-click)
        if (e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;

        // Skip external targets or downloads
        if (link.target && link.target !== '_self') return;
        if (link.hasAttribute('download')) return;

        const href = link.getAttribute('href');
        if (!href) return;

        // Skip anchor-only, javascript, tel, mailto
        if (href === '#' || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('tel:') || href.startsWith('mailto:')) return;

        // Skip if explicitly opted out
        if (link.closest('[data-no-spinner="true"]') || link.closest('[data-no-loading="true"]')) return;

        try {
            const currentUrl = new URL(window.location.href);
            const targetUrl = new URL(link.href, window.location.href);

            // Same URL with only hash change -> skip
            if (currentUrl.origin === targetUrl.origin &&
                currentUrl.pathname === targetUrl.pathname &&
                currentUrl.search === targetUrl.search &&
                targetUrl.hash) {
                return;
            }

            // Valid navigation to a section or page!
            showSpinner();
        } catch (err) {}
    }, true);

    // 7. Intercept Redirects & Unload Events
    window.addEventListener('beforeunload', function() {
        showSpinner();
    });

    // 8. Dismiss on page restore (BFCache / Back-Forward button)
    window.addEventListener('pageshow', function() {
        hideSpinner();
    });

    // 9. Dismiss on DOM ready and Window load
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', hideSpinner);
    } else {
        hideSpinner();
    }
    window.addEventListener('load', hideSpinner);

    // 10. Livewire 3 Support (if present)
    document.addEventListener('livewire:navigating', function() {
        showSpinner();
    });
    document.addEventListener('livewire:navigated', function() {
        hideSpinner();
    });

    // 11. Enforce native lazy loading on images
    function setupImageLazyLoading() {
        const images = document.querySelectorAll('img:not([loading])');
        images.forEach(img => {
            img.setAttribute('loading', 'lazy');
            if (!img.hasAttribute('decoding')) {
                img.setAttribute('decoding', 'async');
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', setupImageLazyLoading);
    } else {
        setupImageLazyLoading();
    }
})();
