import Alpine from 'alpinejs';
import './kinetic-grid';

window.Alpine = Alpine;

Alpine.start();

const themeToggleButtons = document.querySelectorAll('[data-theme-toggle]');
const systemColorScheme = window.matchMedia('(prefers-color-scheme: dark)');

function updateThemeToggleButtons(theme) {
    const isDark = theme === 'dark';

    for (const button of themeToggleButtons) {
        button.setAttribute('aria-label', isDark ? 'Aktifkan tema terang' : 'Aktifkan tema gelap');
        button.setAttribute('aria-pressed', String(isDark));
        const lightIcon = button.querySelector('[data-theme-icon="light"]');
        const darkIcon = button.querySelector('[data-theme-icon="dark"]');
        if (lightIcon instanceof SVGElement && darkIcon instanceof SVGElement) {
            lightIcon.hidden = !isDark;
            darkIcon.hidden = isDark;
        }
    }
}

function setTheme(theme) {
    document.documentElement.dataset.theme = theme;
    updateThemeToggleButtons(theme);

    try {
        const systemTheme = systemColorScheme.matches ? 'dark' : 'light';
        if (theme === systemTheme) {
            window.localStorage.removeItem('kosku-theme');
        } else {
            window.localStorage.setItem('kosku-theme', theme);
        }
    } catch (error) {
        console.error('KosKu could not save the selected theme preference.', error);
    }
}

updateThemeToggleButtons(document.documentElement.dataset.theme || 'light');

systemColorScheme.addEventListener('change', (event) => {
    try {
        if (!window.localStorage.getItem('kosku-theme')) {
            const theme = event.matches ? 'dark' : 'light';
            document.documentElement.dataset.theme = theme;
            updateThemeToggleButtons(theme);
        }
    } catch (error) {
        console.error('KosKu could not read the saved theme preference.', error);
    }
});

window.addEventListener('storage', (event) => {
    if (event.key !== 'kosku-theme') {
        return;
    }

    const theme = event.newValue === 'dark' || event.newValue === 'light'
        ? event.newValue
        : (systemColorScheme.matches ? 'dark' : 'light');
    document.documentElement.dataset.theme = theme;
    updateThemeToggleButtons(theme);
});

for (const button of themeToggleButtons) {
    button.addEventListener('click', () => {
        const nextTheme = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
        setTheme(nextTheme);
    });
}

const mobileNavigationDialog = document.querySelector('#mobile-navigation');
const mobileNavigationToggles = document.querySelectorAll('[data-open-mobile-navigation]');
const desktopNavigation = document.querySelector('[data-desktop-navigation]');
const dashboardShell = document.querySelector('[data-dashboard-shell]');
const desktopNavigationToggle = document.querySelector('[data-desktop-navigation-toggle]');

for (const toggle of mobileNavigationToggles) {
    toggle.addEventListener('click', () => {
        if (!mobileNavigationDialog?.open) {
            mobileNavigationDialog?.showModal();
        }
        toggle.setAttribute('aria-expanded', 'true');
    });
}

document.querySelector('[data-close-mobile-navigation]')?.addEventListener('click', () => mobileNavigationDialog?.close());
mobileNavigationDialog?.addEventListener('click', (event) => {
    if (event.target === mobileNavigationDialog) {
        mobileNavigationDialog.close();
    }
});
mobileNavigationDialog?.addEventListener('close', () => {
    for (const toggle of mobileNavigationToggles) {
        toggle.setAttribute('aria-expanded', 'false');
    }
});
mobileNavigationDialog?.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => mobileNavigationDialog.close());
});

function setDesktopNavigationExpanded(isExpanded, savePreference = false) {
    if (!(desktopNavigation instanceof HTMLElement) || !(dashboardShell instanceof HTMLElement) || !(desktopNavigationToggle instanceof HTMLButtonElement)) {
        return;
    }

    desktopNavigation.dataset.expanded = String(isExpanded);
    dashboardShell.dataset.sidebarExpanded = String(isExpanded);
    desktopNavigationToggle.setAttribute('aria-expanded', String(isExpanded));
    desktopNavigationToggle.setAttribute('aria-label', isExpanded ? 'Perkecil navigasi' : 'Perluas navigasi');
    desktopNavigationToggle.querySelector('[data-navigation-expand-icon]')?.toggleAttribute('hidden', isExpanded);
    desktopNavigationToggle.querySelector('[data-navigation-collapse-icon]')?.toggleAttribute('hidden', !isExpanded);

    if (savePreference) {
        try {
            window.localStorage.setItem('kosku-sidebar-expanded', String(isExpanded));
        } catch (error) {
            console.error('KosKu could not save the sidebar preference.', error);
        }
    }
}

if (desktopNavigation && dashboardShell && desktopNavigationToggle) {
    try {
        setDesktopNavigationExpanded(window.localStorage.getItem('kosku-sidebar-expanded') === 'true');
    } catch (error) {
        console.error('KosKu could not read the sidebar preference.', error);
        setDesktopNavigationExpanded(false);
    }

    desktopNavigationToggle.addEventListener('click', () => {
        setDesktopNavigationExpanded(desktopNavigation.dataset.expanded !== 'true', true);
    });
}

const reducedMotionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');

for (const element of document.querySelectorAll('[data-scramble], main h1:not([data-scramble]), main h2:not([data-scramble])')) {
    if (reducedMotionPreference.matches) {
        continue;
    }

    if (element.childElementCount > 0) {
        continue;
    }

    const text = element.textContent.trim();
    if (!text) {
        continue;
    }

    element.setAttribute('aria-label', text);
    const visualText = document.createElement('span');
    visualText.setAttribute('aria-hidden', 'true');
    element.textContent = '';
    element.append(visualText);

    const characters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    const duration = 640;
    let startedAt;

    function updateScrambleFrame(timestamp) {
        startedAt ??= timestamp;
        const progress = Math.min(1, (timestamp - startedAt) / duration);
        const revealedCharacters = Math.floor(text.length * progress);
        let frame = '';

        for (let index = 0; index < text.length; index += 1) {
            if (index < revealedCharacters || text[index] === ' ') {
                frame += text[index];
            } else {
                frame += characters[Math.floor(Math.random() * characters.length)];
            }
        }

        visualText.textContent = frame;

        if (progress < 1) {
            window.requestAnimationFrame(updateScrambleFrame);
        } else {
            visualText.textContent = text;
        }
    }

    window.requestAnimationFrame(updateScrambleFrame);
}

function animateCount(element) {
    const target = Number(element.dataset.countUp);
    if (!Number.isFinite(target)) {
        console.error('KosKu skipped an invalid dashboard count animation.', element);
        return;
    }

    const prefix = element.dataset.countPrefix || '';
    const suffix = element.dataset.countSuffix || '';
    const formatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
    const formattedTarget = `${prefix}${formatter.format(target)}${suffix}`;
    element.setAttribute('aria-label', formattedTarget);

    if (reducedMotionPreference.matches) {
        element.textContent = formattedTarget;
        return;
    }

    const duration = 720;
    let startedAt;

    function updateCountFrame(timestamp) {
        startedAt ??= timestamp;
        const progress = Math.min(1, (timestamp - startedAt) / duration);
        const easedProgress = 1 - (1 - progress) ** 3;
        const currentValue = Math.round(target * easedProgress);

        element.textContent = `${prefix}${formatter.format(currentValue)}${suffix}`;

        if (progress < 1) {
            window.requestAnimationFrame(updateCountFrame);
        } else {
            element.textContent = formattedTarget;
        }
    }

    window.requestAnimationFrame(updateCountFrame);
}

const countUpElements = document.querySelectorAll('[data-count-up]');
if (reducedMotionPreference.matches || !('IntersectionObserver' in window)) {
    countUpElements.forEach(animateCount);
} else {
    const countObserver = new IntersectionObserver((entries, observer) => {
        for (const entry of entries) {
            if (entry.isIntersecting) {
                observer.unobserve(entry.target);
                animateCount(entry.target);
            }
        }
    }, { threshold: 0.25 });

    countUpElements.forEach((element) => countObserver.observe(element));
}

const appLoader = document.querySelector('[data-app-loader]');

if (appLoader) {
    const startedAt = performance.now();
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let dismissalScheduled = false;

    appLoader.hidden = false;

    const dismissAppLoader = () => {
        if (dismissalScheduled) {
            return;
        }

        dismissalScheduled = true;
        const minimumVisibleDuration = reducedMotion.matches ? 180 : 520;
        const remainingDuration = Math.max(0, minimumVisibleDuration - (performance.now() - startedAt));

        window.setTimeout(() => {
            appLoader.classList.add('app-loader--dismissed');
            window.setTimeout(() => appLoader.remove(), reducedMotion.matches ? 0 : 240);
        }, remainingDuration);
    };

    window.addEventListener('load', dismissAppLoader, { once: true });
    window.setTimeout(dismissAppLoader, 2500);
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            appLoader.remove();
        }
    }, { once: true });

    if (document.readyState === 'complete') {
        dismissAppLoader();
    }
}

const feedbackToast = document.querySelector('[data-feedback-toast]');

if (feedbackToast instanceof HTMLElement) {
    let feedbackDismissalTimer;
    let feedbackPopoverIsOpen = false;
    let feedbackToastWasDismissed = false;

    const dismissFeedbackToast = () => {
        if (feedbackToastWasDismissed) {
            return;
        }

        feedbackToastWasDismissed = true;
        window.clearTimeout(feedbackDismissalTimer);

        if (feedbackPopoverIsOpen && typeof feedbackToast.hidePopover === 'function') {
            feedbackPopoverIsOpen = false;
            try {
                feedbackToast.hidePopover();
            } catch {
                // Ignore if already hidden
            }
        }

        delete feedbackToast.dataset.fallbackOpen;
        window.setTimeout(() => feedbackToast.remove(), 220);
    };

    const scheduleFeedbackDismissal = () => {
        window.clearTimeout(feedbackDismissalTimer);
        delete feedbackToast.dataset.paused;

        if (feedbackToast.contains(document.activeElement)) {
            feedbackToast.dataset.paused = 'true';
            return;
        }

        feedbackDismissalTimer = window.setTimeout(dismissFeedbackToast, 2500);
    };

    feedbackToast.querySelector('[data-dismiss-feedback]')?.addEventListener('click', (event) => {
        event.preventDefault();
        dismissFeedbackToast();
    });

    feedbackToast.addEventListener('toggle', (event) => {
        if (event.newState === 'closed' && !feedbackToastWasDismissed) {
            dismissFeedbackToast();
        }
    });

    feedbackToast.addEventListener('mouseenter', () => {
        window.clearTimeout(feedbackDismissalTimer);
        feedbackToast.dataset.paused = 'true';
    });

    feedbackToast.addEventListener('mouseleave', () => {
        if (!feedbackToastWasDismissed) {
            scheduleFeedbackDismissal();
        }
    });

    feedbackToast.addEventListener('focusin', () => {
        window.clearTimeout(feedbackDismissalTimer);
        feedbackToast.dataset.paused = 'true';
    });

    feedbackToast.addEventListener('focusout', (event) => {
        if (!feedbackToastWasDismissed && !feedbackToast.contains(event.relatedTarget)) {
            scheduleFeedbackDismissal();
        }
    });

    if (typeof feedbackToast.showPopover === 'function') {
        try {
            feedbackToast.showPopover();
            feedbackPopoverIsOpen = true;
        } catch {
            feedbackToast.dataset.fallbackOpen = 'true';
        }
    } else {
        feedbackToast.dataset.fallbackOpen = 'true';
    }

    scheduleFeedbackDismissal();
}

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    if (form.matches('[data-confirm-form]') && form.dataset.actionConfirmed !== 'true') {
        event.preventDefault();
        openActionConfirmDialog(form);
        return;
    }

    const action = form.getAttribute('action') || '';
    if (form.method.toLowerCase() === 'post' && /\/logout\/?$/.test(action) && form.dataset.logoutConfirmed !== 'true') {
        event.preventDefault();
        openLogoutConfirmDialog(form);
    }
});

function openLogoutConfirmDialog(targetForm) {
    const dialog = document.getElementById('kosku-logout-dialog');
    if (!(dialog instanceof HTMLDialogElement) || typeof dialog.showModal !== 'function') {
        if (window.confirm('Apakah Anda yakin ingin keluar dari sesi KosKu saat ini?')) {
            targetForm.dataset.logoutConfirmed = 'true';
            targetForm.submit();
        }
        return;
    }

    if (dialog.dataset.bound !== 'true') {
        dialog.dataset.bound = 'true';
        dialog.querySelector('[data-logout-cancel]')?.addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', (e) => {
            if (e.target === dialog) {
                dialog.close();
            }
        });
    }

    const confirmBtn = dialog.querySelector('[data-logout-confirm]');
    if (confirmBtn) {
        confirmBtn.onclick = () => {
            dialog.close();
            targetForm.dataset.logoutConfirmed = 'true';
            targetForm.submit();
        };
    }

    dialog.showModal();
}

function openActionConfirmDialog(targetForm) {
    const dialog = document.getElementById('kosku-action-confirm-dialog');
    const message = targetForm.dataset.confirmMessage || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
    const title = targetForm.dataset.confirmTitle || 'Konfirmasi Tindakan';

    if (!(dialog instanceof HTMLDialogElement) || typeof dialog.showModal !== 'function') {
        if (window.confirm(message)) {
            targetForm.dataset.actionConfirmed = 'true';
            targetForm.submit();
        }
        return;
    }

    const titleEl = dialog.querySelector('[data-confirm-title]');
    const messageEl = dialog.querySelector('[data-confirm-message]');
    if (titleEl) {
        titleEl.textContent = title;
    }
    if (messageEl) {
        messageEl.textContent = message;
    }

    if (dialog.dataset.bound !== 'true') {
        dialog.dataset.bound = 'true';
        dialog.querySelector('[data-confirm-cancel]')?.addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', (e) => {
            if (e.target === dialog) {
                dialog.close();
            }
        });
    }

    const proceedBtn = dialog.querySelector('[data-confirm-proceed]');
    if (proceedBtn) {
        proceedBtn.onclick = () => {
            dialog.close();
            targetForm.dataset.actionConfirmed = 'true';
            targetForm.submit();
        };
    }

    dialog.showModal();
}

document.addEventListener('click', async (event) => {
    const button = event.target instanceof Element ? event.target.closest('[data-copy-link]') : null;
    if (!(button instanceof HTMLButtonElement)) {
        return;
    }

    const scope = button.closest('section') || document;
    const input = scope.querySelector('[data-copy-source]');
    const status = scope.querySelector('[data-copy-status]');
    if (!(input instanceof HTMLInputElement) || !(status instanceof HTMLElement)) {
        return;
    }

    try {
        await navigator.clipboard.writeText(input.value);
        status.textContent = 'Tautan disalin.';
    } catch {
        input.focus();
        input.select();
        status.textContent = 'Tautan tidak dapat disalin otomatis. Tautan sudah dipilih; salin secara manual.';
    }
});

if (document.querySelector('main')) {
    let cleanupScrollEffects;

    import('./scroll-effects.js')
        .then(({ initializeScrollEffects }) => {
            cleanupScrollEffects = initializeScrollEffects();
        })
        .catch((error) => {
            console.error('KosKu scroll effects could not be initialized.', error);
        });

    if (import.meta.hot) {
        import.meta.hot.dispose(() => cleanupScrollEffects?.());
    }
}
