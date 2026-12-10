<script setup lang="ts">
/** E-mail + password (D-PX-967) on Laravel's session (D-PX-973). An empty field is named here before sending; the
 *  server's answer comes back per field (G-UX-05): a wrong pair, a switched-off account, too many tries — on the
 *  e-mail. A dead network says so above the form. */
import { onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { Head, useForm, usePage } from '@inertiajs/vue3'
import { IconAlertCircle, IconMoon, IconSun } from '@tabler/icons-vue'
import { usePrefs } from '@/stores/prefs'
import { setLocale } from '@/i18n'
import { TButton, TInput, TIconButton } from '@/ui'

const { t, locale } = useI18n()
const prefs = usePrefs()
const page = usePage()

const form = useForm({ email: '', password: '' })
const failure = ref('')

// A switched-off account is sent here with its error (app/Http/Middleware/EnsureActive.php).
onMounted(() => {
  const sent = (page.props.errors as Record<string, string> | undefined)?.email
  if (sent) form.setError('email', sent)
})

function submit() {
  form.clearErrors()
  failure.value = ''
  if (!form.email.trim()) form.setError('email', t('login.emailRequired'))
  if (!form.password) form.setError('password', t('login.passwordRequired'))
  if (form.hasErrors) return
  form.post('/login', {
    onFinish: () => form.reset('password'),
    onNetworkError: () => {
      failure.value = t('login.network')
      return false
    },
  })
}
</script>

<template>
  <Head :title="t('login.title')" />
  <div class="page page-center">
    <div class="container container-tight py-4">
      <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h2 m-0">{{ t('app.name') }}</h1>
        <div class="d-flex gap-2">
          <button type="button" class="btn btn-sm btn-quiet" :lang="locale === 'hy' ? 'en' : 'hy'" @click="setLocale(locale === 'hy' ? 'en' : 'hy')">
            {{ locale === 'hy' ? 'English' : 'Հայերեն' }}
          </button>
          <TIconButton size="sm" :icon="prefs.theme === 'dark' ? IconSun : IconMoon" :label="t('account.theme')" @click="prefs.toggleTheme()" />
        </div>
      </div>
      <form class="card card-md" novalidate @submit.prevent="submit">
        <div class="card-body">
          <h2 class="h2 text-center mb-4">{{ t('login.title') }}</h2>
          <div v-if="failure" class="alert alert-danger d-flex gap-2" role="alert">
            <IconAlertCircle :size="20" class="flex-shrink-0" />
            <div>{{ failure }}</div>
          </div>
          <TInput v-model="form.email" type="email" :label="t('login.email')" :error="form.errors.email" autocomplete="username" required />
          <TInput v-model="form.password" type="password" :label="t('login.password')" :error="form.errors.password" autocomplete="current-password" required />
          <TButton type="submit" variant="main" block :loading="form.processing">{{ t('login.submit') }}</TButton>
        </div>
      </form>
    </div>
  </div>
</template>
