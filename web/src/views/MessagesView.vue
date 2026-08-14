<script setup>
import { ref, computed, watch, onMounted, onUnmounted, nextTick } from 'vue'
import { RouterLink } from 'vue-router'
import api from '../lib/api'
import { useAuthStore } from '../stores/auth'
import { useUnread } from '../composables/useUnread'
import { initials, timeAgo } from '../lib/format'
import Icon from '../components/Icon.vue'

const props = defineProps({ id: { type: [String, Number], default: null } })

const auth = useAuthStore()
const unread = useUnread()

const conversations = ref([])
const loadingConvos = ref(true)
const q = ref('')

const threadUser = ref(null)
const messages = ref([])
const loadingThread = ref(false)

const draft = ref('')
const sending = ref(false)
const scrollEl = ref(null)

const meId = computed(() => auth.user?.id)

const filteredConvos = computed(() => {
  const term = q.value.trim().toLowerCase()
  if (!term) return conversations.value
  return conversations.value.filter(
    (c) =>
      c.user.name.toLowerCase().includes(term) ||
      (c.user.university || '').toLowerCase().includes(term)
  )
})

function clockTime(iso) {
  return new Date(iso).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
}

function scrollToBottom() {
  nextTick(() => {
    if (scrollEl.value) scrollEl.value.scrollTop = scrollEl.value.scrollHeight
  })
}

async function loadConversations(silent = false) {
  if (!silent) loadingConvos.value = true
  try {
    const { data } = await api.get('/conversations')
    conversations.value = data
  } finally {
    loadingConvos.value = false
  }
}

async function loadThread(userId, silent = false) {
  if (!silent) {
    loadingThread.value = true
    messages.value = []
    threadUser.value = null
  }
  try {
    const { data } = await api.get(`/messages/${userId}`)
    threadUser.value = data.user
    const grew = data.messages.length !== messages.value.length
    messages.value = data.messages
    // Clear unread for this conversation locally + globally.
    const c = conversations.value.find((c) => c.user.id === Number(userId))
    if (c) c.unread = 0
    if (!silent || grew) scrollToBottom()
    unread.refresh()
  } finally {
    loadingThread.value = false
  }
}

async function send() {
  const body = draft.value.trim()
  if (!body || sending.value || !props.id) return
  sending.value = true
  try {
    const { data } = await api.post(`/messages/${props.id}`, { body })
    messages.value.push(data)
    draft.value = ''
    scrollToBottom()
    loadConversations(true)
  } finally {
    sending.value = false
  }
}

let timer
async function tick() {
  if (document.hidden) return
  loadConversations(true)
  unread.refresh()
  if (props.id) loadThread(props.id, true)
}

onMounted(() => {
  loadConversations()
  if (props.id) loadThread(props.id)
  timer = setInterval(tick, 4000)
})
onUnmounted(() => clearInterval(timer))

watch(
  () => props.id,
  (nid) => {
    if (nid) loadThread(nid)
    else {
      threadUser.value = null
      messages.value = []
    }
  }
)
</script>

<template>
  <div class="messages" :class="{ 'has-thread': !!id }">
    <!-- Conversation list -->
    <aside class="convos">
      <div class="convos-head">
        <h2>Messages</h2>
        <div class="search-box">
          <Icon name="search" :size="16" class="muted" />
          <input v-model="q" type="search" placeholder="Search conversations…" />
        </div>
      </div>

      <div class="convo-list">
        <template v-if="loadingConvos">
          <div v-for="n in 5" :key="n" class="convo">
            <div class="skeleton" style="width: 44px; height: 44px; border-radius: 50%"></div>
            <div style="flex: 1">
              <div class="skeleton" style="width: 45%; height: 11px; margin-bottom: 8px"></div>
              <div class="skeleton" style="width: 75%; height: 10px"></div>
            </div>
          </div>
        </template>

        <template v-else>
          <RouterLink
            v-for="c in filteredConvos"
            :key="c.user.id"
            :to="`/messages/${c.user.id}`"
            class="convo"
            :class="{ active: Number(id) === c.user.id, unread: c.unread > 0 }"
          >
            <div class="avatar">
              <img v-if="c.user.avatar_url" :src="c.user.avatar_url" alt="" />
              <template v-else>{{ initials(c.user.name) }}</template>
            </div>
            <div class="convo-main">
              <div class="convo-top">
                <span class="c-name">{{ c.user.name }}</span>
                <span class="c-time muted">{{ timeAgo(c.last_message.created_at) }}</span>
              </div>
              <div class="convo-bottom">
                <span class="c-preview">
                  <span v-if="c.last_message.from_me" class="muted">You: </span>{{ c.last_message.body }}
                </span>
                <span v-if="c.unread > 0" class="badge">{{ c.unread }}</span>
              </div>
            </div>
          </RouterLink>

          <div v-if="filteredConvos.length === 0" class="empty" style="padding: 32px 20px">
            <div class="empty-icon"><Icon name="message" :size="22" /></div>
            <h3>No conversations</h3>
            <p>Start one from a student's profile.</p>
          </div>
        </template>
      </div>
    </aside>

    <!-- Thread -->
    <section class="thread">
      <!-- No conversation selected (desktop) -->
      <div v-if="!id" class="thread-empty">
        <div class="empty-icon" style="width: 68px; height: 68px"><Icon name="message" :size="30" /></div>
        <h3>Your messages</h3>
        <p class="muted">Select a conversation to start chatting.</p>
      </div>

      <template v-else>
        <!-- Thread header -->
        <header class="thread-head">
          <RouterLink to="/messages" class="icon-btn back-btn" aria-label="Back">
            <Icon name="arrow-right" :size="20" style="transform: rotate(180deg)" />
          </RouterLink>
          <template v-if="threadUser">
            <RouterLink :to="`/users/${threadUser.id}`" class="avatar sm">
              <img v-if="threadUser.avatar_url" :src="threadUser.avatar_url" alt="" />
              <template v-else>{{ initials(threadUser.name) }}</template>
            </RouterLink>
            <div class="th-meta">
              <RouterLink :to="`/users/${threadUser.id}`" class="th-name">{{ threadUser.name }}</RouterLink>
              <span v-if="threadUser.university" class="muted th-uni">{{ threadUser.university }}</span>
            </div>
          </template>
        </header>

        <!-- Messages -->
        <div ref="scrollEl" class="bubbles">
          <div v-if="loadingThread" class="muted center" style="padding: 20px; font-size: 0.86rem">
            Loading…
          </div>
          <template v-else>
            <p v-if="messages.length === 0" class="muted center" style="padding: 28px; font-size: 0.9rem">
              No messages yet. Say hello!
            </p>
            <div
              v-for="m in messages"
              :key="m.id"
              class="bubble-row"
              :class="{ mine: m.sender_id === meId }"
            >
              <div class="bubble">
                {{ m.body }}
                <span class="b-time">{{ clockTime(m.created_at) }}</span>
              </div>
            </div>
          </template>
        </div>

        <!-- Composer -->
        <form class="composer" @submit.prevent="send">
          <input
            v-model="draft"
            placeholder="Write a message…"
            autocomplete="off"
          />
          <button class="btn btn-primary send-btn" :disabled="sending || !draft.trim()" aria-label="Send">
            <Icon name="arrow-right" :size="18" />
          </button>
        </form>
      </template>
    </section>
  </div>
</template>

<style scoped>
.messages {
  display: grid;
  grid-template-columns: 340px 1fr;
  height: calc(100vh - var(--topbar-h));
  background: var(--surface);
}

/* Conversations */
.convos { display: flex; flex-direction: column; border-right: 1px solid var(--border); min-height: 0; }
.convos-head { padding: 18px 16px 12px; border-bottom: 1px solid var(--border); }
.convos-head h2 { font-size: 1.15rem; letter-spacing: -0.02em; margin-bottom: 12px; }
.search-box {
  display: flex; align-items: center; gap: 8px;
  padding: 0 12px;
  background: var(--surface-2);
  border: 1px solid var(--border-strong);
  border-radius: var(--r-md);
}
.search-box:focus-within { border-color: var(--accent); box-shadow: 0 0 0 3px var(--ring); }
.search-box input { flex: 1; border: none; background: transparent; padding: 9px 0; font-size: 0.88rem; }
.search-box input:focus { box-shadow: none; }

.convo-list { flex: 1; overflow-y: auto; padding: 8px; }
.convo {
  display: flex; align-items: center; gap: 12px;
  padding: 10px 12px;
  border-radius: var(--r-md);
  color: var(--text);
  transition: background var(--dur) var(--ease);
}
.convo:hover { background: var(--surface-hover); text-decoration: none; }
.convo.active { background: var(--accent-soft); }
.convo-main { flex: 1; min-width: 0; }
.convo-top { display: flex; align-items: baseline; justify-content: space-between; gap: 8px; }
.c-name { font-weight: 650; font-size: 0.92rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.c-time { font-size: 0.72rem; flex: none; }
.convo-bottom { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: 2px; }
.c-preview {
  font-size: 0.82rem; color: var(--text-2);
  white-space: nowrap; overflow: hidden; text-overflow: ellipsis; flex: 1;
}
.convo.unread .c-preview { color: var(--text); font-weight: 600; }
.convo.unread .c-name { font-weight: 750; }

/* Thread */
.thread { display: flex; flex-direction: column; min-width: 0; min-height: 0; }
.thread-empty {
  flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center;
  text-align: center; color: var(--muted); gap: 4px;
}
.thread-empty h3 { color: var(--text); }

.thread-head {
  display: flex; align-items: center; gap: 11px;
  padding: 13px 20px;
  border-bottom: 1px solid var(--border);
  background: var(--surface);
}
.back-btn { display: none; }
.th-meta { display: flex; flex-direction: column; line-height: 1.25; }
.th-name { font-weight: 700; font-size: 0.96rem; color: var(--text); }
.th-name:hover { color: var(--accent); text-decoration: none; }
.th-uni { font-size: 0.76rem; }

.bubbles { flex: 1; overflow-y: auto; padding: 20px clamp(16px, 4vw, 32px); display: flex; flex-direction: column; gap: 8px; }
.bubble-row { display: flex; }
.bubble-row.mine { justify-content: flex-end; }
.bubble {
  position: relative;
  max-width: min(72%, 460px);
  padding: 9px 13px 8px;
  border-radius: 14px 14px 14px 4px;
  background: var(--surface-2);
  border: 1px solid var(--border);
  color: var(--text);
  font-size: 0.9rem;
  line-height: 1.5;
  word-break: break-word;
}
.bubble-row.mine .bubble {
  background: var(--accent);
  border-color: transparent;
  color: #fff;
  border-radius: 14px 14px 4px 14px;
}
.b-time { display: block; font-size: 0.64rem; opacity: 0.6; margin-top: 3px; text-align: right; }

.composer {
  display: flex; align-items: center; gap: 10px;
  padding: 12px clamp(12px, 3vw, 20px);
  border-top: 1px solid var(--border);
}
.composer input { flex: 1; border-radius: var(--r-md); }
.send-btn { width: 42px; height: 42px; padding: 0; border-radius: var(--r-md); flex: none; }

/* Responsive: one pane at a time on mobile */
@media (max-width: 900px) {
  .messages { grid-template-columns: 1fr; height: calc(100vh - var(--topbar-h) - 64px); }
  .messages.has-thread .convos { display: none; }
  .messages:not(.has-thread) .thread { display: none; }
  .back-btn { display: inline-grid; }
}
</style>
