<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import MonthCard from '@/components/barco/MonthCard.vue';
import { index } from '@/routes/barco';

defineProps<{
    period: string;
    months: InstanceType<typeof MonthCard>['$props']['month'][];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'BaRCO', href: index() }] },
});
</script>

<template>
    <Head title="Monthly Submissions" />

    <div class="max-w-2xl space-y-6 p-4">
        <div>
            <h1 class="text-xl font-semibold">Monthly Submissions (Annex C)</h1>
            <p class="text-sm text-muted-foreground">{{ period }}</p>
        </div>

        <MonthCard v-for="m in months" :key="`${m.year}-${m.month}`" :month="m" />
    </div>
</template>