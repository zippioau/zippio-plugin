<script setup lang="ts">
import type { AvatarImageProps } from 'reka-ui';
import { AvatarImage } from 'reka-ui';

const props = defineProps<AvatarImageProps>();
</script>

<template>
  <AvatarImage
    data-slot="avatar-image"
    v-bind="props"
    class="ui-avatar__image"
  >
    <slot />
  </AvatarImage>
</template>

<style>
.ui-avatar__image {
  width: 100%;
  height: 100%;
  aspect-ratio: 1 / 1;
}
</style>
