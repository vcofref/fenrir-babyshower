<script setup>
import AccountLayout from '../../Layouts/AccountLayout.vue';
defineProps({ event: Object, support: Boolean });
</script>
<template>
    <AccountLayout :title="event.title">
        <p v-if="support" role="status" class="mb-4 rounded-lg bg-[#F6D6CB] p-4">Acceso excepcional de soporte registrado.</p>
        <p>Acceso privado validado. Los detalles y las herramientas del evento se incorporarán en la siguiente etapa.</p>
    </AccountLayout>
</template>
