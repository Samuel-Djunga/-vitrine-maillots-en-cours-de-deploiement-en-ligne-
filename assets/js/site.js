const navbar = document.getElementById('siteNavbar');
const mobilePanel = document.getElementById('mobilePanel');
const navToggle = document.getElementById('navToggle');
const toastContainer = document.getElementById('toastContainer');

function hasCookie(name) {
    return document.cookie
        .split(';')
        .map((part) => part.trim())
        .some((part) => part.startsWith(`${name}=`));
}

function setCookie(name, value, maxAge) {
    document.cookie = `${name}=${encodeURIComponent(value)}; path=/; max-age=${maxAge}; samesite=lax`;
}

function initCookieBanner() {
    const banner = document.getElementById('cookieBanner');
    const acceptBtn = document.getElementById('cookieAccept');
    const rejectBtn = document.getElementById('cookieReject');
    const manageLink = document.getElementById('cookieManageLink');

    if (!banner || !acceptBtn || !rejectBtn) {
        return;
    }

    if (!hasCookie('vm_cookie_consent')) {
        banner.classList.remove('hidden');
    }

    acceptBtn.addEventListener('click', () => {
        setCookie('vm_cookie_consent', 'accepted', 15552000);
        setCookie('vm_cookie_preferences', 'comfort', 15552000);
        banner.classList.add('hidden');
    });

    rejectBtn.addEventListener('click', () => {
        setCookie('vm_cookie_consent', 'rejected', 15552000);
        setCookie('vm_cookie_preferences', 'essential', 15552000);
        banner.classList.add('hidden');
    });

    if (manageLink) {
        manageLink.addEventListener('click', (event) => {
            event.preventDefault();
            banner.classList.remove('hidden');
        });
    }
}

function updateNavbarState() {
    if (!navbar) {
        return;
    }

    navbar.classList.toggle('is-scrolled', window.scrollY > 12);
}

function setMobileMenu(open) {
    if (!mobilePanel || !navToggle) {
        return;
    }

    mobilePanel.classList.toggle('is-open', open);
    navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
}

function showToast(message, type = 'success') {
    if (!toastContainer) {
        return;
    }

    const toast = document.createElement('div');
    toast.className = `toast-vm is-${type}`;
    toast.textContent = message;
    toastContainer.appendChild(toast);

    window.setTimeout(() => {
        toast.remove();
    }, 3200);
}

async function refreshCartCount() {
    const badge = document.getElementById('cartBadge');
    if (!badge) {
        return;
    }

    try {
        const response = await fetch('/panier/compter', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        });

        if (!response.ok) {
            return;
        }

        const data = await response.json();
        const count = Number(data.count || 0);
        badge.textContent = String(count);
        badge.classList.toggle('hidden', count === 0);
    } catch {
    }
}

async function addToCart(id, quantity = 1, size = null) {
    const formData = new FormData();
    formData.append('quantity', String(quantity));
    if (size) {
        formData.append('size', size);
    }

    try {
        const response = await fetch(`/panier/ajouter/${id}`, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        });

        const data = await response.json();
        if (response.ok && data.success) {
            await refreshCartCount();
            showToast(data.message || 'Produit ajouté au panier.', 'success');
            return data;
        }

        showToast(data.message || 'Impossible d’ajouter le produit au panier.', 'error');
        return data;
    } catch {
        showToast('Erreur réseau lors de l’ajout au panier.', 'error');
        return null;
    }
}

window.addEventListener('scroll', updateNavbarState, { passive: true });
window.addEventListener('DOMContentLoaded', () => {
    updateNavbarState();
    initCookieBanner();
    if (hasCookie('PHPSESSID')) {
        refreshCartCount();
    }

    if (navToggle) {
        navToggle.addEventListener('click', () => {
            const open = !mobilePanel?.classList.contains('is-open');
            setMobileMenu(Boolean(open));
        });
    }

    document.querySelectorAll('#mobilePanel a').forEach((link) => {
        link.addEventListener('click', () => setMobileMenu(false));
    });
});

window.addToCart = addToCart;
window.showToast = showToast;