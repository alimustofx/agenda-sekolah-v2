<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { computed, onBeforeUnmount, onMounted } from 'vue'
import { CircleAlert, CircleCheck, Info, TriangleAlert } from 'lucide-vue-next'
import AdminLayout from '../../../components/sia/layout/AdminLayout.vue'
import PageHeader from '../../../components/sia/layout/PageHeader.vue'
import Button from '../../../components/sia/ui/Button.vue'
import Badge from '../../../components/sia/ui/Badge.vue'
import { AGENDA_STATUS, agendaStatusVariant } from '../../../lib/sia'

defineOptions({ layout: AdminLayout })
const props = defineProps({ greeting: String, todayLabel: String, todayAgenda: Object, items: Array, attention: Array, tv: Object, overview: Object, logs: Array })

const first = computed(() => (usePage().props.sia?.user?.name || '').split(' ')[0])
const progress = computed(() => (props.todayAgenda?.total ? Math.round((props.todayAgenda.done / props.todayAgenda.total) * 100) : 0))
const icon = { danger: CircleAlert, warn: TriangleAlert, info: Info }
const statusText = { now: 'Berlangsung', next: 'Berikutnya', done: 'Selesai' }

// Status kegiatan mengikuti jam; segarkan tiap menit tanpa memuat ulang halaman.
let timer
onMounted(() => {
    timer = setInterval(() => document.visibilityState === 'visible' && router.reload({ only: ['greeting', 'todayAgenda', 'items', 'attention', 'tv', 'overview', 'logs'], preserveScroll: true }), 60000)
})
onBeforeUnmount(() => clearInterval(timer))
</script>

<template>
    <Head title="Dashboard" />
    <PageHeader :title="`${greeting}, ${first}`" :description="`${todayLabel}. Ringkasan kegiatan dan hal yang perlu ditindaklanjuti.`">
        <Button href="/admin/agenda/create" variant="primary">Buat agenda</Button>
        <Button href="/admin/agenda/import">Import WhatsApp</Button>
        <Button href="/admin/pengumuman">Pengumuman</Button>
    </PageHeader>

    <dl class="facts" style="margin-bottom: 24px">
        <div><dt>Agenda mendatang</dt><dd>{{ overview.upcoming }}</dd></div>
        <div><dt>Draft menunggu</dt><dd>{{ overview.drafts }}</dd></div>
        <div><dt>Pengumuman aktif</dt><dd>{{ overview.announcements }}</dd></div>
        <div><dt>Kegiatan berlangsung</dt><dd>{{ overview.ongoing_activities }}</dd></div>
    </dl>

    <div class="dash">
        <section class="panel">
            <div class="panel__head">
                <div>
                    <h2 class="panel__title">Agenda hari ini</h2>
                    <p v-if="todayAgenda" class="panel__desc">{{ todayAgenda.title }}</p>
                </div>
                <Badge v-if="todayAgenda" :variant="agendaStatusVariant(todayAgenda.status)">{{ AGENDA_STATUS[todayAgenda.status] }}</Badge>
            </div>
            <div class="panel__body">
                <template v-if="todayAgenda">
                    <div class="row row--between" style="margin-bottom: 10px">
                        <span class="small"><strong style="color: var(--sia-stone-900)">{{ todayAgenda.done }} dari {{ todayAgenda.total }}</strong> kegiatan selesai<template v-if="todayAgenda.now">, {{ todayAgenda.now }} berlangsung</template></span>
                        <Button size="sm" :href="`/admin/agenda/${todayAgenda.id}/edit`">Buka agenda</Button>
                    </div>
                    <div class="progress" role="progressbar" :aria-valuenow="progress" aria-valuemin="0" aria-valuemax="100"><span :style="{ width: progress + '%' }" /></div>
                    <div style="margin-top: 8px">
                        <div v-for="i in items" :key="i.id" class="tl-row" :class="`tl-row--${i.status}`">
                            <time>{{ i.time_label || '—' }}</time>
                            <div style="min-width: 0">
                                <div class="cell-title">{{ i.title }}</div>
                                <div class="muted small">
                                    <template v-if="i.category"><span class="dot" :style="{ background: i.category.color }" />{{ i.category.name }}</template>
                                    <template v-if="i.category && i.location"> &nbsp;·&nbsp; </template>
                                    <template v-if="i.location">{{ i.location }}</template>
                                </div>
                            </div>
                            <Badge v-if="statusText[i.status]" :variant="i.status === 'now' ? 'info' : i.status === 'next' ? 'warning' : 'neutral'">{{ statusText[i.status] }}</Badge>
                        </div>
                    </div>
                </template>
                <div v-else class="empty" style="padding: 32px 8px">
                    <h3>Belum ada agenda hari ini</h3>
                    <p>Buat agenda baru, atau ubah teks WhatsApp menjadi agenda dalam hitungan detik.</p>
                    <Button variant="primary" href="/admin/agenda/create">Buat agenda</Button>
                    <Button href="/admin/agenda/import">Import WhatsApp</Button>
                </div>
            </div>
        </section>

        <div class="stack stack--lg">
            <section class="panel">
                <div class="panel__head"><h2 class="panel__title">Perlu perhatian</h2><span v-if="attention.length" class="badge badge--warning">{{ attention.length }}</span></div>
                <div class="panel__body" style="padding-top: 8px; padding-bottom: 8px">
                    <div v-if="!attention.length" class="attn attn--ok"><CircleCheck :size="20" /><div><strong>Semuanya beres.</strong><div class="muted small">Tidak ada yang perlu ditindaklanjuti saat ini.</div></div></div>
                    <div v-for="(a, n) in attention" :key="n" class="attn" :class="`attn--${a.level}`">
                        <component :is="icon[a.level]" :size="20" />
                        <div style="min-width: 0"><strong>{{ a.title }}</strong><div class="muted small">{{ a.detail }}</div></div>
                        <Link :href="a.href" class="attn__act">{{ a.action }}</Link>
                    </div>
                </div>
            </section>

            <section class="panel">
                <div class="panel__head"><div><h2 class="panel__title">Tampil di TV sekarang</h2><p class="panel__desc">Isi yang sedang dikirim ke layar.</p></div><a class="small" href="/display" target="_blank" rel="noopener" style="font-weight: 600">Buka</a></div>
                <div class="panel__body" style="padding-top: 8px; padding-bottom: 8px">
                    <div class="kv"><span>Kegiatan agenda</span><strong class="tnum">{{ tv.agenda_items }}</strong></div>
                    <div class="kv"><span>Pengumuman</span><strong class="tnum">{{ tv.announcements }}</strong></div>
                    <div class="kv"><span>Running text</span><strong class="tnum">{{ tv.running_texts }}</strong></div>
                    <div class="kv"><span>Video aktif</span><strong class="tnum">{{ tv.panel ? tv.videos : 'panel nonaktif' }}</strong></div>
                </div>
            </section>

            <section class="panel">
                <div class="panel__head"><h2 class="panel__title">Aktivitas terbaru</h2><Link href="/admin/audit-log" class="small" style="font-weight: 600">Semua</Link></div>
                <div class="panel__body" style="padding-top: 6px; padding-bottom: 6px">
                    <p v-if="!logs.length" class="muted" style="padding: 12px 0">Belum ada aktivitas tercatat.</p>
                    <div v-for="l in logs" :key="l.id" class="log-row">
                        <div style="min-width: 0"><div class="small" style="color: var(--sia-stone-900)">{{ l.description }}</div><div class="muted small">{{ l.user }}</div></div>
                        <time class="muted small tnum">{{ l.time }}</time>
                    </div>
                </div>
            </section>
        </div>
    </div>
</template>
