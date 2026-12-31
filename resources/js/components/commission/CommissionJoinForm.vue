<!-- resources/js/components/commission/CommissionJoinForm.vue -->
<!-- The commission scheme sign-up. Never asks for bank details: Paul asks for those himself when a payment is due. -->
<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { CheckCircle } from 'lucide-vue-next'
import CommissionRulesText from '@/components/commission/CommissionRulesText.vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MyCheckboxConstructor from '@/components/reusables/MyCheckboxConstructor.vue'
import MyInputConstructor from '@/components/reusables/MyInputConstructor.vue'
import MyModalConstructor from '@/components/reusables/MyModalConstructor.vue'
import MySelectConstructor, { type SelectOption } from '@/components/reusables/MySelectConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import { useAnalytics } from '@/composables/useAnalytics'
import { formatDay } from '@/data/examFees'
import { mainPoints } from '@/lib/commission'
import { sendJson } from '@/lib/sendJson'
import type { CommissionRules, CommissionTerms } from '@/types/commission'

const props = defineProps<{
  terms: CommissionTerms
  rules: CommissionRules
  pupilBands: SelectOption<string>[]
  /** The email this visitor has already joined with, if they have. */
  joinedAs: string | null
}>()

const { trackEvent } = useAnalytics()

const page = usePage()
const user = computed(() => page.props.auth?.user)
const signedIn = computed(() => Boolean(user.value))

const joiningAs: SelectOption<string>[] = [
  { value: 'teacher', label: 'A teacher' },
  { value: 'school', label: 'A school (owner or admin)' },
]

// Someone signed in starts with their account's details. Joining with another
// email would keep their commission off their dashboard.
const form = reactive({
  name: user.value?.name ?? '',
  email: user.value?.email ?? '',
  joining_as: user.value?.role === 'school_admin' ? 'school' : 'teacher',
  school_name: '',
  pupils_per_year: '',
  agreed: false,
  marketing_consent: false,
  // Honeypot: a real visitor never fills it. See docs/dev-rules.md "Public forms".
  website_url: '',
})

const readingRules = ref(false)
const sending = ref(false)
// The email they joined with; empty shows the form.
const joined = ref(props.joinedAs ?? '')
const justJoined = ref(false)
const failed = ref(false)
const error = ref('')

// Correcting anything clears the last message, so an old one never lingers.
watch(form, () => {
  error.value = ''
})

const isSchool = computed(() => form.joining_as === 'school')

function startAgain() {
  joined.value = ''
  form.agreed = false
}

function missing(): string {
  if (!form.name.trim() || !form.email.trim()) return 'Please enter your name and email.'
  if (isSchool.value && !form.school_name.trim()) return "Please enter the school's name."
  if (!form.pupils_per_year) return 'Please choose roughly how many exam pupils you have a year.'
  if (!form.agreed) return 'Please tick the box to agree to the scheme rules.'
  return ''
}

async function join() {
  error.value = missing()
  if (error.value || sending.value) return

  sending.value = true

  try {
    const response = await sendJson('/teacher-commission/join', 'POST', {
      ...form,
      school_name: isSchool.value ? form.school_name : null,
      rules_version: props.rules.version,
      source: new URLSearchParams(window.location.search).get('utm_source'),
    })
    const data = await response.json().catch(() => ({}))

    if (!response.ok) {
      error.value =
        response.status === 422 && data.errors
          ? Object.values(data.errors as Record<string, string[]>).flat().join(' ')
          : response.status === 429
            ? 'Too many tries in a row. Please wait a minute and try again.'
            : 'Something went wrong. Please refresh the page and try again, or email me.'
      return
    }

    failed.value = data.emailed !== true
    justJoined.value = true
    joined.value = form.email.trim()
    trackEvent('commission_join', { joining_as: form.joining_as }, form.joining_as)
  } catch {
    error.value = 'Something went wrong. Please check your connection and try again.'
  } finally {
    sending.value = false
  }
}
</script>

<template>
  <MyCardConstructor padding="large">
    <div v-if="joined" role="status" class="flex flex-col items-center gap-3 py-8 text-center">
      <CheckCircle class="h-12 w-12 text-brand-accent" />
      <MyTextConstructor variant="subheading" fontFamily="display" alignment="center" spacing="none">
        <template #myTitle>{{ justJoined ? "You're in" : "You're already in" }}</template>
      </MyTextConstructor>
      <div class="text-lg">
        <MyTextConstructor bodyVariant="inherit" alignment="center" spacing="none">
          <template v-if="failed">You've joined, but the email with your copy of the rules didn't send. Please email me and I'll send it.</template>
          <template v-else-if="signedIn && !justJoined">You joined as <strong class="break-words">{{ joined }}</strong>.</template>
          <template v-else>I've emailed <strong class="break-words">{{ joined }}</strong> with a copy of the rules. If it isn't there in a few minutes, check your spam folder.</template>
        </MyTextConstructor>
      </div>
      <div class="text-lg">
        <MyTextConstructor bodyVariant="inherit" alignment="center" spacing="none">
          Just use <strong>120</strong> as the referral code on your next digital booking. If a parent books, email me the
          pupil's name at <a href="mailto:musicexams@musicexams.help" class="font-semibold text-brand-accent-dark underline">musicexams@musicexams.help</a>
          so I know they're yours.
        </MyTextConstructor>
      </div>
      <div class="mt-3 flex w-full flex-col items-center gap-4 border-t border-brand-border pt-6">
        <Link v-if="signedIn" href="/dashboard">
          <MyButtonConstructor variant="secondary" size="large">Go to your dashboard</MyButtonConstructor>
        </Link>
        <!-- No button to open one here: pressing the one in the email is what proves the address is theirs (App\Services\CommissionAccount). -->
        <template v-else>
          <div v-if="!failed" class="text-lg">
            <MyTextConstructor bodyVariant="inherit" alignment="center" spacing="none">
              <strong>Want to see your pupils' bookings, results and commission in one place?</strong> Press the button in that email to open your free dashboard.
            </MyTextConstructor>
          </div>
          <div class="text-base">
            <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" alignment="center" spacing="none">
              Already have a dashboard? <Link href="/login" class="font-semibold text-brand-accent-dark underline">Log in</Link>
            </MyTextConstructor>
          </div>
        </template>
        <MyButtonConstructor variant="outline" size="small" @click="startAgain">Wrong email, or joining for a school too?</MyButtonConstructor>
      </div>
    </div>

    <form v-else class="relative flex flex-col gap-5" novalidate @submit.prevent="join">
      <input
        v-model="form.website_url"
        type="text"
        name="website_url"
        tabindex="-1"
        autocomplete="off"
        aria-hidden="true"
        class="absolute -left-[10000px] h-0 w-0 opacity-0"
      />

      <MyTextConstructor variant="subheading" fontFamily="display" titleTag="h3" spacing="none">
        <template #myTitle>Join the commission scheme</template>
      </MyTextConstructor>

      <MyInputConstructor v-model="form.name" label="Your name" labelSize="small" size="small" name="name" autocomplete="name" required />
      <MyInputConstructor v-model="form.email" type="email" label="Email" labelSize="small" size="small" name="email" autocomplete="email" required />

      <div class="grid gap-5 sm:grid-cols-2">
        <MySelectConstructor v-model="form.joining_as" :options="joiningAs" label="I'm joining as" required />
        <MySelectConstructor v-model="form.pupils_per_year" :options="pupilBands" label="Exam pupils a year, roughly" placeholder="Choose" required />
      </div>

      <MyInputConstructor
        v-if="isSchool"
        v-model="form.school_name"
        label="School's name"
        labelSize="small"
        size="small"
        name="organization"
        autocomplete="organization"
        required
      />

      <div class="flex flex-col gap-3">
        <div class="flex flex-col items-start gap-3 rounded-xl border border-brand-border bg-brand-bg p-4 text-base">
          <MyTextConstructor variant="button-lg" titleTag="h4" spacing="none">
            <template #myTitle>The main points</template>
          </MyTextConstructor>
          <ul class="flex list-disc flex-col gap-2 pl-5">
            <li v-for="point in mainPoints(terms)" :key="point">
              <MyTextConstructor bodyVariant="inherit" spacing="none">{{ point }}</MyTextConstructor>
            </li>
          </ul>
          <MyButtonConstructor variant="outline" size="small" @click="readingRules = true">Read the full rules</MyButtonConstructor>
        </div>
        <MyCheckboxConstructor v-model="form.agreed" label="I agree to the scheme rules" required />
        <div class="text-base">
          <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">
            I'll email you about the scheme, your pupils' exams and important dates. If you'd like news and offers too, tick below.
          </MyTextConstructor>
        </div>
        <MyCheckboxConstructor
          v-model="form.marketing_consent"
          label="Send me news and offers, including new tools for music teachers (optional)"
        />
      </div>

      <div v-if="error" role="alert" class="text-base font-medium">
        <MyTextConstructor bodyVariant="inherit" textColor="!text-brand-danger" spacing="none">{{ error }}</MyTextConstructor>
      </div>

      <MyButtonConstructor type="submit" variant="secondary" size="large" fullWidth :disabled="sending">Join now</MyButtonConstructor>

      <div class="text-sm">
        <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" alignment="center" spacing="none">
          How I look after your details: <a href="/privacy" target="_blank" class="underline">privacy policy</a>
        </MyTextConstructor>
      </div>
    </form>

    <!-- Over the form, not a new page, so nothing they have typed is lost. -->
    <MyModalConstructor
      :open="readingRules"
      title="Teacher commission scheme rules"
      :subtitle="`Version ${rules.version}, ${formatDay(rules.date)}`"
      width="lg"
      @close="readingRules = false"
    >
      <div class="flex flex-col gap-8 text-base">
        <CommissionRulesText :rules="rules" titleTag="h3" linksInNewTab />
      </div>
      <template #footer>
        <MyButtonConstructor variant="secondary" @click="readingRules = false">Back to the form</MyButtonConstructor>
      </template>
    </MyModalConstructor>
  </MyCardConstructor>
</template>
