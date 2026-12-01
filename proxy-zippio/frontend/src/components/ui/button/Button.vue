<script setup lang="ts">
import type { PrimitiveProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import type { ButtonVariants } from '.';
import { Primitive } from 'reka-ui';

interface Props extends PrimitiveProps {
  variant?: ButtonVariants['variant'];
  size?: ButtonVariants['size'];
  class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
  as: 'button',
  variant: 'primary',
  size: 'default',
});
</script>

<template>
  <Primitive
    data-slot="button"
    :data-variant="variant"
    :data-size="size"
    :as="as"
    :as-child="asChild"
    :class="['ui-button', props.class]"
  >
    <slot />
  </Primitive>
</template>

<style>
.ui-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: calc(var(--spacing) * 2);
  flex-shrink: 0;
  border: 1px solid;
  border-radius: var(--button-radius);
  font-size: var(--text-sm);
  line-height: var(--text-sm--line-height);
  font-weight: var(--font-weight-medium);
  text-decoration: none;
  white-space: nowrap;
  outline: none;
  transition: all 0.15s ease;
  cursor: pointer;
}

.ui-button:disabled {
  pointer-events: none;
  opacity: 0.5;
}

.ui-button:focus-visible {
  border-color: var(--ring);
  box-shadow: 0 0 0 3px color-mix(in srgb, var(--ring) 50%, transparent);
}

.ui-button[aria-invalid="true"] {
  border-color: var(--destructive);
  box-shadow: 0 0 0 3px color-mix(in srgb, var(--destructive) 20%, transparent);
}

.ui-button svg {
  pointer-events: none;
  flex-shrink: 0;
}
.ui-button svg:not([class*="size-"]) {
  width: 0.875rem;
  height: 0.875rem;
}

/* Variants */

.ui-button[data-variant="primary"] {
  border-color: var(--primary);
  background-color: var(--primary);
  color: var(--primary-foreground);
}
.ui-button[data-variant="primary"]:hover {
  border-color: var(--primary);
  background-color: color-mix(in srgb, var(--primary) 90%, transparent);
}

.ui-button[data-variant="primary-outline"] {
  border-color: var(--primary);
  background-color: transparent;
  color: var(--primary);
}
.ui-button[data-variant="primary-outline"]:hover {
  border-color: var(--primary);
  background-color: var(--primary);
  color: var(--primary-foreground);
}

.ui-button[data-variant="secondary"] {
  border-color: var(--secondary);
  background-color: var(--secondary);
  color: var(--secondary-foreground);
}
.ui-button[data-variant="secondary"]:hover {
  border-color: var(--secondary);
  background-color: color-mix(in srgb, var(--secondary) 90%, transparent);
}

.ui-button[data-variant="secondary-outline"] {
  border-color: var(--secondary);
  background-color: transparent;
  color: var(--secondary);
}
.ui-button[data-variant="secondary-outline"]:hover {
  border-color: var(--secondary);
  background-color: var(--secondary);
  color: var(--secondary-foreground);
}

.ui-button[data-variant="light"] {
  border-color: var(--light);
  background-color: var(--light);
  color: var(--light-foreground);
}
.ui-button[data-variant="light"]:hover {
  border-color: var(--light);
  background-color: color-mix(in srgb, var(--light) 90%, transparent);
}

.ui-button[data-variant="ghost"] {
  border-width: 0;
  background-color: transparent;
}

.ui-button[data-variant="link"] {
  gap: calc(var(--spacing) * 1);
  border-width: 0;
  text-decoration: underline;
  background-color: transparent;
  color: var(--primary);
}
.ui-button[data-variant="link"][data-size] {
  padding-inline: 0;
  height: auto;
}

/* Sizes */

.ui-button[data-size="default"] {
  padding-inline: calc(var(--spacing) * 4);
  height: calc(var(--button-height));
}
.ui-button[data-size="sm"] {
  padding-inline: calc(var(--spacing) * 3);
  width: calc(var(--button-height-sm));
  height: calc(var(--button-height-sm));
}
.ui-button[data-size="lg"] {
  padding-inline: calc(var(--spacing) * 6);
  width: calc(var(--button-height-sm));
  height: calc(var(--button-height-sm));
}

.ui-button[data-size="icon-sm"] {
  width: calc(var(--button-height-sm));
  height: calc(var(--button-height-sm));
}
.ui-button[data-size="icon"] {
  width: calc(var(--button-height));
  height: calc(var(--button-height));
}
.ui-button[data-size^="icon"] > svg {
  width: 1.25rem;
  height: 1.25rem;
  flex-shrink: 0;
}
</style>
