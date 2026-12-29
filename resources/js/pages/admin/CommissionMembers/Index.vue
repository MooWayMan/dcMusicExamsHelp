<!-- resources/js/pages/admin/CommissionMembers/Index.vue -->
<script setup lang="ts">
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MyPaginationConstructor from '@/components/reusables/MyPaginationConstructor.vue'
import MyTableConstructor from '@/components/reusables/MyTableConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import PageHeader from '@/components/reusables/PageHeader.vue'
import { usePageAnimation } from '@/composables/usePageAnimation'
import { usePagination } from '@/composables/usePagination'

interface MemberRow {
  id: number
  name: string
  email: string
  joining_as: string
  pupils: string
  joined: string
  rules: string
  source: string
}

const props = defineProps<{ members: MemberRow[] }>()

const { animClass } = usePageAnimation()
const { page, pageCount, paged, showingFrom, showingTo, total, goToPage } = usePagination(() => props.members)

const columns = [
  { key: 'name', title: 'Name' },
  { key: 'email', title: 'Email' },
  { key: 'joining_as', title: 'Joined as' },
  { key: 'pupils', title: 'Pupils/year' },
  { key: 'joined', title: 'Joined' },
  { key: 'rules', title: 'Rules' },
  { key: 'source', title: 'Came from' },
]
</script>

<template>
  <div class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
    <PageHeader title="Commission Sign-ups" subtitle="Teachers and schools who have joined the scheme, newest first" eyebrow="Admin" size="compact" />

    <div :class="['mt-6', animClass('fade-up', 1)]">
      <MyCardConstructor :title="members.length === 1 ? '1 sign-up' : `${members.length} sign-ups`">
        <!-- Not sortable: sorting would only reorder the page on show. -->
        <MyTableConstructor v-if="members.length" :data="paged" :columns="columns" rowKey="id" size="small" :sortable="false" bare />
        <div v-else class="text-base">
          <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">Nobody has joined yet.</MyTextConstructor>
        </div>
        <MyPaginationConstructor
          :page="page"
          :pageCount="pageCount"
          :showingFrom="showingFrom"
          :showingTo="showingTo"
          :total="total"
          noun="sign-up"
          @update:page="goToPage"
        />
      </MyCardConstructor>
    </div>
  </div>
</template>
