import {
    AlertOctagon,
    AlertTriangle,
    ArrowLeft,
    ArrowRight,
    Bell,
    BellOff,
    BellPlus,
    BellRing,
    Bike,
    BrainCircuit,
    Calendar,
    CalendarCheck,
    Camera,
    CheckCircle2,
    ChevronDown,
    ClipboardList,
    Clock,
    Cpu,
    Droplets,
    FlaskConical,
    Gauge,
    GitBranch,
    History,
    Image,
    KeyRound,
    Layers,
    LayoutDashboard,
    ListChecks,
    LogIn,
    LogOut,
    Menu,
    PanelLeftClose,
    PanelLeftOpen,
    Pencil,
    Plus,
    Printer,
    Search,
    SearchX,
    Shield,
    ShieldAlert,
    ShieldCheck,
    Stethoscope,
    Trash2,
    TrendingUp,
    User,
    UserCog,
    UserPlus,
    Wallet,
    Wrench,
    X,
    createIcons,
} from 'lucide';

const appIcons = {
    AlertOctagon,
    AlertTriangle,
    ArrowLeft,
    ArrowRight,
    Bell,
    BellOff,
    BellPlus,
    BellRing,
    Bike,
    BrainCircuit,
    Calendar,
    CalendarCheck,
    Camera,
    CheckCircle2,
    ChevronDown,
    ClipboardList,
    Clock,
    Cpu,
    Droplets,
    FlaskConical,
    Gauge,
    GitBranch,
    History,
    Image,
    KeyRound,
    Layers,
    LayoutDashboard,
    ListChecks,
    LogIn,
    LogOut,
    Menu,
    PanelLeftClose,
    PanelLeftOpen,
    Pencil,
    Plus,
    Printer,
    Search,
    SearchX,
    Shield,
    ShieldAlert,
    ShieldCheck,
    Stethoscope,
    Trash2,
    TrendingUp,
    User,
    UserCog,
    UserPlus,
    Wallet,
    Wrench,
    X,
};

function renderLucideIcons() {
    createIcons({ icons: appIcons });
}

async function initGarage3dShowcases() {
    const containers = document.querySelectorAll('[data-garage-3d]:not([data-garage-mounted="true"])');
    if (containers.length === 0) {
        return;
    }

    const { mountGarageShowcase } = await import('./garage-3d');
    containers.forEach((el) => mountGarageShowcase(el));
}

function showGearLoader(message = 'Memuat data MotoDiag...') {
    const overlay = document.getElementById('global-gear-loader');
    const textEl = document.getElementById('global-gear-loader-text');
    if (textEl && message) {
        textEl.textContent = message;
    }
    if (overlay) {
        overlay.classList.remove('hidden');
        overlay.classList.add('flex');
    }
}

function hideGearLoader() {
    const overlay = document.getElementById('global-gear-loader');
    if (overlay) {
        overlay.classList.add('hidden');
        overlay.classList.remove('flex');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    renderLucideIcons();
    hideGearLoader();
    initGarage3dShowcases();

    // Show motorcycle gear loader on full page navigations
    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');
        if (!link) return;
        if (event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        if (link.target === '_blank' || link.hasAttribute('download')) return;

        const href = link.getAttribute('href') || '';
        if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) {
            return;
        }

        try {
            const url = new URL(href, window.location.origin);
            if (url.origin === window.location.origin && url.href !== window.location.href) {
                showGearLoader('Memuat halaman...');
            }
        } catch {
            // Ignore malformed URLs
        }
    });

    // Show motorcycle gear loader on standard form submissions (unless opting out)
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || event.defaultPrevented) return;
        if (form.dataset.noLoader !== undefined) return;
        const msg = form.dataset.loaderMessage || 'Memproses data...';
        showGearLoader(msg);
    });
});

window.addEventListener('pageshow', hideGearLoader);

document.addEventListener('livewire:navigated', () => {
    renderLucideIcons();
    hideGearLoader();
    initGarage3dShowcases();
});

document.addEventListener('livewire:initialized', () => {
    if (window.Livewire && typeof window.Livewire.hook === 'function') {
        window.Livewire.hook('morph.updated', () => {
            renderLucideIcons();
        });
    }
});

window.renderLucideIcons = renderLucideIcons;
window.showGearLoader = showGearLoader;
window.hideGearLoader = hideGearLoader;
