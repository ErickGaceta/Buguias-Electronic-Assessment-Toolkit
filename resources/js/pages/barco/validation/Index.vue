<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Badge } from '@/components/ui/badge';
import { index, show } from '@/routes/barco/validation';

defineProps<{
    period: string;
    barangays: { id: number; name: string; inspected_at: string | null }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'BaRCO Validation', href: index() }],
    },
});
</script>

<template>
    <Head title="BaRCO Validation" />

    <div class="space-y-6 p-4">
        <div>
            <h1 class="text-xl font-semibold">On-Site Road Inspection</h1>
            <p class="text-sm text-muted-foreground">{{ period }}</p>
        </div>

        <div class="overflow-hidden rounded-xl border">
            <Link
                v-for="b in barangays"
                :key="b.id"
                :href="show(b.id)"
                class="flex items-center justify-between border-b p-4 last:border-b-0 hover:bg-muted/50"
            >
                <span class="font-medium">{{ b.name }}</span>
                <Badge :variant="b.inspected_at ? 'default' : 'outline'">
                    {{ b.inspected_at ? 'Inspected' : 'Pending' }}
                </Badge>
            </Link>
        </div>
    </div>
</template>