<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AccountLayout from '../../Layouts/AccountLayout.vue';
import FormField from '../../Components/FormField.vue';
const recovery = ref(false);
const form = useForm({ code: '', recovery_code: '' });
const submit = () => {
    if (recovery.value) form.code = ''; else form.recovery_code = '';
    form.post('/two-factor-challenge', { onFinish: () => form.reset() });
};
</script>
<template>
    <AccountLayout title="Verifica tu acceso">
        <p class="mb-5">Usa tu aplicación de autenticación o uno de tus códigos de recuperación.</p>
        <form @submit.prevent="submit">
            <FormField v-if="!recovery" id="code" v-model="form.code" label="Código de autenticación" autocomplete="one-time-code" :error="form.errors.code" />
            <FormField v-else id="recovery" v-model="form.recovery_code" label="Código de recuperación" autocomplete="off" :error="form.errors.recovery_code || form.errors.code" />
            <button :disabled="form.processing" class="min-h-11 rounded-lg bg-[#25665C] px-5 py-3 text-white disabled:opacity-60">Verificar acceso</button>
        </form>
        <button class="mt-5 min-h-11 underline" @click="recovery = !recovery; form.clearErrors(); form.reset()">{{ recovery ? 'Usar mi aplicación' : 'Usar un código de recuperación' }}</button>
    </AccountLayout>
</template>
