<script setup>
import AccountLayout from '../../Layouts/AccountLayout.vue';
import {useForm,Link} from '@inertiajs/vue3';
defineProps({metrics:Object,users:Object,deliveries:Array});
const action=useForm({status:'suspended',reason:'',accept_duplicate:false});
</script>
<template>
    <AccountLayout title="Administración">
        <div class="grid gap-3 sm:grid-cols-2 mb-5"><p v-for="(value,key) in metrics" :key="key" class="border rounded p-3">{{key}}: {{value}}</p></div>
        <label>Motivo de la acción<textarea v-model="action.reason" minlength="20" maxlength="500" class="border p-3 w-full" /></label>
        <ul class="space-y-3 my-5"><li v-for="u in users.data" :key="u.id" class="border rounded p-3 break-words">{{u.name}} · {{u.email}} · {{u.status}}
            <button v-if="u.role!=='admin'" :disabled="action.processing" @click="action.status=u.status==='active'?'suspended':'active';action.post(`/admin/users/${u.id}`)" class="block underline min-h-11">{{u.status==='active'?'Suspender':'Reactivar'}}</button>
        </li></ul><div class="flex gap-4"><Link v-if="users.prev_page_url" :href="users.prev_page_url">Anterior</Link><Link v-if="users.next_page_url" :href="users.next_page_url">Siguiente</Link></div>
        <section class="mt-6"><h2 class="text-xl">Entregas pendientes de revisión</h2><p>Un envío sin confirmación puede haber sido recibido. Espera cinco minutos antes de decidir un reintento.</p>
            <label class="flex gap-3 py-3"><input type="checkbox" v-model="action.accept_duplicate" /> Entiendo que un reintento podría duplicar la entrega</label>
            <ul><li v-for="m in deliveries" :key="m.id" class="border p-3">{{m.status}} · {{m.id}} <button :disabled="action.processing" @click="action.post(`/admin/outbox/${m.id}/retry`)" class="underline min-h-11">Autorizar reintento</button></li></ul>
        </section>
    </AccountLayout>
</template>
