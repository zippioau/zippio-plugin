<script setup lang="ts">
import type { SidebarProps } from '.';
import { Sheet, SheetContent } from '@/components/ui/sheet'
import { SIDEBAR_WIDTH_MOBILE, useSidebar } from './utils';

defineOptions({
  inheritAttrs: false,
});

const props = withDefaults(defineProps<SidebarProps>(), {
  side: 'left',
  variant: 'sidebar',
  collapsible: 'offcanvas',
});

const { isMobile, state, openMobile, setOpenMobile } = useSidebar();
</script>

<template>
  <div
    v-if="collapsible === 'none'"
    v-bind="$attrs"
    data-slot="sidebar"
    :class="['ui-sidebar', props.class]"
  >
    <slot />
  </div>

  <Sheet v-else-if="isMobile" :open="openMobile" v-bind="$attrs" @update:open="setOpenMobile">
    <SheetContent
      data-sidebar="sidebar"
      data-slot="sidebar"
      data-mobile="true"
      :side="side"
      class="ui-sidebar ui-sidebar--mobile"
      :style="{
        '--sidebar-width': SIDEBAR_WIDTH_MOBILE,
      }"
    >
      <slot />
    </SheetContent>
  </Sheet>

  <div
    v-else
    class="ui-sidebar-container"
    data-slot="sidebar"
    :data-state="state"
    :data-collapsible="state === 'collapsed' ? collapsible : ''"
    :data-variant="variant"
    :data-side="side"
  >
    <!-- This is what handles the sidebar gap on desktop  -->
    <div class="ui-sidebar-container__gap" />
    <div
      v-bind="$attrs"
      data-sidebar="sidebar"
      :class="[
        'ui-sidebar ui-sidebar--fixed',
        side === 'left' ? 'ui-sidebar--left' : 'ui-sidebar--right',
        props.class,
      ]"
    >
      <slot />
    </div>
  </div>
</template>

<style>
.ui-sidebar {
  display: flex;
  flex-direction: column;
  width: var(--sidebar-width);
  height: 100%;
  background: var(--sidebar);
  color: var(--sidebar-foreground);
}

.ui-sidebar.ui-sidebar--mobile {
  padding-top: var(--header-height);
}

.ui-sidebar-container {
  display: none;
  background: var(--sidebar);
  color: var(--sidebar-foreground);
}
@media (min-width: 48rem) {
  .ui-sidebar-container {
    display: block;
  }
}

.ui-sidebar-container__gap {
  position: relative;
  width: var(--sidebar-width);
  background: transparent;
  transition: width 200ms linear;
}
.ui-sidebar-container[data-collapsible="offcanvas"] .ui-sidebar-container__gap {
  width: 0;
}
.ui-sidebar-container[data-side="right"] .ui-sidebar-container__gap {
  transform: rotate(180deg);
}
.ui-sidebar-container[data-variant="floating"][data-collapsible="icon"] .ui-sidebar-container__gap,
.ui-sidebar-container[data-variant="inset"][data-collapsible="icon"] .ui-sidebar-container__gap {
  width: calc(var(--sidebar-width-icon) + 1rem);
}
.ui-sidebar-container:not([data-variant="floating"]):not([data-variant="inset"])[data-collapsible="icon"] .ui-sidebar-container__gap {
  width: var(--sidebar-width-icon);
}

.ui-sidebar.ui-sidebar--fixed {
  position: fixed;
  top: 0;
  bottom: 0;
  display: none;
  height: 100svh;
  transition: left 200ms linear, right 200ms linear, width 200ms linear;
  z-index: 10;
}
@media (min-width: 48rem) {
  .ui-sidebar.ui-sidebar--fixed {
    display: flex;
  }
}
.ui-sidebar.ui-sidebar--left {
  left: 0;
}
.ui-sidebar.ui-sidebar--right {
  right: 0;
}
.ui-sidebar-container[data-collapsible="offcanvas"] .ui-sidebar.ui-sidebar--left {
  left: calc(var(--sidebar-width) * -1);
}
.ui-sidebar-container[data-collapsible="offcanvas"] .ui-sidebar.ui-sidebar--right {
  right: calc(var(--sidebar-width) * -1);
}
.ui-sidebar-container[data-variant="floating"] .ui-sidebar.ui-sidebar--fixed,
.ui-sidebar-container[data-variant="inset"] .ui-sidebar.ui-sidebar--fixed {
  padding: calc(var(--spacing) * 2);
}
.ui-sidebar-container[data-variant="floating"][data-collapsible="icon"] .ui-sidebar.ui-sidebar--fixed,
.ui-sidebar-container[data-variant="inset"][data-collapsible="icon"] .ui-sidebar.ui-sidebar--fixed {
  width: calc(var(--sidebar-width-icon) + 1rem + 2px);
}
.ui-sidebar-container:not([data-variant="floating"]):not([data-variant="inset"])[data-collapsible="icon"] .ui-sidebar.ui-sidebar--fixed {
  width: var(--sidebar-width-icon);
}

.ui-sidebar-container[data-variant="floating"] .ui-sidebar.ui-sidebar--fixed {
  border: 1px solid var(--sidebar-border);
  border-radius: var(--radius-lg);
  box-shadow: var(--shadow-xs);
}
</style>
