<script setup>
import { useForm, Link } from '@inertiajs/vue3';
import AccountLayout from '../../Layouts/AccountLayout.vue';
import {ref} from 'vue';
defineProps({event:Object, invitations:Array, responses:Array});
const invite = useForm({email:''}); const action=useForm({});
const contact=useForm({email:''});
const contactTarget=ref(null);
</script>
<template>
    <AccountLayout :title="`Invitados · ${event.title}`">
        <p class="mb-5">Invitados activos: {{ invitations.filter(i=>i.status!=='revoked').length }} · Confirmados: {{ responses.filter(r=>r.status==='confirmed').length }} · Rechazados: {{ responses.filter(r=>r.status==='declined').length }} · Pendientes: {{ Math.max(0,invitations.filter(i=>i.status!=='revoked').length-responses.filter(r=>r.status==='confirmed'||r.status==='declined').length) }} · Personas esperadas: {{ responses.reduce((s,r)=>s+r.people,0) }}</p>
        <form @submit.prevent="invite.post(`/events/${event.id}/invitations`,{onSuccess:()=>invite.reset()})" class="mb-5">
            <label>Correo invitado<input v-model="invite.email" type="email" required class="border rounded p-3 w-full" /></label>
            <p role="alert">{{invite.errors.email}}</p><button :disabled="invite.processing" class="bg-[#25665C] text-white p-3 rounded mt-3">Invitar</button>
        </form>
        <ul class="space-y-4"><li v-for="i in invitations" :key="i.id" class="border rounded p-3 break-words">{{i.contact}} · {{ {pending:'Pendiente de verificación',accepted:'Verificada',revoked:'Revocada',expired:'Vencida'}[i.status] || 'No disponible' }}
            <div class="flex gap-4 mt-3"><button v-if="i.status==='pending'" @click="action.post(`/events/${event.id}/invitations/${i.id}/resend`)" :disabled="action.processing" class="underline min-h-11">Reenviar</button>
            <button v-if="i.status!=='revoked'" @click="action.post(`/events/${event.id}/invitations/${i.id}/revoke`)" :disabled="action.processing" class="underline min-h-11">Revocar</button></div>
            <button v-if="i.status==='revoked'" @click="action.post(`/events/${event.id}/invitations/${i.id}/reinstate`)" :disabled="action.processing" class="underline min-h-11">Reinvitar con nueva verificación</button>
            <button v-else @click="contactTarget=i.id;contact.reset()" class="underline min-h-11">Cambiar contacto</button>
            <form v-if="contactTarget===i.id" @submit.prevent="contact.post(`/events/${event.id}/invitations/${i.id}/contact`,{onSuccess:()=>contactTarget=null})" class="mt-3"><label>Reemplazar contacto<input type="email" required v-model="contact.email" class="border p-3 w-full" /></label><button :disabled="contact.processing" class="underline min-h-11">Invitar nuevo contacto y revocar anterior</button></form>
        </li></ul><Link :href="`/events/${event.id}`" class="inline-block underline mt-5">Volver al evento</Link>
    </AccountLayout>
</template>
