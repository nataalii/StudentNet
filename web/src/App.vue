<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { RouterLink, RouterView, useRouter, useRoute } from 'vue-router'
import { useAuthStore } from './stores/auth'
import { useTheme } from './composables/useTheme'
import { useComposer } from './composables/useComposer'
import { useCommandPalette } from './composables/useCommandPalette'
import { useToast } from './composables/useToast'
import { useUnread } from './composables/useUnread'
import { initials } from './lib/format'
import Icon from './components/Icon.vue'
import ComposerModal from './components/ComposerModal.vue'
import CommandPalette from './components/CommandPalette.vue'
import ToastHost from './components/ToastHost.vue'

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()
const { isDark, toggle: toggleTheme } = useTheme()
const composer = useComposer()
const palette = useCommandPalette()
const { info } = useToast()
const unread = useUnread()

const menuOpen = ref(false)
const isMessages = computed(() => route.path.startsWith('/messages'))

const nav = computed(() => [
  { to: '/feed', label: 'Home', icon: 'home' },
  { to: '/explore', label: 'Explore', icon: 'compass' },
  { to: '/messages', label: 'Messages', icon: 'message', badge: true },
  { to: '#notifications', label: 'Notifications', icon: 'bell', soon: true },
  { to: `/users/${auth.user?.id}`, label: 'Profile', icon: 'user' },
])

const mobileNav = computed(() => [
  { to: '/feed', label: 'Home', icon: 'home' },
  { to: '/explore', label: 'Explore', icon: 'compass' },
  { to: '__compose', label: 'Post', icon: 'plus', compose: true },
  { to: '/messages', label: 'Chats', icon: 'message', badge: true },
  { to: `/users/${auth.user?.id}`, label: 'You', icon: 'user' },
])

function handleNav(item, e) {
  if (item.soon) {
    e?.preventDefault()
    info(`${item.label} is coming soon`)
    return
  }
  if (item.compose) {
    e?.preventDefault()
    composer.open()
  }
}

function isActive(to) {
  if (to.startsWith('#') || to === '__compose') return false
  if (to === '/feed') return route.path === '/feed' || route.path === '/'
  return route.path === to || route.path.startsWith(to + '/')
}

async function handleLogout() {
  menuOpen.value = false
  await auth.logout()
  router.push({ name: 'login' })
}

function onKeydown(e) {
  if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
    e.preventDefault()
    palette.toggle()
  }
}
function onClickOutside() {
  menuOpen.value = false
}

let unreadTimer
onMounted(() => {
  window.addEventListener('keydown', onKeydown)
  window.addEventListener('click', onClickOutside)
  if (auth.isAuthenticated) unread.refresh()
  unreadTimer = setInterval(() => {
    if (auth.isAuthenticated) unread.refresh()
  }, 20000)
})
onUnmounted(() => {
  window.removeEventListener('keydown', onKeydown)
  window.removeEventListener('click', onClickOutside)
  clearInterval(unreadTimer)
})
</script>

<template>
  <!-- Guests (landing / auth): full-bleed, no chrome -->
  <template v-if="!auth.isAuthenticated">
    <RouterView v-slot="{ Component }">
      <Transition name="fade-slide" mode="out-in">
        <component :is="Component" />
      </Transition>
    </RouterView>
    <ToastHost />
  </template>

  <!-- Authenticated app shell -->
  <div v-else class="shell">
    <!-- Sidebar (desktop) -->
    <aside class="sidebar">
      <RouterLink to="/feed" class="brand">
        <span class="brand-mark"><Icon name="graduation" :size="19" /></span>
        <span class="brand-name">StudentNet</span>
      </RouterLink>

      <nav class="side-nav">
        <RouterLink
          v-for="item in nav"
          :key="item.label"
          :to="item.soon ? '' : item.to"
          class="nav-item"
          :class="{ active: isActive(item.to) }"
          @click="handleNav(item, $event)"
        >
          <Icon :name="item.icon" :size="22" />
          <span>{{ item.label }}</span>
          <span v-if="item.soon" class="chip soon-chip">soon</span>
          <span v-if="item.badge && unread.count > 0" class="badge nav-badge">{{ unread.count }}</span>
        </RouterLink>
      </nav>

      <button class="btn btn-primary btn-block compose-btn" @click="composer.open()">
        <Icon name="plus" :size="18" /> New post
      </button>

      <div class="spacer"></div>

      <div class="side-user" @click.stop="menuOpen = !menuOpen">
        <div class="avatar sm">
          <img v-if="auth.user?.avatar_url" :src="auth.user.avatar_url" alt="" />
          <template v-else>{{ initials(auth.user?.name) }}</template>
        </div>
        <div class="side-user-meta">
          <strong>{{ auth.user?.name }}</strong>
          <span class="muted">{{ auth.user?.university || 'Student' }}</span>
        </div>
        <Icon name="settings" :size="18" class="muted" />

        <Transition name="menu">
          <div v-if="menuOpen" class="user-menu card" @click.stop>
            <RouterLink :to="`/users/${auth.user?.id}`" class="menu-item" @click="menuOpen = false">
              <Icon name="user" :size="18" /> My profile
            </RouterLink>
            <button class="menu-item" @click="toggleTheme">
              <Icon :name="isDark ? 'sun' : 'moon'" :size="18" />
              {{ isDark ? 'Light mode' : 'Dark mode' }}
            </button>
            <hr class="divider" style="margin: 6px 0" />
            <button class="menu-item danger" @click="handleLogout">
              <Icon name="logout" :size="18" /> Log out
            </button>
          </div>
        </Transition>
      </div>
    </aside>

    <!-- Main column -->
    <div class="main">
      <header class="topbar">
        <RouterLink to="/feed" class="brand mobile-brand">
          <span class="brand-mark sm"><Icon name="graduation" :size="16" /></span> StudentNet
        </RouterLink>
        <button class="search-trigger" @click="palette.open()">
          <Icon name="search" :size="18" />
          <span>Search or jump to…</span>
          <kbd>⌘K</kbd>
        </button>
        <div class="row" style="gap: 4px">
          <button class="icon-btn theme-toggle" :aria-label="isDark ? 'Light mode' : 'Dark mode'" @click="toggleTheme">
            <Icon :name="isDark ? 'sun' : 'moon'" :size="20" />
          </button>
          <button class="icon-btn mobile-only" aria-label="Search" @click="palette.open()">
            <Icon name="search" :size="20" />
          </button>
        </div>
      </header>

      <main class="content" :class="{ 'content--flush': isMessages }">
        <RouterView v-slot="{ Component }">
          <Transition name="fade-slide" mode="out-in">
            <component :is="Component" />
          </Transition>
        </RouterView>
      </main>
    </div>

    <!-- Mobile bottom nav -->
    <nav class="mobile-nav">
      <RouterLink
        v-for="item in mobileNav"
        :key="item.label"
        :to="item.soon || item.compose ? '' : item.to"
        class="mnav-item"
        :class="{ active: isActive(item.to), fab: item.compose }"
        @click="handleNav(item, $event)"
      >
        <span class="mnav-icon">
          <Icon :name="item.icon" :size="item.compose ? 24 : 22" />
          <span v-if="item.badge && unread.count > 0" class="badge mnav-badge">{{ unread.count }}</span>
        </span>
        <span v-if="!item.compose">{{ item.label }}</span>
      </RouterLink>
    </nav>

    <ComposerModal />
    <CommandPalette />
    <ToastHost />
  </div>
</template>

<style scoped>
.shell {
  display: grid;
  grid-template-columns: var(--sidebar-w) 1fr;
  min-height: 100vh;
}

/* Sidebar */
.sidebar {
  position: sticky;
  top: 0;
  height: 100vh;
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding: 22px 16px;
  border-right: 1px solid var(--border);
  background: var(--surface);
}
.brand {
  display: flex;
  align-items: center;
  gap: 11px;
  font-family: var(--font-display);
  font-weight: 750;
  font-size: 1.2rem;
  letter-spacing: -0.02em;
  color: var(--text);
  padding: 4px 8px 18px;
}
.brand:hover { text-decoration: none; }
.side-nav { display: flex; flex-direction: column; gap: 3px; }
.nav-item {
  display: flex;
  align-items: center;
  gap: 13px;
  padding: 11px 13px;
  border-radius: var(--r-md);
  color: var(--text-2);
  font-weight: 550;
  font-size: 0.94rem;
  letter-spacing: -0.01em;
  transition: background var(--dur) var(--ease), color var(--dur) var(--ease);
}
.nav-item:hover { background: var(--surface-hover); color: var(--text); text-decoration: none; }
.nav-item:active { transform: scale(0.98); }
.nav-item.active { color: var(--accent-strong); background: var(--accent-soft); }
.nav-item.active :deep(svg) { stroke-width: 2.3; }
.soon-chip { margin-left: auto; font-size: 0.62rem; padding: 2px 7px; }
.nav-badge { margin-left: auto; }
.compose-btn { margin: 14px 6px 0; }

.side-user {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 9px;
  border-radius: var(--r-md);
  cursor: pointer;
  position: relative;
  transition: background var(--dur);
}
.side-user:hover { background: var(--surface-hover); }
.side-user-meta { display: flex; flex-direction: column; line-height: 1.25; flex: 1; min-width: 0; }
.side-user-meta strong { font-size: 0.9rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.side-user-meta span { font-size: 0.78rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.user-menu {
  position: absolute;
  bottom: calc(100% + 8px);
  left: 0;
  right: 0;
  padding: 8px;
  box-shadow: var(--shadow-lg);
  z-index: 20;
}
.menu-item {
  display: flex;
  align-items: center;
  gap: 11px;
  width: 100%;
  padding: 10px 12px;
  border: none;
  background: transparent;
  color: var(--text-2);
  font: inherit;
  font-weight: 500;
  border-radius: var(--r-sm);
  cursor: pointer;
  text-align: left;
}
.menu-item:hover { background: var(--surface-hover); color: var(--text); text-decoration: none; }
.menu-item.danger { color: var(--rose); }

/* Main */
.main { min-width: 0; display: flex; flex-direction: column; }
.topbar {
  position: sticky;
  top: 0;
  z-index: 30;
  height: var(--topbar-h);
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 0 clamp(16px, 4vw, 40px);
  background: var(--surface);
  border-bottom: 1px solid var(--border);
}
.mobile-brand { display: none; padding: 0; font-size: 1.15rem; }
.search-trigger {
  flex: 1;
  max-width: 420px;
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 9px 14px;
  border-radius: var(--r-md);
  border: 1px solid var(--border);
  background: var(--surface-2);
  color: var(--muted);
  font: inherit;
  font-size: 0.88rem;
  cursor: pointer;
  transition: border-color var(--dur), background var(--dur);
}
.search-trigger:hover { border-color: var(--border-strong); }
.search-trigger span { flex: 1; text-align: left; }
.search-trigger kbd {
  font-family: var(--font-sans);
  font-size: 0.72rem;
  background: var(--surface-hover);
  border: 1px solid var(--border);
  border-radius: 6px;
  padding: 2px 7px;
}
.content {
  flex: 1;
  width: 100%;
  max-width: calc(var(--content-w) + 80px);
  margin: 0 auto;
  padding: 24px clamp(16px, 4vw, 40px) 96px;
  position: relative;
}
.content--flush { max-width: none; margin: 0; padding: 0; }
.mobile-only { display: none; }

/* Mobile bottom nav */
.mobile-nav {
  display: none;
  position: fixed;
  bottom: 0;
  left: 0;
  right: 0;
  z-index: 40;
  height: 64px;
  padding-bottom: env(safe-area-inset-bottom);
  background: var(--surface);
  border-top: 1px solid var(--border);
  align-items: center;
  justify-content: space-around;
}
.mnav-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 3px;
  color: var(--muted);
  font-size: 0.66rem;
  font-weight: 600;
  padding: 6px 12px;
  border-radius: var(--r-md);
}
.mnav-item:hover { text-decoration: none; }
.mnav-item.active { color: var(--accent-strong); }
.mnav-icon { position: relative; display: inline-grid; place-items: center; }
.mnav-badge { position: absolute; top: -6px; right: -9px; font-size: 0.6rem; min-width: 16px; height: 16px; }
.mnav-item.fab {
  background: var(--grad-brand);
  color: #fff;
  width: 52px;
  height: 52px;
  border-radius: var(--r-full);
  justify-content: center;
  box-shadow: var(--shadow-accent);
  margin-top: -18px;
}

.menu-enter-active { transition: all 0.22s var(--ease-out); }
.menu-leave-active { transition: all 0.15s var(--ease); }
.menu-enter-from, .menu-leave-to { opacity: 0; transform: translateY(8px); }

/* ---------- Responsive ---------- */
@media (max-width: 900px) {
  .shell { grid-template-columns: 1fr; }
  .sidebar { display: none; }
  .mobile-brand { display: flex; }
  .mobile-nav { display: flex; }
  .mobile-only { display: inline-grid; }
  .search-trigger { display: none; }
  .content { padding-bottom: 96px; }
}
</style>
