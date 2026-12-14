<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';

const props = defineProps<{ status: number }>();
const text = computed(() => ({
    403: ['Brak dostępu', 'Twoja rola nie obejmuje tej części systemu.'],
    404: ['Nie ma takiej strony', 'Adres jest nieaktualny albo ta pozycja nie należy do Twojej sieci.'],
    429: ['Za dużo prób', 'Odczekaj chwilę i spróbuj ponownie.'],
    500: ['Coś poszło nie tak', 'Błąd jest po naszej stronie. Spróbuj ponownie za chwilę.'],
    503: ['Chwila przerwy', 'Trwa przywracanie danych demo. Wróć za minutę.'],
}[props.status] ?? ['Błąd', '']));
</script>

<template>
    <Head :title="text[0]" />
    <main class="login" id="tresc">
        <div class="card stack-md" style="max-width: 520px">
            <p class="label">Błąd {{ status }}</p>
            <h1>{{ text[0] }}</h1>
            <p>{{ text[1] }}</p>
            <div class="toolbar">
                <Link href="/" class="btn btn-primary">Wróć na start</Link>
                <Link href="/logowanie" class="btn">Logowanie</Link>
                <button type="button" class="btn btn-quiet" @click="router.post('/wyloguj')">Wyloguj</button>
            </div>
        </div>
    </main>
</template>
