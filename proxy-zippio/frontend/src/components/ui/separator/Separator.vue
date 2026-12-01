<script setup lang="ts">
import type { SeparatorProps } from "reka-ui"
import type { HTMLAttributes } from "vue"
import { reactiveOmit } from "@vueuse/core"
import { Separator } from "reka-ui"

const props = withDefaults(defineProps<
  SeparatorProps & { class?: HTMLAttributes["class"] }
>(), {
  orientation: "horizontal",
  decorative: true,
})

const delegatedProps = reactiveOmit(props, "class")
</script>

<template>
  <Separator
    data-slot="separator-root"
    v-bind="delegatedProps"
    :class="['ui-separator', props.class]"
  />
</template>

<style>
.ui-separator {
  flex-shrink: 0;
  background-color: var(--border);
}

.ui-separator[data-orientation="horizontal"] {
  width: 100%;
  height: 1px;
}

.ui-separator[data-orientation="vertical"] {
  width: 1px;
  height: 100%;
}
</style>
