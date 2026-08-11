<script setup>
import { computed } from 'vue';
import { Button } from '@/Components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/Components/ui/dialog';
import { Loader2, TriangleAlert } from '@lucide/vue';

const props = defineProps({
    open: {
        type: Boolean,
        default: false,
    },
    title: {
        type: String,
        required: true,
    },
    description: {
        type: String,
        default: '',
    },
    confirmLabel: {
        type: String,
        default: 'Confirm',
    },
    cancelLabel: {
        type: String,
        default: 'Cancel',
    },
    variant: {
        type: String,
        default: 'default',
    },
    loading: {
        type: Boolean,
        default: false,
    },
    confirmIcon: {
        type: [Object, Function],
        default: null,
    },
});

const emit = defineEmits(['update:open', 'confirm', 'cancel']);

const isDanger = computed(() => props.variant === 'danger');

const iconClasses = computed(() =>
    isDanger.value
        ? 'bg-destructive/10 text-destructive'
        : 'bg-primary/10 text-primary',
);

const handleCancel = () => {
    emit('cancel');
    emit('update:open', false);
};

const handleConfirm = () => {
    emit('confirm');
};
</script>

<template>
    <Dialog :open="open" @update:open="(value) => emit('update:open', value)">
        <DialogContent
            class="sm:max-w-md"
            :show-close-button="!loading"
            :disable-outside-pointer-events="loading"
            @escape-key-down="loading && $event.preventDefault()"
        >
            <!-- Prominent icon area -->
            <div class="flex justify-center">
                <div
                    class="flex size-10 items-center justify-center rounded-full"
                    :class="iconClasses"
                >
                    <TriangleAlert class="size-5" />
                </div>
            </div>

            <DialogHeader>
                <DialogTitle>{{ title }}</DialogTitle>
                <DialogDescription v-if="description">
                    {{ description }}
                </DialogDescription>
            </DialogHeader>

            <DialogFooter>
                <Button
                    variant="outline"
                    :disabled="loading"
                    @click="handleCancel"
                >
                    {{ cancelLabel }}
                </Button>
                <Button
                    :variant="isDanger ? 'destructive' : 'default'"
                    :disabled="loading"
                    @click="handleConfirm"
                >
                    <Loader2 v-if="loading" class="animate-spin" />
                    <component :is="confirmIcon" v-else-if="confirmIcon" />
                    {{ confirmLabel }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
