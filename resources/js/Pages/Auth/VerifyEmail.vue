<script setup>
import { useForm } from '@inertiajs/vue3';
import AccountLayout from '../../Layouts/AccountLayout.vue';
const form = useForm({});
</script>
<template>
    <AccountLayout title="Verifica tu correo">
        <p class="mb-6">Abre el enlace que enviamos a tu correo para continuar. Si venció, solicita uno nuevo.</p>
        <form @submit.prevent="form.post('/email/verification-notification')">
            <button :disabled="form.processing" class="min-h-11 rounded-lg bg-[#25665C] px-5 py-3 text-white disabled:opacity-60">Reenviar verificación</button>
        </form>
    </AccountLayout>
</template>
