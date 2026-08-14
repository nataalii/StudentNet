<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import api from '../lib/api'
import { useAuthStore } from '../stores/auth'
import { useComposer } from '../composables/useComposer'
import { initials } from '../lib/format'
import PostCard from '../components/PostCard.vue'
import PostSkeleton from '../components/PostSkeleton.vue'
import Icon from '../components/Icon.vue'

const auth = useAuthStore()
const composer = useComposer()

const greeting = computed(() => {
  const h = new Date().getHours()
  const part = h < 12 ? 'Good morning' : h < 18 ? 'Good afternoon' : 'Good evening'
  const first = auth.user?.name?.split(' ')[0] || ''
  return first ? `${part}, ${first}` : part
})

const posts = ref([])
const loading = ref(true)
const loadingMore = ref(false)
const nextPage = ref(null)

async function loadFeed(url = '/posts') {
  const { data } = await api.get(url)
  posts.value.push(...data.data)
  nextPage.value = data.next_page_url
}

let unsub
onMounted(async () => {
  unsub = composer.onCreated((post) => posts.value.unshift(post))
  try {
    await loadFeed()
  } finally {
    loading.value = false
  }
})
onUnmounted(() => unsub && unsub())

async function loadMore() {
  if (!nextPage.value) return
  loadingMore.value = true
  try {
    const path = nextPage.value.replace(/^.*\/api/, '')
    await loadFeed(path)
  } finally {
    loadingMore.value = false
  }
}

function onDeleted(id) {
  posts.value = posts.value.filter((p) => p.id !== id)
}
</script>

<template>
  <div class="feed">
    <div class="feed-head">
      <h1>{{ greeting }}</h1>
      <p class="muted">Here's what's happening across campus today.</p>
    </div>

    <!-- Compose trigger -->
    <button class="compose-trigger card card-hover pressable" @click="composer.open()">
      <div class="avatar sm">
        <img v-if="auth.user?.avatar_url" :src="auth.user.avatar_url" alt="" />
        <template v-else>{{ initials(auth.user?.name) }}</template>
      </div>
      <span class="ct-placeholder">Share something with your peers…</span>
      <span class="btn btn-primary btn-sm ct-btn"><Icon name="plus" :size="16" /> Post</span>
    </button>

    <!-- Loading skeletons -->
    <template v-if="loading">
      <PostSkeleton v-for="n in 4" :key="n" />
    </template>

    <template v-else>
      <!-- Empty state -->
      <div v-if="posts.length === 0" class="empty card">
        <div class="empty-icon"><Icon name="inbox" :size="26" /></div>
        <h3>Your feed is quiet</h3>
        <p>Be the first to share something with the community.</p>
        <button class="btn btn-primary" style="margin-top: 16px" @click="composer.open()">
          <Icon name="plus" :size="16" /> Create a post
        </button>
      </div>

      <!-- Feed -->
      <TransitionGroup v-else name="list" tag="div">
        <PostCard
          v-for="(post, i) in posts"
          :key="post.id"
          :post="post"
          :style="{ animationDelay: `${Math.min(i, 6) * 0.05}s` }"
          class="animate-in"
          @deleted="onDeleted"
        />
      </TransitionGroup>

      <div v-if="nextPage" class="center" style="margin-top: 6px">
        <button class="btn btn-outline" :disabled="loadingMore" @click="loadMore">
          <span v-if="loadingMore" class="spinner"></span>
          {{ loadingMore ? 'Loading…' : 'Load more posts' }}
        </button>
      </div>
      <p v-else-if="posts.length" class="muted center end-note">You're all caught up</p>
    </template>
  </div>
</template>

<style scoped>
.feed-head { margin-bottom: 20px; }
.feed-head h1 { font-size: 1.55rem; letter-spacing: -0.025em; }
.feed-head p { font-size: 0.9rem; margin-top: 4px; }

.compose-trigger {
  display: flex;
  align-items: center;
  gap: 13px;
  width: 100%;
  margin-bottom: 18px;
  padding: 15px 18px;
  cursor: pointer;
  text-align: left;
  font: inherit;
}
.ct-placeholder { flex: 1; color: var(--muted); font-size: 0.95rem; }
.ct-btn { pointer-events: none; }

.end-note { margin-top: 22px; font-size: 0.86rem; letter-spacing: 0.04em; }

@media (max-width: 640px) {
  .ct-placeholder { font-size: 0.9rem; }
}
</style>
