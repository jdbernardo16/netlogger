<script setup>
import { Primitive } from "reka-ui";
import { cn } from "@/lib/utils";
import { buttonVariants } from ".";

const props = defineProps({
    variant: { type: null, required: false },
    size: { type: null, required: false },
    type: { type: String, required: false, default: "button" },
    class: {
        type: [Boolean, null, String, Object, Array],
        required: false,
        skipCheck: true,
    },
    asChild: { type: Boolean, required: false },
    as: { type: null, required: false, default: "button" },
});
</script>

<template>
    <Primitive
        data-slot="button"
        :data-variant="variant"
        :data-size="size"
        :type="type"
        :as="as"
        :as-child="asChild"
        :class="cn(buttonVariants({ variant, size }), props.class)"
        class="cursor-pointer"
    >
        <slot />
    </Primitive>
</template>
