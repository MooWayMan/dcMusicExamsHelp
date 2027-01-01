<!-- resources/js/components/groupEmails/PeopleTable.vue -->
<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import { computed } from 'vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MyPaginationConstructor from '@/components/reusables/MyPaginationConstructor.vue'
import MyTableConstructor from '@/components/reusables/MyTableConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import { usePagination } from '@/composables/usePagination'
import { useWholeListSort } from '@/composables/useWholeListSort'
import type { ListedPerson } from '@/types/groupEmails'

// One of the three tables on Email Lists. `kind` is where its people stand
// with news, and decides the one thing that can be done to them from here.
const props = defineProps<{ kind: 'yes' | 'no-answer' | 'no'; title: string; about: string; people: ListedPerson[] }>()
defineEmits<{ (e: 'said-yes' | 'said-no', person: ListedPerson): void }>()

const columns = computed(() => [
  { key: 'name', title: 'Name' },
  { key: 'email', title: 'Email' },
  { key: 'updates', title: 'Exam updates' },
  { key: 'action', title: props.kind === 'no' ? 'Why' : 'News', sortable: false },
])

const { sorted, onSort } = useWholeListSort(() => props.people)
const { page, pageCount, paged, showingFrom, showingTo, total, goToPage } = usePagination(sorted, { perPage: 10, scrollToTop: false })

const undo = (person: ListedPerson) => router.delete(`/admin/email-lists/said-yes/${person.personId}`, { preserveScroll: true })
const unblock = (person: ListedPerson) => router.post(`/admin/email-lists/unblock/${person.personId}`, {}, { preserveScroll: true })
</script>

<template>
  <MyCardConstructor :title="`${title} (${people.length})`">
    <div class="mt-2 text-base"><MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">{{ about }}</MyTextConstructor></div>
    <div v-if="!people.length" class="mt-4 text-base"><MyTextConstructor bodyVariant="inherit" spacing="none">Nobody here.</MyTextConstructor></div>
    <template v-else>
      <MyTableConstructor :data="paged" :columns="columns" rowKey="id" size="medium" bare class="mt-4" @sort="onSort">
        <template #cell-updates="{ row }"><MyTextConstructor bodyVariant="inherit" spacing="none">{{ row.updates ? 'Yes' : 'No' }}</MyTextConstructor></template>
        <template #cell-action="{ row }">
          <MyButtonConstructor v-if="kind === 'no-answer'" size="small" variant="outline" :aria-label="`${row.name || row.email} said yes`" @click="$emit('said-yes', row as ListedPerson)">They said yes</MyButtonConstructor>
          <div v-else-if="kind === 'yes'" class="flex flex-wrap items-center gap-2">
            <MyTextConstructor bodyVariant="inherit" spacing="none">{{ row.news_how ? `Yes. ${row.news_how}` : 'Yes' }}</MyTextConstructor>
            <MyButtonConstructor v-if="row.news_how" size="small" variant="outline" :aria-label="`Undo ${row.name || row.email} said yes`" @click="undo(row as ListedPerson)">Undo</MyButtonConstructor>
            <MyButtonConstructor size="small" variant="outline" :aria-label="`${row.name || row.email} said no`" @click="$emit('said-no', row as ListedPerson)">They said no</MyButtonConstructor>
          </div>
          <div v-else class="flex flex-wrap items-center gap-2">
            <MyTextConstructor v-if="row.news_stopped" bodyVariant="inherit" spacing="none">Said no</MyTextConstructor>
            <template v-if="row.blocked">
              <MyTextConstructor bodyVariant="inherit" spacing="none">Address doesn't work</MyTextConstructor>
              <MyButtonConstructor size="small" variant="outline" :aria-label="`${row.email} works now`" @click="unblock(row as ListedPerson)">It works now</MyButtonConstructor>
            </template>
          </div>
        </template>
      </MyTableConstructor>
      <MyPaginationConstructor :page="page" :page-count="pageCount" :showing-from="showingFrom" :showing-to="showingTo" :total="total" noun="person" noun-plural="people" @update:page="goToPage" />
    </template>
  </MyCardConstructor>
</template>
