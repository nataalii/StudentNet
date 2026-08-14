<script setup>
import { ref } from 'vue'
import { RouterLink } from 'vue-router'
import api from '../lib/api'
import { useAuthStore } from '../stores/auth'
import { useToast } from '../composables/useToast'
import { initials, timeAgo } from '../lib/format'
import Icon from './Icon.vue'

const props = defineProps({ post: { type: Object, required: true } })
const emit = defineEmits(['deleted'])

const auth = useAuthStore()
const { success, error, info } = useToast()

const liked = ref(props.post.liked_by_me)
const likesCount = ref(props.post.likes_count ?? 0)
const commentsCount = ref(props.post.comments_count ?? 0)
const likeBurst = ref(false)

const showComments = ref(false)
const comments = ref([])
const commentsLoaded = ref(false)
const loadingComments = ref(false)
const newComment = ref('')
const busy = ref(false)
const menuOpen = ref(false)

const isOwner = () => auth.user && auth.user.id === props.post.user_id

async function toggleLike() {
  liked.value = !liked.value
  likesCount.value += liked.value ? 1 : -1
  if (liked.value) {
    likeBurst.value = false
    requestAnimationFrame(() => (likeBurst.value = true))
  }
  try {
    const { data } = await api.post(`/posts/${props.post.id}/like`)
    liked.value = data.liked
    likesCount.value = data.likes_count
  } catch (e) {
    liked.value = !liked.value
    likesCount.value += liked.value ? 1 : -1
    error('Could not update like')
  }
}

async function toggleComments() {
  showComments.value = !showComments.value
  if (showComments.value && !commentsLoaded.value) {
    loadingComments.value = true
    try {
      const { data } = await api.get(`/posts/${props.post.id}`)
      comments.value = data.comments || []
      commentsLoaded.value = true
    } finally {
      loadingComments.value = false
    }
  }
}

async function addComment() {
  if (!newComment.value.trim()) return
  busy.value = true
  try {
    const { data } = await api.post(`/posts/${props.post.id}/comments`, { body: newComment.value })
    comments.value.unshift(data)
    commentsCount.value += 1
    newComment.value = ''
  } catch (e) {
    error('Could not post comment')
  } finally {
    busy.value = false
  }
}

async function deleteComment(id) {
  await api.delete(`/comments/${id}`)
  comments.value = comments.value.filter((c) => c.id !== id)
  commentsCount.value -= 1
}

async function deletePost() {
  menuOpen.value = false
  if (!confirm('Delete this post?')) return
  try {
    await api.delete(`/posts/${props.post.id}`)
    emit('deleted', props.post.id)
    success('Post deleted')
  } catch (e) {
    error('Could not delete post')
  }
}

function share() {
  const url = `${window.location.origin}/users/${props.post.user.id}`
  navigator.clipboard?.writeText(url).then(
    () => info('Profile link copied'),
    () => info('Could not copy link')
  )
}
</script>

<template>
  <article class="post card card-hover">
    <header class="post-head">
      <RouterLink :to="`/users/${post.user.id}`" class="avatar">
        <img v-if="post.user.avatar_url" :src="post.user.avatar_url" alt="" />
        <template v-else>{{ initials(post.user.name) }}</template>
      </RouterLink>
      <div class="post-meta">
        <RouterLink :to="`/users/${post.user.id}`" class="author">{{ post.user.name }}</RouterLink>
        <div class="sub muted">
          <span v-if="post.user.university">{{ post.user.university }} · </span>{{ timeAgo(post.created_at) }}
        </div>
      </div>
      <div v-if="isOwner()" class="menu-wrap">
        <button class="icon-btn" aria-label="Post options" @click.stop="menuOpen = !menuOpen"><Icon name="more" :size="18" /></button>
        <div v-if="menuOpen" class="menu-backdrop" @click="menuOpen = false"></div>
        <Transition name="menu">
          <div v-if="menuOpen" class="post-menu card" @click.stop>
            <button class="menu-item danger" @click="deletePost">
              <Icon name="trash" :size="17" /> Delete post
            </button>
          </div>
        </Transition>
      </div>
    </header>

    <p class="post-body">{{ post.body }}</p>

    <div class="actions">
      <button class="action like" :class="{ on: liked }" @click="toggleLike">
        <span class="heart-wrap">
          <Icon name="heart" :size="19" :class="{ beat: likeBurst }" :style="liked ? 'fill: currentColor' : ''" />
          <span class="burst-ring" :class="{ go: likeBurst }"></span>
        </span>
        <span>{{ likesCount }}</span>
      </button>
      <button class="action" :class="{ on: showComments }" @click="toggleComments">
        <Icon name="comment" :size="19" />
        <span>{{ commentsCount }}</span>
      </button>
      <button class="action" @click="share">
        <Icon name="share" :size="18" />
      </button>
    </div>

    <!-- Comments -->
    <Transition name="expand">
      <div v-if="showComments" class="comments">
        <form class="comment-form" @submit.prevent="addComment">
          <div class="avatar xs">{{ initials(auth.user?.name) }}</div>
          <input v-model="newComment" placeholder="Add a comment…" />
          <button class="btn btn-primary btn-sm" :disabled="busy || !newComment.trim()">Send</button>
        </form>

        <div v-if="loadingComments" class="muted center" style="padding: 10px; font-size: 0.85rem">
          Loading comments…
        </div>
        <p v-else-if="comments.length === 0" class="muted center" style="padding: 8px; font-size: 0.86rem">
          No comments yet — start the conversation.
        </p>

        <TransitionGroup name="list" tag="div" class="comment-list">
          <div v-for="c in comments" :key="c.id" class="comment">
            <div class="avatar xs">{{ initials(c.user?.name) }}</div>
            <div class="comment-body">
              <div class="bubble">
                <span class="c-author">{{ c.user?.name }}</span>
                <span class="muted c-time"> · {{ timeAgo(c.created_at) }}</span>
                <p>{{ c.body }}</p>
              </div>
            </div>
            <button
              v-if="auth.user && auth.user.id === c.user_id"
              class="icon-btn c-del"
              aria-label="Delete comment"
              @click="deleteComment(c.id)"
            >
              <Icon name="trash" :size="15" />
            </button>
          </div>
        </TransitionGroup>
      </div>
    </Transition>
  </article>
</template>

<style scoped>
.post { margin-bottom: 16px; }
.post-head { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; }
.post-meta { flex: 1; min-width: 0; }
.author { color: var(--text); font-weight: 650; font-size: 0.95rem; letter-spacing: -0.01em; }
.author:hover { color: var(--accent); text-decoration: none; }
.sub { font-size: 0.78rem; margin-top: 2px; }
.post-body { color: var(--text); font-size: 1rem; line-height: 1.6; white-space: pre-wrap; word-break: break-word; }

.menu-wrap { position: relative; }
.menu-backdrop { position: fixed; inset: 0; z-index: 15; }
.post-menu { position: absolute; right: 0; top: calc(100% + 4px); padding: 6px; min-width: 170px; box-shadow: var(--shadow-lg); z-index: 20; }
.menu-item {
  display: flex; align-items: center; gap: 10px; width: 100%;
  padding: 9px 11px; border: none; background: transparent; color: var(--text-2);
  font: inherit; font-weight: 500; border-radius: var(--r-sm); cursor: pointer; text-align: left;
}
.menu-item:hover { background: var(--surface-hover); }
.menu-item.danger { color: var(--rose); }

.actions { display: flex; align-items: center; gap: 4px; margin-top: 16px; }
.action {
  display: inline-flex; align-items: center; gap: 7px;
  padding: 7px 12px; border: none; border-radius: var(--r-md);
  background: transparent; color: var(--text-2);
  font: inherit; font-size: 0.85rem; font-weight: 600; cursor: pointer;
  transition: background var(--dur) var(--ease), color var(--dur) var(--ease), transform var(--dur);
}
.action:hover { background: var(--surface-hover); color: var(--text); }
.action:active { transform: scale(0.94); }
.action.on { color: var(--accent-strong); }
.action.like.on { color: var(--like); }
.heart-wrap { position: relative; display: inline-grid; place-items: center; }
.heart-wrap :deep(svg.beat) { animation: pop 0.45s var(--spring); }

.comments { margin-top: 14px; padding-top: 14px; border-top: 1px solid var(--border); overflow: hidden; }
.comment-form { display: flex; align-items: center; gap: 9px; margin-bottom: 14px; }
.comment-form input { flex: 1; padding: 9px 13px; }
.comment-list { display: flex; flex-direction: column; gap: 10px; }
.comment { display: flex; align-items: flex-start; gap: 9px; }
.comment-body { flex: 1; min-width: 0; }
.bubble { background: var(--surface-2); border: 1px solid var(--border); border-radius: 4px var(--r-md) var(--r-md) var(--r-md); padding: 9px 13px; }
.c-author { font-weight: 700; font-size: 0.85rem; color: var(--text); }
.c-time { font-size: 0.74rem; }
.bubble p { font-size: 0.9rem; color: var(--text-2); margin-top: 2px; word-break: break-word; }
.c-del { width: 30px; height: 30px; opacity: 0; transition: opacity var(--dur); }
.comment:hover .c-del { opacity: 0.7; }
.c-del:hover { opacity: 1; color: var(--rose); }

.expand-enter-active, .expand-leave-active { transition: all 0.3s var(--ease); }
.expand-enter-from, .expand-leave-to { opacity: 0; max-height: 0; }
.expand-enter-to, .expand-leave-from { max-height: 800px; }
.menu-enter-active { transition: all 0.18s var(--ease-out); }
.menu-leave-active { transition: all 0.12s var(--ease); }
.menu-enter-from, .menu-leave-to { opacity: 0; transform: scale(0.95) translateY(-4px); }
</style>
