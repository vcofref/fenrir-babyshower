<script setup>
import { computed, ref, watch } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AccountLayout from '../Layouts/AccountLayout.vue';
import Ulfito from './Ulfito.vue';

const props = defineProps({ event: Object, defaultTimezone: { type: String, default: 'America/Santiago' } });
const detectTimezone = () => {
    try { return Intl.DateTimeFormat().resolvedOptions().timeZone || props.defaultTimezone; }
    catch { return props.defaultTimezone; }
};
const form = useForm({
    title: props.event?.title || 'Una dulce bienvenida', baby_name: props.event?.baby_name || '',
    baby_sex: props.event?.baby_sex || '', local_start: props.event?.local_start || '',
    timezone: props.event?.timezone || detectTimezone(), location: props.event?.location || '',
    estimated_guests: props.event?.estimated_guests ?? props.event?.capacity ?? '', capacity: props.event?.capacity ?? '',
    description: props.event?.description || '', instructions: props.event?.instructions || '',
    allow_companions: props.event?.allow_companions || false, reminder_hours: props.event?.reminder_hours ?? 24,
});
const step = ref(0);
const transitioning = ref(false);
const direction = ref('forward');
const heading = ref(null);
const formElement = ref(null);
const unknownName = ref(!props.event?.baby_name && !!props.event);
const limitCapacity = ref(!!props.event?.capacity);
const noWelcome = ref(false);
const noInstructions = ref(false);
const reminders = ref(form.reminder_hours > 0);
const timezoneFallback = ref(false);
const labels = ['Su nombre', 'La dulce espera', 'La fecha', 'El lugar', 'Tu gente', 'Tu bienvenida', 'Al llegar', 'Un recordatorio', 'Todo listo'];
const titles = ['¿Ya sabes cómo se llamará tu bebé?', '¿Será niño o niña?', '¿Cuándo celebraremos esta dulce espera?', '¿Dónde compartirán este día tan especial?', '¿Cuántas personas imaginas a tu lado?', '¿Quieres dejarles un mensajito de bienvenida?', '¿Hay algo que deban saber al llegar?', '¿Les enviamos un recordatorio con cariño?', 'Así va tomando forma tu celebración.'];
const introductions = [
    'Ese nombre que se dice bajito y se sueña tanto. Si aún lo estás pensando, también está bien.',
    'Cada llegada es única. Cuéntanos si ya lo saben o si prefieren guardar la sorpresa.',
    'Elige el día y la hora para reunirse, abrazarse y llenar de cariño la espera de tu bebé.',
    'Puede ser tu casa, un jardín o un rinconcito especial. Comparte la dirección y los detalles para encontrarlo.',
    'Piensa en las personas que quieres cerquita. Por ahora, una idea aproximada es suficiente.',
    'Unas palabras tuyas harán que se sientan parte de esta hermosa historia desde el primer momento.',
    'Esos pequeños detalles ayudan a que todos lleguen tranquilos y puedan disfrutar contigo.',
    'Para que nadie se pierda este encuentro tan esperado. Tú eliges si quieres recordárselo y cuándo.',
    'Ulfito te ayuda a mirar cada detalle antes de guardar. Todavía puedes volver y cambiar lo que quieras.',
];
const sexOptions = [
    { value: 'boy', label: 'Un niñito', detail: 'Un pequeño amor que viene en camino', icon: '☀' },
    { value: 'girl', label: 'Una niñita', detail: 'Una pequeña luz que viene en camino', icon: '❀' },
    { value: 'surprise', label: 'Será una sorpresa', detail: 'Aún no lo sabemos o preferimos reservarlo', icon: '✧' },
];
watch(unknownName, value => { if (value) { form.baby_name = ''; form.clearErrors('baby_name'); } });
watch(() => form.baby_name, value => {
    if (!props.event) form.title = value.trim() ? `Baby shower de ${value.trim()}` : 'Una dulce bienvenida';
});
watch(noWelcome, value => { if (value) form.description = ''; });
watch(noInstructions, value => { if (value) form.instructions = ''; });
watch(reminders, value => { form.reminder_hours = value ? 24 : 0; });
const formattedDate = computed(() => form.local_start ? form.local_start.replace('T', ' · ') : 'Por elegir');
const reminderInDays = computed(() => {
    const days = Number(form.reminder_hours) / 24;
    return `${days.toLocaleString('es-CL', { maximumFractionDigits: 3 })} ${days === 1 ? 'día' : 'días'} antes`;
});
const review = computed(() => [
    { label: 'Su nombre', value: form.baby_name || 'Lo guardamos para después', step: 0 },
    { label: 'La dulce espera', value: sexOptions.find(option => option.value === form.baby_sex)?.label || 'Por elegir', step: 1 },
    { label: 'Día y hora', value: `${formattedDate.value} (${form.timezone})`, step: 2 },
    { label: 'Nos reuniremos en', value: form.location, step: 3 },
    { label: 'Tu gente', value: `${form.estimated_guests || 'Sin estimación'}${limitCapacity.value ? ' personas, con cupo máximo' : ', sin cupo máximo'}${form.allow_companions ? ' · Con acompañantes' : ' · Sin acompañantes'}`, step: 4 },
    { label: 'Tu bienvenida', value: form.description || 'Sin mensajito por ahora', step: 5 },
    { label: 'Al llegar', value: form.instructions || 'Sin indicaciones especiales', step: 6 },
    { label: 'Recordatorio', value: reminders.value ? reminderInDays.value : 'Sin recordatorio', step: 7 },
]);
const move = (target) => {
    if (transitioning.value || form.processing || target === step.value) return;
    direction.value = target < step.value ? 'backward' : 'forward';
    transitioning.value = true;
    step.value = target;
};
const afterEnter = () => { transitioning.value = false; heading.value?.focus({ preventScroll: true }); };
const advance = () => {
    if (transitioning.value || form.processing) return;
    if (step.value === 1 && !form.baby_sex) { form.setError('baby_sex', 'Elige una opción; puedes guardar la sorpresa.'); return; }
    if (!formElement.value.reportValidity()) return;
    if (step.value < 8) { move(step.value + 1); return; }
    form.transform(data => ({ ...data, baby_name: unknownName.value ? null : data.baby_name,
        capacity: limitCapacity.value ? data.estimated_guests : null,
        description: noWelcome.value ? null : data.description, instructions: noInstructions.value ? null : data.instructions,
        reminder_hours: reminders.value ? data.reminder_hours : 0,
    }));
    const options = { onError: errors => {
        const fields = [['baby_name'], ['baby_sex'], ['local_start', 'timezone'], ['location'], ['capacity', 'estimated_guests', 'allow_companions'], ['description'], ['instructions'], ['reminder_hours'], ['title']];
        const invalidStep = fields.findIndex(group => group.some(field => errors[field]));
        if (errors.timezone) timezoneFallback.value = true;
        if (invalidStep >= 0) move(invalidStep);
    } };
    if (props.event) form.put(`/events/${props.event.id}`, options);
    else form.post('/events', options);
};
</script>
<template>
    <AccountLayout :title="event ? 'Cuidemos los detalles de tu celebración' : 'Preparemos una bienvenida llena de amor'" wide>
        <div class="registration-journey event-journey">
            <aside class="journey-intro">
                <div class="journey-ulfito"><Ulfito pose="play" eager sizes="(max-width: 767px) 85px, 240px" /><p>Un pasito más cerca de ese abrazo.</p></div>
                <p class="eyebrow">UN DÍA PARA RECORDAR CON EL CORAZÓN</p>
                <h2>Pequeños detalles.<br /> Mucho <em>cariño.</em></h2>
                <p>Ulfito te acompaña a preparar un encuentro lleno de ternura para celebrar la llegada de tu bebé.</p>
                <ol class="journey-steps" aria-label="Pasos de tu celebración"><li v-for="(label, index) in labels" :key="label" :class="{ current: index === step, completed: index < step }" :aria-current="index === step ? 'step' : undefined"><button v-if="index < step" type="button" @click="move(index)" :disabled="form.processing || transitioning" :aria-label="`Volver a ${label}`"><span aria-hidden="true">✓</span>{{ label }}</button><span v-else><b aria-hidden="true">{{ index + 1 }}</b>{{ label }}</span></li></ol>
                <p class="journey-privacy">{{ event ? 'Los cambios de una celebración publicada pueden generar un aviso para tus invitados.' : 'Tu celebración se guardará como borrador. Podrás revisarla y publicarla cuando estés lista o listo.' }}</p>
            </aside>
            <div class="journey-main">
                <div class="journey-progress"><p role="status" aria-live="polite">Pasito {{ step + 1 }} de {{ labels.length }} · {{ labels[step] }}</p><div class="journey-progress-track" aria-hidden="true"><span :style="{ width: `${(step + 1) / labels.length * 100}%` }" /></div></div>
                <form ref="formElement" @submit.prevent="advance" :aria-busy="form.processing">
                    <div class="journey-card-window"><Transition :name="direction === 'forward' ? 'card-next' : 'card-back'" mode="out-in" @after-enter="afterEnter"><section :key="step" class="journey-card" :aria-labelledby="`event-title-${step}`">
                        <h2 :id="`event-title-${step}`" ref="heading" tabindex="-1">{{ titles[step] }}</h2><p class="journey-description">{{ introductions[step] }}</p>
                        <div v-if="step === 0" class="journey-fields"><div><label for="baby-name">El nombre de tu bebé</label><input id="baby-name" v-model="form.baby_name" :required="!unknownName" :disabled="unknownName" maxlength="100" autocomplete="off" placeholder="Ese nombre que te llena de ilusión" :aria-invalid="!!form.errors.baby_name" aria-describedby="baby-name-error" /><label class="skip-parent"><input type="checkbox" v-model="unknownName" />Aún no lo sabemos o preferimos reservarlo</label><p id="baby-name-error" role="alert" class="journey-error">{{ form.errors.baby_name }}</p></div></div>
                        <fieldset v-else-if="step === 1" class="relationship-options"><legend class="sr-only">La dulce espera</legend><label v-for="option in sexOptions" :key="option.value" class="relationship-choice" :class="{ selected: form.baby_sex === option.value }"><input type="radio" name="baby-sex" v-model="form.baby_sex" :value="option.value" @change="form.clearErrors('baby_sex')" /><span class="relationship-icon" aria-hidden="true">{{ option.icon }}</span><span class="relationship-text"><strong>{{ option.label }}</strong><small>{{ option.detail }}</small></span><span class="relationship-dot" aria-hidden="true" /></label><p role="alert" class="journey-error">{{ form.errors.baby_sex }}</p></fieldset>
                        <div v-else-if="step === 2" class="journey-fields"><div><label for="celebration-date">El día y la hora de nuestra celebración</label><input id="celebration-date" type="datetime-local" v-model="form.local_start" required :aria-invalid="!!form.errors.local_start" aria-describedby="celebration-date-error" /><p id="celebration-date-error" role="alert" class="journey-error">{{ form.errors.local_start }}</p></div><p class="journey-gentle-note">Horario local: {{ form.timezone }}. {{ event ? 'Conservamos el horario original de tu celebración.' : 'Lo tomamos automáticamente de tu navegador.' }}</p><label v-if="timezoneFallback" for="timezone">No pudimos validar ese horario. Indica tu zona (por ejemplo, America/Santiago).<input id="timezone" v-model="form.timezone" required /></label><p role="alert" class="journey-error">{{ form.errors.timezone }}</p></div>
                        <div v-else-if="step === 3" class="journey-fields"><div><label for="celebration-location">El lugar donde nos reuniremos</label><textarea id="celebration-location" v-model="form.location" required maxlength="500" placeholder="Por ejemplo: en nuestra casa, Los Aromos 123, Ñuñoa." :aria-invalid="!!form.errors.location" aria-describedby="celebration-location-error" /><p id="celebration-location-error" role="alert" class="journey-error">{{ form.errors.location }}</p></div></div>
                        <div v-else-if="step === 4" class="journey-fields"><div><label for="estimated-guests">¿A cuántas personas te gustaría invitar, aproximadamente?</label><input id="estimated-guests" type="number" min="1" max="10000" step="1" v-model="form.estimated_guests" :required="limitCapacity" placeholder="Puedes dejarlo para después" :aria-invalid="!!form.errors.estimated_guests || !!form.errors.capacity" aria-describedby="guests-error" /><p id="guests-error" role="alert" class="journey-error">{{ form.errors.estimated_guests || form.errors.capacity }}</p></div><label class="skip-parent"><input type="checkbox" v-model="limitCapacity" />Quiero que ese número sea el cupo máximo</label><p class="journey-gentle-note">La estimación no limita las confirmaciones. Si activas el cupo máximo, se contarán también los acompañantes.</p><label class="skip-parent"><input type="checkbox" v-model="form.allow_companions" />Mis invitados pueden venir con acompañantes</label><p role="alert" class="journey-error">{{ form.errors.allow_companions }}</p></div>
                        <div v-else-if="step === 5" class="journey-fields"><div><label for="welcome-message">Un mensajito desde el corazón</label><textarea id="welcome-message" v-model="form.description" :disabled="noWelcome" maxlength="3000" placeholder="Nos hace mucha ilusión compartir esta dulce espera contigo. Gracias por acompañarnos y llenar de amor la llegada de nuestro bebé." :aria-invalid="!!form.errors.description" aria-describedby="welcome-error" /><p id="welcome-error" role="alert" class="journey-error">{{ form.errors.description }}</p></div><label class="skip-parent"><input type="checkbox" v-model="noWelcome" />Prefiero escribirlo después</label></div>
                        <div v-else-if="step === 6" class="journey-fields"><div><label for="arrival-instructions">Unas indicaciones para llegar con tranquilidad</label><textarea id="arrival-instructions" v-model="form.instructions" :disabled="noInstructions" maxlength="3000" placeholder="Por ejemplo: avísanos al llegar para abrir el portón, hay estacionamiento al costado y estaremos en el jardín. Trae un abrigo para la tarde." :aria-invalid="!!form.errors.instructions" aria-describedby="instructions-error" /><p id="instructions-error" role="alert" class="journey-error">{{ form.errors.instructions }}</p></div><label class="skip-parent"><input type="checkbox" v-model="noInstructions" />Por ahora no hay instrucciones especiales</label></div>
                        <div v-else-if="step === 7" class="journey-fields"><label class="skip-parent"><input type="checkbox" v-model="reminders" />Sí, quiero recordarles este día especial</label><div v-if="reminders"><label for="reminder-hours">¿Con cuánta anticipación?</label><select id="reminder-hours" v-model="form.reminder_hours"><option :value="24">Un día antes</option><option :value="48">Dos días antes</option><option :value="72">Tres días antes</option><option :value="168">Una semana antes</option><option v-if="![24,48,72,168].includes(Number(form.reminder_hours))" :value="form.reminder_hours">{{ form.reminder_hours }} horas antes</option></select><p class="journey-gentle-note">Lo enviaremos por correo a quienes tengan una invitación activa y verificada.</p></div><p v-else class="journey-gentle-note">Está bien, no enviaremos recordatorios. Puedes cambiarlo antes de la celebración.</p><p role="alert" class="journey-error">{{ form.errors.reminder_hours }}</p></div>
                        <div v-else class="journey-fields"><div><label for="celebration-title">Así se llamará tu celebración</label><input id="celebration-title" v-model="form.title" maxlength="150" required :aria-invalid="!!form.errors.title" aria-describedby="title-error" /><p id="title-error" role="alert" class="journey-error">{{ form.errors.title }}</p></div><dl class="event-review"><div v-for="item in review" :key="item.label"><dt>{{ item.label }}</dt><dd>{{ item.value }}</dd><button type="button" @click="move(item.step)" :disabled="form.processing || transitioning" :aria-label="`Cambiar ${item.label}`">Cambiar</button></div></dl><p class="journey-gentle-note">{{ event ? 'Al guardar se actualizarán los detalles de tu celebración.' : 'Al guardar crearás un borrador privado. Aún no se enviarán invitaciones.' }}</p></div>
                    </section></Transition></div>
                    <div class="journey-actions"><button v-if="step > 0" type="button" class="journey-back" @click="move(step - 1)" :disabled="form.processing || transitioning">← Volver</button><button type="submit" class="btn-primary" :disabled="form.processing || transitioning">{{ form.processing ? 'Guardando con cariño…' : step === 8 ? (event ? 'Guardar mis cambios' : 'Guardar mi celebración') : 'Continuar' }}<span aria-hidden="true">{{ step === 8 ? '♡' : '→' }}</span></button></div>
                </form>
                <p class="journey-login"><Link :href="event ? `/events/${event.id}` : '/dashboard'">{{ event ? 'Volver a mi celebración' : 'Volver a mis eventos' }}</Link></p>
            </div>
        </div>
    </AccountLayout>
</template>
