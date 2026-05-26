<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import FlashMessage from '@/Components/FlashMessage.vue';

const showingNavigationDropdown = ref(false);

// Load expanded menu states from localStorage or use default
const savedExpandedMenus = localStorage.getItem('gm_expanded_menus');
const expandedMenus = ref(savedExpandedMenus ? JSON.parse(savedExpandedMenus) : { master: true, transaksi: true, laporan: false });

const sidebarNavRef = ref(null);

const page = usePage();
const currentUrl = computed(() => page.url);

const toggle = (menu) => {
    expandedMenus.value[menu] = !expandedMenus.value[menu];
    localStorage.setItem('gm_expanded_menus', JSON.stringify(expandedMenus.value));
};

const normalizePath = (value) => {
    if (!value) return '';
    const base = value.split('?')[0];
    return base.length > 1 ? base.replace(/\/+$/, '') : base;
};

const isActive = (path) => {
    const current = normalizePath(currentUrl.value);
    const target = normalizePath(path);
    if (!target) return false;
    return current === target || current.startsWith(`${target}/`);
};

// --- KEYBOARD SHORTCUTS & SEARCH PALETTE STATE ---
const showShortcutCheatSheet = ref(false);
const globalSearchText = ref('');
const isSearchFocused = ref(false);
const searchInputRef = ref(null);

const menuItems = {
    master: [
        { label: 'Barang', href: '/master/items', icon: 'fi-rr-box' },
        { label: 'Kategori', href: '/master/categories', icon: 'fi-rr-label' },
        { label: 'Satuan', href: '/master/units', icon: 'fi-rr-settings-sliders' },
        { label: 'Supplier', href: '/master/suppliers', icon: 'fi-rr-truck-side' },
        { label: 'Pelanggan', href: '/master/customers', icon: 'fi-rr-users' },
        { label: 'Gudang', href: '/master/warehouses', icon: 'fi-rr-building' },
        { label: 'Pengguna', href: '/master/users', icon: 'fi-rr-user' },
    ],
    transaksi: [
        { label: 'Purchase Order', href: '/transactions/purchase-orders', icon: 'fi-rr-arrow-square-down' },
        { label: 'Penerimaan Barang', href: '/transactions/goods-receipts', icon: 'fi-rr-clipboard-list' },
        { label: 'Retur Supplier', href: '/transactions/supplier-returns', icon: 'fi-rr-undo' },
        { label: 'Sales Order', href: '/transactions/sales-orders', icon: 'fi-rr-arrow-square-up' },
        { label: 'Picking List', href: '/transactions/picking-lists', icon: 'fi-rr-list-check' },
        { label: 'Delivery Order', href: '/transactions/delivery-orders', icon: 'fi-rr-box-open' },
        { label: 'Retur Pelanggan', href: '/transactions/customer-returns', icon: 'fi-rr-redo' },
        { label: 'Transfer Stok', href: '/transactions/transfers', icon: 'fi-rr-arrows-repeat' },
        { label: 'Bin Transfer', href: '/transactions/bin-transfers', icon: 'fi-rr-box-alt' },
        { label: 'Stok Opname', href: '/transactions/stock-takes', icon: 'fi-rr-list-check' },
    ],
    laporan: [
        { label: 'Laporan Stok', href: '/reports/stock', icon: 'fi-rr-chart-histogram' },
        { label: 'Kartu Stok', href: '/reports/stock-card', icon: 'fi-rr-clipboard-list' },
        { label: 'Laporan Transaksi', href: '/reports/transactions', icon: 'fi-rr-book' },
    ],
};

// Flattened list of all pages for search filter
const allPages = computed(() => {
    const pages = [
        { label: 'Dashboard', href: '/dashboard', icon: 'fi-rr-apps', category: 'General' },
        { label: 'Pengaturan Sistem', href: '/settings/general', icon: 'fi-rr-settings', category: 'General' },
    ];
    
    menuItems.master.forEach(item => {
        pages.push({ ...item, category: 'Master Data' });
    });
    
    menuItems.transaksi.forEach(item => {
        pages.push({ ...item, category: 'Transaksi' });
    });
    
    menuItems.laporan.forEach(item => {
        pages.push({ ...item, category: 'Laporan' });
    });
    
    return pages;
});

// Filtered search results
const filteredSearchResults = computed(() => {
    if (!globalSearchText.value) return [];
    const query = globalSearchText.value.toLowerCase().trim();
    return allPages.value.filter(p => p.label.toLowerCase().includes(query)).slice(0, 5);
});

// Keyboard Shortcut Listener
const lastKey = ref('');
const lastKeyTime = ref(0);

const handleGlobalKeydown = (e) => {
    const activeEl = document.activeElement;
    const isInput = activeEl && (
        activeEl.tagName === 'INPUT' || 
        activeEl.tagName === 'TEXTAREA' || 
        activeEl.tagName === 'SELECT' || 
        activeEl.isContentEditable
    );
    
    if (isInput) {
        if (e.key === 'Escape') {
            e.preventDefault();
            activeEl.blur();
            isSearchFocused.value = false;
        }
        return;
    }

    const now = Date.now();
    const isCombo = now - lastKeyTime.value < 1000; // 1s combo gap limit

    // 1. Quick actions using SHIFT + Key
    if (e.shiftKey) {
        if (e.key.toLowerCase() === 'b') {
            e.preventDefault();
            router.visit('/master/items/create');
            return;
        }
        if (e.key.toLowerCase() === 'p') {
            e.preventDefault();
            router.visit('/transactions/purchase-orders/create');
            return;
        }
        if (e.key.toLowerCase() === 's') {
            e.preventDefault();
            router.visit('/transactions/sales-orders/create');
            return;
        }
        if (e.key.toLowerCase() === 'o') {
            e.preventDefault();
            router.visit('/transactions/stock-takes/create');
            return;
        }
    }

    // 2. Single Key controls
    if (e.key === '/') {
        e.preventDefault();
        isSearchFocused.value = true;
        if (searchInputRef.value) {
            searchInputRef.value.focus();
        }
        return;
    }

    if (e.key === '?' || e.key.toLowerCase() === 'h') {
        e.preventDefault();
        showShortcutCheatSheet.value = !showShortcutCheatSheet.value;
        return;
    }

    if (e.key === 'Escape') {
        showShortcutCheatSheet.value = false;
        return;
    }

    // 3. Sequential navigation combos: g+key and t+key
    if (isCombo) {
        const combo = lastKey.value + e.key.toLowerCase();
        
        const navMap = {
            'gd': '/dashboard',
            'gb': '/master/items',
            'gk': '/master/categories',
            'gu': '/master/units',
            'gs': '/master/suppliers',
            'gc': '/master/customers',
            'gw': '/master/warehouses',
            'gp': '/master/users',
            'tp': '/transactions/purchase-orders',
            'tr': '/transactions/goods-receipts',
            'ts': '/transactions/sales-orders',
            'tl': '/transactions/picking-lists',
            'td': '/transactions/delivery-orders',
            'tt': '/transactions/transfers',
            'to': '/transactions/stock-takes',
        };

        if (navMap[combo]) {
            e.preventDefault();
            router.visit(navMap[combo]);
            lastKey.value = '';
            lastKeyTime.value = 0;
            return;
        }
    }

    lastKey.value = e.key.toLowerCase();
    lastKeyTime.value = now;
};

// Lifecycle Hooks
onMounted(() => {
    window.addEventListener('keydown', handleGlobalKeydown);
    const savedScrollPos = localStorage.getItem('gm_sidebar_scroll');
    if (savedScrollPos && sidebarNavRef.value) {
        sidebarNavRef.value.scrollTop = parseInt(savedScrollPos, 10);
    }
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleGlobalKeydown);
});

// Save scroll position on scroll
const handleSidebarScroll = (event) => {
    if (event.target) {
        localStorage.setItem('gm_sidebar_scroll', event.target.scrollTop.toString());
    }
};

const handleSearchSelect = (href) => {
    globalSearchText.value = '';
    isSearchFocused.value = false;
    router.visit(href);
};
</script>

<template>
    <div class="app-wrapper">
        <FlashMessage />

        <!-- Sidebar -->
        <aside class="sidebar hidden md:flex flex-col">
            <!-- Logo -->
            <div class="sidebar-logo">
                <Link href="/dashboard" class="flex items-center space-x-2.5">
                    <div class="sidebar-logo-icon">
                        <span class="font-bold text-sm font-display">GM</span>
                    </div>
                    <div class="flex flex-col">
                        <span class="sidebar-logo-text">Gudang Modern</span>
                        <span class="text-[9px] font-bold text-[#4A8A95] font-mono leading-none tracking-wider uppercase">Dashboard v1.0</span>
                    </div>
                </Link>
            </div>

            <!-- Navigation -->
            <nav ref="sidebarNavRef" class="sidebar-nav" @scroll="handleSidebarScroll">
                <!-- Dashboard -->
                <Link
                    href="/dashboard"
                    class="nav-item animate-hover"
                    :class="{ 'active': isActive('/dashboard') }"
                >
                    <i class="fi fi-rr-apps text-lg leading-none mr-2.5 nav-icon flex items-center justify-center"></i>
                    <span>Dashboard</span>
                </Link>

                <!-- Master Data Group -->
                <div class="pt-3">
                    <button
                        @click="toggle('master')"
                        class="flex items-center justify-between w-full px-4 py-2 text-xs font-semibold uppercase tracking-wider text-gray-500 hover:text-teal-dark transition-colors"
                    >
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-400">Master Data</span>
                        <i v-if="expandedMenus.master" class="fi fi-rr-angle-small-down text-gray-400 text-sm leading-none mt-0.5 flex items-center justify-center"></i>
                        <i v-else class="fi fi-rr-angle-small-right text-gray-400 text-sm leading-none mt-0.5 flex items-center justify-center"></i>
                    </button>
                    <Transition
                        enter-active-class="transition-all duration-200 ease-out"
                        enter-from-class="opacity-0 max-h-0"
                        enter-to-class="opacity-100 max-h-96"
                        leave-active-class="transition-all duration-150 ease-in"
                        leave-from-class="opacity-100 max-h-96"
                        leave-to-class="opacity-0 max-h-0"
                    >
                        <div v-show="expandedMenus.master" class="space-y-0.5 overflow-hidden">
                            <Link
                                v-for="item in menuItems.master"
                                :key="item.href"
                                :href="item.href"
                                class="nav-sub-item animate-hover"
                                :class="{ 'active': isActive(item.href) }"
                            >
                                <i :class="['fi', item.icon, 'text-sm flex-shrink-0 flex items-center justify-center']"></i>
                                <span>{{ item.label }}</span>
                            </Link>
                        </div>
                    </Transition>
                </div>

                <!-- Transaksi Group -->
                <div class="pt-2">
                    <button
                        @click="toggle('transaksi')"
                        class="flex items-center justify-between w-full px-4 py-2 text-xs font-semibold uppercase tracking-wider text-gray-500 hover:text-teal-dark transition-colors"
                    >
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-400">Transaksi</span>
                        <i v-if="expandedMenus.transaksi" class="fi fi-rr-angle-small-down text-gray-400 text-sm leading-none mt-0.5 flex items-center justify-center"></i>
                        <i v-else class="fi fi-rr-angle-small-right text-gray-400 text-sm leading-none mt-0.5 flex items-center justify-center"></i>
                    </button>
                    <Transition
                        enter-active-class="transition-all duration-200 ease-out"
                        enter-from-class="opacity-0 max-h-0"
                        enter-to-class="opacity-100 max-h-96"
                        leave-active-class="transition-all duration-150 ease-in"
                        leave-from-class="opacity-100 max-h-96"
                        leave-to-class="opacity-0 max-h-0"
                    >
                        <div v-show="expandedMenus.transaksi" class="space-y-0.5 overflow-hidden">
                            <Link
                                v-for="item in menuItems.transaksi"
                                :key="item.href"
                                :href="item.href"
                                class="nav-sub-item animate-hover"
                                :class="{ 'active': isActive(item.href) }"
                            >
                                <i :class="['fi', item.icon, 'text-sm flex-shrink-0 flex items-center justify-center']"></i>
                                <span>{{ item.label }}</span>
                            </Link>
                        </div>
                    </Transition>
                </div>

                <!-- Laporan Group -->
                <div class="pt-2">
                    <button
                        @click="toggle('laporan')"
                        class="flex items-center justify-between w-full px-4 py-2 text-xs font-semibold uppercase tracking-wider text-gray-500 hover:text-teal-dark transition-colors"
                    >
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-400">Laporan</span>
                        <i v-if="expandedMenus.laporan" class="fi fi-rr-angle-small-down text-gray-400 text-sm leading-none mt-0.5 flex items-center justify-center"></i>
                        <i v-else class="fi fi-rr-angle-small-right text-gray-400 text-sm leading-none mt-0.5 flex items-center justify-center"></i>
                    </button>
                    <Transition
                        enter-active-class="transition-all duration-200 ease-out"
                        enter-from-class="opacity-0 max-h-0"
                        enter-to-class="opacity-100 max-h-96"
                        leave-active-class="transition-all duration-150 ease-in"
                        leave-from-class="opacity-100 max-h-96"
                        leave-to-class="opacity-0 max-h-0"
                    >
                        <div v-show="expandedMenus.laporan" class="space-y-0.5 overflow-hidden">
                            <Link
                                v-for="item in menuItems.laporan"
                                :key="item.href"
                                :href="item.href"
                                class="nav-sub-item animate-hover"
                                :class="{ 'active': isActive(item.href) }"
                            >
                                <i :class="['fi', item.icon, 'text-sm flex-shrink-0 flex items-center justify-center']"></i>
                                <span>{{ item.label }}</span>
                            </Link>
                        </div>
                    </Transition>
                </div>

                <!-- Settings -->
                <div class="pt-2">
                    <Link
                        href="/settings/general"
                        class="nav-item animate-hover"
                        :class="{ 'active': isActive('/settings') }"
                    >
                        <i class="fi fi-rr-settings text-lg leading-none mr-2.5 nav-icon flex items-center justify-center"></i>
                        <span>Pengaturan</span>
                    </Link>
                </div>
            </nav>

            <!-- User Section at Bottom -->
            <div class="p-2 border-t border-gray-100 bg-gray-50/30 flex-shrink-0">
                <div class="sidebar-user-card">
                    <div class="flex items-center space-x-3">
                        <div class="w-8 h-8 rounded-full bg-surface-tint border border-teal-muted flex items-center justify-center text-sm font-semibold text-teal-dark font-display flex-shrink-0">
                            {{ $page.props.auth.user?.name?.charAt(0) ?? 'U' }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-semibold text-gray-900 truncate leading-tight">{{ $page.props.auth.user?.name }}</p>
                            <p class="text-[10px] font-medium text-gray-500 truncate leading-none mt-0.5" :title="$page.props.auth.user?.roles?.join(', ')">
                                {{ $page.props.auth.user?.roles?.map(r => r.replace('_', ' ').toUpperCase()).join(', ') ?? '' }}
                            </p>
                        </div>
                        <Link href="/logout" method="post" as="button" class="text-gray-400 hover:text-danger transition-colors cursor-pointer flex items-center justify-center flex-shrink-0 w-6 h-6 hover:bg-danger-light rounded-md">
                            <i class="fi fi-rr-sign-out-alt text-xs leading-none"></i>
                        </Link>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="main-area">
            <!-- Top Header -->
            <header class="topbar">
                <div class="flex items-center">
                    <button @click="showingNavigationDropdown = !showingNavigationDropdown" class="md:hidden p-2 rounded-md text-gray-400 hover:text-teal-dark hover:bg-surface-tint transition flex items-center justify-center mr-2">
                        <i class="fi fi-rr-menu-burger text-base leading-none" v-if="!showingNavigationDropdown"></i>
                        <i class="fi fi-rr-cross text-xs leading-none" v-else></i>
                    </button>
                    <div class="ml-1 md:ml-0">
                        <slot name="header" />
                    </div>
                </div>

                <div class="flex items-center space-x-4">
                    <!-- Global Search Bar & Results Dropdown -->
                    <div class="relative">
                        <div class="topbar-search hidden md:flex">
                            <span class="topbar-search-icon">
                                <i class="fi fi-rr-search text-xs"></i>
                            </span>
                            <input 
                                type="text" 
                                placeholder="Cari halaman (tekan /)..." 
                                v-model="globalSearchText"
                                @focus="isSearchFocused = true"
                                @blur="setTimeout(() => { isSearchFocused = false }, 250)"
                                ref="searchInputRef"
                            />
                            <span class="topbar-search-shortcut">/</span>
                        </div>
                        
                        <!-- Search Command Palette Results -->
                        <div 
                            v-if="isSearchFocused && filteredSearchResults.length > 0"
                            class="absolute right-0 mt-2 w-72 bg-white border border-gray-200 rounded-lg shadow-xl py-2 z-50 animate-in fade-in slide-in-from-top-2 duration-150"
                        >
                            <div class="px-3 py-1.5 text-[9px] font-bold text-gray-400 uppercase tracking-wider">Hasil Pencarian Halaman</div>
                            <button
                                v-for="item in filteredSearchResults"
                                :key="item.href"
                                @mousedown="handleSearchSelect(item.href)"
                                class="w-full text-left px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-surface-tint hover:text-teal-dark flex items-center gap-2.5 cursor-pointer transition-colors border-none bg-transparent"
                            >
                                <i :class="['fi', item.icon, 'text-gray-400 text-sm']"></i>
                                <div class="flex-1 min-w-0">
                                    <p class="truncate leading-tight">{{ item.label }}</p>
                                    <p class="text-[9px] text-gray-400 font-medium leading-none mt-0.5">{{ item.category }}</p>
                                </div>
                                <i class="fi fi-rr-angle-small-right text-gray-400"></i>
                            </button>
                        </div>
                    </div>

                    <button class="notif-bell">
                        <i class="fi fi-rr-bell text-lg leading-none"></i>
                        <span class="notif-badge">3</span>
                    </button>
                </div>
            </header>

            <!-- Mobile Navigation -->
            <div :class="{'block': showingNavigationDropdown, 'hidden': !showingNavigationDropdown}" class="md:hidden bg-white border-b border-gray-200">
                <div class="pt-2 pb-3 space-y-1 px-3">
                    <Link href="/dashboard" class="block px-3 py-2 rounded-lg text-sm font-semibold text-gray-700 hover:bg-surface-tint hover:text-teal-dark transition-colors">Dashboard</Link>
                    <template v-for="item in menuItems.master" :key="item.href">
                        <Link :href="item.href" class="block px-3 py-2 rounded-lg text-sm font-semibold text-gray-700 hover:bg-surface-tint hover:text-teal-dark transition-colors">{{ item.label }}</Link>
                    </template>
                </div>
                <div class="pt-3 pb-3 border-t border-gray-200 px-3">
                    <Link href="/logout" method="post" as="button" class="block w-full text-left px-3 py-2 rounded-lg text-sm font-semibold text-danger hover:bg-danger-light transition-colors">Logout</Link>
                </div>
            </div>

            <!-- Page Content -->
            <main class="page-content">
                <slot />
            </main>
        </div>

        <!-- KEYBOARD SHORTCUTS CHEAT SHEET MODAL (Premium Clean Industrial Design) -->
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div 
                v-if="showShortcutCheatSheet" 
                class="modal-overlay"
                @click.self="showShortcutCheatSheet = false"
            >
                <div class="modal max-w-xl animate-in scale-in duration-200">
                    <div class="modal-header">
                        <h3 class="modal-title flex items-center gap-2">
                            <i class="fi fi-rr-keyboard text-lg text-teal-dark"></i>
                            Pintasan Keyboard Gudang Modern
                        </h3>
                        <button @click="showShortcutCheatSheet = false" class="modal-close">
                            <i class="fi fi-rr-cross text-xs"></i>
                        </button>
                    </div>
                    
                    <div class="modal-body py-5 grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Group 1: General & Navigation -->
                        <div class="space-y-4">
                            <div>
                                <h4 class="text-xs font-bold text-teal-dark uppercase tracking-wider border-b border-gray-100 pb-1 mb-2">Navigasi Master (g + [key])</h4>
                                <div class="space-y-2.5 text-xs font-medium text-gray-600">
                                    <div class="flex items-center justify-between"><span class="flex items-center gap-1.5"><i class="fi fi-rr-apps text-gray-400"></i> Dashboard</span> <span class="flex gap-1"><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">g</kbd><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">d</kbd></span></div>
                                    <div class="flex items-center justify-between"><span class="flex items-center gap-1.5"><i class="fi fi-rr-box text-gray-400"></i> Daftar Barang</span> <span class="flex gap-1"><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">g</kbd><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">b</kbd></span></div>
                                    <div class="flex items-center justify-between"><span class="flex items-center gap-1.5"><i class="fi fi-rr-label text-gray-400"></i> Kategori</span> <span class="flex gap-1"><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">g</kbd><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">k</kbd></span></div>
                                    <div class="flex items-center justify-between"><span class="flex items-center gap-1.5"><i class="fi fi-rr-settings-sliders text-gray-400"></i> Satuan</span> <span class="flex gap-1"><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">g</kbd><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">u</kbd></span></div>
                                    <div class="flex items-center justify-between"><span class="flex items-center gap-1.5"><i class="fi fi-rr-truck-side text-gray-400"></i> Supplier</span> <span class="flex gap-1"><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">g</kbd><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">s</kbd></span></div>
                                    <div class="flex items-center justify-between"><span class="flex items-center gap-1.5"><i class="fi fi-rr-users text-gray-400"></i> Pelanggan</span> <span class="flex gap-1"><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">g</kbd><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">c</kbd></span></div>
                                    <div class="flex items-center justify-between"><span class="flex items-center gap-1.5"><i class="fi fi-rr-building text-gray-400"></i> Gudang</span> <span class="flex gap-1"><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">g</kbd><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">w</kbd></span></div>
                                    <div class="flex items-center justify-between"><span class="flex items-center gap-1.5"><i class="fi fi-rr-user text-gray-400"></i> Pengguna</span> <span class="flex gap-1"><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">g</kbd><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">p</kbd></span></div>
                                </div>
                            </div>
                            
                            <div>
                                <h4 class="text-xs font-bold text-teal-dark uppercase tracking-wider border-b border-gray-100 pb-1 mb-2">Global & Pencarian</h4>
                                <div class="space-y-2.5 text-xs font-medium text-gray-600">
                                    <div class="flex items-center justify-between"><span class="flex items-center gap-1.5"><i class="fi fi-rr-search text-gray-400"></i> Fokus Pencarian Halaman</span> <kbd class="px-2 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">/</kbd></div>
                                    <div class="flex items-center justify-between"><span class="flex items-center gap-1.5"><i class="fi fi-rr-interrogation text-gray-400"></i> Buka Cheat Sheet Ini</span> <kbd class="px-2 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">?</kbd> atau <kbd class="px-2 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">h</kbd></div>
                                    <div class="flex items-center justify-between"><span class="flex items-center gap-1.5"><i class="fi fi-rr-cross text-gray-400"></i> Batal / Tutup Dialog</span> <kbd class="px-2 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">Esc</kbd></div>
                                </div>
                            </div>
                        </div>

                        <!-- Group 2: Transactions & Quick Forms -->
                        <div class="space-y-4">
                            <div>
                                <h4 class="text-xs font-bold text-teal-dark uppercase tracking-wider border-b border-gray-100 pb-1 mb-2">Navigasi Transaksi (t + [key])</h4>
                                <div class="space-y-2.5 text-xs font-medium text-gray-600">
                                    <div class="flex items-center justify-between"><span class="flex items-center gap-1.5"><i class="fi fi-rr-arrow-square-down text-gray-400"></i> Purchase Order</span> <span class="flex gap-1"><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">t</kbd><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">p</kbd></span></div>
                                    <div class="flex items-center justify-between"><span class="flex items-center gap-1.5"><i class="fi fi-rr-clipboard-list text-gray-400"></i> Penerimaan Barang</span> <span class="flex gap-1"><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">t</kbd><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">r</kbd></span></div>
                                    <div class="flex items-center justify-between"><span class="flex items-center gap-1.5"><i class="fi fi-rr-arrow-square-up text-gray-400"></i> Sales Order</span> <span class="flex gap-1"><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">t</kbd><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">s</kbd></span></div>
                                    <div class="flex items-center justify-between"><span class="flex items-center gap-1.5"><i class="fi fi-rr-list-check text-gray-400"></i> Picking List</span> <span class="flex gap-1"><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">t</kbd><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">l</kbd></span></div>
                                    <div class="flex items-center justify-between"><span class="flex items-center gap-1.5"><i class="fi fi-rr-box-open text-gray-400"></i> Delivery Order</span> <span class="flex gap-1"><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">t</kbd><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">d</kbd></span></div>
                                    <div class="flex items-center justify-between"><span class="flex items-center gap-1.5"><i class="fi fi-rr-arrows-repeat text-gray-400"></i> Transfer Stok</span> <span class="flex gap-1"><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">t</kbd><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">t</kbd></span></div>
                                    <div class="flex items-center justify-between"><span class="flex items-center gap-1.5"><i class="fi fi-rr-list-check text-gray-400"></i> Stok Opname</span> <span class="flex gap-1"><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">t</kbd><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">o</kbd></span></div>
                                </div>
                            </div>

                            <div>
                                <h4 class="text-xs font-bold text-teal-dark uppercase tracking-wider border-b border-gray-100 pb-1 mb-2">Form Aksi Cepat (Shift + [key])</h4>
                                <div class="space-y-2.5 text-xs font-medium text-gray-600">
                                    <div class="flex items-center justify-between"><span class="flex items-center gap-1.5"><i class="fi fi-rr-box text-gray-400"></i> Tambah Barang Baru</span> <span class="flex gap-1"><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">Shift</kbd>+<kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">B</kbd></span></div>
                                    <div class="flex items-center justify-between"><span class="flex items-center gap-1.5"><i class="fi fi-rr-arrow-square-down text-gray-400"></i> Buat Purchase Order</span> <span class="flex gap-1"><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">Shift</kbd>+<kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">P</kbd></span></div>
                                    <div class="flex items-center justify-between"><span class="flex items-center gap-1.5"><i class="fi fi-rr-arrow-square-up text-gray-400"></i> Buat Sales Order</span> <span class="flex gap-1"><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">Shift</kbd>+<kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">S</kbd></span></div>
                                    <div class="flex items-center justify-between"><span class="flex items-center gap-1.5"><i class="fi fi-rr-list-check text-gray-400"></i> Mulai Stok Opname</span> <span class="flex gap-1"><kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">Shift</kbd>+<kbd class="px-1.5 py-0.5 rounded bg-gray-100 border border-gray-200 font-mono text-[10px] font-bold">O</kbd></span></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="modal-footer justify-between bg-gray-50/50">
                        <span class="text-[10px] text-gray-400 font-bold tracking-wider font-mono">GUDANG MODERN V1.0</span>
                        <button @click="showShortcutCheatSheet = false" class="btn btn-primary btn-sm cursor-pointer">
                            Mengerti
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </div>
</template>
