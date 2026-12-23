<script setup>
import {useForm} from '@inertiajs/vue3';
const props=defineProps({gift:Object,event:Object});
const form=useForm({quantity:props.gift.mine,previous:props.gift.mine});
const receipt=useForm({received_qty:props.gift.received_qty});
const save=()=>{form.previous=props.gift.mine;form.post(`/events/${props.event.id}/gifts/${props.gift.id}/reserve`,{preserveScroll:true,onSuccess:()=>{form.previous=props.gift.mine;form.quantity=props.gift.mine}})};
</script>
<template><article class="rounded-xl border p-4 bg-white">
    <img v-if="gift.image" :src="gift.image" :alt="gift.title" loading="lazy" class="w-full h-40 object-contain mb-3" />
    <h3 class="font-semibold text-lg">{{gift.title}}</h3><p>{{gift.brand}} {{gift.variant}}</p><p class="my-3">{{gift.description}}</p>
    <p>Solicitados: {{gift.requested_qty}} {{gift.unit}} · Disponibles: {{gift.requested_qty-gift.reserved_qty}}</p>
    <p class="text-sm my-2">{{gift.reserved_qty===gift.requested_qty?'Totalmente reservado':gift.reserved_qty?'Parcialmente reservado':'Disponible'}} · {{gift.priority}}</p>
    <p>{{gift.notes}}</p><p v-if="gift.reference_price_clp">Referencia: {{Number(gift.reference_price_clp).toLocaleString('es-CL')}} CLP</p>
    <a v-if="gift.reference_url" :href="gift.reference_url" target="_blank" rel="noopener noreferrer" class="underline inline-block min-h-11">Ver referencia externa</a>
    <form v-if="!event.owner && event.status==='published' && new Date(event.starts_at)>new Date()" @submit.prevent="save" class="mt-3">
        <p v-if="gift.mine" class="font-semibold">Mis regalos: {{gift.mine}} {{gift.unit}}</p>
        <label>Cantidad (0 para liberar)<input type="number" min="0" :max="gift.requested_qty-gift.reserved_qty+gift.mine" v-model="form.quantity" class="border rounded p-3 w-full" /></label>
        <p role="alert" class="text-red-800">{{form.errors.quantity}}</p><button :disabled="form.processing" class="bg-[#25665C] text-white p-3 rounded mt-3">Actualizar mi reserva</button>
    </form>
    <form v-if="event.owner && event.status!=='draft'" @submit.prevent="receipt.post(`/events/${event.id}/gifts/${gift.id}/received`,{preserveScroll:true})" class="mt-3">
        <label>Recibidos (total)<input type="number" min="0" :max="gift.reserved_qty" v-model="receipt.received_qty" class="border p-3 w-full" /></label><button :disabled="receipt.processing" class="underline min-h-11">Registrar recepción</button>
    </form>
</article></template>
