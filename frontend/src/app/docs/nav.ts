export type DocPageItem = {
  path: string; // e.g. '/docs/getting-started'
  i18nKey: string; // e.g. 'docs.nav.gettingStarted'
};

export type DocSection = {
  i18nKey: string; // e.g. 'docs.sections.gettingStarted'
  items: DocPageItem[];
};

export const DOCS_SECTIONS: DocSection[] = [
  {
    i18nKey: 'docs.sections.gettingStarted',
    items: [
      { path: '/docs/getting-started', i18nKey: 'docs.nav.gettingStarted' },
      { path: '/docs/navigation-search', i18nKey: 'docs.nav.navigationSearch' },
    ],
  },
  {
    i18nKey: 'docs.sections.admin',
    items: [
      { path: '/docs/admin/overview', i18nKey: 'docs.nav.overview' },
      { path: '/docs/admin/account', i18nKey: 'docs.nav.account' },
      { path: '/docs/admin/users', i18nKey: 'docs.nav.users' },
      { path: '/docs/admin/webhooks', i18nKey: 'docs.nav.webhooks' },
      { path: '/docs/admin/audit', i18nKey: 'docs.nav.audit' },
      { path: '/docs/admin/ops', i18nKey: 'docs.nav.ops' },
      { path: '/docs/admin/templates', i18nKey: 'docs.nav.templates' },
      { path: '/docs/rbac', i18nKey: 'docs.nav.rbac' },
      { path: '/docs/teams', i18nKey: 'docs.nav.teams' },
      { path: '/docs/settings-branding', i18nKey: 'docs.nav.settingsBranding' },
    ],
  },
  {
    i18nKey: 'docs.sections.sales',
    items: [
      { path: '/docs/contacts', i18nKey: 'docs.nav.contacts' },
      { path: '/docs/companies', i18nKey: 'docs.nav.companies' },
      { path: '/docs/quotes', i18nKey: 'docs.nav.quotes' },
    ],
  },
  {
    i18nKey: 'docs.sections.finance',
    items: [
      { path: '/docs/invoices', i18nKey: 'docs.nav.invoices' },
    ],
  },
];
