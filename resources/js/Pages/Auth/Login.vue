<script setup lang="ts">
/** E-mail + password (D-PX-967) on Laravel's session (D-PX-973), drawn as the approved design (D-PX-975, AS-003): the logo
 *  and the service's name (placeholders) over the card; an empty field or an incomplete e-mail is named on its field before
 *  sending (G-UX-05); the server's refusal of the pair (or a switched-off account, too many tries) stands above the form;
 *  a dead network says so and keeps what was typed; after «Ելք» the note «Դուք դուրս եկաք». The password shows / hides
 *  by a bordered eye that shows the state — open while visible, crossed while hidden (B-FIELD-9); the language is a
 *  segmented control under the card. */
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { Head, useForm, usePage } from '@inertiajs/vue3'
import { IconEye, IconEyeOff, IconLockX, IconLogout, IconWifiOff } from '@tabler/icons-vue'
import { setLocale, type Locale } from '@/i18n'
import { TButton, TInput, TSegmented, vPress, type SegmentedOption } from '@/ui'
import { isEmail } from '@/logic/email'

const { t, locale } = useI18n()
const page = usePage()

const form = useForm({ email: '', password: '' })
const offline = ref(false)
const showPw = ref(false)
/** Client checks (empty, incomplete) stay on their fields; the server's answer on the e-mail is about the pair. */
const fieldErr = ref<{ email?: string; password?: string }>({})
const pairErr = ref('')
const flashNote = page.props.flash as { type?: string; message?: string } | null
const signedOut = ref(flashNote?.type === 'info')

// A switched-off account is sent here with its error (app/Http/Middleware/EnsureActive.php).
onMounted(() => {
  const sent = (page.props.errors as Record<string, string> | undefined)?.email
  if (sent) pairErr.value = sent
})

/** The pair's refusal gets the design's hint; «too many tries» and «switched off» stand alone. */
const isWrongPair = computed(() => pairErr.value.replace(/[։.]\s*$/, '') === t('auth.wrongPair'))
const langs: SegmentedOption[] = [
  { value: 'hy', label: 'Հայերեն' },
  { value: 'en', label: 'English' },
]
const lang = computed({ get: () => String(locale.value), set: (v: string) => setLocale(v as Locale) })

function submit() {
  offline.value = false
  pairErr.value = ''
  signedOut.value = false
  const email = form.email.trim()
  fieldErr.value = {
    email: !email ? t('login.emailRequired') : !isEmail(email) ? t('auth.emailFormat') : undefined,
    password: !form.password ? t('login.passwordRequired') : undefined,
  }
  if (fieldErr.value.email || fieldErr.value.password) return
  form.clearErrors()
  form.post('/login', {
    onError: (e) => {
      if (e.email) pairErr.value = e.email
      if (e.password) fieldErr.value = { password: e.password }
    },
    onFinish: () => form.reset('password'),
    onNetworkError: () => {
      offline.value = true
      return false
    },
  })
}
</script>

<template>
  <Head :title="t('login.title')" />
  <div class="page page-center">
    <div class="container container-tight py-4" style="max-width: 26rem">
      <div class="d-flex flex-column align-items-center gap-2 mb-4">
        <span class="tb-logo-slot is-lg" aria-hidden="true">{{ t('brand.logo') }}</span>
        <div class="fw-bold fs-3">{{ t('brand.name') }}</div>
      </div>
      <form class="card card-md" novalidate @submit.prevent="submit">
        <div class="card-body">
          <h1 class="h2 text-center mb-4">{{ t('auth.title') }}</h1>
          <div v-if="signedOut" class="alert alert-info d-flex gap-2" role="status">
            <IconLogout :size="20" class="flex-shrink-0" />
            <div>{{ flashNote?.message || t('auth.signedOut') }}</div>
          </div>
          <div v-if="pairErr" class="alert alert-danger d-flex gap-2" role="alert">
            <IconLockX :size="20" class="flex-shrink-0" />
            <div>
              <div class="fw-bold">{{ pairErr }}</div>
              <div v-if="isWrongPair">{{ t('auth.wrongHint') }}</div>
            </div>
          </div>
          <div v-if="offline" class="alert alert-warning d-flex gap-2" role="alert">
            <IconWifiOff :size="20" class="flex-shrink-0" />
            <div>
              <div class="fw-bold">{{ t('auth.offline') }}</div>
              <div>{{ t('auth.offlineHint') }}</div>
            </div>
          </div>
          <TInput
            v-model="form.email"
            type="email"
            :label="t('login.email')"
            placeholder="name@example.am"
            :error="fieldErr.email"
            :disabled="form.processing"
            autocomplete="username"
            required
          />
          <TInput
            v-model="form.password"
            :type="showPw ? 'text' : 'password'"
            :label="t('login.password')"
            :placeholder="t('auth.passwordPh')"
            :error="fieldErr.password"
            :disabled="form.processing"
            autocomplete="current-password"
            required
          >
            <template #append>
              <button
                v-press
                type="button"
                class="btn btn-icon btn-quiet border-0"
                :aria-label="showPw ? t('auth.hidePw') : t('auth.showPw')"
                :title="showPw ? t('auth.hidePw') : t('auth.showPw')"
                @click="showPw = !showPw"
              >
                <!-- B-FIELD-9 (G-UX-23): the icon shows the state, the label names the action. -->
                <IconEye v-if="showPw" :size="18" />
                <IconEyeOff v-else :size="18" />
              </button>
            </template>
          </TInput>
          <TButton type="submit" variant="main" block :loading="form.processing" class="mt-2">
            {{ form.processing ? t('auth.signingIn') : t('login.submit') }}
          </TButton>
        </div>
      </form>
      <div class="d-flex justify-content-center mt-4">
        <TSegmented v-model="lang" :options="langs" :label="t('account.language')" />
      </div>
    </div>
  </div>
</template>
