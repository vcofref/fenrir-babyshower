<script setup>
import { computed } from 'vue';
const props = defineProps({
    pose: { type: String, default: 'welcome' },
    eager: Boolean,
    sizes: { type: String, default: '(max-width: 639px) 85vw, 480px' },
});
const artwork = computed(() => ['welcome', 'cuddle', 'play'].includes(props.pose) ? props.pose : 'welcome');
const descriptions = {
    welcome: 'Ulfito, nuestro lobito bebé, te da la bienvenida con una sonrisa.',
    cuddle: 'Ulfito abraza a su osito de peluche.',
    play: 'Ulfito juega con aros de colores pastel.',
};
</script>
<template>
    <img class="ulfito-art" :src="`/images/ulfito/${artwork}-480.jpg`"
        :srcset="`/images/ulfito/${artwork}-240.jpg 240w, /images/ulfito/${artwork}-480.jpg 480w, /images/ulfito/${artwork}-768.jpg 768w`"
        :sizes="sizes" :alt="descriptions[artwork]" width="768" height="768"
        :loading="eager ? 'eager' : 'lazy'" :fetchpriority="eager ? 'high' : 'auto'" decoding="async" />
</template>
