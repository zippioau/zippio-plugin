<script setup lang="ts">
import { SidebarInset, SidebarProvider } from '@/components/ui/sidebar';
import AppHeader from '@/components/AppHeader.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import PageLoader from '@/components/PageLoader.vue';
</script>

<template>
  <PageLoader />
  <div class="main-layout">
    <SidebarProvider class="sidebar-wrapper">
      <AppHeader />

      <div class="main-layout__body">
        <AppSidebar />

        <SidebarInset class="main-layout__sidebar-inset">
          <RouterView />
        </SidebarInset>
      </div>
    </SidebarProvider>
  </div>
</template>

<style scoped>
.main-layout {
  display: flex;
  flex-direction: column;
  min-height: inherit;
}
.main-layout__body {
  display: flex;
  flex: 1 1 auto;
  width: 100%;
  min-height: 0;
}
.main-layout__sidebar-inset {
  display: flex;
  flex: 1 1 0%;
  flex-direction: column;
  padding: calc(var(--spacing) * 5) calc(var(--spacing) * 3);
  min-height: 0;
}
@media (min-width: 96rem) {
  .main-layout__sidebar-inset {
    padding-inline: 3.125rem;
  }
}
</style>
