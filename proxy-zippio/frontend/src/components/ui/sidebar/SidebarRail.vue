<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { useSidebar } from './utils';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>();

const { toggleSidebar } = useSidebar();
</script>

<template>
  <button
    data-sidebar="rail"
    data-slot="sidebar-rail"
    aria-label="Toggle Sidebar"
    :tabindex="-1"
    title="Toggle Sidebar"
    :class="['ui-sidebar-rail', props.class]"
    @click="toggleSidebar"
  >
    <slot />
  </button>
</template>

<style>
.ui-sidebar-rail {
  position: absolute;
  top: 0;
  bottom: 0;
  display: none;
  padding: 0;
  width: 1rem;
  background: transparent;
  border: none;
  transform: translateX(-50%);
  transition: all 200ms linear;
  z-index: 20;
  cursor: pointer;
}
@media (min-width: 40rem) {
  .ui-sidebar-rail {
    display: flex;
  }
}
.ui-sidebar-rail::after {
  position: absolute;
  content: '';
  inset-block: 0;
  left: 50%;
  width: 2px;
}
.ui-sidebar-rail:hover::after {
  background: var(--sidebar-border);
}
.ui-sidebar-container[data-side="left"] ~ .ui-sidebar-rail {
  right: calc(var(--spacing) * -4);
  cursor: w-resize;
}
.ui-sidebar-container[data-side="right"] ~ .ui-sidebar-rail {
  left: 0;
  cursor: e-resize;
}
.ui-sidebar-container[data-side="left"][data-state="collapsed"] ~ .ui-sidebar-rail {
  cursor: e-resize;
}
.ui-sidebar-container[data-side="right"][data-state="collapsed"] ~ .ui-sidebar-rail {
  cursor: w-resize;
}
.ui-sidebar-container[data-collapsible="offcanvas"] ~ .ui-sidebar-rail {
  transform: translateX(0);
}
.ui-sidebar-container[data-collapsible="offcanvas"] ~ .ui-sidebar-rail:hover {
  background: var(--sidebar);
}
.ui-sidebar-container[data-collapsible="offcanvas"] ~ .ui-sidebar-rail::after {
  left: 100%;
}
.ui-sidebar-container[data-side="left"][data-collapsible="offcanvas"] ~ .ui-sidebar-rail {
  right: calc(var(--spacing) * -2);
}
.ui-sidebar-container[data-side="right"][data-collapsible="offcanvas"] ~ .ui-sidebar-rail {
  left: calc(var(--spacing) * -2);
}
</style>
