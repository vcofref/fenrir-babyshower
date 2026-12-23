<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import BrandMark from '../Components/BrandMark.vue';
defineProps({ title: String, wide: Boolean });
const page = usePage();
</script>
<template>
    <Head :title="`${title} · Fenrir Baby Shower`" />
    <div class="app-shell">
        <header class="site-header">
            <Link href="/" class="brand"><BrandMark /><span>fenrir<span class="brand-caption">BABY SHOWER</span></span></Link>
            <nav class="header-nav" aria-label="Cuenta">
                <Link v-if="page.props.auth?.user" href="/dashboard" class="nav-link" :aria-current="page.url === '/dashboard' ? 'page' : undefined">Mis eventos</Link>
                <Link v-if="page.props.auth?.user" href="/logout" method="post" as="button" class="nav-pill">Salir</Link>
                <Link v-else href="/login" class="nav-pill">Ingresar</Link>
            </nav>
        </header>
        <main :class="wide ? 'content-wide' : 'content-form'" class="account-panel">
            <div class="page-heading"><p class="eyebrow">PEQUEÑOS DETALLES, GRANDES RECUERDOS</p><h1>{{ title }}</h1><span class="heading-flower" aria-hidden="true">✳</span></div>
            <p v-if="page.props.status" role="status" class="status-message">{{ page.props.status }}</p>
            <slot />
        </main>
        <footer class="site-footer"><Link href="/" class="font-semibold">Hecho para celebrar lo que viene.</Link><div class="flex flex-wrap gap-6"><Link href="/privacy">Privacidad</Link><Link href="/contribute">Aportes voluntarios</Link></div><p>Fenrir Baby Shower · Con mucho cariño<span v-if="page.props.environment && page.props.environment !== 'main'" class="ml-3 soft-badge">Entorno {{ page.props.environment }}</span></p></footer>
    </div>
</template>
