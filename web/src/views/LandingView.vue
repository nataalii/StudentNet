<script setup>
import { RouterLink } from 'vue-router'
import { useTheme } from '../composables/useTheme'
import Icon from '../components/Icon.vue'

const { isDark, toggle } = useTheme()

const features = [
  { icon: 'sparkle', title: 'A feed that feels alive', text: 'Share thoughts, wins, and questions with students everywhere — in a beautifully minimal timeline.' },
  { icon: 'heart', title: 'React & connect', text: 'Like and comment in real time with delightful micro-interactions and zero clutter.' },
  { icon: 'user', title: 'Profiles worth showing', text: 'A clean profile with your university, bio and posts — your academic identity, elevated.' },
  { icon: 'compass', title: 'Discover your people', text: 'Find peers from your campus and beyond. Study groups, projects, and ideas start here.' },
]

const avatars = [
  { n: 'Nino B', u: 'BTU' }, { n: 'Giorgi K', u: 'TSU' },
  { n: 'Mariam L', u: 'GTU' }, { n: 'Luka T', u: 'Ilia' },
]
function initials(n) { return n.split(' ').map((w) => w[0]).join('').toUpperCase() }
</script>

<template>
  <div class="landing grain">
    <div class="mesh" aria-hidden="true"></div>

    <!-- Nav -->
    <header class="lnav">
      <div class="brand"><span class="brand-mark"><Icon name="graduation" :size="18" /></span> StudentNet</div>
      <div class="row" style="gap: 8px">
        <button class="icon-btn theme-toggle" @click="toggle" :aria-label="isDark ? 'Light' : 'Dark'">
          <Icon :name="isDark ? 'sun' : 'moon'" :size="20" />
        </button>
        <RouterLink to="/login" class="btn btn-ghost btn-sm">Log in</RouterLink>
        <RouterLink to="/register" class="btn btn-primary btn-sm">Get started</RouterLink>
      </div>
    </header>

    <!-- Hero -->
    <section class="hero">
      <div class="chip chip-accent animate-in" style="animation-delay: 0.02s">
        <Icon name="sparkle" :size="14" /> The student network, reimagined
      </div>
      <h1 class="animate-in" style="animation-delay: 0.06s">
        Where students <span class="gradient-text">connect,</span><br />
        share and grow together.
      </h1>
      <p class="lead animate-in" style="animation-delay: 0.12s">
        A modern, premium social space built for campus life — post ideas,
        spark conversations, and find your people. Minimal by design, powerful by default.
      </p>
      <div class="row hero-cta animate-in" style="animation-delay: 0.18s">
        <RouterLink to="/register" class="btn btn-primary btn-lg">
          Join StudentNet <Icon name="plus" :size="18" />
        </RouterLink>
        <RouterLink to="/login" class="btn btn-outline btn-lg">I have an account</RouterLink>
      </div>

      <div class="social-proof animate-in" style="animation-delay: 0.24s">
        <div class="stack">
          <div v-for="(a, i) in avatars" :key="a.n" class="avatar sm" :style="`z-index:${10 - i}`">
            {{ initials(a.n) }}
          </div>
        </div>
        <span class="muted">Loved by students across campuses</span>
      </div>
    </section>

    <!-- Feature grid -->
    <section class="features">
      <div
        v-for="(f, i) in features"
        :key="f.title"
        v-reveal="i * 70"
        class="card card-hover feature"
      >
        <div class="feature-icon"><Icon :name="f.icon" :size="22" /></div>
        <h3>{{ f.title }}</h3>
        <p class="muted">{{ f.text }}</p>
      </div>
    </section>

    <!-- Community preview -->
    <section class="preview card" v-reveal>
      <div class="preview-copy">
        <h2>Your timeline, beautifully organized.</h2>
        <p class="muted">
          Everything you post lives in a clean, distraction-free feed. Real-time likes,
          threaded comments, and a design that gets out of your way.
        </p>
        <RouterLink to="/register" class="btn btn-secondary">Start posting</RouterLink>
      </div>
      <div class="preview-mock">
        <div class="mock-post">
          <div class="row" style="gap: 10px; margin-bottom: 10px">
            <div class="avatar sm">NB</div>
            <div><strong style="font-size:.86rem">Nino Beridze</strong><div class="muted" style="font-size:.72rem">BTU · 2h</div></div>
          </div>
          <p style="font-size:.9rem">Just finished my first Laravel + Vue project.</p>
          <div class="row" style="gap: 14px; margin-top: 10px; color: var(--muted); font-size:.82rem">
            <span class="row" style="gap:5px; color: var(--like)"><Icon name="heart" :size="16" /> 12</span>
            <span class="row" style="gap:5px"><Icon name="comment" :size="16" /> 4</span>
          </div>
        </div>
      </div>
    </section>

    <!-- CTA -->
    <section class="cta card" v-reveal>
      <h2>Ready to join the conversation?</h2>
      <p class="muted">Create your free account in seconds.</p>
      <RouterLink to="/register" class="btn btn-primary btn-lg">Get started — it's free</RouterLink>
    </section>

    <footer class="lfoot">
      <div class="brand" style="font-size:1rem"><span class="brand-mark sm"><Icon name="graduation" :size="15" /></span> StudentNet</div>
      <span class="muted">Built with Laravel + Vue.js · {{ new Date().getFullYear() }}</span>
    </footer>
  </div>
</template>

<style scoped>
.landing {
  position: relative;
  max-width: 1080px;
  margin: 0 auto;
  padding: 0 20px 40px;
  overflow: hidden;
}
.mesh {
  position: fixed;
  inset: -22% -10% auto -10%;
  height: 82vh;
  background: var(--aurora);
  filter: blur(50px) saturate(115%);
  opacity: 0.5;
  z-index: -1;
  pointer-events: none;
  animation: aurora-drift 22s ease-in-out infinite alternate;
}
.lnav {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 22px 4px;
}
.brand { display: flex; align-items: center; gap: 11px; font-family: var(--font-display); font-weight: 750; font-size: 1.2rem; letter-spacing: -0.02em; color: var(--text); }

.hero { text-align: center; padding: 56px 0 40px; max-width: 780px; margin: 0 auto; }
.hero .chip { margin-bottom: 22px; }
.hero h1 { margin-bottom: 20px; }
.lead { font-size: 1.15rem; color: var(--text-2); max-width: 620px; margin: 0 auto 32px; }
.hero-cta { justify-content: center; flex-wrap: wrap; }
.social-proof { display: flex; align-items: center; justify-content: center; gap: 14px; margin-top: 34px; font-size: 0.88rem; }
.stack { display: flex; }
.stack .avatar { margin-left: -10px; box-shadow: 0 0 0 3px var(--bg); font-size: 0.72rem; }
.stack .avatar:first-child { margin-left: 0; }

.features {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
  gap: 18px;
  margin: 40px 0;
}
.feature { padding: 24px; }
.feature-icon {
  display: grid;
  place-items: center;
  width: 46px;
  height: 46px;
  border-radius: var(--r-md);
  background: var(--accent-soft);
  color: var(--accent-strong);
  margin-bottom: 16px;
}
.feature h3 { margin-bottom: 8px; }
.feature p { font-size: 0.92rem; }

.preview {
  display: grid;
  grid-template-columns: 1.1fr 0.9fr;
  gap: 32px;
  align-items: center;
  padding: 40px;
  margin: 30px 0;
  background: linear-gradient(135deg, var(--surface), var(--surface-2));
}
.preview-copy h2 { margin-bottom: 12px; }
.preview-copy p { margin-bottom: 20px; font-size: 1rem; }
.preview-mock { display: grid; place-items: center; }
.mock-post {
  width: 100%;
  max-width: 320px;
  background: var(--bg);
  border: 1px solid var(--border);
  border-radius: var(--r-lg);
  padding: 18px;
  box-shadow: var(--shadow-lg);
  transform: rotate(-2deg);
  transition: transform 0.4s var(--ease);
}
.preview:hover .mock-post { transform: rotate(0); }

.cta { text-align: center; padding: 52px 24px; margin: 30px 0; background: linear-gradient(135deg, var(--accent-soft), transparent); }
.cta h2 { margin-bottom: 8px; }
.cta p { margin-bottom: 24px; }

.lfoot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 10px;
  padding-top: 28px;
  margin-top: 30px;
  border-top: 1px solid var(--border);
  font-size: 0.85rem;
}

@media (max-width: 720px) {
  .preview { grid-template-columns: 1fr; }
  .hero { padding-top: 32px; }
}
</style>
