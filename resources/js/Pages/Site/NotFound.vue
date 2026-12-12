<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import { IconMessageCircle, IconSearch } from '@tabler/icons-vue'
import { ref } from 'vue'
import { vPress } from '@/ui/press'
import { useSite } from '@/site/useSite'
import { openChat } from '@/site/chat/store'
import SiteLink from '@/site/components/SiteLink.vue'
import Spark from '@/site/components/Spark.vue'

/** P10 — 404: a search and the assistant «Չգտա այս էջը» (B-SITE-24). */
defineProps<{ locale: string }>()
const { t, href } = useSite()
const q = ref('')
</script>

<template>
  <Head :title="t('site.state.e404H')" />
  <div class="pt"><div class="wrap errp">
    <span class="code">404</span>
    <h1>{{ t('site.state.e404H') }}</h1>
    <p class="lead">{{ t('site.state.e404P') }}</p>
    <form class="searchrow" role="search" :action="href('/parts')" method="get">
      <input v-model="q" name="q" class="in" type="search" :placeholder="t('site.state.searchSite')" :aria-label="t('site.state.searchSite')" />
      <button v-press type="submit" class="pill"><IconSearch :size="16" /><span class="hide-m">{{ t('site.common.search') }}</span></button>
    </form>
    <div class="m-a nf"><Spark />{{ t('site.state.e404Bot') }}</div>
    <div class="row wrapx"><SiteLink class="pill ol" to="/">{{ t('site.common.toHome') }}</SiteLink><button v-press type="button" class="pill nv" @click="openChat()"><IconMessageCircle :size="16" />{{ t('site.common.askChat') }}</button></div>
  </div></div>
</template>
