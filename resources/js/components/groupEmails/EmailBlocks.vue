<!-- resources/js/components/groupEmails/EmailBlocks.vue -->
<script setup lang="ts">
import { Plus } from 'lucide-vue-next'
import { ref } from 'vue'
import EmailBlockEditor from '@/components/groupEmails/EmailBlockEditor.vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MySelectConstructor from '@/components/reusables/MySelectConstructor.vue'
import { BLOCK_NAMES, EMAIL_SECTIONS, newBlock } from '@/data/emailSections'
import type { BlockType, EmailBlock } from '@/types/groupEmails'

const blocks = defineModel<EmailBlock[]>({ required: true })

const kinds = Object.entries(BLOCK_NAMES) as [BlockType, string][]

// One block open at a time keeps the page short beside the preview.
const openId = ref<string | null>(null)

function add(type: BlockType) {
  const block = newBlock(type)
  blocks.value.push(block)
  openId.value = block.id
}

function move(from: number, to: number) {
  blocks.value.splice(to, 0, ...blocks.value.splice(from, 1))
}

function copy(index: number) {
  const same = JSON.parse(JSON.stringify(blocks.value[index])) as EmailBlock
  blocks.value.splice(index + 1, 0, { ...same, id: newBlock(same.type).id })
}

function addSection(value: string) {
  const section = EMAIL_SECTIONS.find((s) => s.value === value)

  if (section) {
blocks.value.push(...section.blocks(new Date()))
}
}
</script>

<template>
  <div class="flex flex-col gap-3">
    <EmailBlockEditor
      v-for="(block, i) in blocks"
      :key="block.id"
      v-model="blocks[i]"
      :first="i === 0"
      :last="i === blocks.length - 1"
      :open="openId === block.id"
      @toggle="openId = openId === block.id ? null : block.id"
      @up="move(i, i - 1)"
      @down="move(i, i + 1)"
      @copy="copy(i)"
      @remove="blocks.splice(i, 1)"
    />

    <MyCardConstructor title="Add to the bottom" padding="small">
      <div class="mt-3 flex flex-wrap gap-2">
        <MyButtonConstructor v-for="[type, name] in kinds" :key="type" size="small" variant="outline" :icon="Plus" @click="add(type)">{{ name }}</MyButtonConstructor>
      </div>
      <div class="mt-3 max-w-sm">
        <MySelectConstructor :modelValue="''" label="Ready-made section" size="small" placeholder="Choose one to add it" :options="EMAIL_SECTIONS" @update:modelValue="addSection" />
      </div>
    </MyCardConstructor>
  </div>
</template>
