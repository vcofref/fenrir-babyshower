<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import AccountLayout from '../../Layouts/AccountLayout.vue';
const page = usePage();
defineProps({ events: { type: Array, default: () => [] } });
</script>
<template>
    <AccountLayout title="Mi cuenta">
        <p class="mb-5">Hola, {{ page.props.auth.user.name }}. Tu correo está verificado.</p>
        <Link href="/events/create" class="inline-flex rounded-lg bg-[#25665C] text-white p-3 mb-5">Crear mi evento</Link>
        <ul class="mb-5 space-y-3"><li v-for="event in events" :key="event.id"><Link :href="`/events/${event.id}`" class="underline">{{ event.title }}</Link> · {{ {draft:'Borrador',published:'Publicado',grace_period:'Consulta',closing:'En cierre',cancelled:'Cancelado'}[event.status] || 'No disponible' }}</li></ul>
        <nav aria-label="Opciones de cuenta" class="flex flex-wrap gap-5">
            <Link href="/account/security" class="inline-flex min-h-11 items-center underline">Seguridad de mi cuenta</Link>
            <Link v-if="page.props.auth.user.admin" href="/admin" class="inline-flex min-h-11 items-center underline">Administración</Link>
        </nav>
    </AccountLayout>
</template>
