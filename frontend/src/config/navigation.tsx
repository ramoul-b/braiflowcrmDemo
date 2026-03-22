import type { JSX } from 'react';

type NavItem = {
  key: string;
  labelKey: string;
  label: string;
  href: string;
  icon: () => JSX.Element;
  match?: (pathname: string) => boolean;
  requiredPermissions?: string[];
};

type NavGroup = {
  key: string;
  labelKey?: string;
  items: NavItem[];
};

export type WorkspaceMode = 'sales' | 'admin';

export type WorkspaceNav = {
  sales: { groups: NavGroup[] };
  admin: { groups: NavGroup[] };
  settingsItem: NavItem;
};

export const WORKSPACE_NAV: WorkspaceNav = {
  sales: {
    groups: [
      {
        key: 'work',
        labelKey: 'nav.groups.work',
        items: [
          {
            key: 'overview',
            labelKey: 'nav.overview',
            label: 'Overview',
            href: '/',
            match: (pathname) => pathname === '/',
            icon: () => (
              <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5">
                <path d="M4 13h5v7H4zM10 4h4v16h-4zM16 9h4v11h-4z" strokeLinecap="round" strokeLinejoin="round" />
              </svg>
            ),
          },
          {
            key: 'workflows',
            labelKey: 'nav.workflows',
            label: 'Workflows',
            href: '/workflows',
            match: (pathname) => pathname.startsWith('/workflows'),
            requiredPermissions: ['workflow.runs.view', 'workflow.view', 'workflows.view'],
            icon: () => (
              <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5">
                <path d="M6 3h12v4H6zM4 7h16v4H4zM8 11v10M16 11v10" />
              </svg>
            ),
          },
          {
            key: 'deals',
            labelKey: 'nav.deals',
            label: 'Deals',
            href: '/deals',
            match: (pathname) => pathname.startsWith('/deals'),
            icon: () => (
              <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5">
                <path d="M3 12h10l4 4V4l-4 4H3z" strokeLinecap="round" strokeLinejoin="round" />
              </svg>
            ),
          },
          {
            key: 'pipelines',
            labelKey: 'nav.pipelines',
            label: 'Pipelines',
            href: '/pipelines',
            match: (pathname) => pathname.startsWith('/pipelines'),
            requiredPermissions: ['deals.update'],
            icon: () => (
              <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5">
                <path d="M4 6h6v4H4zM14 6h6v4h-6zM4 14h6v4H4zM14 14h6v4h-6z" />
              </svg>
            ),
          },
          {
            key: 'activities',
            labelKey: 'nav.activities',
            label: 'Activities',
            href: '/activities',
            match: (pathname) => pathname.startsWith('/activities'),
            requiredPermissions: ['activities.view', 'activities.view_all', 'activities.create'],
            icon: () => (
              <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5">
                <path d="M7 3v4M17 3v4M4 9h16M6 21h12a2 2 0 0 0 2-2v-8H4v8a2 2 0 0 0 2 2z" strokeLinecap="round" strokeLinejoin="round" />
              </svg>
            ),
          },
          {
            key: 'agents',
            labelKey: 'nav.agents',
            label: 'Agents',
            href: '/agents',
            match: (pathname) => pathname.startsWith('/agents'),
            requiredPermissions: ['agents.view', 'agents.manage'],
            icon: () => (
              <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5">
                <circle cx="12" cy="8" r="3" />
                <path d="M6 20a6 6 0 0 1 12 0" />
              </svg>
            ),
          },
          {
            key: 'agent-approvals',
            labelKey: 'nav.agentApprovals',
            label: 'Agent approvals',
            href: '/agents/approvals',
            match: (pathname) => pathname.startsWith('/agents/approvals'),
            requiredPermissions: ['agents.approve_actions'],
            icon: () => (
              <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5">
                <path d="M9 12l2 2 4-4" strokeLinecap="round" strokeLinejoin="round" />
                <path d="M4 5h16v14H4z" />
              </svg>
            ),
          },
        ],
      },
      {
        key: 'relationships',
        labelKey: 'nav.groups.relationships',
        items: [
          {
            key: 'contacts',
            labelKey: 'nav.contacts',
            label: 'Contacts',
            href: '/contacts',
            match: (pathname) => pathname.startsWith('/contacts'),
            icon: () => (
              <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5">
                <circle cx="12" cy="7" r="4" />
                <path d="M5.5 21a6.5 6.5 0 0 1 13 0" strokeLinecap="round" />
              </svg>
            ),
          },
          {
            key: 'leads',
            labelKey: 'nav.leads',
            label: 'Leads',
            href: '/leads',
            match: (pathname) => pathname.startsWith('/leads'),
            icon: () => (
              <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5">
                <path d="M4 4h16v4H4zM4 12h10v4H4zM4 20h6" strokeLinecap="round" strokeLinejoin="round" />
              </svg>
            ),
          },
          {
            key: 'companies',
            labelKey: 'nav.companies',
            label: 'Companies',
            href: '/companies',
            match: (pathname) => pathname.startsWith('/companies'),
            icon: () => (
              <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5">
                <path d="M3 21V7a2 2 0 0 1 2-2h6v16H5a2 2 0 0 1-2-2Zm16 2H13V3h4a2 2 0 0 1 2 2v18Z" strokeLinecap="round" strokeLinejoin="round" />
              </svg>
            ),
          },
          {
            key: 'teams',
            labelKey: 'nav.teams',
            label: 'Teams',
            href: '/teams',
            match: (pathname) => pathname.startsWith('/teams'),
            requiredPermissions: ['teams.manage'],
            icon: () => (
              <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5">
                <circle cx="9" cy="8" r="3" />
                <circle cx="17" cy="10" r="2" />
                <path d="M3 20a6 6 0 0 1 12 0" />
                <path d="M14 20a4 4 0 0 1 7 0" />
              </svg>
            ),
          },
        ],
      },
      {
        key: 'finance',
        labelKey: 'nav.groups.finance',
        items: [
          {
            key: 'products',
            labelKey: 'nav.products',
            label: 'Products',
            href: '/products',
            match: (pathname) => pathname.startsWith('/products'),
            requiredPermissions: ['products.view', 'products.create', 'products.update'],
            icon: () => (
              <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5">
                <path d="M4 7h16v10H4z" />
                <path d="M9 7V5h6v2" />
              </svg>
            ),
          },
          {
            key: 'taxes',
            labelKey: 'nav.taxes',
            label: 'Taxes',
            href: '/taxes',
            match: (pathname) => pathname.startsWith('/taxes'),
            requiredPermissions: ['taxes.view', 'taxes.create', 'taxes.update'],
            icon: () => (
              <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5">
                <path d="M4 6h16M4 12h16M4 18h16" />
              </svg>
            ),
          },
          {
            key: 'quotes',
            labelKey: 'nav.quotes',
            label: 'Quotes',
            href: '/quotes',
            match: (pathname) => pathname.startsWith('/quotes'),
            requiredPermissions: ['quotes.view', 'quotes.view_all', 'quotes.create', 'quotes.update', 'quotes.send'],
            icon: () => (
              <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5">
                <path d="M6 3h10l4 4v14H6z" strokeLinecap="round" strokeLinejoin="round" />
                <path d="M16 3v4h4" />
                <path d="M9 10h8M9 14h8M9 18h6" />
              </svg>
            ),
          },
          {
            key: 'invoices',
            labelKey: 'nav.invoices',
            label: 'Invoices',
            href: '/invoices',
            match: (pathname) => pathname.startsWith('/invoices'),
            requiredPermissions: ['invoices.view', 'invoices.view_all', 'invoices.create', 'invoices.update'],
            icon: () => (
              <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5">
                <path d="M6 3h10l4 4v14H6z" strokeLinecap="round" strokeLinejoin="round" />
                <path d="M16 3v4h4" />
                <path d="M9 10h8M9 14h8M9 18h6" />
              </svg>
            ),
          },
        ],
      },
    ],
  },
  admin: {
    groups: [
      {
        key: 'admin',
        labelKey: 'nav.groups.admin',
        items: [
          {
            key: 'accounts',
            labelKey: 'nav.accounts',
            label: 'Accounts',
            href: '/admin/account',
            match: (pathname) => pathname.startsWith('/admin/account'),
            requiredPermissions: ['roles.manage'],
            icon: () => (
              <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5">
                <path d="M12 12a5 5 0 1 0-5-5 5 5 0 0 0 5 5z" />
                <path d="M2 22a10 10 0 0 1 20 0" />
              </svg>
            ),
          },
          {
            key: 'users',
            labelKey: 'nav.users',
            label: 'Users',
            href: '/admin/users',
            match: (pathname) => pathname.startsWith('/admin/users'),
            requiredPermissions: ['roles.manage'],
            icon: () => (
              <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5">
                <path d="M16 14a4 4 0 1 0-8 0" />
                <circle cx="12" cy="8" r="3" />
                <path d="M20 21v-2a4 4 0 0 0-3-3.87M4 21v-2a4 4 0 0 1 3-3.87" />
              </svg>
            ),
          },
          {
            key: 'roles-rbac',
            labelKey: 'nav.rolesRbac',
            label: 'Roles & RBAC',
            href: '/admin/roles',
            match: (pathname) => pathname.startsWith('/admin/roles'),
            requiredPermissions: ['roles.manage'],
            icon: () => (
              <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5">
                <path d="M4 4h16v4H4zM4 10h16v4H4zM4 16h10v4H4z" />
              </svg>
            ),
          },
          {
            key: 'permissions',
            labelKey: 'nav.permissions',
            label: 'Permissions',
            href: '/admin/rbac',
            match: (pathname) => pathname.startsWith('/admin/rbac'),
            requiredPermissions: ['roles.manage'],
            icon: () => (
              <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5">
                <path d="M12 3l9 4.5v9L12 21 3 16.5v-9z" />
                <path d="M12 12l9-4.5" />
                <path d="M12 12v9" />
                <path d="M12 12L3 7.5" />
              </svg>
            ),
          },
        ],
      },
      {
        key: 'platform',
        labelKey: 'nav.groups.platform',
        items: [
          {
            key: 'webhooks',
            labelKey: 'nav.webhooks',
            label: 'Webhooks',
            href: '/admin/webhooks',
            match: (pathname) => pathname.startsWith('/admin/webhooks'),
            requiredPermissions: ['roles.manage'],
            icon: () => (
              <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5">
                <path d="M7 7a5 5 0 1 1 10 0M5 13a7 7 0 0 0 14 0M4 17h16" />
              </svg>
            ),
          },
          {
            key: 'license',
            labelKey: 'nav.license',
            label: 'License',
            href: '/admin/license',
            match: (pathname) => pathname.startsWith('/admin/license'),
            requiredPermissions: ['roles.manage'],
            icon: () => (
              <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5">
                <path d="M4 4h12l4 4v12H4z" />
                <circle cx="12" cy="14" r="3" />
              </svg>
            ),
          },
          {
            key: 'usage',
            labelKey: 'nav.usage',
            label: 'Usage',
            href: '/admin/usage',
            match: (pathname) => pathname.startsWith('/admin/usage'),
            requiredPermissions: ['roles.manage'],
            icon: () => (
              <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5">
                <path d="M4 19h16M7 19V8m5 11V4m5 15v-7" />
              </svg>
            ),
          },
        ],
      },
    ],
  },
  settingsItem: {
    key: 'settings',
    labelKey: 'nav.settings',
    label: 'Settings',
    href: '/settings',
    match: (pathname) => pathname.startsWith('/settings'),
    requiredPermissions: ['roles.manage'],
    icon: () => (
      <svg className="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5">
        <path d="M12 6a6 6 0 1 1 0 12 6 6 0 0 1 0-12z" />
        <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41" />
      </svg>
    ),
  },
};

export type { NavGroup, NavItem };
