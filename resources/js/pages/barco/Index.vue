<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Badge } from '@/components/ui/badge';
import { index } from '@/routes/barco';
import { index as submissions } from '@/routes/barco/submissions';

defineProps<{
    period: { name: string } | null;
    summary: {
        total: number;
        max: number;
        participation: { label: string; total_officials: number; participants: number }[];
        components: {
            key: string;
            numeral: string;
            title: string;
            score: number;
            max_points: number;
            indicators: {
                id: number;
                name: string;
                description: string | null;
                status: string;
                remarks: string | null;
                score: number | null;
                max_points: number;
                evidence: { id: number; name: string; review_status: string }[];
            }[];
        }[];
    };
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'BaRCO', href: index() }] },
});
</script>

<template>
    <Head title="BaRCO" />

    <div class="max-w-3xl space-y-6 p-4">
        <div class="flex items-start justify-between">
            <div>
                <h1 class="text-xl font-semibold">Barangay Road Clearing Operations</h1>
                <p class="text-sm text-muted-foreground">
                    {{ period ? period.name : 'No active assessment period.' }}
                </p>
            </div>
            <Link :href="submissions()" class="text-sm underline">Monthly submissions →</Link>
        </div>

        <section
            v-for="c in summary.components"
            :key="c.key"
            class="overflow-hidden rounded-xl border"
        >
            <header class="flex items-start justify-between gap-4 bg-muted/40 p-4">
                <h2 class="font-semibold">{{ c.numeral }}. {{ c.title }}</h2>
                <Badge variant="outline" class="shrink-0">{{ c.score }} / {{ c.max_points }}</Badge>
            </header>

            <table v-if="c.key === 'leadership'" class="w-full border-t text-sm">
                <thead class="text-left text-xs text-muted-foreground">
                    <tr>
                        <th class="p-3">Month</th>
                        <th class="p-3">Total (a)</th>
                        <th class="p-3">Participated (b)</th>
                        <th class="p-3 text-right">Score</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="m in summary.participation" :key="m.label" class="border-t">
                        <td class="p-3">{{ m.label }}</td>
                        <td class="p-3">{{ m.total_officials }}</td>
                        <td class="p-3">{{ m.participants }}</td>
                        <td class="p-3 text-right">
                            {{ m.total_officials ? ((m.participants / m.total_officials) * 20).toFixed(2) : '0.00' }}
                        </td>
                    </tr>
                </tbody>
            </table>
            
            <div
                v-for="i in c.indicators"
                :key="i.id"
                class="flex items-start justify-between gap-4 border-t p-4"
            >
                <div class="space-y-1">
                    <p class="font-medium">{{ i.name }}</p>
                    <p v-if="i.description" class="text-sm text-muted-foreground">
                        {{ i.description }}
                    </p>
                    <p v-if="i.remarks" class="text-sm text-destructive">{{ i.remarks }}</p>
                </div>
                <div class="flex shrink-0 flex-col items-end gap-2">
                    <Badge variant="outline">{{ i.status }}</Badge>
                    <span class="text-sm font-semibold">
                        {{ i.score ?? '—' }} / {{ i.max_points }}
                    </span>
                    <span class="text-xs text-muted-foreground">
                        {{ i.evidence.filter((e) => e.review_status === 'accepted').length }}/{{ i.evidence.length }} MOVs accepted
                    </span>
                </div>
            </div>
        </section>

        <section class="flex items-end justify-between rounded-xl border bg-muted/30 p-4">
            <h2 class="font-semibold">V. Overall Score/Performance</h2>
            <span class="text-3xl font-bold">{{ summary.total }} / {{ summary.max }}</span>
        </section>
    </div>
</template>