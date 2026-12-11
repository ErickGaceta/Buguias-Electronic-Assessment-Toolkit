<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from '@lucide/vue';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, store } from '@/routes/barco/validation';

const props = defineProps<{
    barangay: { id: number; name: string };
    period: string;
    max_points: number;
    types: { value: string; label: string }[];
    remarks: string | null;
    findings: { obstruction_type: string; location: string | null }[];
}>();

const form = useForm({
    remarks: props.remarks ?? '',
    findings: props.findings.map((f) => ({
        obstruction_type: f.obstruction_type,
        location: f.location ?? '',
    })),
});

const score = computed(() =>
    Math.max(
        0,
        props.max_points -
            new Set(form.findings.map((f) => f.obstruction_type)).size,
    ),
);

const addFinding = () =>
    form.findings.push({ obstruction_type: props.types[0].value, location: '' });

const submit = () => form.post(store.url(props.barangay.id), { preserveScroll: true });

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'BaRCO Validation', href: index() }],
    },
});
</script>

<template>
    <Head :title="`Inspect ${barangay.name}`" />

    <form class="max-w-2xl space-y-6 p-4" @submit.prevent="submit">
        <div>
            <h1 class="text-xl font-semibold">{{ barangay.name }}</h1>
            <p class="text-sm text-muted-foreground">{{ period }}</p>
        </div>

        <div class="rounded-xl border p-4">
            <p class="text-sm text-muted-foreground">On-Site Road Inspection score</p>
            <p class="text-3xl font-bold">{{ score }} / {{ max_points }}</p>
            <p class="text-xs text-muted-foreground">
                1 point deducted per type of obstruction found.
            </p>
        </div>

        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <Label>Obstructions found</Label>
                <Button type="button" variant="outline" size="sm" @click="addFinding">
                    <Plus /> Add
                </Button>
            </div>

            <p v-if="!form.findings.length" class="text-sm text-muted-foreground">
                None recorded. Roads are clear.
            </p>

            <div
                v-for="(f, i) in form.findings"
                :key="i"
                class="flex items-start gap-2"
            >
                <select
                    v-model="f.obstruction_type"
                    class="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                >
                    <option v-for="t in types" :key="t.value" :value="t.value">
                        {{ t.label }}
                    </option>
                </select>
                <Input v-model="f.location" placeholder="Location (street / purok)" />
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    @click="form.findings.splice(i, 1)"
                >
                    <Trash2 class="size-4" />
                </Button>
            </div>
            <InputError :message="form.errors.findings" />
        </div>

        <div class="grid gap-2">
            <Label for="remarks">Remarks</Label>
            <Input id="remarks" v-model="form.remarks" />
            <InputError :message="form.errors.remarks" />
        </div>

        <Button type="submit" :disabled="form.processing">Save inspection</Button>
    </form>
</template>