<script setup>
import { nextTick, onBeforeUnmount, ref } from 'vue';
import { useForm, Link } from '@inertiajs/vue3';
import axios from 'axios';
import AccountLayout from '../Layouts/AccountLayout.vue';
const props = defineProps({ event: Object, gifts: { type: Array, default: () => [] } });
const emptyGift = () => ({ title: '', description: '', reference_url: '', requested_qty: 1, image: null });
const form = useForm(emptyGift());
const deletion = useForm({});
const titleInput = ref(null);
const deletingId = ref(null);
const feedback = ref('');
const editing = ref(null), imagePreview = ref(''), imageInput = ref(null), sourceUrl = ref('');
const importing = ref(false), importMessage = ref('');
let localPreview = null;
const abort = new AbortController();
const releasePreview = () => { if (localPreview) URL.revokeObjectURL(localPreview); localPreview = null; };
const setImage = file => {
    releasePreview(); form.image = file;
    if (file) { localPreview = URL.createObjectURL(file); imagePreview.value = localPreview; }
    else imagePreview.value = props.gifts.find(gift => gift.id === editing.value)?.image || '';
};
const reset = () => {
    releasePreview(); form.defaults(emptyGift()); form.reset(); form.clearErrors(); editing.value = null; imagePreview.value = '';
    feedback.value = ''; deletion.clearErrors(); deletingId.value = null;
    sourceUrl.value = ''; importMessage.value = ''; if (imageInput.value) imageInput.value.value = '';
};
const edit = gift => {
    reset(); editing.value = gift.id; form.title = gift.title; form.description = gift.description || '';
    form.reference_url = gift.reference_url || ''; sourceUrl.value = form.reference_url;
    form.requested_qty = gift.requested_qty; imagePreview.value = gift.image || '';
};
const lookup = async () => {
    if (importing.value || form.processing || deletion.processing) return;
    importing.value = true; importMessage.value = '';
    try {
        form.reference_url = sourceUrl.value.trim();
        const { data } = await axios.post(`/events/${props.event.id}/gift-preview`, { url: sourceUrl.value }, { timeout: 55000, signal: abort.signal });
        if (data.title) form.title = data.title;
        if (data.description) form.description = data.description;
        if (data.image_data) {
            const response = await fetch(data.image_data);
            setImage(new File([await response.blob()], 'referencia.jpg', { type: 'image/jpeg' }));
            if (imageInput.value) imageInput.value.value = '';
        }
        importMessage.value = data.message;
    } catch (error) {
        importMessage.value = error.response?.status === 429 ? 'Espera un momento antes de consultar otro enlace. Puedes continuar manualmente.' : 'No pudimos leer ese enlace. Usa un enlace HTTPS o completa los datos manualmente.';
    } finally { importing.value = false; }
};
const save = () => {
    feedback.value = '';
    const wasEditing = !!editing.value;
    form.post(`/events/${props.event.id}/gifts${editing.value ? '/'+editing.value : ''}`, {
        forceFormData: true, preserveScroll: true, preserveState: true,
        onSuccess: async () => {
            reset(); feedback.value = wasEditing ? 'Regalo actualizado. Puedes agregar otro cuando quieras.' : '¡Un regalito más en tu lista! Puedes agregar el siguiente.';
            await nextTick(); titleInput.value?.focus({ preventScroll: true });
        },
    });
};
const remove = gift => {
    if (form.processing || importing.value || deletion.processing) return;
    if (!window.confirm(`¿Quieres eliminar «${gift.title}» de tu lista? Esta acción no se puede deshacer.`)) return;
    deletion.clearErrors(); deletingId.value = gift.id; feedback.value = '';
    deletion.delete(`/events/${props.event.id}/gifts/${gift.id}`, {
        preserveScroll: true, onSuccess: () => { if (editing.value === gift.id) reset(); feedback.value = 'Regalo eliminado de tu lista.'; },
    });
};
onBeforeUnmount(() => { abort.abort(); releasePreview(); });
</script>
<template>
    <AccountLayout :title="`Regalos · ${event.title}`" wide>
        <p class="mb-6 text-sm leading-7 text-[#69786e]">Pequeños detalles para recibir a tu bebé con amor: nombre, descripción, cantidad, imagen y un enlace de referencia si lo tienes.</p>
        <p v-if="feedback" role="status" aria-live="polite" class="status-message">{{ feedback }}</p>
        <div class="gift-editor">
            <section class="gift-editor-list">
                <div class="section-label"><h2>Tu lista de regalos</h2><span class="soft-badge">{{ gifts.length }}</span></div>
                <p v-if="!gifts.length" class="text-sm leading-7 text-[#69786e]">Aquí aparecerán tus regalos. Puedes escribir el primero o ayudarte con un enlace.</p>
                <ul class="space-y-3 mb-6"><li v-for="gift in gifts" :key="gift.id" class="border p-4">
                    <img v-if="gift.image" :src="gift.image" :alt="gift.title" loading="lazy" class="h-20 w-20 object-contain rounded-xl mb-3" />
                    <h3 class="font-semibold">{{ gift.title }}</h3><p class="text-sm mt-2">Cantidad: {{ gift.requested_qty }} · Reservados: {{ gift.reserved_qty }}</p>
                    <div class="flex flex-wrap items-center gap-4 mt-2"><button type="button" @click="edit(gift)" :disabled="importing || form.processing || deletion.processing" class="underline min-h-11">Editar regalo</button><button type="button" @click="remove(gift)" :disabled="importing || form.processing || deletion.processing || gift.reserved_qty > 0 || gift.received_qty > 0" :aria-label="`Eliminar ${gift.title}`" class="gift-delete-button">{{ deletion.processing && deletingId === gift.id ? 'Eliminando…' : 'Eliminar regalo' }}</button></div>
                    <p v-if="gift.reserved_qty > 0 || gift.received_qty > 0" class="text-xs leading-6 text-[#69786e]">Los regalos con reservas o unidades recibidas no se pueden eliminar.</p>
                    <p v-if="deletingId === gift.id && deletion.errors.gift" role="alert" class="journey-error">{{ deletion.errors.gift }}</p>
                </li></ul>
            </section>
            <div class="gift-editor-form space-y-5">
                <section class="gift-link-helper"><h2 class="font-serif text-xl mb-2">¿Lo encontraste en una tienda?</h2><p class="text-xs leading-6 mb-3">Pega el enlace y Ulfito intentará ayudarte. Revisa los datos antes de guardarlos.</p><form @submit.prevent="lookup"><label for="gift-source">Enlace del producto (opcional)</label><input id="gift-source" v-model="sourceUrl" type="url" pattern="https://.*" maxlength="2000" required placeholder="https://tienda.cl/producto" :disabled="importing || form.processing || deletion.processing" class="w-full mt-2" /><button class="underline min-h-11 mt-2" :disabled="importing || form.processing || deletion.processing">{{ importing ? 'Buscando con cariño…' : 'Completar desde el enlace' }}</button></form><p v-if="importMessage" role="status" class="status-message text-sm mt-3">{{ importMessage }}</p></section>
                <form @submit.prevent="save" class="space-y-5">
                    <h2 class="font-serif text-2xl">{{ editing ? 'Cuidemos los detalles de este regalo' : 'Un nuevo regalo para nuestra lista' }}</h2>
                    <fieldset :disabled="importing || form.processing || deletion.processing" class="space-y-5">
                        <div><label for="gift-title">Nombre</label><input id="gift-title" ref="titleInput" v-model="form.title" maxlength="150" required class="w-full mt-2" :aria-invalid="!!form.errors.title" aria-describedby="gift-title-error" /><p id="gift-title-error" role="alert" class="journey-error">{{ form.errors.title }}</p></div>
                        <div><label for="gift-description">Descripción</label><textarea id="gift-description" v-model="form.description" maxlength="2000" placeholder="Aquí puedes indicar talla, color o cualquier detalle importante." class="w-full mt-2" :aria-invalid="!!form.errors.description" aria-describedby="gift-description-error" /><p id="gift-description-error" role="alert" class="journey-error">{{ form.errors.description }}</p></div>
                        <div><label for="gift-quantity">Cantidad</label><input id="gift-quantity" v-model="form.requested_qty" type="number" min="1" max="10000" step="1" required class="w-full mt-2" :aria-invalid="!!form.errors.requested_qty" aria-describedby="gift-quantity-error" /><p id="gift-quantity-error" role="alert" class="journey-error">{{ form.errors.requested_qty }}</p></div>
                        <div><label for="gift-reference">URL de referencia (opcional)</label><input id="gift-reference" v-model="form.reference_url" type="url" pattern="https?://.*" maxlength="2000" class="w-full mt-2" placeholder="https://tienda.cl/producto" :aria-invalid="!!form.errors.reference_url" aria-describedby="gift-reference-error" /><p id="gift-reference-error" role="alert" class="journey-error">{{ form.errors.reference_url }}</p></div>
                        <div><label for="gift-image">Imagen de referencia</label><img v-if="imagePreview" :src="imagePreview" alt="Vista previa del regalo" class="gift-image-preview" /><input id="gift-image" ref="imageInput" type="file" accept="image/jpeg,image/png,image/webp" @change="setImage($event.target.files[0] || null)" aria-describedby="gift-image-error gift-image-help" /><p id="gift-image-help" class="text-xs leading-6 mt-2 text-[#69786e]">Puedes reemplazar la imagen encontrada o agregarla después. JPEG, PNG o WebP, hasta 5 MB.</p><p id="gift-image-error" role="alert" class="journey-error">{{ form.errors.image }}</p></div>
                        <button class="btn-primary" :disabled="form.processing || importing || deletion.processing">{{ form.processing ? 'Guardando…' : 'Guardar regalo' }} <span aria-hidden="true">♡</span></button><button v-if="editing" type="button" @click="reset" class="underline ml-4 min-h-11">Crear otro regalo</button>
                    </fieldset>
                </form>
            </div>
        </div>
        <Link :href="`/events/${event.id}`" class="underline inline-block mt-5 min-h-11">Volver a mi celebración</Link>
    </AccountLayout>
</template>
