<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import AccountLayout from '../../Layouts/AccountLayout.vue';
import Ulfito from '../../Components/Ulfito.vue';
const page = usePage();
defineProps({ events: { type: Array, default: () => [] } });
const statuses = {draft:'Borrador',published:'Publicado',grace_period:'Consulta',closing:'En cierre',cancelled:'Cancelado'};
</script>
<template>
    <AccountLayout title="Mis celebraciones" wide>
        <section class="dashboard-welcome"><div><p class="eyebrow">QUÉ BUENO TENERTE AQUÍ</p><h2>Hola, {{ page.props.auth.user.name }} <span aria-hidden="true">♡</span></h2><p>Cada gran recuerdo empieza con un pequeño detalle. Preparemos el tuyo.</p></div><Link href="/events/create" class="btn-primary"><span aria-hidden="true">＋</span> Crear mi evento</Link></section>
        <div class="section-label"><h2>Tus eventos</h2><span class="soft-badge">{{ events.length }} {{ events.length === 1 ? 'celebración' : 'celebraciones' }}</span></div>
        <ul v-if="events.length" class="event-grid"><li v-for="event in events" :key="event.id"><Link :href="`/events/${event.id}`" class="event-tile"><div class="event-tile-art" aria-hidden="true"><span>✧</span><span class="tile-heart">♡</span><span>✧</span></div><div class="event-tile-body"><span class="soft-badge" :class="event.status === 'published' ? 'badge-sage' : ''">{{ statuses[event.status] || 'No disponible' }}</span><h3>{{ event.title }}</h3><span class="event-tile-link">Ver celebración <span aria-hidden="true">↗</span></span></div></Link></li></ul>
        <section v-else class="empty-celebration"><Ulfito pose="play" class="empty-ulfito" sizes="160px" /><h3>Tu próxima historia empieza aquí</h3><p>Ulfito te acompaña a crear tu primer baby shower y reunir a tus personas favoritas.</p><Link href="/events/create" class="text-link">Preparar mi celebración <span aria-hidden="true">↗</span></Link></section>
        <nav aria-label="Opciones de cuenta" class="account-options"><Link href="/account/security">Seguridad de mi cuenta <span aria-hidden="true">↗</span></Link><Link v-if="page.props.auth.user.admin" href="/admin">Administración <span aria-hidden="true">↗</span></Link></nav>
    </AccountLayout>
</template>
