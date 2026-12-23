<script setup>
import AccountLayout from '../../Layouts/AccountLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
defineProps({ event: Object, support: Boolean });
const action = useForm({});
const rsvp = useForm({status:'confirmed', companions:0});
</script>
<template>
    <AccountLayout :title="event.title">
        <p v-if="support" role="status" class="mb-4 rounded-lg bg-[#F6D6CB] p-4">Acceso excepcional de soporte registrado.</p>
        <p class="mb-4">{{ event.description }}</p>
        <p v-if="event.starts_at">{{ new Date(event.starts_at).toLocaleString('es-CL', {timeZone: event.timezone || 'America/Santiago'}) }}</p>
        <p class="my-3">{{ event.location }}</p><p class="whitespace-pre-line mb-5">{{ event.instructions }}</p>
        <p v-if="event.delete_at" class="text-sm mb-5">Eliminación: {{ new Date(event.delete_at).toLocaleString('es-CL', {timeZone: event.timezone || 'America/Santiago'}) }}</p>
        <div v-if="event.owner" class="flex flex-wrap gap-4 mb-5">
            <Link :href="`/events/${event.id}/gifts`" class="underline">Gestionar regalos</Link>
            <Link v-if="event.status==='published'" :href="`/events/${event.id}/guests`" class="underline">Invitados y asistencia</Link>
            <Link :href="`/events/${event.id}/edit`" class="underline">Editar</Link>
            <button v-if="event.status === 'draft'" @click="action.post(`/events/${event.id}/publish`)" :disabled="action.processing" class="underline">Publicar</button>
            <button @click="action.post(`/events/${event.id}/cancel`)" :disabled="action.processing" class="underline">Cancelar evento</button>
            <label class="block w-full">Enlace privado<input readonly :value="event.url" class="border rounded p-3 w-full" /></label>
        </div>
        <form v-if="!event.owner && !support" @submit.prevent="rsvp.post(`/events/${event.id}/rsvp`)" class="border-t pt-5">
            <label>Asistencia<select v-model="rsvp.status" class="border p-3 w-full"><option value="confirmed">Confirmo asistencia</option><option value="declined">No podré asistir</option><option value="pending">Aún no sé</option></select></label>
            <label class="block mt-3">Acompañantes<input type="number" min="0" max="20" v-model="rsvp.companions" class="border p-3 w-full" /></label>
            <button :disabled="rsvp.processing" class="bg-[#25665C] text-white rounded p-3 mt-3">Guardar asistencia</button>
        </form>
    </AccountLayout>
</template>
