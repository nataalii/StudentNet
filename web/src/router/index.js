import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'

import LandingView from '../views/LandingView.vue'
import LoginView from '../views/LoginView.vue'
import RegisterView from '../views/RegisterView.vue'
import FeedView from '../views/FeedView.vue'
import ExploreView from '../views/ExploreView.vue'
import MessagesView from '../views/MessagesView.vue'
import ProfileView from '../views/ProfileView.vue'

const routes = [
  { path: '/', name: 'landing', component: LandingView, meta: { guest: true } },
  { path: '/login', name: 'login', component: LoginView, meta: { guest: true } },
  { path: '/register', name: 'register', component: RegisterView, meta: { guest: true } },
  { path: '/feed', name: 'feed', component: FeedView, meta: { requiresAuth: true } },
  { path: '/explore', name: 'explore', component: ExploreView, meta: { requiresAuth: true } },
  { path: '/messages', name: 'messages', component: MessagesView, meta: { requiresAuth: true } },
  {
    path: '/messages/:id',
    name: 'messages.thread',
    component: MessagesView,
    props: true,
    meta: { requiresAuth: true },
  },
  {
    path: '/users/:id',
    name: 'profile',
    component: ProfileView,
    props: true,
    meta: { requiresAuth: true },
  },
  { path: '/:pathMatch(.*)*', redirect: '/' },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior() {
    return { top: 0 }
  },
})

// Route guard: protect authenticated pages, keep guests out of auth pages.
router.beforeEach((to) => {
  const auth = useAuthStore()

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { name: 'login' }
  }
  // Authenticated users skip landing/login/register straight to the feed.
  if (to.meta.guest && auth.isAuthenticated) {
    return { name: 'feed' }
  }
})

export default router
