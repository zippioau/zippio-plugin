<script setup lang="ts">
import { ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import ziaSettingsService from '@/services/zia-settings.service';
import type { ZiaKnowledgePack } from '@/types/zia-settings.types';
import { getApiErrorMessage } from '@/utils/error.utils';

const props = withDefaults(defineProps<{
  initialPacks?: ZiaKnowledgePack[];
}>(), {
  initialPacks: () => [],
});

const emit = defineEmits<{
  (e: 'packs-updated'): void;
}>();

const packs = ref<ZiaKnowledgePack[]>([...props.initialPacks]);
const packBusyId = ref<number | null>(null);
const packError = ref<string | null>(null);

watch(() => props.initialPacks, (value) => {
  packs.value = [...value];
});

const savePack = async (pack: ZiaKnowledgePack) => {
  packBusyId.value = pack.id;
  packError.value = null;
  try {
    await ziaSettingsService.updateKnowledgePack(pack.id, {
      body: pack.body,
      is_fallback: pack.is_fallback,
      plugin_version: pack.is_fallback ? null : pack.plugin_version,
    });
    emit('packs-updated');
  } catch (error) {
    packError.value = getApiErrorMessage(error, 'Failed to save knowledge pack');
  } finally {
    packBusyId.value = null;
  }
};

const addVersionedPack = async () => {
  packError.value = null;
  try {
    await ziaSettingsService.createKnowledgePack({
      plugin_version: '1.0.0',
      body: '',
    });
    emit('packs-updated');
  } catch (error) {
    packError.value = getApiErrorMessage(error, 'Failed to create knowledge pack');
  }
};

const markFallback = async (pack: ZiaKnowledgePack) => {
  pack.is_fallback = true;
  await savePack(pack);
};
</script>

<template>
  <Card>
    <CardHeader>
      <CardTitle>Knowledge packs</CardTitle>
    </CardHeader>
    <CardContent>
      <p v-pre class="zia-knowledge-packs__hint">
        Use price placeholders in pack text (values come from Zia settings):
        {{price_wordpress_tune_up}}, {{price_professional_install}}, {{price_website_quote_from}},
        {{price_subscription_monthly}}, {{price_subscription_yearly}}.
        Do not hard-code subscription dollar amounts in packs.
      </p>
      <p v-if="packError" class="zia-knowledge-packs__error">{{ packError }}</p>
      <div v-for="pack in packs" :key="pack.id" class="zia-knowledge-packs__pack">
        <div class="zia-knowledge-packs__pack-meta">
          <span v-if="pack.is_fallback">Fallback pack</span>
          <span v-else>Version {{ pack.plugin_version }}</span>
          <Button
            v-if="!pack.is_fallback"
            type="button"
            variant="secondary-outline"
            :disabled="packBusyId === pack.id"
            @click="markFallback(pack)"
          >
            Use as fallback
          </Button>
        </div>
        <textarea v-model="pack.body" class="zia-knowledge-packs__textarea" rows="8" />
        <Button
          type="button"
          :disabled="packBusyId === pack.id"
          @click="savePack(pack)"
        >
          <Spinner v-if="packBusyId === pack.id" class="zia-knowledge-packs__btn-spinner" />
          Save pack
        </Button>
      </div>
      <Button type="button" variant="secondary-outline" @click="addVersionedPack">Add version pack</Button>
    </CardContent>
  </Card>
</template>

<style scoped>
.zia-knowledge-packs__hint {
  color: var(--muted-foreground);
  font-size: 0.875rem;
  margin-bottom: calc(var(--spacing) * 3);
}

.zia-knowledge-packs__textarea {
  width: 100%;
  min-height: 4rem;
  padding: calc(var(--spacing) * 2);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  font: inherit;
}

.zia-knowledge-packs__pack {
  display: flex;
  flex-direction: column;
  gap: calc(var(--spacing) * 2);
  margin-bottom: calc(var(--spacing) * 4);
}

.zia-knowledge-packs__pack-meta {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: calc(var(--spacing) * 2);
  font-weight: 600;
}

.zia-knowledge-packs__error {
  color: var(--destructive);
}

.zia-knowledge-packs__btn-spinner {
  width: 1rem;
  height: 1rem;
  margin-right: calc(var(--spacing) * 2);
}
</style>