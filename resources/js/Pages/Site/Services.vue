<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import { IconMessageCircle, IconPhone, IconTool } from '@tabler/icons-vue'
import { vPress } from '@/ui/press'
import { api } from '@/site/api'
import { money, telHref } from '@/site/format'
import { useLoad, useSettings, useSite } from '@/site/useSite'
import { openChat } from '@/site/chat/store'
import LoadView from '@/site/components/LoadView.vue'
import SiteLink from '@/site/components/SiteLink.vue'

/** P6 — Services: the services library's groups (AS-020), each service's price («սկսած …» on the base price, B-SITE-19) → «Գրանցվել». */
defineProps<{ locale: string }>()
const { t, tx } = useSite()
const settings = useSettings()
const groups = useLoad(() => api.services.list())
</script>

<template>
  <Head :title="t('site.svc.title')" />
  <div class="pt"><div class="wrap">
    <nav class="crumbs" aria-label="breadcrumbs"><SiteLink to="/">{{ t('site.nav.home') }}</SiteLink><span>/</span><span>{{ t('site.svc.title') }}</span></nav>
    <h1>{{ t('site.svc.title') }}</h1>
    <div class="sp20" />
    <p class="lead">{{ t('site.svc.lead') }}</p>
    <LoadView :state="groups.state.value" :slow="groups.slow.value" @reload="groups.reload">
      <section v-for="g in groups.data.value ?? []" :key="g.id" class="sec">
        <h2>{{ tx(g.name) }}</h2>
        <div class="sp20" />
        <div class="g3">
          <SiteLink v-for="s in g.services" :key="s.id" class="card svc" :to="`/services/${s.id}`">
            <span class="si"><IconTool :size="26" /></span>
            <h3>{{ tx(s.name) }}</h3>
            <span class="prc">{{ s.from ? t('site.common.from', { price: money(s.price) }) : money(s.price) }}</span>
            <b class="go">{{ t('site.svc.book') }} →</b>
          </SiteLink>
        </div>
      </section>
      <div class="sec"><div class="note">
        <span class="col"><b>{{ t('site.svc.notSure') }}</b><span>{{ t('site.svc.notSureP') }}</span>
          <span class="row wrapx"><button v-press type="button" class="pill sm" @click="openChat({ action: { type: 'purpose', purpose: 'service' }, label: t('site.chat.p.service') })"><IconMessageCircle :size="16" />{{ t('site.common.askChat') }}</button><a class="pill ol sm" :href="telHref(settings?.phone ?? '')"><IconPhone :size="16" />{{ t('site.common.call') }}</a></span>
        </span>
      </div></div>
    </LoadView>
    <div class="endgap" />
  </div></div>
</template>
