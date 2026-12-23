<script setup>
import { Link, useForm, usePage } from '@inertiajs/vue3';
import AccountLayout from '../../Layouts/AccountLayout.vue';
import FormField from '../../Components/FormField.vue';
defineProps({ invitation: Boolean });
const page = usePage();
const request = useForm({});
const verification = useForm({ code: '' });
</script>
<template>
    <AccountLayout title="Acceso privado">
        <p class="mb-5">Para acceder necesitas una cuenta verificada y una invitación válida.</p>
        <div v-if="!page.props.auth?.user" class="flex flex-wrap gap-5">
            <Link href="/login" class="inline-flex min-h-11 items-center underline">Iniciar sesión</Link>
            <Link href="/register" class="inline-flex min-h-11 items-center underline">Crear cuenta</Link>
        </div>
        <Link v-else-if="!page.props.auth.user.verified" href="/verify-email" class="inline-flex min-h-11 items-center underline">Verificar mi correo</Link>
        <template v-else-if="invitation">
            <form class="mb-6" @submit.prevent="request.post(`${page.url.split('?')[0]}/challenge`)">
                <button :disabled="request.processing" class="min-h-11 rounded-lg border border-[#25665C] px-5 py-3 disabled:opacity-60">Enviar código al correo invitado</button>
                <p v-if="request.errors.code" role="alert" class="mt-2 text-red-800">{{ request.errors.code }}</p>
            </form>
            <form @submit.prevent="verification.post(`${page.url.split('?')[0]}/verify`, { onFinish: () => verification.reset() })">
                <FormField id="invitation-code" v-model="verification.code" label="Código de invitación" autocomplete="one-time-code" :error="verification.errors.code" />
                <button :disabled="verification.processing" class="min-h-11 rounded-lg bg-[#25665C] px-5 py-3 text-white disabled:opacity-60">Validar invitación</button>
            </form>
        </template>
    </AccountLayout>
</template>
