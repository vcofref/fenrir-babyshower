<script setup>
import { computed } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AccountLayout from '../../Layouts/AccountLayout.vue';
import FormField from '../../Components/FormField.vue';
const props = defineProps({ mode: String, token: String, email: String });
const modes = {
    login: ['Inicia sesión', '/login', 'Ingresar'], register: ['Crea tu cuenta', '/register', 'Crear cuenta'],
    forgot: ['Recupera tu acceso', '/forgot-password', 'Enviar instrucciones'], reset: ['Elige una nueva contraseña', '/reset-password', 'Cambiar contraseña'],
};
const current = computed(() => modes[props.mode]);
const form = useForm({ name: '', email: props.email || '', password: '', password_confirmation: '', token: props.token || '' });
const submit = () => form.post(current.value[1], { onFinish: () => form.reset('password', 'password_confirmation') });
</script>
<template>
    <AccountLayout :title="current[0]">
        <p class="mb-7 text-sm leading-7 text-[#69786e]">{{ mode === 'register' ? 'Empieza a preparar una bienvenida llena de cariño. Tu celebración tendrá su propio espacio privado.' : mode === 'login' ? 'Tu próxima celebración te espera. Entra para seguir preparando cada detalle.' : 'Te ayudamos a volver a tu espacio de celebraciones.' }}</p>
        <form @submit.prevent="submit">
            <FormField v-if="mode === 'register'" id="name" v-model="form.name" label="Nombre" autocomplete="name" :error="form.errors.name" />
            <FormField id="email" v-model="form.email" type="email" label="Correo electrónico" autocomplete="email" :error="form.errors.email" />
            <template v-if="mode !== 'forgot'">
                <FormField id="password" v-model="form.password" type="password" label="Contraseña" :autocomplete="mode === 'login' ? 'current-password' : 'new-password'" :error="form.errors.password" />
                <template v-if="mode !== 'login'">
                    <p class="mb-4 text-sm">Usa al menos 12 caracteres, mayúsculas, minúsculas y números.</p>
                    <FormField id="confirmation" v-model="form.password_confirmation" type="password" label="Repite la contraseña" autocomplete="new-password" :error="form.errors.password_confirmation" />
                </template>
            </template>
            <button :disabled="form.processing" class="min-h-11 w-full rounded-lg bg-[#25665C] px-4 py-3 font-semibold text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 disabled:opacity-60">{{ form.processing ? 'Procesando…' : current[2] }}</button>
        </form>
        <div class="mt-6 flex flex-wrap gap-4 text-sm">
            <Link v-if="mode !== 'login'" href="/login" class="inline-flex min-h-11 items-center underline">Ya tengo cuenta</Link>
            <Link v-if="mode === 'login'" href="/register" class="inline-flex min-h-11 items-center underline">Crear una cuenta</Link>
            <Link v-if="mode === 'login'" href="/forgot-password" class="inline-flex min-h-11 items-center underline">Olvidé mi contraseña</Link>
        </div>
    </AccountLayout>
</template>
