<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { submit } from '@/routes/barco/submissions';
import { destroy } from '@/routes/barco/submissions/evidence';
import { store } from '@/routes/barco/submissions';

const props = defineProps<{
    month: {
        year: number;
        month: number;
        label: string;
        due: string;
        status: string;
        submitted_at: string | null;
        evidence: { id: number; name: string; filename: string }[];
    };
}>();

const form = useForm<{ evidence_name: string; file: File | null }>({
    evidence_name: '',
    file: null,
});

const locked = props.month.status === 'submitted';
const params = { year: props.month.year, month: props.month.month };

const upload = () =>
    form.post(store.url(params), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => form.reset(),
    });

const finalize = () =>
    router.post(submit.url(params), {}, { preserveScroll: true });

const remove = (id: number) =>
    router.delete(destroy.url(id), { preserveScroll: true });
</script>

<template>
    <div class="space-y-4 rounded-xl border p-4">
        <div class="flex items-start justify-between">
            <div>
                <h2 class="font-semibold">{{ month.label }}</h2>
                <p class="text-xs text-muted-foreground">
                    Due {{ month.due }}
                </p>
            </div>
            <Badge :variant="locked ? 'default' : 'outline'">
                {{ locked ? 'Submitted' : 'Draft' }}
            </Badge>
        </div>

        <ul v-if="month.evidence.length" class="divide-y rounded-lg border">
            <li
                v-for="e in month.evidence"
                :key="e.id"
                class="flex items-center justify-between p-3 text-sm"
            >
                <span>
                    {{ e.name }}
                    <span class="text-xs text-muted-foreground">
                        ({{ e.filename }})
                    </span>
                </span>
                <Button
                    v-if="!locked"
                    variant="ghost"
                    size="icon"
                    @click="remove(e.id)"
                >
                    <Trash2 class="size-4" />
                </Button>
            </li>
        </ul>

        <form
            v-if="!locked"
            class="space-y-3"
            @submit.prevent="upload"
        >
            <Input v-model="form.evidence_name" placeholder="Document name (e.g. Annex C)" />
            <InputError :message="form.errors.evidence_name" />
            <input
                type="file"
                accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                class="block w-full text-sm"
                @input="form.file = ($event.target as HTMLInputElement).files?.[0] ?? null"
            />
            <InputError :message="form.errors.file" />
            <div class="flex gap-2">
                <Button type="submit" variant="outline" :disabled="form.processing || !form.file">
                    Upload
                </Button>
                <Button
                    type="button"
                    :disabled="!month.evidence.length"
                    @click="finalize"
                >
                    Submit report
                </Button>
            </div>
            <InputError :message="($page.props.errors as Record<string, string>)?.submit" />
        </form>
    </div>
</template>