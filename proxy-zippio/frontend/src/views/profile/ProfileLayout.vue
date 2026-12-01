<script setup lang="ts">
import { onMounted, ref, watch } from 'vue';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useProfileMenuItems } from '@/composables/profile/useProfileMenuItems';
import { useRootStore } from '@/stores/root';
import ProfileMain from '@/views/profile/ProfileMain.vue';
import ProfileSecurity from '@/views/profile/ProfileSecurity.vue';

const rootStore = useRootStore();
rootStore.initPage();

const { visibleItems } = useProfileMenuItems();

const activeTab = ref('main');

watch(
  visibleItems,
  (items) => {
    if (!items.length) {
      return;
    }

    if (!items.some(item => item.value === activeTab.value)) {
      activeTab.value = items[0].value;
    }
  },
  { immediate: true },
);

onMounted(() => {
  if (visibleItems.value.length === 1 && visibleItems.value[0].value === 'security') {
    rootStore.hidePageLoader();
  }
});
</script>

<template>
  <div class="page">
    <div class="page-header">
      <h1 class="page-title">Profile</h1>
    </div>

    <Card class="grow">
      <Tabs v-model="activeTab" class="profile-layout__tabs">
        <CardHeader v-if="visibleItems.length > 1">
          <TabsList aria-label="Profile sections">
            <TabsTrigger
              v-for="item in visibleItems"
              :key="item.value"
              :value="item.value"
            >
              {{ item.title }}
            </TabsTrigger>
          </TabsList>
        </CardHeader>
        <CardContent>
          <TabsContent
            v-for="item in visibleItems"
            :key="item.value"
            :value="item.value"
          >
            <ProfileMain v-if="item.value === 'main'" />
            <ProfileSecurity v-else-if="item.value === 'security'" />
          </TabsContent>
        </CardContent>
      </Tabs>
    </Card>
  </div>
</template>
