import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import focus from '@alpinejs/focus';
import {
    ArrowDown,
    ArrowRight,
    Award,
    BadgeCheck,
    BadgePercent,
    Banknote,
    Check,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    Clock,
    Eye,
    Headset,
    Heart,
    House,
    LayoutGrid,
    Lock,
    Mail,
    MapPin,
    Menu,
    Minus,
    Package,
    PackageCheck,
    PackageSearch,
    Phone,
    Plus,
    RefreshCcw,
    RefreshCw,
    Search,
    ShieldCheck,
    Shirt,
    ShoppingBag,
    ShoppingCart,
    SlidersHorizontal,
    Sparkles,
    Star,
    Tag,
    Trash2,
    Truck,
    User,
    Watch,
    X,
    createIcons,
} from 'lucide';

Alpine.plugin(collapse);
Alpine.plugin(focus);

const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

document.addEventListener('alpine:init', () => {
    Alpine.store('toast', {
        items: [],
        push(message, type = 'success') {
            const id = Date.now() + Math.random();
            this.items.push({ id, message, type });
            setTimeout(() => {
                this.items = this.items.filter((t) => t.id !== id);
            }, 3500);
        },
    });

    Alpine.store('quickView', {
        open: false,
        product: null,
        show(product) {
            this.product = product;
            this.open = true;
        },
        close() {
            this.open = false;
        },
    });

    Alpine.store('cart', {
        open: false,
        loading: false,
        summary: window.__INITIAL_CART__ || {
            items: [],
            item_count: 0,
            subtotal: 0,
            discount: 0,
            shipping: 0,
            free_shipping_threshold: 2500,
            free_shipping_remaining: 2500,
            total: 0,
        },
        formatMoney(amount) {
            return '৳' + Number(amount || 0).toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            });
        },
        async add(productId, quantity = 1, variantId = null) {
            this.loading = true;
            try {
                const res = await fetch('/cart/items', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken(),
                    },
                    body: JSON.stringify({
                        product_id: productId,
                        product_variant_id: variantId,
                        quantity,
                    }),
                });
                const data = await res.json();
                if (!res.ok) {
                    Alpine.store('toast').push(data.message || 'Unable to add item.', 'error');
                    return false;
                }
                this.summary = data.cart;
                this.open = true;
                Alpine.store('toast').push(data.message || 'Added to your bag.');
                return true;
            } catch {
                Alpine.store('toast').push('Network error. Please try again.', 'error');
                return false;
            } finally {
                this.loading = false;
            }
        },
        async updateQty(itemId, quantity) {
            this.loading = true;
            try {
                const res = await fetch(`/cart/items/${itemId}`, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken(),
                    },
                    body: JSON.stringify({ quantity }),
                });
                const data = await res.json();
                if (!res.ok) {
                    Alpine.store('toast').push(data.message || 'Unable to update quantity.', 'error');
                    return;
                }
                this.summary = data.cart;
            } finally {
                this.loading = false;
            }
        },
        async remove(itemId) {
            this.loading = true;
            try {
                const res = await fetch(`/cart/items/${itemId}`, {
                    method: 'DELETE',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken(),
                    },
                });
                const data = await res.json();
                if (res.ok) {
                    this.summary = data.cart;
                    Alpine.store('toast').push('Item removed.');
                }
            } finally {
                this.loading = false;
            }
        },
    });
});

window.Alpine = Alpine;
Alpine.start();

const renderStorefrontIcons = () => {
    createIcons({
        icons: {
            ArrowDown,
            ArrowRight,
            Award,
            BadgeCheck,
            BadgePercent,
            Banknote,
            Check,
            ChevronDown,
            ChevronLeft,
            ChevronRight,
            Clock,
            Eye,
            Headset,
            Heart,
            House,
            LayoutGrid,
            Lock,
            Mail,
            MapPin,
            Menu,
            Minus,
            Package,
            PackageCheck,
            PackageSearch,
            Phone,
            Plus,
            RefreshCcw,
            RefreshCw,
            Search,
            ShieldCheck,
            Shirt,
            ShoppingBag,
            ShoppingCart,
            SlidersHorizontal,
            Sparkles,
            Star,
            Tag,
            Trash2,
            Truck,
            User,
            Watch,
            X,
        },
        attrs: {
            'stroke-width': 1.5,
        },
    });
};

document.addEventListener('DOMContentLoaded', () => {
    renderStorefrontIcons();

    // Smooth Scroll-Reveal Observer
    const revealEls = document.querySelectorAll('[data-reveal]');
    if ('IntersectionObserver' in window && revealEls.length > 0) {
        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.08, rootMargin: '0px 0px -30px 0px' },
        );
        revealEls.forEach((el) => observer.observe(el));
    } else {
        revealEls.forEach((el) => el.classList.add('is-visible'));
    }

    // Top Scroll Progress Bar
    const progressBar = document.getElementById('scroll-progress-bar');
    if (progressBar) {
        const updateProgress = () => {
            const max = document.documentElement.scrollHeight - window.innerHeight;
            const pct = max > 0 ? Math.min(100, Math.max(0, (window.scrollY / max) * 100)) : 0;
            progressBar.style.width = `${pct}%`;
        };
        window.addEventListener('scroll', updateProgress, { passive: true });
        updateProgress();
    }
});

