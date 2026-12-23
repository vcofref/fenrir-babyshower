<script setup>
import { Head } from '@inertiajs/vue3';
import { Link } from '@inertiajs/vue3';
defineProps({ environment: String });
</script>
<template>
    <Head title="Fenrir Baby Shower" />
    <main class="min-h-screen bg-[#FFF9F4] px-6 py-20 text-[#213A37]">
        <section class="mx-auto max-w-2xl rounded-2xl bg-white p-8 shadow-sm">
            <p v-if="environment !== 'main'" class="mb-4 text-sm uppercase tracking-widest">Entorno {{ environment }}</p>
            <h1 class="text-3xl font-semibold">Cada detalle cuenta</h1>
            <p class="mt-4 leading-relaxed">Organiza tu baby shower en un espacio privado, confirma asistencia y coordina los regalos que necesitas sin repetir unidades.</p>
            <div class="mt-6 flex flex-wrap gap-4">
                <Link href="/register" class="inline-flex min-h-11 items-center rounded-lg bg-[#25665C] px-5 py-3 text-white">Crear mi cuenta</Link>
                <Link href="/login" class="inline-flex min-h-11 items-center px-3 underline">Iniciar sesión</Link>
            </div>
        </section>
    </main>
</template>
