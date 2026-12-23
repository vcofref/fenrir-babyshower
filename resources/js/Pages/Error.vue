<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import AccountLayout from '../Layouts/AccountLayout.vue';
const props = defineProps({ statusCode: Number });
const content = computed(() => ({
    403: ['Acceso no autorizado', 'No pudimos validar este acceso. Revisa tu sesión o solicita ayuda al organizador.'],
    404: ['Página no disponible', 'La página no está disponible para esta cuenta o su plazo de acceso terminó.'],
    419: ['La sesión necesita renovarse', 'Recarga la página e inicia sesión nuevamente para continuar.'],
    429: ['Espera un momento', 'Alcanzaste el límite de intentos. Espera unos minutos antes de volver a intentarlo.'],
    500: ['No pudimos completar la solicitud', 'Intenta nuevamente más tarde.'],
    503: ['Volvemos pronto', 'El servicio está temporalmente en mantenimiento.'],
}[props.statusCode] || ['Página no disponible', 'Intenta nuevamente más tarde.']));
</script>
<template>
    <AccountLayout :title="content[0]">
        <p role="alert" class="mb-5">{{ content[1] }}</p>
        <Link href="/" class="inline-flex min-h-11 items-center underline">Volver al inicio</Link>
    </AccountLayout>
</template>
