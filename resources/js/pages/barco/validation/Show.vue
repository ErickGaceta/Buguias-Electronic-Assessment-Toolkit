<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from '@lucide/vue';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    index,
    participation as saveParticipation,
    scores as saveScores,
    store,
} from '@/routes/barco/validation';

type Indicator = {
    id: number;
    name: string;
    description: string | null;
    scoring_method: string;
    max_points: number;
    score: number | null;
    status: string;
    remarks: string | null;
    evidence: { id: number; name: string; review_status: string }[];
};
type Component = {
    key: string;
    numeral: string;
    title: string;
    max_points: number;
    score: number;
    indicators: Indicator[];
};

const props = defineProps<{
    barangay: { id: number; name: string };
    period: string;
    summary: {
        components: Component[];
        total: number;
        max: number;
        participation: {
            year: number;
            month: number;
            label: string;
            total_officials: number;
            participants: number;
        }[];
    };
    types: { value: string; label: string }[];
    remarks: string | null;
    findings: { obstruction_type: string; location: string | null }[];
}>();

/* ---- I. On-site inspection ---- */
const inspection = useForm({
    remarks: props.remarks ?? '',
    findings: props.findings.map((f) => ({
        obstruction_type: f.obstruction_type,
        location: f.location ?? '',
    })),
});

const roadMax = computed(
    () =>
        props.summary.components.find((c) => c.key === 'road_clearing')
            ?.max_points ?? 0,
);
const roadScore = computed(() =>
    Math.max(
        0,
        roadMax.value -
            new Set(inspection.findings.map((f) => f.obstruction_type)).size,
    ),
);

const addFinding = () =>
    inspection.findings.push({
        obstruction_type: props.types[0].value,
        location: '',
    });

const saveInspection = () =>
    inspection.post(store.url(props.barangay.id), { preserveScroll: true });

/* ---- II & III. Manual indicators ---- */
const manual = props.summary.components
    .flatMap((c) => c.indicators)
    .filter((i) => i.scoring_method === 'manual');

const scoreForm = useForm({
    scores: manual.map((i) => ({
        result_id: i.id,
        score: (i.score ?? '') as number | string,
        remarks: i.remarks ?? '',
    })),
});

const rowIndex = (id: number) =>
    scoreForm.scores.findIndex((s) => s.result_id === id);

const submitScores = () =>
    scoreForm.post(saveScores.url(props.barangay.id), { preserveScroll: true });

/* ---- IV. Leadership / participation ---- */
const partForm = useForm({
    months: props.summary.participation.map((m) => ({ ...m })),
});

const monthScore = (m: { total_officials: number; participants: number }) => {
    const a = Number(m.total_officials) || 0;
    const b = Number(m.participants) || 0;

    return a > 0 ? Math.min(b, a) / a * 20 : 0;
};

const leadershipScore = computed(
    () =>
        Math.round(
            (partForm.months.reduce((s, m) => s + monthScore(m), 0) / 3) * 100,
        ) / 100,
);

const submitParticipation = () =>
    partForm.post(saveParticipation.url(props.barangay.id), {
        preserveScroll: true,
    });

/* ---- V. Overall ---- */
const componentScore = (c: Component) => {
    if (c.key === 'road_clearing') return roadScore.value;
    if (c.key === 'leadership') return leadershipScore.value;

    return c.score;
};

const overall = computed(
    () =>
        Math.round(
            props.summary.components.reduce(
                (s, c) => s + componentScore(c),
                0,
            ) * 100,
        ) / 100,
);

defineOptions({
    layout: { breadcrumbs: [{ title: 'BaRCO Validation', href: index() }] },
});
</script>

<template>
    <Head :title="`Validate ${barangay.name}`" />

    <div class="max-w-3xl space-y-6 p-4">
        <div>
            <h1 class="text-xl font-semibold">{{ barangay.name }}</h1>
            <p class="text-sm text-muted-foreground">
                BaRCO Validation and Assessment (Annex E) · {{ period }}
            </p>
        </div>

        <section
            v-for="c in summary.components"
            :key="c.key"
            class="space-y-4 rounded-xl border p-4"
        >
            <header class="flex items-start justify-between gap-4">
                <h2 class="font-semibold">{{ c.numeral }}. {{ c.title }}</h2>
                <Badge variant="outline" class="shrink-0">
                    {{ componentScore(c) }} / {{ c.max_points }}
                </Badge>
            </header>

            <!-- I. On-site inspection -->
            <form
                v-if="c.key === 'road_clearing'"
                class="space-y-4"
                @submit.prevent="saveInspection"
            >
                <p class="text-xs text-muted-foreground">
                    1 point deducted per type of obstruction found.
                </p>

                <div class="flex items-center justify-between">
                    <Label>Type/s of obstruction</Label>
                    <Button type="button" variant="outline" size="sm" @click="addFinding">
                        <Plus /> Add
                    </Button>
                </div>

                <p v-if="!inspection.findings.length" class="text-sm text-muted-foreground">
                    None recorded. Roads are clear.
                </p>

                <div
                    v-for="(f, i) in inspection.findings"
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
                        @click="inspection.findings.splice(i, 1)"
                    >
                        <Trash2 class="size-4" />
                    </Button>
                </div>
                <InputError :message="inspection.errors.findings" />

                <div class="grid gap-2">
                    <Label for="remarks">Remarks</Label>
                    <Input id="remarks" v-model="inspection.remarks" />
                    <InputError :message="inspection.errors.remarks" />
                </div>

                <Button type="submit" :disabled="inspection.processing">
                    Save inspection
                </Button>
            </form>

            <!-- IV. Leadership / participation -->
            <form
                v-else-if="c.key === 'leadership'"
                class="space-y-4"
                @submit.prevent="submitParticipation"
            >
                <p class="text-xs text-muted-foreground">
                    Monthly score = (b ÷ a) × 20. Total = (Month 1 + Month 2 + Month 3) ÷ 3.
                    (a) = total BO, BSKO and Tanods (Annex C-1, Table 1);
                    (b) = BO, BSKO and Tanods who joined the monthly BaRCO.
                </p>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="text-left text-xs text-muted-foreground">
                            <tr>
                                <th class="pb-2">Month</th>
                                <th class="pb-2">Total (a)</th>
                                <th class="pb-2">Participated (b)</th>
                                <th class="pb-2 text-right">Score</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(m, i) in partForm.months" :key="m.label">
                                <td class="py-1 pr-2">{{ m.label }}</td>
                                <td class="py-1 pr-2">
                                    <Input v-model="m.total_officials" type="number" min="0" class="w-24" />
                                </td>
                                <td class="py-1 pr-2">
                                    <Input v-model="m.participants" type="number" min="0" class="w-24" />
                                    <InputError
                                        :message="partForm.errors[`months.${i}.participants` as keyof typeof partForm.errors]"
                                    />
                                </td>
                                <td class="py-1 text-right font-medium">
                                    {{ monthScore(m).toFixed(2) }}
                                </td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="border-t">
                                <td colspan="3" class="pt-2 font-medium">Total ÷ 3</td>
                                <td class="pt-2 text-right font-semibold">
                                    {{ leadershipScore.toFixed(2) }} / {{ c.max_points }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <Button type="submit" :disabled="partForm.processing">
                    Save participation
                </Button>
            </form>

            <!-- II & III. Indicators -->
            <template v-else>
                <div
                    v-for="ind in c.indicators"
                    :key="ind.id"
                    class="space-y-3 border-t pt-4 first:border-t-0 first:pt-0"
                >
                    <div class="flex items-start justify-between gap-4">
                        <div class="space-y-1">
                            <p class="font-medium">{{ ind.name }}</p>
                            <p v-if="ind.description" class="text-sm text-muted-foreground">
                                {{ ind.description }}
                            </p>
                        </div>
                        <span class="shrink-0 text-sm font-semibold">
                            {{ ind.score ?? '—' }} / {{ ind.max_points }}
                        </span>
                    </div>

                    <ul v-if="ind.evidence.length" class="divide-y rounded-lg border text-sm">
                        <li
                            v-for="e in ind.evidence"
                            :key="e.id"
                            class="flex items-center justify-between p-2"
                        >
                            {{ e.name }}
                            <Badge variant="outline">{{ e.review_status }}</Badge>
                        </li>
                    </ul>
                    <p v-else-if="ind.scoring_method === 'manual'" class="text-xs text-muted-foreground">
                        No MOVs uploaded by the barangay.
                    </p>

                    <p v-if="ind.scoring_method !== 'manual'" class="text-xs text-muted-foreground">
                        Computed automatically from the barangay's monthly submissions.
                    </p>

                    <div
                        v-else-if="rowIndex(ind.id) >= 0"
                        class="grid gap-2 sm:grid-cols-[8rem_1fr]"
                    >
                        <div class="grid gap-1">
                            <Input
                                v-model="scoreForm.scores[rowIndex(ind.id)].score"
                                type="number"
                                min="0"
                                :max="ind.max_points"
                                step="0.5"
                                :placeholder="`0 – ${ind.max_points}`"
                            />
                            <InputError
                                :message="scoreForm.errors[`scores.${rowIndex(ind.id)}.score` as keyof typeof scoreForm.errors]"
                            />
                        </div>
                        <Input
                            v-model="scoreForm.scores[rowIndex(ind.id)].remarks"
                            placeholder="Remarks (visible to the barangay)"
                        />
                    </div>
                </div>
            </template>
        </section>

        <div v-if="manual.length" class="flex justify-end">
            <Button :disabled="scoreForm.processing" @click="submitScores">
                Save scores (II – III)
            </Button>
        </div>

        <!-- V. Overall -->
        <section class="space-y-3 rounded-xl border bg-muted/30 p-4">
            <h2 class="font-semibold">V. Overall Score/Performance</h2>
            <div
                v-for="c in summary.components"
                :key="c.key"
                class="flex justify-between text-sm"
            >
                <span>{{ c.numeral }}</span>
                <span>{{ componentScore(c) }} / {{ c.max_points }}</span>
            </div>
            <div class="flex items-end justify-between border-t pt-3">
                <span class="text-sm text-muted-foreground">I + II + III + IV</span>
                <span class="text-3xl font-bold">{{ overall }} / {{ summary.max }}</span>
            </div>
        </section>
    </div>
</template>