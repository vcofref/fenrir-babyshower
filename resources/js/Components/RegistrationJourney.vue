<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AccountLayout from '../Layouts/AccountLayout.vue';
import Ulfito from './Ulfito.vue';

const relationships = [
    { value: 'mother', label: '¿Eres la mamita?', detail: 'Una espera llena de amor', icon: '♡' },
    { value: 'father', label: '¿Eres el papito?', detail: 'Una nueva aventura por vivir', icon: '✧' },
    { value: 'grandmother', label: '¿Eres la abu?', detail: 'Cariño que abraza generaciones', icon: '❀' },
    { value: 'grandfather', label: '¿Eres el tata?', detail: 'Un nuevo motivo para sonreír', icon: '☀' },
    { value: 'aunt_uncle', label: '¿Eres una tía o un tío?', detail: 'Complicidad desde el primer día', icon: '✳' },
    { value: 'relative', label: '¿Eres otro familiar?', detail: 'La familia crece y celebra', icon: '⌂' },
    { value: 'friend', label: '¿Eres un amigo o amiga de la familia?', detail: 'Hay amistades que son familia', icon: '✦' },
];
const labels = ['Tu vínculo', 'Tu nombre', 'Los papitos', 'Tu correo', 'Tu acceso'];
const step = ref(0);
const direction = ref('forward');
const transitioning = ref(false);
const heading = ref(null);
const showPassword = ref(false);
const formElement = ref(null);
const form = useForm({ relationship: '', first_name: '', last_name: '', mother_name: '', father_name: '', skip_mother: false, skip_father: false, email: '', password: '' });
const parentFields = computed(() => ['mother', 'father'].filter(parent => form.relationship !== parent));
const titles = computed(() => [
    '¿Qué lazo te une con este bebé?',
    '¿Cómo te llamas?',
    form.relationship === 'mother' ? '¿Nos presentas al papito?' : form.relationship === 'father' ? '¿Nos presentas a la mamita?' : '¿Cómo se llaman los papitos?',
    'Sigamos en contacto.',
    'Un último detalle para empezar.',
]);
const introduction = computed(() => [
    'Una nueva vida trae muchas formas de querer. Cuéntanos desde qué lugar acompañas esta hermosa espera.',
    'Detrás de esta celebración hay alguien muy especial. Queremos conocerte un poquito.',
    'Cada familia tiene su propia historia. Comparte solo los nombres que quieras; está bien reservarlos para ti.',
    'Aquí te enviaremos el enlace para verificar tu cuenta y volver a tu celebración cuando quieras.',
    'Elige una contraseña para cuidar tu espacio. Puedes verla antes de crear tu cuenta y comprobar que quedó como querías.',
]);
watch(() => form.relationship, () => {
    form.mother_name = ''; form.father_name = '';
    form.skip_mother = false; form.skip_father = false;
    form.clearErrors('relationship', 'mother_name', 'father_name');
});
watch(() => form.skip_mother, value => { if (value) { form.mother_name = ''; form.clearErrors('mother_name'); } });
watch(() => form.skip_father, value => { if (value) { form.father_name = ''; form.clearErrors('father_name'); } });
const move = async (target) => {
    if (transitioning.value || form.processing || target === step.value) return;
    transitioning.value = true;
    direction.value = target < step.value ? 'backward' : 'forward';
    step.value = target;
    await nextTick();
};
const focusHeading = () => { transitioning.value = false; heading.value?.focus({ preventScroll: true }); };
const advance = () => {
    if (transitioning.value || form.processing) return;
    if (step.value === 0 && !form.relationship) { form.setError('relationship', 'Elige el vínculo que mejor te represente.'); return; }
    if (!formElement.value.reportValidity()) return;
    if (step.value < 4) { move(step.value + 1); return; }
    form.post('/register', {
        onError: errors => {
            const fields = [['relationship'], ['first_name', 'last_name'], ['mother_name', 'father_name', 'skip_mother', 'skip_father'], ['email'], ['password']];
            const invalidStep = fields.findIndex(group => group.some(field => errors[field]));
            if (invalidStep >= 0) move(invalidStep);
        },
        onFinish: () => { form.reset('password'); showPassword.value = false; },
    });
};
</script>
<template>
    <AccountLayout title="Una bienvenida llena de amor" wide>
        <div class="registration-journey">
            <aside class="journey-intro">
                <div class="journey-ulfito"><Ulfito pose="cuddle" eager /><p>Soy Ulfito. Te acompaño en cada pasito.</p></div>
                <p class="eyebrow">QUÉ BONITO LO QUE VIENE</p>
                <h2>Una nueva vida.<br /> Tantas maneras<br /> de <em>amar.</em></h2>
                <p>Vamos a preparar un espacio para celebrar esa llegada tan especial. Sin prisa, un pequeño paso a la vez.</p>
                <ol class="journey-steps" aria-label="Pasos del registro">
                    <li v-for="(label, index) in labels" :key="label" :class="{ current: index === step, completed: index < step }" :aria-current="index === step ? 'step' : undefined">
                        <button v-if="index < step" type="button" @click="move(index)" :disabled="form.processing || transitioning" :aria-label="`Volver a ${label}`"><span aria-hidden="true">✓</span>{{ label }}</button>
                        <span v-else><b aria-hidden="true">{{ index + 1 }}</b>{{ label }}</span>
                    </li>
                </ol>
                <p class="journey-privacy">Tu vínculo y los nombres que compartas son privados. No aparecerán en invitaciones ni en páginas públicas.</p>
            </aside>
            <div class="journey-main">
                <div class="journey-progress"><p role="status" aria-live="polite">Pasito {{ step + 1 }} de 5 <span>· {{ labels[step] }}</span></p><div class="journey-progress-track" aria-hidden="true"><span :style="{ width: `${(step + 1) * 20}%` }" /></div></div>
                <form ref="formElement" @submit.prevent="advance" :aria-busy="form.processing">
                    <div class="journey-card-window">
                        <Transition :name="direction === 'forward' ? 'card-next' : 'card-back'" mode="out-in" @after-enter="focusHeading">
                            <section :key="step" class="journey-card" :aria-labelledby="`journey-title-${step}`">
                                <h2 :id="`journey-title-${step}`" ref="heading" tabindex="-1">{{ titles[step] }}</h2>
                                <p class="journey-description">{{ introduction[step] }}</p>
                                <fieldset v-if="step === 0" class="relationship-options" :aria-describedby="form.errors.relationship ? 'relationship-error' : undefined">
                                    <legend class="sr-only">Tu vínculo con el bebé</legend>
                                    <label v-for="relationship in relationships" :key="relationship.value" class="relationship-choice" :class="{ selected: form.relationship === relationship.value }">
                                        <input type="radio" name="relationship" :value="relationship.value" v-model="form.relationship" @change="form.clearErrors('relationship')" />
                                        <span class="relationship-icon" aria-hidden="true">{{ relationship.icon }}</span><span class="relationship-text"><strong>{{ relationship.label }}</strong><small>{{ relationship.detail }}</small></span><span class="relationship-dot" aria-hidden="true" />
                                    </label>
                                    <p v-if="form.errors.relationship" id="relationship-error" role="alert" class="journey-error">{{ form.errors.relationship }}</p>
                                </fieldset>
                                <div v-else-if="step === 1" class="journey-fields">
                                    <div><label for="first-name">Tu nombre</label><input id="first-name" v-model="form.first_name" autocomplete="given-name" maxlength="49" required :aria-invalid="!!form.errors.first_name" aria-describedby="first-name-error" /><p id="first-name-error" class="journey-error" role="alert">{{ form.errors.first_name }}</p></div>
                                    <div><label for="last-name">Tu apellido</label><input id="last-name" v-model="form.last_name" autocomplete="family-name" maxlength="49" required :aria-invalid="!!form.errors.last_name" aria-describedby="last-name-error" /><p id="last-name-error" class="journey-error" role="alert">{{ form.errors.last_name }}</p></div>
                                </div>
                                <div v-else-if="step === 2" class="journey-fields">
                                    <div v-for="parent in parentFields" :key="parent" class="parent-card">
                                        <label :for="`${parent}-name`">{{ parent === 'mother' ? 'Nombre de la mamita' : 'Nombre del papito' }}</label>
                                        <input :id="`${parent}-name`" v-model="form[`${parent}_name`]" :disabled="form[`skip_${parent}`]" :required="!form[`skip_${parent}`]" maxlength="100" autocomplete="off" :aria-invalid="!!form.errors[`${parent}_name`]" :aria-describedby="`${parent}-error`" />
                                        <label class="skip-parent"><input type="checkbox" v-model="form[`skip_${parent}`]" />Prefiero no decirlo</label>
                                        <p :id="`${parent}-error`" class="journey-error" role="alert">{{ form.errors[`${parent}_name`] || form.errors[`skip_${parent}`] }}</p>
                                    </div>
                                    <p class="journey-gentle-note">No hace falta dar explicaciones. Tú decides qué compartir.</p>
                                </div>
                                <div v-else-if="step === 3" class="journey-fields">
                                    <div><label for="journey-email">Tu correo electrónico</label><input id="journey-email" v-model="form.email" type="email" autocomplete="email" inputmode="email" maxlength="254" required :aria-invalid="!!form.errors.email" aria-describedby="journey-email-error" /><p id="journey-email-error" class="journey-error" role="alert">{{ form.errors.email }}</p></div>
                                    <p class="journey-gentle-note">Revisa que esté bien escrito para recibir tu enlace de verificación.</p>
                                </div>
                                <div v-else class="journey-fields">
                                    <div><label for="journey-password">Crea tu contraseña</label><input id="journey-password" v-model="form.password" :type="showPassword ? 'text' : 'password'" autocomplete="new-password" minlength="12" maxlength="128" required aria-describedby="password-help journey-password-error" :aria-invalid="!!form.errors.password" />
                                    <button type="button" class="password-visibility" :aria-pressed="showPassword" aria-controls="journey-password" @click="showPassword = !showPassword">{{ showPassword ? 'Ocultar contraseña' : 'Ver contraseña' }}</button>
                                    <p id="password-help" class="journey-gentle-note">Usa al menos 12 caracteres, con mayúsculas, minúsculas y números.</p><p id="journey-password-error" class="journey-error" role="alert">{{ form.errors.password }}</p></div>
                                    <div class="journey-ready"><span aria-hidden="true">✧</span><p>Ya casi estamos, {{ form.first_name }}.<br /><strong>Tu celebración está por comenzar.</strong></p></div>
                                </div>
                            </section>
                        </Transition>
                    </div>
                    <div class="journey-actions"><button v-if="step > 0" type="button" class="journey-back" @click="move(step - 1)" :disabled="form.processing || transitioning">← Volver</button><button type="submit" class="btn-primary" :disabled="form.processing || transitioning">{{ form.processing ? 'Preparando tu cuenta…' : step === 4 ? 'Crear mi cuenta' : 'Continuar' }}<span v-if="!form.processing" aria-hidden="true">{{ step === 4 ? '♡' : '→' }}</span></button></div>
                </form>
                <p class="journey-login">¿Ya tienes tu espacio? <Link href="/login">Inicia sesión</Link></p>
            </div>
        </div>
    </AccountLayout>
</template>
