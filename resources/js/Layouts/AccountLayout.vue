<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
defineProps({ title: String, wide: Boolean });
const page = usePage();
</script>
<template>
    <Head :title="`${title} · Fenrir Baby Shower`" />
    <div class="min-h-screen bg-[#FFF9F4] px-4 py-8 font-sans text-[#213A37] sm:py-12">
        <header :class="wide ? 'max-w-6xl' : 'max-w-xl'" class="mx-auto mb-6 flex flex-wrap items-center justify-between gap-3">
            <Link href="/" class="rounded font-semibold focus-visible:outline focus-visible:outline-2">Fenrir Baby Shower</Link>
            <nav class="flex gap-4 text-sm" aria-label="Cuenta">
                <Link v-if="page.props.auth?.user" href="/dashboard" class="inline-flex min-h-11 items-center underline">Mi cuenta</Link>
                <Link v-if="page.props.auth?.user" href="/logout" method="post" as="button" class="min-h-11 underline">Salir</Link>
                <Link v-else href="/login" class="inline-flex min-h-11 items-center underline">Ingresar</Link>
            </nav>
        </header>
        <main :class="wide ? 'max-w-6xl' : 'max-w-xl'" class="mx-auto rounded-2xl bg-white p-6 shadow-sm sm:p-8">
            <h1 class="mb-6 text-2xl font-semibold">{{ title }}</h1>
            <p v-if="page.props.status" role="status" class="mb-5 rounded-xl bg-[#D5E5DE] p-4">{{ page.props.status }}</p>
            <slot />
            <footer class="border-t mt-8 pt-4 flex flex-wrap gap-5 text-sm"><Link href="/privacy" class="underline min-h-11 inline-flex items-center">Privacidad</Link><Link href="/contribute" class="underline min-h-11 inline-flex items-center">Aportes voluntarios</Link></footer>
        </main>
    </div>
</template>
