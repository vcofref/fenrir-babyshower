<script setup>
defineProps({ id: String, label: String, modelValue: [String, Number], type: { type: String, default: 'text' }, error: String, autocomplete: String });
defineEmits(['update:modelValue']);
</script>
<template>
    <div class="mb-5">
        <label :for="id" class="mb-2 block font-medium">{{ label }}</label>
        <input :id="id" :name="id" :type="type" :value="modelValue" :autocomplete="autocomplete" required
            :inputmode="autocomplete === 'one-time-code' ? 'numeric' : undefined" :maxlength="type === 'password' ? 128 : undefined"
            :aria-invalid="!!error" :aria-describedby="error ? `${id}-error` : undefined"
            class="min-h-11 w-full rounded-lg border border-[#68807B] px-3 py-2 focus:border-[#25665C] focus:outline focus:outline-2 focus:outline-[#25665C]"
            @input="$emit('update:modelValue', $event.target.value)" />
        <p v-if="error" :id="`${id}-error`" role="alert" class="mt-2 text-sm text-red-800">{{ error }}</p>
    </div>
</template>
