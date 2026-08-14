<script setup>
import { ref, onMounted, watch, computed } from 'vue'
import { RouterLink } from 'vue-router'
import api from '../lib/api'
import { useAuthStore } from '../stores/auth'
import { useToast } from '../composables/useToast'
import { initials } from '../lib/format'
import PostCard from '../components/PostCard.vue'
import PostSkeleton from '../components/PostSkeleton.vue'
import Icon from '../components/Icon.vue'
import AnimatedNumber from '../components/AnimatedNumber.vue'

const props = defineProps({ id: { type: [String, Number], required: true } })
const auth = useAuthStore()
const { success, error } = useToast()

const profile = ref(null)
const posts = ref([])
const loading = ref(true)

const editing = ref(false)
const form = ref({ name: '', university: '', bio: '', avatar_url: '' })
const saving = ref(false)

const isMe = computed(() => auth.user && auth.user.id === Number(props.id))
const likesReceived = computed(() =>
  posts.value.reduce((sum, p) => sum + (p.likes_count || 0), 0)
)

async function load() {
  loading.value = true
  try {
    const { data } = await api.get(`/users/${props.id}`)
    profile.value = data.user
    posts.value = data.posts
  } catch (e) {
    error('Could not load profile')
  } finally {
    loading.value = false
  }
}

function startEdit() {
  form.value = {
    name: profile.value.name,
    university: profile.value.university || '',
    bio: profile.value.bio || '',
    avatar_url: profile.value.avatar_url || '',
  }
  editing.value = true
}

async function saveProfile() {
  saving.value = true
  try {
    const { data } = await api.put('/profile', form.value)
    profile.value = { ...profile.value, ...data }
    auth.user = { ...auth.user, ...data }
    editing.value = false
    success('Profile updated')
  } catch (e) {
    error('Could not save profile')
  } finally {
    saving.value = false
  }
}

function onDeleted(id) {
  posts.value = posts.value.filter((p) => p.id !== id)
}

onMounted(load)
watch(() => props.id, load)
</script>

<template>
  <div class="profile">
    <template v-if="loading">
      <div class="card" style="padding: 0; overflow: hidden; margin-bottom: 16px">
        <div class="skeleton" style="height: 150px; border-radius: 0"></div>
        <div style="padding: 0 22px 22px">
          <div class="skeleton" style="width: 96px; height: 96px; border-radius: 50%; margin-top: -48px"></div>
          <div class="skeleton" style="width: 40%; height: 18px; margin-top: 14px"></div>
          <div class="skeleton" style="width: 60%; height: 12px; margin-top: 10px"></div>
        </div>
      </div>
      <PostSkeleton v-for="n in 2" :key="n" />
    </template>

    <template v-else-if="profile">
      <!-- Profile header -->
      <section class="card profile-card animate-in">
        <div class="cover"></div>
        <div class="p-body">
          <div class="p-top">
            <div class="avatar lg ring">
              <img v-if="profile.avatar_url" :src="profile.avatar_url" alt="" />
              <template v-else>{{ initials(profile.name) }}</template>
            </div>
            <button v-if="isMe && !editing" class="btn btn-outline btn-sm edit-btn" @click="startEdit">
              <Icon name="settings" :size="16" /> Edit profile
            </button>
            <RouterLink v-else-if="!isMe" :to="`/messages/${profile.id}`" class="btn btn-primary btn-sm edit-btn">
              <Icon name="message" :size="16" /> Message
            </RouterLink>
          </div>

          <h1>{{ profile.name }}</h1>
          <div class="p-uni muted">
            <span v-if="profile.university" class="chip"><Icon name="graduation" :size="14" /> {{ profile.university }}</span>
          </div>
          <p v-if="profile.bio" class="p-bio">{{ profile.bio }}</p>
          <p v-else-if="isMe" class="p-bio muted">Add a bio to tell people about yourself.</p>

          <div class="stats">
            <div class="stat"><strong><AnimatedNumber :value="profile.posts_count ?? posts.length" /></strong><span class="muted">Posts</span></div>
            <div class="stat"><strong><AnimatedNumber :value="likesReceived" /></strong><span class="muted">Likes received</span></div>
            <div class="stat"><strong><AnimatedNumber :value="profile.likes_count ?? 0" /></strong><span class="muted">Likes given</span></div>
          </div>
        </div>
      </section>

      <!-- Edit form -->
      <Transition name="expand">
        <form v-if="editing" class="card edit-card" @submit.prevent="saveProfile">
          <h3 style="margin-bottom: 16px">Edit profile</h3>
          <div class="field">
            <label>Name</label>
            <input v-model="form.name" type="text" />
          </div>
          <div class="field">
            <label>University</label>
            <input v-model="form.university" type="text" placeholder="e.g. BTU" />
          </div>
          <div class="field">
            <label>Bio</label>
            <textarea v-model="form.bio" maxlength="1000" placeholder="A little about you…"></textarea>
          </div>
          <div class="field">
            <label>Avatar URL</label>
            <input v-model="form.avatar_url" type="url" placeholder="https://…" />
          </div>
          <div class="row" style="justify-content: flex-end; gap: 10px">
            <button type="button" class="btn btn-ghost" @click="editing = false">Cancel</button>
            <button class="btn btn-primary" :disabled="saving">
              <span v-if="saving" class="spinner"></span>{{ saving ? 'Saving…' : 'Save changes' }}
            </button>
          </div>
        </form>
      </Transition>

      <!-- Tabs -->
      <div class="tabs">
        <button class="tab active">Posts</button>
      </div>

      <div v-if="posts.length === 0" class="empty card">
        <div class="empty-icon"><Icon name="inbox" :size="26" /></div>
        <h3>No posts yet</h3>
        <p>{{ isMe ? 'You have not posted anything yet.' : "This student hasn't posted yet." }}</p>
      </div>
      <PostCard v-for="post in posts" :key="post.id" :post="post" @deleted="onDeleted" />
    </template>
  </div>
</template>

<style scoped>
.profile-card { padding: 0; overflow: hidden; margin-bottom: 18px; }
.cover { height: 132px; background: var(--grad-cover); }
.p-body { padding: 0 26px 24px; }
.p-top { display: flex; align-items: flex-end; justify-content: space-between; margin-bottom: 16px; }
.avatar.lg { margin-top: -46px; font-size: 2rem; }
.edit-btn { margin-bottom: 4px; }
.profile-card h1 { font-size: 1.55rem; letter-spacing: -0.025em; }
.p-uni { margin-top: 9px; }
.p-bio { margin-top: 13px; color: var(--text-2); font-size: 0.98rem; line-height: 1.6; }
.stats { display: flex; gap: 30px; margin-top: 20px; padding-top: 20px; border-top: 1px solid var(--border); }
.stat { display: flex; flex-direction: column; gap: 2px; }
.stat strong { font-family: var(--font-display); font-size: 1.35rem; color: var(--text); letter-spacing: -0.02em; }
.stat span { font-size: 0.8rem; }

.edit-card { margin-bottom: 18px; }
.tabs { display: flex; gap: 4px; margin-bottom: 16px; border-bottom: 1px solid var(--border); }
.tab {
  padding: 12px 18px; border: none; background: transparent;
  font: inherit; font-weight: 700; color: var(--muted); cursor: pointer;
  border-bottom: 2.5px solid transparent; margin-bottom: -1px;
}
.tab.active { color: var(--text); border-bottom-color: var(--accent); }

.expand-enter-active, .expand-leave-active { transition: all 0.3s var(--ease); overflow: hidden; }
.expand-enter-from, .expand-leave-to { opacity: 0; max-height: 0; margin-bottom: 0; }
.expand-enter-to, .expand-leave-from { max-height: 700px; }

@media (max-width: 640px) {
  .stats { gap: 18px; }
}
</style>
