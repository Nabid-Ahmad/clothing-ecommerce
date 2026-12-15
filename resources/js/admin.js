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
    FileText,
    FolderTree,
    Image,
    KeyRound,
    Layers,
    LayoutDashboard,
    LogOut,
    Menu,
    Moon,
    Package,
    PackageX,
    Pencil,
    Plus,
    Printer,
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
            FileText,
            FolderTree,
            Image,
            KeyRound,
            Layers,
            LayoutDashboard,
            LogOut,
            Menu,
            Moon,
            Package,
            PackageX,
            Pencil,
            Plus,
            Printer,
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
