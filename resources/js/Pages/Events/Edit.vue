<script setup>
import EventJourney from '../../Components/EventJourney.vue';
defineProps({ event: Object, defaultTimezone: String });
</script>
<template>
    <EventJourney :event="event" :default-timezone="defaultTimezone" />
</template>
