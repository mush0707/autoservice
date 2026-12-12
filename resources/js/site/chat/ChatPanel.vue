<script setup lang="ts">
import { IconChevronDown, IconMicrophone, IconMinus, IconSend, IconWorldWww, IconX } from '@tabler/icons-vue'
import { computed, nextTick, onMounted, ref, toRef, watch } from 'vue'
import { useLayer } from '@/ui/useLayer'
import { vPress } from '@/ui/press'
import { api } from '../api'
import type { Car, Purpose } from '../api/types'
import { CHAT_LIMITS } from '../api/mock/chat'
import { money } from '../format'
import { useSettings, useSite } from '../useSite'
import CarPic from '../components/CarPic.vue'
import SiteLink from '../components/SiteLink.vue'
import Spark from '../components/Spark.vue'
import ChatCard from './ChatCard.vue'
import { act, chat, closeChat, retry, say, tooLong } from './store'

/**
 * The assistant's chat (A1–A8; the design's chat panel): a 400 px panel from the right on a desktop, the whole screen on a
 * phone (B-SITE-26). On a phone's first visit it opens as the site itself (P1m, D-AS-38): the dealer, the cars as cards, the
 * purpose question, «Դիտել կայքը» and the other directions (more than four → «Ավելին», B-SITE-27). The composer writes;
 * the voice is «Շուտով» (A1). Escape closes it (B-BASE-9, the kit's layers).
 */
const props = defineProps<{ phone: boolean }>()
const { t } = useSite()
const settings = useSettings()
const panel = ref<HTMLElement | null>(null)
const body = ref<HTMLElement | null>(null)
const text = ref('')
const showroom = ref<Car[]>([])
const moreDirs = ref(false)
const open = toRef(chat, 'open')
useLayer(open, panel, closeChat, () => true, props.phone ? 'sheet' : 'popover')

const long = computed(() => tooLong(text.value))
const status = computed(() => (chat.failed ? t('site.chat.offline') : chat.pending ? t('site.chat.writing') : t('site.chat.online')))
const DIRS: Purpose[] = ['buy', 'test_drive', 'part', 'service', 'question', 'other']
const dirs = computed(() => (moreDirs.value ? DIRS : DIRS.slice(0, 4)))

onMounted(() => {
  if (chat.intro) api.cars.list({ showroom: true }).then((p) => (showroom.value = p.data.slice(0, 3))).catch(() => {})
})

async function toBottom() {
  await nextTick()
  body.value?.scrollTo({ top: body.value.scrollHeight })
}
watch(() => [chat.messages.length, chat.pending, chat.open], toBottom)
onMounted(toBottom)

function send() {
  if (!text.value.trim() || long.value || chat.pending) return
  void say(text.value)
  text.value = ''
}
function onKey(e: KeyboardEvent) {
  if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
    e.preventDefault()
    send()
  }
}
/** P1m: «Դիտել կայքը» closes the phone's opening — the site in its own phone layout. */
function viewSite() {
  chat.intro = false
  closeChat()
}
function direction(p: Purpose) {
  chat.intro = false
  void act({ type: 'purpose', purpose: p }, t(`site.chat.p.${p}`))
}
</script>

<template>
  <section ref="panel" class="cp" role="dialog" :aria-modal="phone" :aria-label="t('site.chat.name')" tabindex="-1">
    <header class="cph">
      <Spark :size="40" :err="!!chat.failed" />
      <span class="col sp nogap">
        <span class="nm">{{ t('site.chat.name') }} · {{ settings?.name ?? '' }}</span>
        <span class="stt" aria-live="polite"><i :class="{ off: chat.failed }" />{{ status }}</span>
      </span>
      <button v-if="!phone" v-press type="button" class="ib" :aria-label="t('site.chat.minimize')" @click="closeChat"><IconMinus :size="18" /></button>
      <button v-press type="button" class="ib" :aria-label="t('site.chat.close')" @click="closeChat"><IconX :size="18" /></button>
    </header>

    <div ref="body" class="cpb" aria-live="polite">
      <template v-if="chat.intro">
        <div class="m-a"><Spark />{{ t('site.chat.gHi1', { name: settings?.name ?? '' }) }} {{ t('site.chat.gHi2') }}</div>
        <div v-if="showroom.length" class="m-a"><Spark />{{ t('site.chat.gCars') }}</div>
        <div class="m-card">
          <SiteLink v-for="c in showroom" :key="c.id" class="mini" :to="`/car/${c.id}`" @click="chat.intro = false">
            <span class="pic"><CarPic :stroke="5" /></span>
            <span class="col"><span class="nm">{{ c.make }} {{ c.model }} · {{ c.year }}</span><b>{{ c.price !== null ? money(c.price) : t('site.common.onRequest') }}</b></span>
          </SiteLink>
        </div>
        <div class="m-a"><Spark />{{ t('site.bot.hello') }}</div>
        <div class="m-card intro-dirs">
          <button v-press type="button" class="pill full" @click="viewSite"><IconWorldWww :size="18" />{{ t('site.chat.viewSite') }}</button>
          <div class="chips">
            <button v-for="p in dirs" :key="p" v-press type="button" class="qc" @click="direction(p)">{{ t(`site.chat.p.${p}`) }}</button>
            <button v-press type="button" class="qc" :aria-expanded="moreDirs" @click="moreDirs = !moreDirs">
              {{ moreDirs ? t('site.chat.lessDirs') : t('site.chat.moreDirs') }}<IconChevronDown :size="14" :style="{ transform: moreDirs ? 'rotate(180deg)' : 'none' }" />
            </button>
          </div>
        </div>
      </template>

      <template v-for="(m, i) in chat.messages" :key="m.id">
        <div v-if="m.role === 'agent'" class="m-a"><Spark />{{ m.text }}</div>
        <template v-else>
          <div class="m-u" :class="{ fail: m.id < 0 }">{{ m.text }}</div>
          <div v-if="m.id < 0" class="m-fail" role="alert">
            {{ t('site.chat.notSent') }}
            <button v-press type="button" class="pill ol sm" @click="retry">{{ t('site.chat.retry') }}</button>
          </div>
        </template>
        <ChatCard v-for="(c, k) in m.cards" :key="`${m.id}-${k}`" :card="c" :last="i === chat.messages.length - 1" />
      </template>
      <div v-if="chat.failed" class="m-a"><Spark err />{{ t('site.chat.errL') }}</div>
      <div v-if="chat.pending" class="m-a"><Spark /><span class="typ" :aria-label="t('site.chat.writing')"><i /><i /><i /></span></div>
    </div>

    <form class="cpc" @submit.prevent="send">
      <div v-if="long || chat.error" class="limit" role="alert"><span>{{ chat.error || t('site.err.chatLong') }}</span><span>{{ t('site.chat.count', { n: text.length, max: CHAT_LIMITS.chars }) }}</span></div>
      <div class="cpi">
        <textarea v-model="text" class="in" rows="1" :class="{ err: long }" :placeholder="t('site.chat.ph')" :aria-label="t('site.chat.ph')" :aria-invalid="long" @keydown="onKey" />
        <button type="button" class="ib" disabled :aria-label="t('site.chat.mic')" :title="t('site.common.soon')"><IconMicrophone :size="18" /></button>
        <button v-press type="submit" class="snd" :disabled="!text.trim() || long || chat.pending" :aria-label="t('site.chat.send')"><IconSend :size="18" /></button>
      </div>
    </form>
  </section>
</template>
