<script setup>
import { ref, computed, onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import api from '../lib/api'
import { initials } from '../lib/format'
import PostCard from '../components/PostCard.vue'
import PostSkeleton from '../components/PostSkeleton.vue'
import Icon from '../components/Icon.vue'

const people = ref([])
const trending = ref([])
const universities = ref([])
const loading = ref(true)
const q = ref('')

const filteredPeople = computed(() => {
  const term = q.value.trim().toLowerCase()
  if (!term) return people.value
  return people.value.filter(
    (p) =>
      p.name.toLowerCase().includes(term) ||
      (p.university || '').toLowerCase().includes(term)
  )
})

onMounted(async () => {
  try {
    const { data } = await api.get('/explore')
    people.value = data.people
    trending.value = data.trending
    universities.value = data.universities
  } finally {
    loading.value = false
  }
})

function onDeleted(id) {
  trending.value = trending.value.filter((p) => p.id !== id)
}
</script>

<template>
  <div class="explore">
    <header class="explore-head">
      <div>
        <h1>Explore</h1>
        <p class="muted">Discover students, communities, and what's trending</p>
      </div>
    </header>

    <!-- Search -->
    <div class="search-box">
      <Icon name="search" :size="18" class="muted" />
      <input v-model="q" type="search" placeholder="Search students or universities…" />
    </div>

    <!-- Loading -->
    <template v-if="loading">
      <div class="people-grid">
        <div v-for="n in 4" :key="n" class="person card">
          <div class="skeleton" style="width: 52px; height: 52px; border-radius: 50%"></div>
          <div style="flex: 1">
            <div class="skeleton" style="width: 55%; height: 12px; margin-bottom: 8px"></div>
            <div class="skeleton" style="width: 35%; height: 10px"></div>
          </div>
        </div>
      </div>
      <PostSkeleton v-for="n in 2" :key="`s${n}`" />
    </template>

    <template v-else>
      <!-- Universities -->
      <section v-if="universities.length" class="uni-section">
        <div class="chips-row">
          <span
            v-for="u in universities"
            :key="u.university"
            class="chip"
          >
            <Icon name="graduation" :size="13" /> {{ u.university }}
            <span class="uni-count">{{ u.members }}</span>
          </span>
        </div>
      </section>

      <!-- People -->
      <section>
        <div class="section-head">
          <h2><Icon name="users" :size="18" /> People to discover</h2>
          <span class="muted count-pill">{{ filteredPeople.length }}</span>
        </div>

        <div v-if="filteredPeople.length" class="people-grid">
          <div v-for="p in filteredPeople" :key="p.id" class="person card card-hover">
            <RouterLink :to="`/users/${p.id}`" class="avatar md">
              <img v-if="p.avatar_url" :src="p.avatar_url" alt="" />
              <template v-else>{{ initials(p.name) }}</template>
            </RouterLink>
            <div class="person-info">
              <RouterLink :to="`/users/${p.id}`" class="p-name">{{ p.name }}</RouterLink>
              <div class="p-meta muted">
                <span v-if="p.university">{{ p.university }}</span>
                <span v-if="p.university" class="dot">·</span>
                <span>{{ p.posts_count }} {{ p.posts_count === 1 ? 'post' : 'posts' }}</span>
              </div>
            </div>
            <RouterLink :to="`/users/${p.id}`" class="btn btn-outline btn-sm">
              View
            </RouterLink>
          </div>
        </div>
        <div v-else class="empty card">
          <div class="empty-icon"><Icon name="search" :size="24" /></div>
          <h3>No matches</h3>
          <p>No students found for “{{ q }}”.</p>
        </div>
      </section>

      <!-- Trending -->
      <section style="margin-top: 30px">
        <div class="section-head">
          <h2><Icon name="trending" :size="18" /> Trending posts</h2>
        </div>
        <div v-if="trending.length === 0" class="empty card">
          <div class="empty-icon"><Icon name="trending" :size="24" /></div>
          <h3>Nothing trending yet</h3>
          <p>Popular posts will show up here.</p>
        </div>
        <PostCard
          v-for="post in trending"
          :key="post.id"
          :post="post"
          @deleted="onDeleted"
        />
      </section>
    </template>
  </div>
</template>

<style scoped>
.explore-head { margin-bottom: 20px; }
.explore-head h1 { font-size: 1.55rem; letter-spacing: -0.025em; }
.explore-head p { font-size: 0.9rem; margin-top: 4px; }

.search-box {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 0 14px;
  margin-bottom: 22px;
  background: var(--surface);
  border: 1px solid var(--border-strong);
  border-radius: var(--r-md);
  transition: border-color var(--dur), box-shadow var(--dur);
}
.search-box:focus-within { border-color: var(--accent); box-shadow: 0 0 0 3px var(--ring); }
.search-box input {
  flex: 1;
  border: none;
  background: transparent;
  padding: 12px 0;
}
.search-box input:focus { box-shadow: none; }

.uni-section { margin-bottom: 26px; }
.chips-row { display: flex; flex-wrap: wrap; gap: 8px; }
.uni-count {
  display: inline-grid; place-items: center;
  min-width: 18px; height: 18px; padding: 0 5px;
  margin-left: 2px;
  font-size: 0.68rem; font-weight: 700;
  color: var(--accent-strong); background: var(--accent-soft);
  border-radius: var(--r-full);
}

.section-head h2 { display: flex; align-items: center; gap: 8px; }
.section-head h2 :deep(svg) { color: var(--accent); }
.count-pill {
  font-size: 0.8rem; font-weight: 600;
  background: var(--surface-hover); border: 1px solid var(--border);
  padding: 2px 10px; border-radius: var(--r-full);
}

.people-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(258px, 1fr));
  gap: 12px;
  margin-bottom: 8px;
}
.person {
  display: flex;
  align-items: center;
  gap: 13px;
  padding: 15px 16px;
}
.person-info { flex: 1; min-width: 0; }
.p-name {
  display: block;
  color: var(--text);
  font-weight: 650;
  font-size: 0.94rem;
  letter-spacing: -0.01em;
  white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
.p-name:hover { color: var(--accent); text-decoration: none; }
.p-meta {
  display: flex; align-items: center; gap: 5px;
  font-size: 0.8rem; margin-top: 2px;
  white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
.dot { opacity: 0.6; }

@media (max-width: 640px) {
  .people-grid { grid-template-columns: 1fr; }
}
</style>
