<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Badge } from '@/components/ui/badge';
import { index } from '@/routes/barco';
import { Link } from '@inertiajs/vue3'
import { index as submissions } from '@/routes/barco/submissions'

defineProps<{
    period: { name: string } | null;
    results: {
        id: number;
        indicator: string;
        description: string | null;
        status: string;
        remarks: string | null;
        evidence_count: number;
        accepted_count: number;
        score: string | null;
        max_points: number;
    }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'BaRCO', href: index() }] },
});
</script>

<template>
    <Head title="BaRCO" />

    <Link :href="submissions()" class="text-sm underline">Monthly submissions →</Link>

    <div class="space-y-6 p-4">
        <div>
            <h1 class="text-xl font-semibold">
                Barangay Road Clearing Operations
            </h1>
            <p class="text-sm text-muted-foreground">
                {{ period ? period.name : 'No active assessment period.' }}
            </p>
        </div>

        <div v-if="period" class="overflow-hidden rounded-xl border">
            <div
                v-for="r in results"
                :key="r.id"
                class="flex items-start justify-between gap-4 border-b p-4 last:border-b-0"
            >
                <div class="space-y-1">
                    <p class="font-medium">{{ r.indicator }}</p>
                    <p v-if="r.description" class="text-sm text-muted-foreground">
                        {{ r.description }}
                    </p>
                    <p v-if="r.remarks" class="text-sm text-destructive">
                        {{ r.remarks }}
                    </p>
                </div>
                <div class="flex shrink-0 flex-col items-end gap-2">
                    <Badge variant="outline">{{ r.status }}</Badge>
                    <span class="text-sm font-semibold">
                        {{ r.score ?? '—' }} / {{ r.max_points }}
                    </span>
                    <span class="text-xs text-muted-foreground">
                        {{ r.accepted_count }}/{{ r.evidence_count }} MOVs accepted
                    </span>
                </div>
            </div>
        </div>
    </div>
</template>