<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import BrandMark from '../Components/BrandMark.vue';
import Ulfito from '../Components/Ulfito.vue';
defineProps({ environment: String });
const page = usePage();
const features = [
    { number: '01', icon: '♡', title: 'Una celebración muy tuya', text: 'Crea tu evento y reúne todos los detalles en un solo lugar.', tone: 'peach' },
    { number: '02', icon: '✉', title: 'Tu gente, cerquita', text: 'Invita de forma privada y confirma quiénes te acompañarán.', tone: 'lavender' },
    { number: '03', icon: '✧', title: 'Regalos con sentido', text: 'Comparte lo que necesitas y coordina las cantidades sin repetir.', tone: 'sage' },
];
</script>
<template>
    <Head title="Celebra una nueva historia · Fenrir Baby Shower" />
    <div class="app-shell landing">
        <header class="site-header">
            <Link href="/" class="brand"><BrandMark /><span>fenrir<span class="brand-caption">BABY SHOWER</span></span></Link>
            <nav class="header-nav" aria-label="Principal"><a href="#como-funciona" class="nav-link hidden sm:inline-flex">Cómo funciona</a><Link :href="page.props.auth?.user ? '/dashboard' : '/login'" class="header-button header-button-events">{{ page.props.auth?.user ? 'Mis eventos' : 'Iniciar sesión' }}<span aria-hidden="true">↗</span></Link></nav>
        </header>
        <main>
            <section class="hero-section">
                <div class="hero-copy">
                    <span class="celebration-tag"><span aria-hidden="true">✦</span> UNA NUEVA HISTORIA ESTÁ POR COMENZAR</span>
                    <h1>Un pequeño bebé.<br />Una <em>gran</em><br class="hidden sm:block" /> celebración.</h1>
                    <p class="hero-description">Reúne a quienes más quieres y prepara un baby shower lleno de cariño. Las invitaciones, la asistencia y los regalos, en un mismo lugar.</p>
                    <div class="hero-actions"><Link :href="page.props.auth?.user ? '/events/create' : '/register'" class="btn-primary">Crear mi baby shower <span aria-hidden="true">↗</span></Link><a href="#como-funciona" class="text-link">Descubre cómo funciona <span aria-hidden="true">↓</span></a></div>
                    <div class="hero-reassurance"><span class="mini-hearts" aria-hidden="true">♡ ♡ ♡</span><span>Tu celebración, tu gente, tu espacio privado.</span></div>
                </div>
                <div class="hero-artwork ulfito-hero"><span class="ulfito-greeting">¡Hola! Soy Ulfito ♡</span><Ulfito eager /><div class="floating-note"><span class="note-icon" aria-hidden="true">♡</span><div><strong>Un pequeño compañero para una gran llegada</strong><span>Te acompaño a preparar cada detalle con cariño.</span></div></div></div>
            </section>
            <section id="como-funciona" class="features-section">
                <div class="section-intro"><p class="eyebrow">MENOS PENDIENTES, MÁS ILUSIÓN</p><h2>Disfruta cada paso de la espera.</h2><p>Organizar un día especial también puede ser sencillo.</p></div>
                <div class="feature-grid"><article v-for="feature in features" :key="feature.number" class="feature-card" :class="feature.tone"><div class="feature-top"><span class="feature-icon" aria-hidden="true">{{ feature.icon }}</span><span class="feature-number">{{ feature.number }}</span></div><h3>{{ feature.title }}</h3><p>{{ feature.text }}</p></article></div>
            </section>
            <section class="celebration-banner"><span aria-hidden="true" class="banner-star">✳</span><div><p class="eyebrow">EL PRIMER RECUERDO DE MUCHOS</p><h2>Los mejores momentos se comparten.</h2><p>Dale un lugar especial a todo lo que estás preparando.</p></div><Link :href="page.props.auth?.user ? '/dashboard' : '/register'" class="btn-primary">{{ page.props.auth?.user ? 'Ir a mis eventos' : 'Comenzar mi celebración' }} <span aria-hidden="true">↗</span></Link></section>
        </main>
        <footer class="site-footer"><div class="brand"><BrandMark /><span>fenrir<span class="brand-caption">BABY SHOWER</span></span></div><div class="flex gap-6 flex-wrap"><Link href="/privacy">Privacidad</Link><Link href="/contribute">Aportes voluntarios</Link></div><p>Hecho para celebrar lo que viene.<span v-if="environment && environment !== 'main'" class="ml-3 soft-badge">Entorno {{ environment }}</span></p></footer>
    </div>
</template>
