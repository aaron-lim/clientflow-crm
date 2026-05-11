import { createRouter, createWebHistory } from 'vue-router';

import Dashboard from './pages/Dashboard.vue';
import Login from './pages/Login.vue';
import ModuleManager from './pages/ModuleManager.vue';
import CompaniesIndex from './modules/crm/pages/CompaniesIndex.vue';
import ContactsIndex from './modules/crm/pages/ContactsIndex.vue';
import DealsIndex from './modules/crm/pages/DealsIndex.vue';
import TasksIndex from './modules/crm/pages/TasksIndex.vue';
import ActivitiesIndex from './modules/crm/pages/ActivitiesIndex.vue';
import LeadIntakeDocs from './modules/lead-intake/pages/LeadIntakeDocs.vue';
import ReportsDashboard from './modules/reports/pages/ReportsDashboard.vue';
import { useAuthStore } from './stores/auth';

export const routes = [
    {
        path: '/',
        redirect: '/dashboard',
    },
    {
        path: '/login',
        name: 'login',
        component: Login,
        meta: {
            guest: true,
            title: 'Sign in',
        },
    },
    {
        path: '/dashboard',
        name: 'dashboard',
        component: Dashboard,
        meta: {
            requiresAuth: true,
            title: 'Dashboard',
        },
    },
    {
        path: '/companies',
        name: 'companies',
        component: CompaniesIndex,
        meta: {
            requiresAuth: true,
            title: 'Companies',
        },
    },
    {
        path: '/contacts',
        name: 'contacts',
        component: ContactsIndex,
        meta: {
            requiresAuth: true,
            title: 'Contacts',
        },
    },
    {
        path: '/deals',
        name: 'deals',
        component: DealsIndex,
        meta: {
            requiresAuth: true,
            title: 'Deals',
        },
    },
    {
        path: '/tasks',
        name: 'tasks',
        component: TasksIndex,
        meta: {
            requiresAuth: true,
            title: 'Tasks',
        },
    },
    {
        path: '/activities',
        name: 'activities',
        component: ActivitiesIndex,
        meta: {
            requiresAuth: true,
            title: 'Activity',
        },
    },
    {
        path: '/lead-intake',
        name: 'lead-intake',
        component: LeadIntakeDocs,
        meta: {
            requiresAuth: true,
            title: 'Lead Intake',
        },
    },
    {
        path: '/reports',
        name: 'reports',
        component: ReportsDashboard,
        meta: {
            requiresAuth: true,
            title: 'Reports',
        },
    },
    {
        path: '/admin/modules',
        name: 'admin.modules',
        component: ModuleManager,
        meta: {
            requiresAuth: true,
            requiresRole: 'admin',
            title: 'Module Manager',
        },
    },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

router.beforeEach(async (to) => {
    const auth = useAuthStore();

    if (!auth.initialized) {
        await auth.fetchUser();
    }

    if (to.meta.requiresAuth && !auth.isAuthenticated) {
        return {
            path: '/login',
            query: {
                redirect: to.fullPath,
            },
        };
    }

    if (to.meta.requiresRole && !auth.hasRole(to.meta.requiresRole)) {
        return {
            path: '/dashboard',
        };
    }

    if (to.meta.guest && auth.isAuthenticated) {
        return {
            path: '/dashboard',
        };
    }

    return true;
});

export default router;
