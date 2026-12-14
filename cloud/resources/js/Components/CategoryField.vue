<script setup lang="ts">
import { computed, ref, watch } from 'vue';

/**
 * Category as a real choice: a select with every existing category, plus "+ Nowa kategoria" that
 * opens a text field. (A datalist only suggests values matching what is already typed.)
 */
const NEW = '__new__';
const props = defineProps<{ id: string; categories: string[]; error?: string; required?: boolean }>();
const model = defineModel<string>({ required: true });

const known = computed(() => props.categories.includes(model.value));
const choice = ref(model.value === '' || known.value ? model.value : NEW);
const typed = ref(known.value ? '' : model.value);

watch(model, (value) => {
    if (value === '' || props.categories.includes(value)) choice.value = value;
});
watch([choice, typed], ([c, t]) => {
    model.value = c === NEW ? t.trim() : c;
});
</script>

<template>
    <div class="field">
        <label :for="id">Kategoria<span v-if="required" class="req" aria-hidden="true"> *</span></label>
        <select :id="id" :aria-required="required ? 'true' : undefined" v-model="choice" :aria-invalid="error && choice !== NEW ? 'true' : undefined">
            <option value="" disabled>Wybierz</option>
            <option v-for="c in categories" :key="c" :value="c">{{ c }}</option>
            <option :value="NEW">+ Nowa kategoria</option>
        </select>
        <template v-if="choice === NEW">
            <label :for="`${id}-new`">Nazwa nowej kategorii<span v-if="required" class="req" aria-hidden="true"> *</span></label>
            <input :id="`${id}-new`" :aria-required="required ? 'true' : undefined" v-model="typed" type="text" maxlength="40" :aria-invalid="error ? 'true' : undefined" />
        </template>
        <p v-if="error" class="error">{{ error }}</p>
    </div>
</template>
