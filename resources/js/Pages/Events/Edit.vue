<script setup>
import { useForm, Link } from '@inertiajs/vue3';
import AccountLayout from '../../Layouts/AccountLayout.vue';
const props = defineProps({ event: Object });
const form = useForm({ title: '', description: '', local_start: '', timezone: 'America/Santiago', location: '', instructions: '', capacity: '', allow_companions: false, reminder_hours:24, ...props.event });
const submit = () => props.event ? form.put(`/events/${props.event.id}`) : form.post('/events');
</script>
<template>
    <AccountLayout :title="event ? 'Editar evento' : 'Crear mi evento'">
        <p class="mb-6 text-sm leading-7 text-[#69786e]">Una fecha, un lugar y mucha ilusión. Prepara los detalles de tu celebración; podrás revisarlos antes de publicarla.</p>
        <form @submit.prevent="submit" class="space-y-5">
            <div v-for="field in [['title','Nombre'],['local_start','Fecha y hora'],['timezone','Zona horaria'],['location','Lugar o modalidad'],['capacity','Cupo opcional']]" :key="field[0]">
                <label :for="field[0]" class="block mb-2">{{ field[1] }}</label>
                <input :id="field[0]" v-model="form[field[0]]" :type="field[0] === 'local_start' ? 'datetime-local' : field[0] === 'capacity' ? 'number' : 'text'" :required="field[0] !== 'capacity'" class="border rounded-lg p-3 w-full" />
                <p role="alert" class="text-red-800">{{ form.errors[field[0]] }}</p>
            </div>
            <label class="block">Descripción<textarea v-model="form.description" class="border rounded-lg p-3 w-full" /></label>
            <label class="block">Instrucciones<textarea v-model="form.instructions" class="border rounded-lg p-3 w-full" /></label>
            <label class="flex gap-3 items-center min-h-11"><input type="checkbox" v-model="form.allow_companions" /> Permitir acompañantes</label>
            <p role="alert" class="text-red-800">{{form.errors.allow_companions}}</p>
            <label class="block">Recordatorio (horas antes; 0 para desactivar)<input type="number" min="0" max="168" v-model="form.reminder_hours" class="border rounded p-3 w-full" /></label>
            <button :disabled="form.processing" class="bg-[#25665C] text-white rounded-lg p-3">Guardar evento</button>
            <Link href="/dashboard" class="ml-5 underline">Volver</Link>
        </form>
    </AccountLayout>
</template>
