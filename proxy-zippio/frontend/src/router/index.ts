import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { canAccessRouteMeta } from '@/utils/route-access.utils';

const routes: RouteRecordRaw[] = [
  // Authentication
  {
    path: '/auth/verify-email',
    name: 'verify-email',
    component: () => import('@/views/auth/VerifyEmail.vue'),
    meta: { layout: 'auth', guest: true },
    props: (route) => ({ token: route.query.token, email: route.query.email }),
  },
  {
    path: '/auth/login',
    name: 'login',
    component: () => import('@/views/auth/Login.vue'),
    meta: { layout: 'auth', guest: true },
  },
  {
    path: '/auth/forgot-password',
    name: 'forgotPassword',
    component: () => import('@/views/auth/ForgotPassword.vue'),
    meta: { layout: 'auth', guest: true },
  },
  {
    path: '/auth/reset-password',
    name: 'passwordReset',
    component: () => import('@/views/auth/ResetPassword.vue'),
    meta: { layout: 'auth', guest: true },
    props: (route) => ({ token: route.query.token, email: route.query.email }),
  },
  {
    path: '/auth/logout',
    name: 'logout',
    component: () => import('@/views/auth/Logout.vue'),
    meta: { layout: 'auth', auth: true },
  },

  // Main page
  {
    path: '/',
    name: 'index',
    component: () => import('@/views/Index.vue'),
    meta: { layout: 'main', auth: true },
  },
  {
    path: '/dashboard',
    name: 'dashboard',
    component: () => import('@/views/Dashboard.vue'),
    meta: {
      layout: 'main',
      auth: true,
      roles: ['superadmin', 'admin'],
      permissions: ['google_api_settings.show'],
    },
  },

  // Profile
  {
    path: '/profile',
    name: 'profile',
    component: () => import('@/views/profile/ProfileLayout.vue'),
    meta: { layout: 'main', auth: true, permissions: ['user.show'] },
  },
  {
    path: '/profile/main',
    redirect: '/profile',
  },
  {
    path: '/profile/security',
    redirect: '/profile',
  },

  {
    path: '/settings/google-api',
    name: 'google-api-settings',
    component: () => import('@/views/settings/GoogleApiSettings.vue'),
    meta: {
      layout: 'main',
      auth: true,
      roles: ['superadmin', 'admin'],
      permissions: ['google_api_settings.show'],
    },
  },
  {
    path: '/settings/servicem8',
    name: 'servicem8-settings',
    component: () => import('@/views/settings/ServiceM8Settings.vue'),
    meta: {
      layout: 'main',
      auth: true,
      roles: ['superadmin', 'admin'],
      permissions: ['servicem8_settings.show'],
    },
  },
  {
    path: '/settings/smtp',
    name: 'smtp-settings',
    component: () => import('@/views/settings/SmtpSettings.vue'),
    meta: {
      layout: 'main',
      auth: true,
      roles: ['superadmin', 'admin'],
      permissions: ['smtp_settings.show'],
    },
  },
  {
    path: '/settings/proxy-alerts',
    name: 'proxy-alerts-settings',
    component: () => import('@/views/settings/ProxyAlertsSettings.vue'),
    meta: {
      layout: 'main',
      auth: true,
      roles: ['superadmin', 'admin'],
      permissions: ['proxy_alert_settings.show'],
    },
  },
  {
    path: '/settings/zia',
    name: 'zia-settings',
    component: () => import('@/views/settings/ZiaSettings.vue'),
    meta: {
      layout: 'main',
      auth: true,
      roles: ['superadmin', 'admin'],
      permissions: ['zia_settings.show'],
    },
  },
  {
    path: '/settings/zia-knowledge-packs',
    name: 'zia-knowledge-packs',
    component: () => import('@/views/settings/ZiaKnowledgePacks.vue'),
    meta: {
      layout: 'main',
      auth: true,
      roles: ['superadmin', 'admin'],
      permissions: ['zia_knowledge_packs.show'],
    },
  },
  {
    path: '/logs/zia',
    name: 'zia-logs',
    component: () => import('@/views/zia/ZiaLogs.vue'),
    meta: {
      layout: 'main',
      auth: true,
      roles: ['superadmin', 'admin'],
      permissions: ['zia_settings.show'],
    },
  },

  // 404
  {
    path: '/:pathMatch(.*)*',
    name: 'notfound',
    component: () => import('@/views/NotFound.vue'),
    meta: { layout: 'main', auth: true },
    props: true,
  },
];

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  linkActiveClass: 'active',
  linkExactActiveClass: '',
  routes,
});

router.beforeEach((to, from, next) => {
  const authStore = useAuthStore();
  const isAuthenticated = authStore.isAuthenticated;

  // Auth required
  if (to.matched.some(record => record.meta.auth)) {
    if (!isAuthenticated) {
      return next('/auth/login');
    }

    // Permissions and roles required
    if (!canAccessRouteMeta(
      {
        roles: to.meta.roles as string[] | undefined,
        permissions: to.meta.permissions as string[] | undefined,
      },
      authStore.user?.roles ?? [],
      authStore.user?.permissions ?? [],
    )) {
      return next({ name: 'notfound' });
    }

    return next();
  }

  // Guest only
  if (to.matched.some(record => record.meta.guest)) {
    if (isAuthenticated) {
      return next('/');
    }

    return next();
  }

  next();
});

export default router;
