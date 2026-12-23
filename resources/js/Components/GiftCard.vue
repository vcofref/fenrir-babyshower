<script setup>
import {useForm} from '@inertiajs/vue3';
const props=defineProps({gift:Object,event:Object});
const form=useForm({quantity:props.gift.mine || (props.gift.requested_qty>props.gift.reserved_qty ? 1:0),previous:props.gift.mine});
const receipt=useForm({received_qty:props.gift.received_qty});
const save=()=>{form.previous=props.gift.mine;form.post(`/events/${props.event.id}/gifts/${props.gift.id}/reserve`,{preserveScroll:true,onSuccess:()=>{form.previous=props.gift.mine;form.quantity=props.gift.mine}})};
</script>
<template><article class="gift-card">
    <div class="gift-visual"><span class="soft-badge">{{ gift.category }}</span><img v-if="gift.image" :src="gift.image" :alt="gift.title" loading="lazy" /><span v-else class="gift-placeholder" aria-hidden="true">✧</span></div><div class="gift-body">
    <h3 class="font-semibold text-lg">{{gift.title}}</h3><p>{{gift.brand}} {{gift.variant}}</p><p class="my-3">{{gift.description}}</p>
    <div class="gift-progress" aria-hidden="true"><span :style="{width: `${gift.requested_qty ? Math.min(100, gift.reserved_qty / gift.requested_qty * 100) : 0}%`}" /></div><p>Solicitados: {{gift.requested_qty}} {{gift.unit}} · Disponibles: {{gift.requested_qty-gift.reserved_qty}}</p>
    <p class="text-sm my-2">{{gift.reserved_qty===gift.requested_qty?'Totalmente reservado':gift.reserved_qty?'Parcialmente reservado':'Disponible'}} · {{gift.priority}}</p>
    <p>{{gift.notes}}</p><p v-if="gift.reference_price_clp">Referencia: {{Number(gift.reference_price_clp).toLocaleString('es-CL')}} CLP</p>
    <a v-if="gift.reference_url" :href="gift.reference_url" target="_blank" rel="noopener noreferrer" class="underline inline-block min-h-11">Ver referencia externa</a>
    <form v-if="!event.owner && event.status==='published' && new Date(event.starts_at)>new Date()" @submit.prevent="save" class="mt-3">
        <p v-if="gift.mine" class="font-semibold">Mis regalos: {{gift.mine}} {{gift.unit}}</p>
        <label>Cantidad (0 para liberar)<span class="flex gap-2"><button type="button" aria-label="Reducir cantidad" class="border rounded min-w-11 min-h-11" @click="form.quantity=Math.max(0,Number(form.quantity)-1)">−</button><input type="number" min="0" :max="gift.requested_qty-gift.reserved_qty+gift.mine" v-model="form.quantity" class="border rounded p-3 w-full min-w-0" /><button type="button" aria-label="Aumentar cantidad" class="border rounded min-w-11 min-h-11" @click="form.quantity=Math.min(gift.requested_qty-gift.reserved_qty+gift.mine,Number(form.quantity)+1)">+</button></span></label>
        <p role="alert" class="text-red-800">{{form.errors.quantity}}</p><button :disabled="form.processing || (!gift.mine && gift.requested_qty===gift.reserved_qty)" class="bg-[#25665C] text-white p-3 rounded mt-3 disabled:opacity-50">{{gift.mine?'Actualizar reserva':'Reservar regalo'}}</button>
    </form>
    <form v-if="event.owner && event.status!=='draft'" @submit.prevent="receipt.post(`/events/${event.id}/gifts/${gift.id}/received`,{preserveScroll:true})" class="mt-3">
        <label>Recibidos (total)<input type="number" min="0" :max="gift.reserved_qty" v-model="receipt.received_qty" class="border p-3 w-full" /></label><button :disabled="receipt.processing" class="underline min-h-11">Registrar recepción</button>
    </form>
</div></article></template>
