<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { computed } from 'vue';
import SvgIcon from '@jamescoyle/vue-icon';
import { mdiWeatherNight, mdiWeatherSunny } from '@mdi/js';
import { Button } from '@/components/ui/button';
import { useRootStore } from '@/stores/root';

const props = defineProps<{
  class?: HTMLAttributes['class'];
}>();

const rootStore = useRootStore();

const isDark = computed(() => rootStore.isDark);

const toggleTheme = () => {
  rootStore.toggleTheme();
};
</script>

<template>
  <Button
    variant="ghost"
    size="icon-sm"
    :class="props.class"
    :aria-label="isDark ? 'Enable light theme' : 'Enable dark theme'"
    @click="toggleTheme"
  >
    <SvgIcon type="mdi" :path="isDark ? mdiWeatherSunny : mdiWeatherNight" />
  </Button>
</template>
