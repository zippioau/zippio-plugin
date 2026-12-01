<script setup lang="ts">
import type { TabsTriggerProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import { TabsTrigger, useForwardProps } from 'reka-ui';

const props = defineProps<TabsTriggerProps & { class?: HTMLAttributes['class'] }>();

const delegatedProps = reactiveOmit(props, 'class');

const forwardedProps = useForwardProps(delegatedProps);
</script>

<template>
  <TabsTrigger
    data-slot="tabs-trigger"
    class="ui-tabs-trigger"
    :class="props.class"
    v-bind="forwardedProps"
  >
    <slot />
  </TabsTrigger>
</template>

<style scoped>
.ui-tabs-trigger {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: calc(var(--spacing) * 2);
  flex: 1 1 0%;
  height: 2.375rem;
  margin-bottom: -1px;
  padding: calc(var(--spacing) * 2) calc(var(--spacing) * 4);
  border-bottom: 1px solid transparent;
  font-size: var(--text-sm);
  line-height: var(--text-sm--line-height);
  font-weight: var(--font-weight-semibold);
  white-space: nowrap;
  color: var(--tabs-trigger-foreground);
  transition-property: border-color, color;
  transition-duration: 0.15s;
}
.ui-tabs-trigger:focus-visible {
  outline: none;
}

.ui-tabs-trigger:disabled {
  pointer-events: none;
  opacity: 0.5;
}
.ui-tabs-trigger:not(:disabled) {
  cursor: pointer;
}

.ui-tabs-trigger[data-state="active"] {
  border-color: var(--tabs-trigger-active-border);
  color: var(--tabs-trigger-active-foreground);
}

.ui-tabs-trigger :deep(svg) {
  pointer-events: none;
  flex-shrink: 0;
}

.ui-tabs-trigger :deep(svg:not([class*="ui-icon--size"])) {
  width: 1rem;
  height: 1rem;
}
</style>
