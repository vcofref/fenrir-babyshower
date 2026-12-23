<script setup>
import AccountLayout from '../Layouts/AccountLayout.vue';
defineProps({mode:String});
</script>
<template><AccountLayout :title="mode==='privacy'?'Privacidad del piloto local':'Aportes voluntarios'">
    <template v-if="mode==='privacy'"><p class="mb-4">Se guardan nombre, correo, credenciales protegidas y los datos necesarios para organizar tus eventos e invitaciones. No solicitamos RUT, datos de salud ni fecha de nacimiento.</p><p class="mb-4">Los eventos son privados. El organizador ve disponibilidad agregada de regalos; cada invitado ve sus propias reservas. Los datos del evento se eliminan diez días calendario después de la celebración; tu cuenta global se conserva.</p><p class="mb-4">Los datos mínimos cifrados para notificaciones se conservan hasta 72 horas y el registro técnico de cierre siete días. Este piloto usa almacenamiento local y correo de pruebas; no incluye publicidad ni pagos.</p><p>Desde Seguridad de mi cuenta puedes descargar tus datos o corregir tu nombre. Las solicitudes de cambio de correo o supresión requieren verificar la cuenta con el operador. El responsable, contacto y proveedores del servicio definitivo deben definirse antes del lanzamiento público.</p></template>
    <template v-else><p>El uso base es gratuito. Estamos preparando los aportes voluntarios; los pagos están deshabilitados hasta configurar y validar un proveedor. No necesitas pagar ni reservar un regalo para confirmar asistencia.</p></template>
</AccountLayout></template>
