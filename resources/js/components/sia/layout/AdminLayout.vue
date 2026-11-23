<script setup>
import '../../../../css/sia.css'
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { Activity, CalendarDays, ChevronDown, ExternalLink, KeyRound, LayoutDashboard, LogOut, Megaphone, Menu, ScrollText, Settings, Tv, UserRound, Users, X } from 'lucide-vue-next'
import FlashMessages from '../ui/FlashMessages.vue'
import Dropdown from '../ui/Dropdown.vue'

const page = usePage()
const sia = computed(() => page.props.sia ?? {})
const user = computed(() => sia.value.user)
const drafts = computed(() => sia.value.nav?.drafts ?? 0)
const drawer = ref(false)

// Menu: induk dapat dilipat; lencana menunjukkan hal yang menunggu tindakan.
const groups = computed(() => {
    const g = [
        { label: 'Ringkasan', items: [{ href: '/admin', label: 'Dashboard', icon: LayoutDashboard }] },
        {
            label: 'Konten',
            items: [
                {
                    key: 'agenda', label: 'Agenda', icon: CalendarDays, badge: drafts.value,
                    children: [
                        { href: '/admin/agenda', label: 'Daftar agenda' },
                        { href: '/admin/agenda/import', label: 'Import WhatsApp' },
                        { href: '/admin/agenda/kategori', label: 'Kategori' },
                    ],
                },
                { href: '/admin/pengumuman', label: 'Pengumuman', icon: Megaphone },
                { href: '/admin/kegiatan', label: 'Kegiatan sekolah', icon: Activity },
            ],
        },
        {
            label: 'Tampilan',
            items: [
                {
                    key: 'tv', label: 'TV Display', icon: Tv,
                    children: [
                        { href: '/admin/tv', label: 'Pengaturan layar' },
                        { href: '/admin/youtube', label: 'Video YouTube' },
                        { href: '/admin/tv/running-text', label: 'Running text' },
                    ],
                },
            ],
        },
    ]
    const system = [{ href: '/admin/audit-log', label: 'Audit log', icon: ScrollText }]
    if (user.value?.is_super_admin) {
        system.unshift({ href: '/admin/pengaturan', label: 'Pengaturan', icon: Settings }, { href: '/admin/administrator', label: 'Administrator', icon: Users })
    }
    g.push({ label: 'Sistem', items: system })
    return g
})

const extra = [{ href: '/admin/akun', label: 'Akun saya', parent: null }] // halaman di luar menu, tetap muncul di penunjuk lokasi
const leaves = computed(() => [...groups.value.flatMap((g) => g.items.flatMap((i) => (i.children ? i.children.map((c) => ({ ...c, parent: i })) : [{ ...i, parent: null }]))), ...extra])
// Item aktif = href terpanjang yang cocok dengan URL saat ini.
const active = computed(() => {
    const path = page.url.split('?')[0].replace(/\/$/, '') || '/'
    let best = null
    for (const l of leaves.value) {
        if ((path === l.href || path.startsWith(l.href + '/')) && (!best || l.href.length > best.href.length)) best = l
    }
    return best
})
const activeHref = computed(() => active.value?.href ?? '')
const crumb = computed(() => (active.value ? [active.value.parent?.label, active.value.label].filter(Boolean) : []))

const manual = reactive({})
const isOpen = (item) => manual[item.key] ?? (active.value?.parent?.key === item.key)
const toggle = (item) => (manual[item.key] = !isOpen(item))
watch(() => page.url, () => (drawer.value = false))

// Tanggal berjalan di bilah atas (WIB).
const now = ref(new Date())
let timer
onMounted(() => (timer = setInterval(() => (now.value = new Date()), 30000)))
onBeforeUnmount(() => clearInterval(timer))
const dateText = computed(() => new Intl.DateTimeFormat('id-ID', { timeZone: 'Asia/Jakarta', weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(now.value))

const initialsOf = (s) => (s || '').split(' ').filter(Boolean).slice(0, 2).map((w) => w[0]).join('').toUpperCase()
const schoolInitials = computed(() => (sia.value.school?.name || 'SMA').split(' ').filter((w) => /^[A-Za-z]/.test(w)).map((w) => (/^\d/.test(w) ? w : w[0])).join('').slice(0, 3).toUpperCase())
const roleLabel = computed(() => (user.value?.is_super_admin ? 'Super Admin' : 'Admin Humas'))
const logout = () => router.post('/logout')
</script>

<template>
    <div class="sia adm">
        <div class="adm__scrim" :class="{ 'adm__scrim--open': drawer }" @click="drawer = false" />
        <aside class="adm__sidebar" :class="{ 'adm__sidebar--open': drawer }" aria-label="Navigasi utama">
            <Link href="/admin" class="adm__brand">
                <span class="adm__brand-mark"><img v-if="sia.school?.logo_url" :src="sia.school.logo_url" alt="" /><template v-else>{{ schoolInitials }}</template></span>
                <span>
                    <span class="adm__brand-name" style="display: block">{{ sia.school?.name }}</span>
                    <span class="adm__brand-sub">Pusat Agenda &amp; Informasi</span>
                </span>
            </Link>

            <nav class="adm__nav">
                <div v-for="g in groups" :key="g.label" class="nav-group">
                    <div class="nav-group__label">{{ g.label }}</div>
                    <template v-for="i in g.items" :key="i.key || i.href">
                        <Link v-if="!i.children" :href="i.href" class="nav-link" :class="{ 'nav-link--active': activeHref === i.href }">
                            <component :is="i.icon" :size="20" />{{ i.label }}
                        </Link>
                        <template v-else>
                            <button type="button" class="nav-link nav-parent" :class="{ 'nav-parent--has-active': active?.parent?.key === i.key }" :aria-expanded="isOpen(i)" @click="toggle(i)">
                                <component :is="i.icon" :size="20" />{{ i.label }}
                                <span v-if="i.badge && !isOpen(i)" class="nav-badge" :title="`${i.badge} draft menunggu`">{{ i.badge }}</span>
                                <ChevronDown :size="16" class="nav-chevron" :class="{ 'nav-chevron--open': isOpen(i) }" />
                            </button>
                            <div v-show="isOpen(i)" class="nav-children">
                                <Link v-for="c in i.children" :key="c.href" :href="c.href" class="nav-child" :class="{ 'nav-child--active': activeHref === c.href }">
                                    {{ c.label }}<span v-if="c.href === '/admin/agenda' && i.badge" class="nav-badge">{{ i.badge }}</span>
                                </Link>
                            </div>
                        </template>
                    </template>
                </div>
            </nav>

            <div class="adm__shortcuts">
                <a class="nav-link" href="/display" target="_blank" rel="noopener"><Tv :size="20" />Buka TV Display<ExternalLink :size="14" class="nav-chevron" /></a>
                <a class="nav-link" href="/" target="_blank" rel="noopener"><ExternalLink :size="20" />Lihat website</a>
            </div>
        </aside>

        <div class="adm__main">
            <header class="adm__topbar">
                <button type="button" class="btn btn--ghost btn--icon adm__burger" aria-label="Buka menu" @click="drawer = !drawer"><component :is="drawer ? X : Menu" :size="22" /></button>
                <nav class="adm__crumb" aria-label="Lokasi halaman">
                    <template v-for="(c, n) in crumb" :key="n"><span v-if="n" class="adm__crumb-sep">/</span><span :class="{ 'adm__crumb-last': n === crumb.length - 1 }">{{ c }}</span></template>
                    <span v-if="!crumb.length" class="adm__crumb-last">Dashboard</span>
                </nav>
                <div class="adm__bar-right">
                    <span class="adm__date">{{ dateText }}</span>
                    <Dropdown>
                        <template #trigger>
                            <button type="button" class="usermenu" aria-haspopup="menu">
                                <span class="avatar">{{ initialsOf(user?.name) }}</span>
                                <span class="usermenu__text"><strong>{{ user?.name }}</strong><small>{{ roleLabel }}</small></span>
                                <ChevronDown :size="16" class="usermenu__chev" />
                            </button>
                        </template>
                        <div class="usercard">
                            <div class="usercard__head">
                                <span class="avatar avatar--lg">{{ initialsOf(user?.name) }}</span>
                                <div style="min-width: 0">
                                    <div class="usercard__name">{{ user?.name }}</div>
                                    <div class="usercard__mail">{{ user?.email }}</div>
                                    <span class="badge badge--info" style="margin-top: 6px">{{ roleLabel }}</span>
                                </div>
                            </div>
                            <div class="dropdown__sep" />
                            <Link href="/admin/akun" class="dropdown__item"><UserRound :size="18" />Akun saya</Link>
                            <Link href="/admin/akun#kata-sandi" class="dropdown__item"><KeyRound :size="18" />Ubah kata sandi</Link>
                            <a href="/" target="_blank" rel="noopener" class="dropdown__item"><ExternalLink :size="18" />Lihat website</a>
                            <div class="dropdown__sep" />
                            <button type="button" class="dropdown__item dropdown__item--danger" @click="logout"><LogOut :size="18" />Keluar</button>
                        </div>
                    </Dropdown>
                </div>
            </header>
            <main class="adm__content">
                <FlashMessages />
                <slot />
            </main>
        </div>
    </div>
</template>
