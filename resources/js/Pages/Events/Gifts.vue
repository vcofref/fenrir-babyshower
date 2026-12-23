<script setup>
import { useForm, Link } from '@inertiajs/vue3';
import AccountLayout from '../../Layouts/AccountLayout.vue';
defineProps({event:Object,gifts:Array});
const defaults={title:'',description:'',category:'otros',brand:'',variant:'',unit:'unidad',requested_qty:1,reference_url:'',reference_price_clp:'',priority:'normal',notes:'',position:0,active:true,image:null};
const form=useForm({...defaults}); const editing=useForm({id:null});
</script>
<template><AccountLayout :title="`Regalos · ${event.title}`" wide>
    <p class="mb-6 text-sm leading-7 text-[#69786e]">Una lista hecha con cariño. Añade los detalles y cantidades que necesitas para ayudar a tus invitados a elegir.</p>
    <div class="gift-editor">
    <section class="gift-editor-list"><h2 class="font-serif text-2xl mb-5">Tu lista de regalos</h2><p v-if="!gifts.length" class="text-sm leading-7 text-[#69786e]">Aquí aparecerán tus regalos. Comienza creando la primera ficha.</p><ul class="space-y-3 mb-6"><li v-for="gift in gifts" :key="gift.id" class="border rounded p-3">{{gift.title}} · {{gift.reserved_qty}} / {{gift.requested_qty}} <button @click="form.reset(); Object.assign(form,gift); editing.id=gift.id" class="underline ml-3 min-h-11">Editar cantidades</button></li></ul></section>
    <form @submit.prevent="form.post(`/events/${event.id}/gifts${editing.id ? '/'+editing.id : ''}`,{forceFormData:true,onSuccess:()=>{form.reset();editing.id=null}})" class="space-y-4 gift-editor-form">
        <h2 class="text-xl">{{editing.id?'Editar ficha':'Nueva ficha'}}</h2>
        <div v-for="f in [['title','Nombre'],['brand','Marca'],['variant','Modelo / talla / color'],['unit','Unidad'],['requested_qty','Cantidad solicitada'],['reference_url','Enlace de referencia'],['reference_price_clp','Precio CLP opcional'],['position','Orden']]" :key="f[0]"><label>{{f[1]}}<input v-model="form[f[0]]" :type="['requested_qty','reference_price_clp','position'].includes(f[0])?'number':'text'" class="border rounded p-3 w-full" /></label><p class="text-red-800">{{form.errors[f[0]]}}</p></div>
        <label class="block">Categoría<select v-model="form.category" class="border rounded p-3 w-full"><option v-for="c in ['pañales','vestuario','higiene','alimentación','descanso','juguetes','otros']" :key="c">{{c}}</option></select></label>
        <label class="block">Prioridad<select v-model="form.priority" class="border rounded p-3 w-full"><option>normal</option><option>importante</option><option>imprescindible</option></select></label>
        <label class="block">Descripción<textarea v-model="form.description" class="border p-3 w-full" /></label><label class="block">Notas<textarea v-model="form.notes" class="border p-3 w-full" /></label>
        <label class="block">Imagen<input type="file" accept="image/jpeg,image/png,image/webp" @change="form.image=$event.target.files[0]" /><span class="text-red-800">{{form.errors.image}}</span></label>
        <label class="flex gap-3"><input type="checkbox" v-model="form.active" /> Ficha activa</label>
        <button :disabled="form.processing" class="bg-[#25665C] text-white p-3 rounded">Guardar ficha</button>
    </form></div><Link :href="`/events/${event.id}`" class="underline inline-block mt-5">Volver</Link>
</AccountLayout></template>
