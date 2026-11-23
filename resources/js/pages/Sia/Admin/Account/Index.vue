<script setup>
import { Head, useForm } from '@inertiajs/vue3'
import AdminLayout from '../../../../components/sia/layout/AdminLayout.vue'
import PageHeader from '../../../../components/sia/layout/PageHeader.vue'
import Button from '../../../../components/sia/ui/Button.vue'
import Input from '../../../../components/sia/ui/Input.vue'
import Check from '../../../../components/sia/ui/Check.vue'
import Badge from '../../../../components/sia/ui/Badge.vue'
import { ref } from 'vue'

defineOptions({ layout: AdminLayout })
const props = defineProps({ account: Object })

const initials = (props.account.name || '').split(' ').filter(Boolean).slice(0, 2).map((w) => w[0]).join('').toUpperCase()
const profile = useForm({ name: props.account.name, email: props.account.email })
const pw = useForm({ current_password: '', password: '', password_confirmation: '' })
const reveal = ref(false)

const saveProfile = () => profile.put('/admin/akun/profil', { preserveScroll: true })
const savePassword = () => pw.put('/admin/akun/sandi', { preserveScroll: true, onSuccess: () => pw.reset(), onError: () => pw.reset('current_password') })
</script>

<template>
    <Head title="Akun Saya" />
    <PageHeader title="Akun saya" description="Kelola profil dan kata sandi akun yang sedang Anda pakai." />

    <div class="stack stack--lg" style="max-width: 760px">
        <section class="panel">
            <div class="panel__body row" style="gap: 16px; flex-wrap: nowrap">
                <span class="avatar avatar--lg">{{ initials }}</span>
                <div style="min-width: 0">
                    <div class="cell-title" style="font-size: 18px">{{ account.name }}</div>
                    <div class="muted">{{ account.email }}</div>
                </div>
                <div style="margin-left: auto; text-align: right">
                    <Badge variant="info">{{ account.role === 'super_admin' ? 'Super Admin' : 'Admin Humas' }}</Badge>
                    <div class="muted small" style="margin-top: 6px">Terakhir masuk: {{ account.last_login_at || 'baru saja' }}</div>
                </div>
            </div>
        </section>

        <form class="panel" @submit.prevent="saveProfile">
            <div class="panel__head"><h2 class="panel__title">Profil</h2></div>
            <div class="panel__body stack">
                <Input v-model="profile.name" label="Nama" required :error="profile.errors.name" />
                <Input v-model="profile.email" type="email" label="Email" required hint="Dipakai untuk masuk ke dashboard." :error="profile.errors.email" />
            </div>
            <div class="panel__foot"><Button type="submit" variant="primary" :disabled="profile.processing">Simpan profil</Button></div>
        </form>

        <form id="kata-sandi" class="panel" @submit.prevent="savePassword">
            <div class="panel__head"><div><h2 class="panel__title">Ubah kata sandi</h2><p class="panel__desc">Anda tetap masuk di perangkat ini setelah mengubahnya.</p></div></div>
            <div class="panel__body stack">
                <Input v-model="pw.current_password" :type="reveal ? 'text' : 'password'" label="Kata sandi saat ini" autocomplete="current-password" required :error="pw.errors.current_password" />
                <Input v-model="pw.password" :type="reveal ? 'text' : 'password'" label="Kata sandi baru" autocomplete="new-password" required hint="Minimal 10 karakter, kombinasi huruf besar, huruf kecil, dan angka." :error="pw.errors.password" />
                <Input v-model="pw.password_confirmation" :type="reveal ? 'text' : 'password'" label="Ulangi kata sandi baru" autocomplete="new-password" required />
                <Check v-model="reveal" label="Tampilkan kata sandi" />
            </div>
            <div class="panel__foot"><Button type="submit" variant="primary" :disabled="pw.processing">Ubah kata sandi</Button></div>
        </form>
    </div>
</template>
