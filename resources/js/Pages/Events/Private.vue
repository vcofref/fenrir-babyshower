<script setup>
import AccountLayout from '../../Layouts/AccountLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import {computed,ref} from 'vue';
import GiftCard from '../../Components/GiftCard.vue';
const props=defineProps({ event: Object, support: Boolean, gifts:{type:Array,default:()=>[]},rsvp:Object });
const category=ref('');const available=ref(false);const mine=ref(false);
const visible=computed(()=>props.gifts.filter(g=>(!category.value||g.category===category.value)&&(!available.value||g.requested_qty>g.reserved_qty)&&(!mine.value||g.mine>0)));
const action = useForm({});
const cancelEvent=()=>{if(window.confirm('Cancelar revoca el acceso y programa la eliminación permanente del evento y sus datos. ¿Confirmas la cancelación?'))action.post(`/events/${props.event.id}/cancel`);};
const cover=useForm({image:null});
const rsvp = useForm({status:props.rsvp?.status||'pending', companions:props.rsvp?.companions||0});
</script>
<template>
    <AccountLayout :title="event.title" wide>
        <p v-if="support" role="status" class="mb-4 rounded-lg bg-[#F6D6CB] p-4">Acceso excepcional de soporte registrado.</p>
        <div v-if="event.baby_name || event.baby_sex" class="event-baby-note"><span v-if="event.baby_name" class="soft-badge badge-sage">Esperando con amor a {{ event.baby_name }} ♡</span><span v-if="event.baby_sex" class="soft-badge">{{ {boy:'Un niñito en camino',girl:'Una niñita en camino',surprise:'Guardamos la sorpresa'}[event.baby_sex] }}</span></div>
        <p class="mb-4">{{ event.description }}</p>
        <img v-if="event.cover" :src="event.cover" alt="Portada del evento" class="event-cover w-full max-h-96 object-cover rounded-2xl mb-5" />
        <form v-if="event.owner" @submit.prevent="cover.post(`/events/${event.id}/cover`,{forceFormData:true})" class="mb-5"><label>Portada privada<input type="file" accept="image/jpeg,image/png,image/webp" required @change="cover.image=$event.target.files[0]" /></label><button :disabled="cover.processing" class="underline min-h-11">Guardar portada</button><p>{{cover.errors.image}}</p></form>
        <div class="event-details"><p class="eyebrow">NOS REUNIMOS PARA CELEBRAR</p><p v-if="event.starts_at" class="font-semibold">{{ new Date(event.starts_at).toLocaleString('es-CL', {timeZone: event.timezone || 'America/Santiago'}) }}</p>
        <p class="my-3">{{ event.location }}</p><p class="whitespace-pre-line mb-5">{{ event.instructions }}</p>
        <p v-if="event.delete_at" class="text-sm mb-5">Eliminación: {{ new Date(event.delete_at).toLocaleString('es-CL', {timeZone: event.timezone || 'America/Santiago'}) }}</p></div>
        <div v-if="event.owner" class="event-toolbar flex flex-wrap gap-4 mb-5">
            <Link :href="`/events/${event.id}/gifts`" class="underline">Gestionar regalos</Link>
            <Link v-if="event.status==='published'" :href="`/events/${event.id}/guests`" class="underline">Invitados y asistencia</Link>
            <Link :href="`/events/${event.id}/edit`" class="underline">Editar</Link>
            <button v-if="event.status === 'draft'" @click="action.post(`/events/${event.id}/publish`)" :disabled="action.processing" class="underline">Publicar</button>
            <button @click="cancelEvent" :disabled="action.processing" class="underline">Cancelar evento</button>
            <label class="block w-full">Enlace privado<input readonly :value="event.url" class="border rounded p-3 w-full" /></label>
        </div>
        <form v-if="!event.owner && !support" @submit.prevent="rsvp.post(`/events/${event.id}/rsvp`)" class="border-t pt-5">
            <label>Asistencia<select v-model="rsvp.status" class="border p-3 w-full"><option value="confirmed">Confirmo asistencia</option><option value="declined">No podré asistir</option><option value="pending">Aún no sé</option></select></label>
            <label v-if="event.allow_companions" class="block mt-3">Acompañantes<input type="number" min="0" max="20" v-model="rsvp.companions" class="border p-3 w-full" /></label>
            <button :disabled="rsvp.processing" class="bg-[#25665C] text-white rounded p-3 mt-3">Guardar asistencia</button>
        </form>
        <section v-if="!support" class="mt-10"><p class="eyebrow mb-2">DETALLES QUE NOS ACOMPAÑARÁN</p><h2 class="font-serif text-3xl mb-4">Regalos que necesitamos</h2>
            <p class="mb-4">Reserva para coordinar las unidades. La plataforma no vende ni despacha productos; puedes comprarlos donde prefieras.</p>
            <div class="gift-filters"><label>Categoría<select v-model="category" class="border p-3 w-full"><option value="">Todas</option><option v-for="c in [...new Set(gifts.map(g=>g.category))]" :key="c">{{c}}</option></select></label>
            <label class="flex gap-3 min-h-11 items-center"><input type="checkbox" v-model="available" /> Solo disponibles</label><label v-if="!event.owner" class="flex gap-3 min-h-11 items-center"><input type="checkbox" v-model="mine" /> Mis regalos</label></div>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"><GiftCard v-for="gift in visible" :key="gift.id" :gift="gift" :event="event" /></div><div v-if="!visible.length" class="empty-celebration"><span class="empty-icon" aria-hidden="true">♡</span><h3>Aún no hay regalos aquí</h3><p>Cuando haya regalos que coincidan con estos filtros, aparecerán en este espacio.</p></div>
        </section>
    </AccountLayout>
</template>
