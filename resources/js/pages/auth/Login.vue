<script setup>
import '../../../css/sia.css'
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import { ArrowLeft } from 'lucide-vue-next'
import Input from '../../components/sia/ui/Input.vue'
import Check from '../../components/sia/ui/Check.vue'
import Button from '../../components/sia/ui/Button.vue'

// Menggantikan halaman login bawaan starter kit. Dikirim ke POST /login (Fortify): email, password, remember.
const props = defineProps({
    status: { type: String, default: '' },
    canResetPassword: { type: Boolean, default: false },
})

const school = computed(() => usePage().props.sia?.school ?? {})
const today = computed(() => usePage().props.sia?.today ?? { label: '', total: 0, items: [] })
const initials = computed(() => (school.value.name || 'SMA').split(' ').filter((w) => /^[A-Za-z0-9]/.test(w)).map((w) => (/^\d/.test(w) ? w : w[0])).join('').slice(0, 3).toUpperCase())

const form = useForm({ email: '', password: '', remember: false })
const reveal = ref(false)
const submit = () => form.post('/login', { onFinish: () => form.reset('password') })
</script>

<template>
    <Head title="Masuk" />
    <div class="sia login">
        <aside class="login__brand">
            <div class="login__brand-top">
                <div class="login__logo"><img v-if="school.logo_url" :src="school.logo_url" alt="" /><template v-else>{{ initials }}</template></div>
                <div>
                    <div class="login__school">{{ school.name || 'SMA Negeri 1 Turen' }}</div>
                    <div class="login__tagline">{{ school.tagline || 'Pusat Informasi Sekolah' }}</div>
                </div>
            </div>
            <div v-if="today.items.length" class="login__board">
                <p class="login__kicker">Agenda hari ini</p>
                <h2 class="login__date">{{ today.label }}</h2>
                <ol class="login__rows">
                    <li v-for="(it, i) in today.items" :key="i" class="login__row">
                        <time>{{ it.time || '—' }}</time>
                        <span>{{ it.title }}</span>
                    </li>
                </ol>
                <p v-if="today.total > today.items.length" class="login__more">dan {{ today.total - today.items.length }} kegiatan lainnya</p>
            </div>
            <div v-else class="login__pitch">
                <h2>Kelola agenda dan informasi sekolah dari satu tempat.</h2>
                <ul>
                    <li>Agenda harian, termasuk import dari pesan WhatsApp</li>
                    <li>Pengumuman dan kegiatan yang sedang berlangsung</li>
                    <li>Layar informasi di ruang resepsionis</li>
                </ul>
            </div>
            <p class="login__foot">Khusus Super Admin dan Admin Humas.</p>
        </aside>

        <main class="login__form-wrap">
            <form class="login__form" @submit.prevent="submit">
                <h1>Masuk ke dashboard</h1>
                <p class="muted">Gunakan akun administrator yang diberikan sekolah.</p>

                <p v-if="status" class="alert alert--success" role="status">{{ status }}</p>

                <Input v-model="form.email" type="email" label="Email" autocomplete="username" autofocus required :error="form.errors.email" />
                <Input v-model="form.password" :type="reveal ? 'text' : 'password'" label="Kata sandi" autocomplete="current-password" required :error="form.errors.password" />
                <div class="row row--between">
                    <Check v-model="reveal" label="Tampilkan kata sandi" />
                    <Check v-model="form.remember" label="Ingat saya" />
                </div>

                <Button type="submit" variant="primary" :disabled="form.processing" style="width: 100%">{{ form.processing ? 'Memeriksa...' : 'Masuk' }}</Button>

                <div class="row row--between small">
                    <a v-if="props.canResetPassword" href="/forgot-password">Lupa kata sandi?</a>
                    <span v-else />
                    <Link href="/" class="login__back"><ArrowLeft :size="16" />Kembali ke website</Link>
                </div>
            </form>
        </main>
    </div>
</template>
