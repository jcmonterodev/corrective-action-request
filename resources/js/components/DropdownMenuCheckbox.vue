<script setup lang="ts">
import { computed } from 'vue';

// Props & logic
interface PermissionGroup {
    key: string;
    name: string;
}

interface Props {
    group: PermissionGroup;
    permissions: string[];
    setPermissions: (newPermissions: string[]) => void;
}

const props = defineProps<Props>();

const actions = ['Create', 'Update', 'View', 'Delete'];

const allValues = computed(() =>
    actions.map((action) => `${action.toLowerCase()}${props.group.key}`),
);

const allSelected = computed({
    get: () => allValues.value.every((v) => props.permissions.includes(v)),
    set: (value: boolean) => {
        if (value) {
            props.setPermissions(
                Array.from(new Set([...props.permissions, ...allValues.value])),
            );
        } else {
            props.setPermissions(
                props.permissions.filter((v) => !allValues.value.includes(v)),
            );
        }
    },
});

const togglePermission = (action: string) => {
    const value = `${action.toLowerCase()}${props.group.key}`;
    if (props.permissions.includes(value)) {
        props.setPermissions(props.permissions.filter((v) => v !== value));
    } else {
        props.setPermissions([...props.permissions, value]);
    }
};

const isChecked = (action: string) => {
    return props.permissions.includes(
        `${action.toLowerCase()}${props.group.key}`,
    );
};
</script>

<template>
    <Separator class="mb-2" />
    <div class="mb-4 grid grid-cols-4 items-center gap-4">
        <!-- Label -->
        <div class="col-span-2 font-semibold text-[14px]">{{ props.group.name }}</div>

        <!-- ShadCN Dropdown -->
        <div class="col-span-2">
            <DropdownMenu>
                <DropdownMenuTrigger as-child>
                    <Button variant="outline" class="w-full justify-between">
                        Select Permissions
                        <ChevronDown class="ml-2 h-4 w-4" />
                    </Button>
                </DropdownMenuTrigger>

                <DropdownMenuContent class="w-60" align="start">
                    <!-- Select All -->
                    <DropdownMenuItem class="cursor-pointer p-0">
                        <div
                            class="flex w-full items-center gap-2 p-[8px]"
                            @click.stop="allSelected = !allSelected"
                        >
                            <div
                                class="flex h-4 w-4 items-center justify-center rounded border transition-colors"
                                :class="
                                    allSelected
                                        ? 'border-primary bg-primary'
                                        : 'border-input'
                                "
                            >
                                <Check
                                    v-if="allSelected"
                                    class="h-3 w-3 text-primary-foreground"
                                />
                            </div>
                            <span class="font-semibold">Select All</span>
                        </div>
                    </DropdownMenuItem>

                    <DropdownMenuSeparator />

                    <!-- Individual actions -->
                    <DropdownMenuItem
                        v-for="action in actions"
                        :key="`${action.toLowerCase()}${props.group.key}`"
                        class="cursor-pointer p-0"
                    >
                        <div
                            class="flex w-full items-center gap-2 pl-[8px] pr-[8px] pb-[6px] pt-[6px]"
                            @click.stop="togglePermission(action)"
                        >
                            <div
                                class="flex h-4 w-4 items-center justify-center rounded border transition-colors"
                                :class="
                                    isChecked(action)
                                        ? 'border-primary bg-primary'
                                        : 'border-input'
                                "
                            >
                                <Check
                                    v-if="isChecked(action)"
                                    class="h-3 w-3 text-primary-foreground"
                                />
                            </div>
                            {{ action }}
                        </div>
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </div>
    </div>
</template>
