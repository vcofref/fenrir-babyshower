<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import BrandMark from '../Components/BrandMark.vue';
defineProps({ title: String, wide: Boolean });
const page = usePage();
</script>
<template>
    <Head :title="`${title} · Fenrir Baby Shower`" />
    <div class="app-shell">
        <header class="site-header" :class="{ 'account-header': page.props.auth?.user }">
            <Link href="/" class="brand"><BrandMark /><span>fenrir<span class="brand-caption">BABY SHOWER</span></span></Link>
            <nav class="header-nav account-nav" aria-label="Cuenta">
                <Link v-if="page.props.auth?.user" href="/dashboard" class="header-button header-button-events" :aria-current="page.url.split('?')[0] === '/dashboard' ? 'page' : undefined">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false"><rect x="3.5" y="5.5" width="17" height="15" rx="4"/><path d="M7.5 3.5v4m9-4v4m-13 3h17M8 15h2m4 0h2"/></svg>
                    <span>Mis eventos</span><span v-if="page.url.split('?')[0] === '/dashboard'" class="header-current-dot" aria-hidden="true" />
                </Link>
                <Link v-if="page.props.auth?.user" href="/logout" method="post" as="button" class="header-button header-button-exit">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false"><path d="M10 4H7a3 3 0 0 0-3 3v10a3 3 0 0 0 3 3h3m4-12 4 4-4 4m-5-4h12"/></svg><span>Salir</span>
                </Link>
                <Link v-else href="/login" class="header-button header-button-events"><span>Ingresar</span><span aria-hidden="true">↗</span></Link>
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
