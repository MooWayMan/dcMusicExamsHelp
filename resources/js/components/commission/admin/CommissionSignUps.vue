<!-- resources/js/components/commission/admin/CommissionSignUps.vue -->
<script setup lang="ts">
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MyPaginationConstructor from '@/components/reusables/MyPaginationConstructor.vue'
import MyTableConstructor from '@/components/reusables/MyTableConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import { usePagination } from '@/composables/usePagination'
import type { CommissionMemberRow } from '@/types/commission'

// Everyone who has joined the scheme, newest first.
const props = defineProps<{ members: CommissionMemberRow[] }>()

const { page, pageCount, paged, showingFrom, showingTo, total, goToPage } = usePagination(() => props.members)

const columns = [
  { key: 'name', title: 'Name' },
  { key: 'email', title: 'Email' },
  { key: 'joining_as', title: 'Joined as' },
  { key: 'new_to_120', title: 'New to 120' },
  { key: 'pupils', title: 'Pupils/year' },
  { key: 'joined', title: 'Joined' },
  { key: 'rules', title: 'Rules' },
  { key: 'source', title: 'Came from' },
]
</script>

<template>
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
</template>
