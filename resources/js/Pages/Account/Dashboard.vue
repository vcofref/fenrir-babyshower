<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import AccountLayout from '../../Layouts/AccountLayout.vue';
const page = usePage();
</script>
<template>
    <AccountLayout title="Mi cuenta">
        <p class="mb-5">Hola, {{ page.props.auth.user.name }}. Tu correo está verificado.</p>
        <p class="mb-5">Desde aquí podrás organizar tus celebraciones. La gestión de eventos se incorporará en la siguiente etapa.</p>
        <nav aria-label="Opciones de cuenta" class="flex flex-wrap gap-5">
            <Link href="/account/security" class="inline-flex min-h-11 items-center underline">Seguridad de mi cuenta</Link>
            <Link v-if="page.props.auth.user.admin" href="/admin" class="inline-flex min-h-11 items-center underline">Administración</Link>
        </nav>
    </AccountLayout>
</template>
