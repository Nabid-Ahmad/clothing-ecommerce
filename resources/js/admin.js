import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import focus from '@alpinejs/focus';
import persist from '@alpinejs/persist';
import {
    Activity,
    AlertCircle,
    AlertTriangle,
    ArrowDownUp,
    Bell,
    Boxes,
    Banknote,
    BarChart3,
    Check,
    Clock,
    CheckCircle2,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    CreditCard,
    Download,
    ExternalLink,
    FileText,
    FolderTree,
    Image,
    KeyRound,
    Layers,
    LayoutDashboard,
    LayoutGrid,
    LayoutTemplate,
    LogOut,
    Menu,
    Moon,
    Package,
    PackageX,
    PanelBottom,
    PanelTop,
    Pencil,
    Plus,
    Printer,
    Save,
    Search,
    Settings,
    ShieldCheck,
    ShoppingCart,
    SlidersHorizontal,
    Star,
    Sun,
    Tags,
    Ticket,
    Trash2,
    TrendingUp,
    Truck,
    Undo2,
    Upload,
    Users,
    X,
    createIcons,
} from 'lucide';

Alpine.plugin(collapse);
Alpine.plugin(focus);
Alpine.plugin(persist);

window.Alpine = Alpine;
Alpine.start();

const renderIcons = () => {
    createIcons({
        icons: {
            Activity,
            AlertCircle,
            AlertTriangle,
            ArrowDownUp,
            Bell,
            Boxes,
            Banknote,
            BarChart3,
            Check,
            Clock,
            CheckCircle2,
            ChevronDown,
            ChevronLeft,
            ChevronRight,
            CreditCard,
            Download,
            ExternalLink,
            FileText,
            FolderTree,
            Image,
            KeyRound,
            Layers,
            LayoutDashboard,
            LayoutGrid,
            LayoutTemplate,
            LogOut,
            Menu,
            Moon,
            Package,
            PackageX,
            PanelBottom,
            PanelTop,
            Pencil,
            Plus,
            Printer,
            Save,
            Search,
            Settings,
            ShieldCheck,
            ShoppingCart,
            SlidersHorizontal,
            Star,
            Sun,
            Tags,
            Ticket,
            Trash2,
            TrendingUp,
            Truck,
            Undo2,
            Upload,
            Users,
            X,
        },
        attrs: {
            'stroke-width': 1.75,
        },
    });
};

document.addEventListener('DOMContentLoaded', renderIcons);
window.renderLucideIcons = renderIcons;

// Automatic client-side image compression for any admin upload over 2 MB
const MAX_UPLOAD_BYTES = Math.floor(1.85 * 1024 * 1024); // Stay safely under PHP/Laravel 2 MB limit
const MAX_IMAGE_DIMENSION = 1920;

const formatBytes = (bytes) => {
    if (bytes >= 1024 * 1024) {
        return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
    }

    return `${Math.max(1, Math.round(bytes / 1024))} KB`;
};

const canvasToBlob = (canvas, type, quality) =>
    new Promise((resolve) => canvas.toBlob((blob) => resolve(blob), type, quality));

const compressImageUnderLimit = async (file) => {
    const objectUrl = URL.createObjectURL(file);

    try {
        const img = await new Promise((resolve, reject) => {
            const el = new window.Image();
            el.onload = () => resolve(el);
            el.onerror = reject;
            el.src = objectUrl;
        });

        let scale = Math.min(1, MAX_IMAGE_DIMENSION / Math.max(img.width, img.height));
        let blob = null;

        for (let pass = 0; pass < 4; pass++) {
            const width = Math.max(1, Math.round(img.width * scale));
            const height = Math.max(1, Math.round(img.height * scale));
            const canvas = document.createElement('canvas');
            canvas.width = width;
            canvas.height = height;

            const ctx = canvas.getContext('2d');
            if (!ctx) break;
            ctx.drawImage(img, 0, 0, width, height);

            for (const quality of [0.86, 0.78, 0.7, 0.6]) {
                blob =
                    (await canvasToBlob(canvas, 'image/webp', quality)) ||
                    (await canvasToBlob(canvas, 'image/jpeg', quality));

                if (blob && blob.size <= MAX_UPLOAD_BYTES) {
                    const ext = blob.type === 'image/webp' ? 'webp' : 'jpg';
                    const baseName = file.name.replace(/\.[^.]+$/, '') || 'image';

                    return new File([blob], `${baseName}.${ext}`, {
                        type: blob.type,
                        lastModified: Date.now(),
                    });
                }
            }

            scale *= 0.8;
        }

        if (blob) {
            const ext = blob.type === 'image/webp' ? 'webp' : 'jpg';
            const baseName = file.name.replace(/\.[^.]+$/, '') || 'image';

            return new File([blob], `${baseName}.${ext}`, {
                type: blob.type,
                lastModified: Date.now(),
            });
        }

        return file;
    } finally {
        URL.revokeObjectURL(objectUrl);
    }
};

const showCompressionStatus = (input, message) => {
    const anchor = input.classList.contains('sr-only') && input.closest('label') ? input.closest('label') : input;
    let badge = anchor.nextElementSibling;

    if (!badge || !badge.hasAttribute('data-compress-status')) {
        badge = document.createElement('p');
        badge.setAttribute('data-compress-status', 'true');
        badge.className = 'mt-2 text-xs font-medium text-emerald-600 dark:text-emerald-400';
        anchor.insertAdjacentElement('afterend', badge);
    }

    badge.textContent = message;
};

document.addEventListener(
    'change',
    async (event) => {
        const input = event.target;
        if (
            !(input instanceof HTMLInputElement) ||
            input.type !== 'file' ||
            input.dataset.customCompress === 'true' ||
            !input.files ||
            input.files.length === 0
        ) {
            return;
        }

        const files = Array.from(input.files);
        const needsCompression = files.some(
            (file) => file.type.startsWith('image/') && file.size > MAX_UPLOAD_BYTES,
        );

        if (!needsCompression) {
            return;
        }

        const form = input.closest('form');
        const submitButtons = form ? Array.from(form.querySelectorAll('button[type="submit"]')) : [];
        submitButtons.forEach((btn) => (btn.disabled = true));
        showCompressionStatus(input, 'Compressing large image(s) under 2 MB...');

        try {
            const dt = new DataTransfer();
            let compressedCount = 0;
            let originalBytes = 0;
            let finalBytes = 0;

            for (const file of files) {
                if (file.type.startsWith('image/') && file.size > MAX_UPLOAD_BYTES) {
                    originalBytes += file.size;
                    const compressed = await compressImageUnderLimit(file);
                    finalBytes += compressed.size;
                    compressedCount++;
                    dt.items.add(compressed);
                } else {
                    dt.items.add(file);
                }
            }

            input.files = dt.files;
            showCompressionStatus(
                input,
                `Auto-compressed ${compressedCount} image${compressedCount > 1 ? 's' : ''}: ${formatBytes(originalBytes)} → ${formatBytes(finalBytes)} (under 2 MB)`,
            );
        } catch {
            showCompressionStatus(input, 'Please upload an image under 2 MB.');
        } finally {
            submitButtons.forEach((btn) => (btn.disabled = false));
        }
    },
    true,
);
