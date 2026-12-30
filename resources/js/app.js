import Alpine from 'alpinejs';

if (!window.Alpine) {
    window.Alpine = Alpine;
    Alpine.start();
}

document.addEventListener('DOMContentLoaded', () => {
    // 1. Theme Manager (Light / Dark mode - Default Light)
    const THEME_KEY = 'bluezone_theme';
    const LEGACY_KEY = 'bz_theme';

    const initTheme = () => {
        if (window.BLUEZONE_THEME) {
            return;
        }
        const savedTheme = localStorage.getItem(THEME_KEY) || localStorage.getItem(LEGACY_KEY);
        if (savedTheme === 'dark') {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    };

    window.toggleTheme = () => {
        if (window.BLUEZONE_THEME) {
            return window.BLUEZONE_THEME.toggle();
        }
        const root = document.documentElement;
        const isDark = root.classList.toggle('dark');
        root.style.colorScheme = isDark ? 'dark' : 'light';
        const theme = isDark ? 'dark' : 'light';
        requestAnimationFrame(() => {
            try {
                localStorage.setItem(THEME_KEY, theme);
                localStorage.setItem(LEGACY_KEY, theme);
            } catch (e) {}
        });
        return theme;
    };

    initTheme();

    // 2. Tab Navigation Component Handler (optimized for low INP + URL hash support)
    const activateTabElement = (tab, { updateHash = false, scrollIntoView = false } = {}) => {
        if (!tab) return false;
        const group = tab.closest('[data-tab-group]');
        if (!group) return false;

        const targetId = tab.getAttribute('data-tab-target');
        if (!targetId) return false;

        const groupName = group.getAttribute('data-tab-group');
        const currentActiveTab = group.querySelector('[data-tab-target].active');
        if (currentActiveTab && currentActiveTab !== tab) {
            currentActiveTab.classList.remove('active');
        }
        if (!tab.classList.contains('active')) {
            tab.classList.add('active');
        }

        const contents = document.querySelectorAll(`[data-tab-content="${groupName}"]`);
        contents.forEach((c) => {
            const shouldShow = c.id === targetId;
            const targetDisplay = shouldShow ? 'block' : 'none';
            if (c.style.display !== targetDisplay) {
                c.style.display = targetDisplay;
            }
        });

        // Defer non-critical side effects until after paint so click INP stays minimal
        const postPaint = () => {
            if (scrollIntoView && typeof tab.scrollIntoView === 'function') {
                tab.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
            }

            if (updateHash && groupName === 'admin-settings') {
                try {
                    if (window.location.hash !== `#${targetId}`) {
                        window.history.replaceState(null, '', `#${targetId}`);
                    }
                } catch (e) {}
            }

            window.dispatchEvent(new CustomEvent('bz:tab-activated', {
                detail: { groupName, targetId },
            }));
        };

        if (typeof window.requestAnimationFrame === 'function') {
            window.requestAnimationFrame(postPaint);
        } else {
            setTimeout(postPaint, 0);
        }

        return true;
    };

    window.bzActivateTabById = (tabId, options = {}) => {
        if (!tabId) return false;
        const cleanId = String(tabId).replace(/^#/, '');
        const targetTab = Array.from(document.querySelectorAll('[data-tab-target]'))
            .find(el => el.getAttribute('data-tab-target') === cleanId);
        if (!targetTab) return false;
        return activateTabElement(targetTab, { scrollIntoView: true, ...options });
    };

    const initTabs = () => {
        document.querySelectorAll('[data-tab-group]').forEach(group => {
            const tabs = group.querySelectorAll('[data-tab-target]');

            tabs.forEach(tab => {
                tab.addEventListener('click', () => {
                    activateTabElement(tab, { updateHash: true });
                });
            });
        });

        const activateFromCurrentHash = () => {
            const hash = window.location.hash ? window.location.hash.slice(1) : '';
            if (hash) {
                window.bzActivateTabById(hash, { updateHash: false, scrollIntoView: true });
            } else if (document.querySelector('[data-tab-group="admin-settings"]')) {
                window.bzActivateTabById('tab-general', { updateHash: false, scrollIntoView: false });
            }
        };

        if (window.location.hash) {
            activateFromCurrentHash();
        }

        window.addEventListener('hashchange', activateFromCurrentHash);
    };

    initTabs();

    // 3. Unified Modal / Dialog / Drawer Management
    const isElementVisible = (el) => {
        if (!el) return false;
        if (el.tagName === 'DIALOG') return el.hasAttribute('open');
        if (el.classList.contains('hidden')) return false;
        if (el.classList.contains('modal-backdrop') || el.classList.contains('drawer-backdrop')) {
            return el.classList.contains('is-active') || el.classList.contains('active') || el.style.display === 'flex';
        }
        const style = window.getComputedStyle(el);
        return style.display !== 'none' && style.visibility !== 'hidden' && style.opacity !== '0';
    };

    const syncModalBodyLock = () => {
        let shouldLock = Boolean(document.querySelector('dialog[open]'));
        if (!shouldLock) {
            const candidates = document.querySelectorAll(
                '.modal-backdrop.is-active, .modal-backdrop.active, .drawer-backdrop.is-active, .pos-modal-backdrop, .bz-modal-overlay, [data-bz-modal]'
            );
            for (const el of candidates) {
                if (isElementVisible(el)) {
                    shouldLock = true;
                    break;
                }
            }
        }
        const isLocked = document.body.classList.contains('bz-modal-open');
        if (shouldLock !== isLocked) {
            document.body.classList.toggle('bz-modal-open', shouldLock);
        }
    };

    window.openModal = (modalId) => {
        const modal = document.getElementById(modalId);
        if (!modal) return;
        if (modal.tagName === 'DIALOG' && typeof modal.showModal === 'function') {
            if (!modal.open) modal.showModal();
        } else {
            modal.classList.remove('hidden');
            modal.classList.add('is-active', 'active');
            if (modal.style.display === 'none') {
                modal.style.display = 'flex';
            }
        }
        syncModalBodyLock();
    };

    window.closeModal = (modalId) => {
        const modal = document.getElementById(modalId);
        if (!modal) return;
        if (modal.tagName === 'DIALOG' && typeof modal.close === 'function') {
            if (modal.open) modal.close();
        } else {
            modal.classList.remove('is-active', 'active');
            if (modal.style.display === 'flex') {
                modal.style.display = 'none';
            }
        }
        syncModalBodyLock();
    };

    // Enhance all native <dialog> elements: click outside backdrop to close + body scroll lock
    const bindDialogEnhancements = (dialog) => {
        if (!dialog || dialog.dataset.bzDialogBound) return;
        dialog.dataset.bzDialogBound = '1';

        dialog.addEventListener('click', (e) => {
            if (e.target === dialog && !dialog.hasAttribute('data-static-backdrop')) {
                dialog.close();
            }
        });

        dialog.addEventListener('close', () => {
            syncModalBodyLock();
        });

        const origShowModal = dialog.showModal?.bind(dialog);
        if (origShowModal) {
            dialog.showModal = (...args) => {
                origShowModal(...args);
                syncModalBodyLock();
            };
        }
    };

    document.querySelectorAll('dialog').forEach(bindDialogEnhancements);

    // Close modal on backdrop click for inline/pos/standard modals & ESC key
    document.addEventListener('click', (e) => {
        const target = e.target;
        if (!(target instanceof HTMLElement)) return;
        if (target.hasAttribute('data-static-backdrop')) return;

        if (target.classList.contains('modal-backdrop') && (target.classList.contains('is-active') || target.classList.contains('active') || target.style.display === 'flex')) {
            if (!target.hasAttribute('onclick')) {
                target.classList.remove('is-active', 'active');
                if (target.style.display === 'flex') target.style.display = 'none';
                syncModalBodyLock();
            }
        } else if (target.classList.contains('pos-modal-backdrop') && target.style.display !== 'none') {
            if (!target.hasAttribute('onclick')) {
                target.style.display = 'none';
                syncModalBodyLock();
            }
        } else if (target.hasAttribute('data-bz-modal') && isElementVisible(target)) {
            if (!target.hasAttribute('onclick')) {
                if (target.style.display === 'flex' || target.style.display === 'block') {
                    target.style.display = 'none';
                } else {
                    target.classList.add('hidden');
                    target.classList.remove('flex');
                }
                syncModalBodyLock();
            }
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;

        // Native <dialog> handles Escape on its own, just sync lock
        if (document.querySelector('dialog[open]')) {
            setTimeout(syncModalBodyLock, 20);
            return;
        }

        // Close .modal-backdrop / .drawer-backdrop
        document.querySelectorAll('.modal-backdrop.is-active, .modal-backdrop.active, .drawer-backdrop.is-active').forEach(el => {
            el.classList.remove('is-active', 'active');
            if (el.style.display === 'flex') el.style.display = 'none';
        });

        // Close .pos-modal-backdrop
        document.querySelectorAll('.pos-modal-backdrop').forEach(el => {
            if (el.style.display !== 'none') {
                el.style.display = 'none';
            }
        });

        // Close standardized [data-bz-modal] overlays
        document.querySelectorAll('[data-bz-modal]').forEach(el => {
            if (!isElementVisible(el)) return;
            if (el.hasAttribute('x-show')) return; // Let Alpine @keydown.escape.window handle it
            if (el.style.display === 'flex' || el.style.display === 'block') {
                el.style.display = 'none';
            } else {
                el.classList.add('hidden');
                el.classList.remove('flex');
            }
        });

        syncModalBodyLock();
    });

    // Observe modal class/style changes to keep body scroll lock accurate
    let lockSyncScheduled = false;
    const modalObserver = new MutationObserver((mutations) => {
        if (lockSyncScheduled) return;
        const relevant = mutations.some((m) => {
            const t = m.target;
            if (!(t instanceof HTMLElement) || t === document.body) return false;
            return t.tagName === 'DIALOG'
                || t.hasAttribute('data-bz-modal')
                || t.classList.contains('modal-backdrop')
                || t.classList.contains('pos-modal-backdrop')
                || t.classList.contains('drawer-backdrop')
                || t.classList.contains('bz-modal-overlay');
        });
        if (!relevant) return;
        lockSyncScheduled = true;
        requestAnimationFrame(() => {
            lockSyncScheduled = false;
            syncModalBodyLock();
        });
    });
    modalObserver.observe(document.body, {
        attributes: true,
        attributeFilter: ['class', 'style', 'open'],
        subtree: true,
    });

    // 4. Quantity Adjuster
    window.changeQty = (button, delta) => {
        const container = button.closest('.quantity-control');
        if (!container) return;
        const input = container.querySelector('.qty-input');
        if (!input) return;

        let val = parseInt(input.value, 10) || 1;
        val = Math.max(1, val + delta);
        input.value = val;
    };

    // 5. Admin Sidebar Mobile Toggle
    window.toggleAdminSidebar = () => {
        const sidebar = document.querySelector('.admin-sidebar');
        const backdrop = document.getElementById('adminSidebarBackdrop');
        if (sidebar) {
            const isOpen = sidebar.classList.toggle('is-open');
            if (backdrop) {
                if (isOpen) {
                    backdrop.classList.add('active');
                    document.body.style.overflow = 'hidden';
                } else {
                    backdrop.classList.remove('active');
                    document.body.style.overflow = '';
                }
            }
        }
    };

    // Auto-close sidebar on link click in mobile drawer
    document.querySelectorAll('.sidebar-menu a').forEach(link => {
        link.addEventListener('click', () => {
            if (window.innerWidth < 1024) {
                const sidebar = document.querySelector('.admin-sidebar');
                const backdrop = document.getElementById('adminSidebarBackdrop');
                if (sidebar) sidebar.classList.remove('is-open');
                if (backdrop) backdrop.classList.remove('active');
                document.body.style.overflow = '';
            }
        });
    });
});
