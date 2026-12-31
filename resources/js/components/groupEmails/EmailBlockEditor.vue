<!-- resources/js/components/groupEmails/EmailBlockEditor.vue -->
<script setup lang="ts">
import { ArrowDown, ArrowUp, ChevronDown, ChevronUp, Copy, Plus, Trash2 } from 'lucide-vue-next'
import { computed } from 'vue'
import EmailPictureInput from '@/components/groupEmails/EmailPictureInput.vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MyInputConstructor from '@/components/reusables/MyInputConstructor.vue'
import MySelectConstructor from '@/components/reusables/MySelectConstructor.vue'
import MyTextareaConstructor from '@/components/reusables/MyTextareaConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import { BLOCK_NAMES, newColumn } from '@/data/emailSections'
import { ALIGNS, SIZES, TONES } from '@/lib/emailOptions'
import type { EmailBlock } from '@/types/groupEmails'

const block = defineModel<EmailBlock>({ required: true })

defineProps<{ first: boolean; last: boolean; open: boolean }>()
defineEmits<{ (e: 'up'): void; (e: 'down'): void; (e: 'copy'): void; (e: 'remove'): void; (e: 'toggle'): void }>()

const name = computed(() => BLOCK_NAMES[block.value.type])
// What a closed block says, so it can be found without opening it.
const glimpse = computed(() => {
  const b = block.value

  return b.type === 'columns' ? b.items.map((i) => i.title).filter(Boolean).join(', ') : b.text || b.alt
})
const hasAlign = computed(() => !['divider', 'space'].includes(block.value.type))
const hasSize = computed(() => !['divider', 'columns'].includes(block.value.type))
</script>

<template>
  <MyCardConstructor padding="small">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div class="flex min-w-0 flex-1 basis-40 items-baseline gap-3">
        <MyTextConstructor variant="button-sm" spacing="none"><template #myTitle>{{ name }}</template></MyTextConstructor>
        <div v-if="!open" class="min-w-0 flex-1 truncate text-sm">
          <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none"><span class="block truncate">{{ glimpse }}</span></MyTextConstructor>
        </div>
      </div>
      <div class="flex gap-1">
        <MyButtonConstructor size="small" variant="outline" :icon="open ? ChevronUp : ChevronDown" :aria-expanded="open" :aria-label="`${open ? 'Close' : 'Open'} ${name}`" @click="$emit('toggle')" />
        <MyButtonConstructor size="small" variant="outline" :icon="ArrowUp" :disabled="first" :aria-label="`Move ${name} up`" @click="$emit('up')" />
        <MyButtonConstructor size="small" variant="outline" :icon="ArrowDown" :disabled="last" :aria-label="`Move ${name} down`" @click="$emit('down')" />
        <MyButtonConstructor size="small" variant="outline" :icon="Copy" :aria-label="`Copy ${name}`" @click="$emit('copy')" />
        <MyButtonConstructor size="small" variant="outline" :icon="Trash2" :aria-label="`Remove ${name}`" @click="$emit('remove')" />
      </div>
    </div>

    <div v-if="open" class="mt-3 flex flex-col gap-3">
      <MyInputConstructor v-if="block.type === 'heading'" v-model="block.text" label="Words" size="compact" />

      <template v-if="block.type === 'text'">
        <MyTextareaConstructor v-model="block.text" label="Words" size="compact" :rows="6" />
        <div class="text-sm">
          <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">
            **bold** &nbsp; - at the start of a line for a list &nbsp; [words](https://address) for a link &nbsp; {first_name} for their name
          </MyTextConstructor>
        </div>
      </template>

      <div v-if="block.type === 'button'" class="grid gap-3 sm:grid-cols-2">
        <MyInputConstructor v-model="block.text" label="Words" size="compact" />
        <MyInputConstructor v-model="block.url" label="Link" size="compact" placeholder="https://" />
      </div>

      <template v-if="block.type === 'image'">
        <EmailPictureInput v-model="block.image" />
        <div class="grid gap-3 sm:grid-cols-2">
          <MyInputConstructor v-model="block.alt" label="Describe the picture" size="compact" placeholder="Shown if it doesn't load" />
          <MyInputConstructor v-model="block.url" label="Link (optional)" size="compact" placeholder="https://" />
        </div>
      </template>

      <template v-if="block.type === 'columns'">
        <div v-for="(item, i) in block.items" :key="i" class="flex flex-col gap-3 border-t border-brand-border pt-3">
          <div class="flex items-end gap-2">
            <div class="grow"><MyInputConstructor v-model="item.title" :label="`Column ${i + 1} title`" size="compact" /></div>
            <MyButtonConstructor v-if="block.items.length > 1" size="small" variant="outline" :icon="Trash2" :aria-label="`Remove column ${i + 1}`" @click="block.items.splice(i, 1)" />
          </div>
          <MyTextareaConstructor v-model="item.text" label="Words" size="compact" :rows="3" />
          <EmailPictureInput v-model="item.image" />
          <MyInputConstructor v-if="item.image" v-model="item.alt" label="Describe the picture" size="compact" placeholder="Shown if it doesn't load" />
          <div class="grid gap-3 sm:grid-cols-2">
            <MyInputConstructor v-model="item.label" label="Link words (optional)" size="compact" />
            <MyInputConstructor v-model="item.url" label="Link" size="compact" placeholder="https://" />
          </div>
        </div>
        <div v-if="block.items.length < 3">
          <MyButtonConstructor size="small" variant="outline" :icon="Plus" @click="block.items.push(newColumn())">Add a column</MyButtonConstructor>
        </div>
      </template>

      <div class="grid grid-cols-3 gap-3">
        <MySelectConstructor v-model="block.tone" label="Background" size="small" :options="TONES" />
        <MySelectConstructor v-if="hasAlign" v-model="block.align" label="Position" size="small" :options="ALIGNS" />
        <MySelectConstructor v-if="hasSize" v-model="block.size" label="Size" size="small" :options="SIZES" />
      </div>
    </div>
  </MyCardConstructor>
</template>
