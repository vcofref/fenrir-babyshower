<script setup>
import GiftEditor from '../../Components/GiftEditor.vue';
defineProps({ event: Object, gifts: Array });
</script>
<template><GiftEditor :event="event" :gifts="gifts" /></template>
