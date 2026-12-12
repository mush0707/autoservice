<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import { IconBrandTelegram, IconBrandViber, IconBrandWhatsapp, IconMessageCircle } from '@tabler/icons-vue'
import { vPress } from '@/ui/press'
import { telHref } from '@/site/format'
import { useSettings, useSite } from '@/site/useSite'
import { openChat } from '@/site/chat/store'
import SiteLink from '@/site/components/SiteLink.vue'
import SiteMap from '@/site/components/SiteMap.vue'

/** P7 — Contacts: from the site's settings (name, phone, WhatsApp, address, hours, the map's point); phone and WhatsApp as tap links. */
defineProps<{ locale: string }>()
const { t, tx } = useSite()
const settings = useSettings()
</script>

<template>
  <Head :title="t('site.contacts.title')" />
  <div class="pt"><div class="wrap">
    <nav class="crumbs" aria-label="breadcrumbs"><SiteLink to="/">{{ t('site.nav.home') }}</SiteLink><span>/</span><span>{{ t('site.contacts.title') }}</span></nav>
    <h1>{{ t('site.contacts.title') }}</h1>
    <div class="sp20" />
    <div class="g3">
      <div class="ci"><span class="t">{{ t('site.contacts.addr') }}</span><span class="v">{{ tx(settings?.address) }}</span></div>
      <div class="ci"><span class="t">{{ t('site.contacts.phone') }}</span><a class="v" :href="telHref(settings?.phone ?? '')">{{ settings?.phone }}</a><span class="small">{{ t('site.contacts.tap') }}</span></div>
      <div class="ci"><span class="t">{{ t('site.contacts.hours') }}</span>
        <div class="hrs"><template v-for="h in settings?.hours ?? []" :key="h.days.hy"><span>{{ tx(h.days) }}</span><b>{{ tx(h.time) }}</b></template></div>
      </div>
    </div>
    <div class="sp20" />
    <div class="ci"><span class="t">{{ t('site.contacts.msg') }}</span>
      <div class="row wrapx">
        <a class="pill wa" :href="`https://wa.me/${(settings?.whatsapp ?? '').replace(/\D/g, '')}`" target="_blank" rel="noopener"><IconBrandWhatsapp :size="18" />WhatsApp</a>
        <a class="pill ol" href="#"><IconBrandTelegram :size="18" />Telegram</a>
        <a class="pill ol" href="#"><IconBrandViber :size="18" />Viber</a>
        <button v-press type="button" class="pill nv" @click="openChat()"><IconMessageCircle :size="18" />{{ t('site.contacts.writeUs') }}</button>
      </div>
    </div>
    <div class="endgap" />
  </div></div>
  <SiteMap />
</template>
