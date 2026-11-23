<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { CalendarDays, ChevronLeft, ChevronRight, Clock } from 'lucide-vue-next'
import { MONTHS } from '../../../lib/sia'

/**
 * Pemilih tanggal/jam buatan sendiri (tidak memakai popup bawaan browser, yang tidak selalu muncul).
 * Nilai: date "YYYY-MM-DD", time "HH:MM", datetime "YYYY-MM-DDTHH:mm" (format yang sama dengan input bawaan).
 */
const props = defineProps({
    modelValue: { type: String, default: '' },
    mode: { type: String, default: 'date' }, // date | time | datetime
    id: String,
    invalid: Boolean,
    placeholder: { type: String, default: '' },
})
const emit = defineEmits(['update:modelValue'])

const WEEK = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min']
const pad = (n) => String(n).padStart(2, '0')
const hasDate = computed(() => props.mode !== 'time')
const hasTime = computed(() => props.mode !== 'date')

const parts = computed(() => {
    const v = props.modelValue || ''
    let d = ''
    let t = ''
    if (props.mode === 'time') t = v.slice(0, 5)
    else if (props.mode === 'date') d = v.slice(0, 10)
    else {
        d = v.slice(0, 10)
        t = v.length >= 16 ? v.slice(11, 16) : ''
    }
    const dm = /^(\d{4})-(\d{2})-(\d{2})$/.exec(d)
    const tm = /^(\d{2}):(\d{2})$/.exec(t)
    return { y: dm ? +dm[1] : null, m: dm ? +dm[2] : null, d: dm ? +dm[3] : null, hh: tm ? +tm[1] : null, mm: tm ? +tm[2] : null }
})

const text = computed(() => {
    const p = parts.value
    const date = p.y ? `${p.d} ${MONTHS[p.m - 1].slice(0, 3)} ${p.y}` : ''
    const time = p.hh !== null ? `${pad(p.hh)}.${pad(p.mm ?? 0)}` : ''
    if (props.mode === 'date') return date
    if (props.mode === 'time') return time
    return date ? `${date}, ${time || '00.00'}` : ''
})
const fallback = computed(() => props.placeholder || { date: 'Pilih tanggal', time: 'Pilih jam', datetime: 'Pilih tanggal dan jam' }[props.mode])

function commit({ y, m, d, hh, mm }) {
    const D = y !== null ? `${y}-${pad(m)}-${pad(d)}` : ''
    const T = hh !== null ? `${pad(hh)}:${pad(mm ?? 0)}` : ''
    if (props.mode === 'date') emit('update:modelValue', D)
    else if (props.mode === 'time') emit('update:modelValue', T)
    else emit('update:modelValue', D ? `${D}T${T || '00:00'}` : '')
}
const today = () => {
    const n = new Date()
    return { y: n.getFullYear(), m: n.getMonth() + 1, d: n.getDate() }
}

// ---- tampilan kalender
const open = ref(false)
const viewY = ref(new Date().getFullYear())
const viewM = ref(new Date().getMonth() + 1)
const years = computed(() => Array.from({ length: 17 }, (_, i) => viewY.value - 8 + i))
const cells = computed(() => {
    const offset = (new Date(viewY.value, viewM.value - 1, 1).getDay() + 6) % 7 // pekan dimulai Senin
    const total = new Date(viewY.value, viewM.value, 0).getDate()
    return [...Array(offset).fill(null), ...Array.from({ length: total }, (_, i) => i + 1)]
})
const isSel = (d) => parts.value.y === viewY.value && parts.value.m === viewM.value && parts.value.d === d
const isToday = (d) => {
    const t = today()
    return t.y === viewY.value && t.m === viewM.value && t.d === d
}
function shift(delta) {
    let m = viewM.value + delta
    let y = viewY.value
    if (m < 1) { m = 12; y-- }
    if (m > 12) { m = 1; y++ }
    viewM.value = m
    viewY.value = y
}

function pickDay(d) {
    const p = parts.value
    commit({ y: viewY.value, m: viewM.value, d, hh: p.hh, mm: p.mm })
    if (props.mode === 'date') close()
}
function setHour(v) {
    if (v === '') return
    const p = parts.value
    const base = props.mode === 'datetime' && p.y === null ? today() : p
    commit({ y: base.y, m: base.m, d: base.d, hh: +v, mm: p.mm ?? 0 })
}
function setMinute(v) {
    if (v === '') return
    const p = parts.value
    const base = props.mode === 'datetime' && p.y === null ? today() : p
    commit({ y: base.y, m: base.m, d: base.d, hh: p.hh ?? 0, mm: +v })
}
function setToday() {
    const t = today()
    const p = parts.value
    commit({ ...t, hh: p.hh, mm: p.mm })
    viewY.value = t.y
    viewM.value = t.m
    if (props.mode === 'date') close()
}
function setNow() {
    const n = new Date()
    const p = parts.value
    const base = props.mode === 'datetime' && p.y === null ? today() : p
    commit({ y: base.y, m: base.m, d: base.d, hh: n.getHours(), mm: n.getMinutes() })
}
const clear = () => {
    emit('update:modelValue', '')
    close()
}

// ---- popover (di <body>, posisi tetap, agar tidak terpotong tabel/modal)
const trigger = ref(null)
const layer = ref(null)
const pos = ref({ top: '0px', left: '0px' })

async function toggle() {
    open.value = !open.value
    if (!open.value) return
    const p = parts.value
    const t = today()
    viewY.value = p.y ?? t.y
    viewM.value = p.m ?? t.m
    await nextTick()
    place()
}
function place() {
    if (!trigger.value || !layer.value) return
    const r = trigger.value.getBoundingClientRect()
    const w = layer.value.offsetWidth
    const h = layer.value.offsetHeight
    const left = Math.max(8, Math.min(r.left, window.innerWidth - w - 8))
    const top = r.bottom + 6 + h > window.innerHeight - 8 ? Math.max(8, r.top - h - 6) : r.bottom + 6
    pos.value = { top: top + 'px', left: left + 'px' }
}
function close() {
    open.value = false
}
function onEsc(e) {
    if (open.value) {
        e.stopPropagation() // jangan ikut menutup modal di belakangnya
        close()
    }
}
const outside = (e) => {
    if (open.value && !trigger.value?.contains(e.target) && !layer.value?.contains(e.target)) close()
}
const onScroll = (e) => {
    if (open.value && !layer.value?.contains(e.target)) close()
}
onMounted(() => {
    document.addEventListener('mousedown', outside)
    window.addEventListener('scroll', onScroll, true)
    window.addEventListener('resize', close)
})
onBeforeUnmount(() => {
    document.removeEventListener('mousedown', outside)
    window.removeEventListener('scroll', onScroll, true)
    window.removeEventListener('resize', close)
})
</script>

<template>
    <div class="dp-root">
        <button :id="id" ref="trigger" type="button" class="input dp-trigger" :class="{ 'input--error': invalid }" aria-haspopup="dialog" :aria-expanded="open" @click="toggle" @keydown.esc="onEsc">
            <span :class="{ 'dp-placeholder': !text }">{{ text || fallback }}</span>
            <component :is="mode === 'time' ? Clock : CalendarDays" :size="18" aria-hidden="true" />
        </button>

        <Teleport to="body">
            <div v-if="open" ref="layer" class="sia dd-layer" :style="pos" @keydown.esc.stop="close">
                <div class="dp" role="dialog" aria-label="Pilih tanggal dan waktu">
                    <template v-if="hasDate">
                        <div class="dp__head">
                            <button type="button" class="btn btn--ghost btn--icon btn--sm" aria-label="Bulan sebelumnya" @click="shift(-1)"><ChevronLeft :size="18" /></button>
                            <div class="dp__title">
                                {{ MONTHS[viewM - 1] }}
                                <select v-model.number="viewY" class="dp__year" aria-label="Tahun">
                                    <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
                                </select>
                            </div>
                            <button type="button" class="btn btn--ghost btn--icon btn--sm" aria-label="Bulan berikutnya" @click="shift(1)"><ChevronRight :size="18" /></button>
                        </div>
                        <div class="dp__grid">
                            <div v-for="w in WEEK" :key="w" class="dp__dow">{{ w }}</div>
                            <template v-for="(d, i) in cells" :key="i">
                                <span v-if="d === null" />
                                <button v-else type="button" class="dp__day" :class="{ 'dp__day--sel': isSel(d), 'dp__day--today': isToday(d) }" :aria-pressed="isSel(d)" @click="pickDay(d)">{{ d }}</button>
                            </template>
                        </div>
                    </template>

                    <div v-if="hasTime" class="dp__time" :class="{ 'dp__time--solo': !hasDate }">
                        <Clock :size="18" aria-hidden="true" />
                        <select class="input" aria-label="Jam" :value="parts.hh ?? ''" @change="setHour($event.target.value)">
                            <option value="">Jam</option>
                            <option v-for="h in 24" :key="h" :value="h - 1">{{ pad(h - 1) }}</option>
                        </select>
                        <span>:</span>
                        <select class="input" aria-label="Menit" :value="parts.mm ?? ''" @change="setMinute($event.target.value)">
                            <option value="">Menit</option>
                            <option v-for="m in 60" :key="m" :value="m - 1">{{ pad(m - 1) }}</option>
                        </select>
                    </div>

                    <div class="dp__foot">
                        <button type="button" class="btn btn--ghost btn--sm" @click="clear">Hapus</button>
                        <div class="row" style="gap: 6px">
                            <button v-if="hasDate" type="button" class="btn btn--secondary btn--sm" @click="setToday">Hari ini</button>
                            <button v-else type="button" class="btn btn--secondary btn--sm" @click="setNow">Sekarang</button>
                            <button v-if="mode !== 'date'" type="button" class="btn btn--primary btn--sm" @click="close">Selesai</button>
                        </div>
                    </div>
                </div>
            </div>
        </Teleport>
    </div>
</template>
