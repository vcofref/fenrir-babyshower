<script setup>
import { useForm,usePage } from '@inertiajs/vue3';
import AccountLayout from '../../Layouts/AccountLayout.vue';
import FormField from '../../Components/FormField.vue';
defineProps({ enabled: Boolean, required: Boolean, setup: Object, recoveryCodes: Array });
const password = useForm({ password: '' });
const confirmation = useForm({ code: '' });
const sessions = useForm({ password: '' });
const profile=useForm({name:usePage().props.auth.user.name});
</script>
<template>
    <AccountLayout title="Seguridad de mi cuenta">
        <section class="mb-8"><h2 class="text-lg font-semibold mb-4">Mis datos</h2><form @submit.prevent="profile.post('/account/profile')"><label>Nombre<input v-model="profile.name" required maxlength="100" class="border rounded p-3 w-full" /></label><button :disabled="profile.processing" class="underline min-h-11">Guardar nombre</button></form><a href="/account/export" class="underline min-h-11 inline-flex items-center">Descargar mis datos</a></section>
        <section class="mb-8" aria-labelledby="mfa-title">
            <h2 id="mfa-title" class="mb-3 text-lg font-semibold">Autenticación en dos pasos</h2>
            <p class="mb-5">{{ enabled ? 'MFA está activo.' : 'Protege tu acceso con una aplicación de autenticación.' }} <span v-if="required">Es obligatorio para administración.</span></p>
            <form v-if="!setup" @submit.prevent="password.post(enabled ? '/account/mfa/recovery-codes' : '/account/mfa', { onFinish: () => password.reset() })">
                <FormField id="mfa-password" v-model="password.password" type="password" label="Confirma tu contraseña" autocomplete="current-password" :error="password.errors.password" />
                <button :disabled="password.processing" class="min-h-11 rounded-lg bg-[#25665C] px-4 py-3 text-white disabled:opacity-60">{{ enabled ? 'Generar nuevos códigos de recuperación' : 'Configurar MFA' }}</button>
            </form>
            <div v-if="setup">
                <p>Escanea el código con tu aplicación. También puedes ingresar la clave manualmente. Confirma en los próximos cinco minutos.</p>
                <div role="img" aria-label="Código QR para configurar tu aplicación de autenticación" class="my-5 w-48" v-html="setup.qr" />
                <p class="mb-5 break-all rounded-lg bg-[#FFF9F4] p-3 font-mono">{{ setup.secret }}</p>
                <form @submit.prevent="confirmation.post('/account/mfa/confirm', { onFinish: () => confirmation.reset() })">
                    <FormField id="confirmation-code" v-model="confirmation.code" label="Código de tu aplicación" autocomplete="one-time-code" :error="confirmation.errors.code" />
                    <button :disabled="confirmation.processing" class="min-h-11 rounded-lg bg-[#25665C] px-4 py-3 text-white disabled:opacity-60">Confirmar MFA</button>
                </form>
            </div>
            <div v-if="recoveryCodes?.length" class="mt-6 rounded-xl bg-[#FFF9F4] p-4">
                <h3 class="font-semibold">Guarda estos códigos</h3>
                <p class="mt-2 text-sm">Se muestran una sola vez. Cada código permite un acceso y los anteriores dejan de ser válidos si generas otros.</p>
                <ul class="mt-3 space-y-1 font-mono"><li v-for="code in recoveryCodes" :key="code">{{ code }}</li></ul>
            </div>
        </section>
        <section aria-labelledby="sessions-title" class="border-t pt-6">
            <h2 id="sessions-title" class="mb-3 text-lg font-semibold">Cerrar todas mis sesiones</h2>
            <p class="mb-5">Revoca también esta sesión. Tendrás que volver a ingresar.</p>
            <form @submit.prevent="sessions.post('/account/sessions/revoke', { onFinish: () => sessions.reset() })">
                <FormField id="session-password" v-model="sessions.password" type="password" label="Confirma tu contraseña" autocomplete="current-password" :error="sessions.errors.password" />
                <button :disabled="sessions.processing" class="min-h-11 rounded-lg border border-[#25665C] px-4 py-3 disabled:opacity-60">Cerrar todas las sesiones</button>
            </form>
        </section>
    </AccountLayout>
</template>
