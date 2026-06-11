import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const routes = [
  {
    path: '/login',
    name: 'Login',
    component: () => import('@/views/auth/LoginView.vue'),
    meta: { guest: true },
  },
  {
    path: '/',
    component: () => import('@/components/layout/AppLayout.vue'),
    meta: { requiresAuth: true },
    children: [
      { path: '',            redirect: '/dashboard' },
      { path: 'dashboard',   name: 'Dashboard',       component: () => import('@/views/dashboard/DashboardView.vue') },
      { path: 'admin',       name: 'Admin',           component: () => import('@/views/admin/AdminView.vue'),         meta: { role: 'super_admin' } },
      { path: 'apartments',  name: 'Apartments',      component: () => import('@/views/apartments/ApartmentsView.vue') },
      { path: 'apartments/:id', name: 'ApartmentDetail', component: () => import('@/views/apartments/ApartmentDetailView.vue') },
      { path: 'units',       name: 'Units',           component: () => import('@/views/units/UnitsView.vue') },
      { path: 'tenants',     name: 'Tenants',         component: () => import('@/views/tenants/TenantsView.vue') },
      { path: 'tenants/:id', name: 'TenantDetail',    component: () => import('@/views/tenants/TenantDetailView.vue') },
      { path: 'payments',    name: 'Payments',        component: () => import('@/views/payments/PaymentsView.vue') },
      { path: 'water',       name: 'Water',           component: () => import('@/views/water/WaterView.vue') },
      { path: 'maintenance', name: 'Maintenance',     component: () => import('@/views/maintenance/MaintenanceView.vue') },
      { path: 'inspections', name: 'Inspections',     component: () => import('@/views/inspections/InspectionsView.vue') },
      { path: 'reports',     name: 'Reports',         component: () => import('@/views/reports/ReportsView.vue'),     meta: { minRole: 'landlord' } },
      { path: 'users',       name: 'Users',           component: () => import('@/views/users/UsersView.vue'),         meta: { minRole: 'landlord' } },
      { path: 'settings',    name: 'Settings',        component: () => import('@/views/settings/SettingsView.vue') },
    ],
  },
  { path: '/:pathMatch(.*)*', redirect: '/' },
]

const router = createRouter({ history: createWebHistory(), routes })

router.beforeEach((to) => {
  const auth = useAuthStore()
  if (to.meta.requiresAuth && !auth.isLoggedIn)               return { name: 'Login' }
  if (to.meta.guest        && auth.isLoggedIn)                return { name: 'Dashboard' }
  if (to.meta.role === 'super_admin' && !auth.isSuperAdmin)   return { name: 'Dashboard' }
  if (to.meta.minRole === 'landlord' && auth.isCaretaker)     return { name: 'Dashboard' }
})

export default router
