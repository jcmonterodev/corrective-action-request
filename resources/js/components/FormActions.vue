<script setup lang="ts">
import { computed } from 'vue';

import { Button } from '@/components/ui/button';

const props = defineProps<{
    form: { processing: boolean; name?: string };
    mode: 'create' | 'edit';
    goBack: () => void;
    discarding: boolean;
    hasChanges: boolean;
    name?: string;
}>();
const entityName = computed(() => {
    return props.name || props.form.name;
});
</script>

<template>
    <div class="flex items-center gap-3 justify-between w-full pt-3 pr-3 pl-2">

        <div class="flex items-center gap-2">
            <template v-if="hasChanges && mode !== 'create'">
                <AlertDialog>
                    <AlertDialogTrigger as-child>
                        <Button type="button" variant="ghost" size="icon">
                            <ArrowLeft class="w-5 h-5" />
                        </Button>
                    </AlertDialogTrigger>
                    <AlertDialogContent>
                        <AlertDialogHeader>
                            <AlertDialogTitle>Discard unsaved changes?</AlertDialogTitle>
                            <AlertDialogDescription>
                                Any changes to
                                <span class="font-bold text-black dark:text-white">
                                    {{ entityName || 'this page details' }}
                                </span> will be lost.
                            </AlertDialogDescription>
                        </AlertDialogHeader>
                        <AlertDialogFooter>
                            <AlertDialogCancel>No, Cancel</AlertDialogCancel>
                            <AlertDialogAction @click="goBack" :disabled="discarding"
                                class="bg-emerald-600 text-white hover:bg-emerald-700">
                                <Spinner v-if="discarding" class="animate-spin" />
                                <span>{{ discarding ? 'Discarding…' : 'Yes, Discard Changes' }}</span>
                            </AlertDialogAction>
                        </AlertDialogFooter>
                    </AlertDialogContent>
                </AlertDialog>
            </template>

            <template v-else>
                <Button type="button" variant="ghost" size="icon" @click="goBack">
                    <ArrowLeft class="w-5 h-5" />
                </Button>
            </template>

            <h1 class="text-lg font-semibold">
                {{ entityName && mode !== 'create' ? entityName : props.name }}
            </h1>
        </div>

        <Button type="submit" :disabled="form.processing" class="flex items-center gap-2" variant="custom">
            <Spinner v-if="form.processing" class="animate-spin" />
            <span class="flex items-center gap-1.5">
                <template v-if="mode === 'create'">
                    <CirclePlus v-if="!form.processing" :stroke-width="2.25" /> Create
                </template>
                <template v-else>
                    <Pencil v-if="!form.processing" :stroke-width="2.25" /> Update
                </template>
            </span>
        </Button>
    </div>
</template>
