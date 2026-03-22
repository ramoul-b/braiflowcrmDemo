export type LocaleCode = 'en' | 'fr' | 'it';

export type LocalizedText = {
  en: string;
  fr: string;
  it: string;
};

export type PortalDocCategory = {
  slug: string;
  href: string;
  title: LocalizedText;
  description: LocalizedText;
  chapters: LocalizedText[];
};

export function pickText(text: LocalizedText, locale?: string): string {
  if (locale === 'fr') return text.fr;
  if (locale === 'it') return text.it;
  return text.en;
}

export const PORTAL_DOC_CATEGORIES: PortalDocCategory[] = [
  {
    slug: 'getting-started',
    href: '/portal/docs/getting-started',
    title: { en: 'Getting Started', fr: 'Bien demarrer', it: 'Per iniziare' },
    description: {
      en: 'Introduction, quick start, concepts and glossary.',
      fr: 'Introduction, demarrage rapide, concepts et glossaire.',
      it: 'Introduzione, avvio rapido, concetti e glossario.',
    },
    chapters: [
      { en: 'Introduction', fr: 'Introduction', it: 'Introduzione' },
      { en: 'Quick Start', fr: 'Demarrage rapide', it: 'Avvio rapido' },
      { en: 'Core Concepts', fr: 'Concepts cles', it: 'Concetti base' },
      { en: 'Roles & Permissions', fr: 'Roles et permissions', it: 'Ruoli e permessi' },
      { en: 'Glossary', fr: 'Glossaire', it: 'Glossario' },
    ],
  },
  {
    slug: 'core-crm',
    href: '/portal/docs/core-crm',
    title: { en: 'Core CRM', fr: 'CRM coeur', it: 'CRM core' },
    description: {
      en: 'Contacts, companies, leads, deals and activity operations.',
      fr: 'Contacts, entreprises, leads, opportunites et activites.',
      it: 'Contatti, aziende, lead, opportunita e attivita.',
    },
    chapters: [
      { en: 'Contacts', fr: 'Contacts', it: 'Contatti' },
      { en: 'Companies', fr: 'Entreprises', it: 'Aziende' },
      { en: 'Leads', fr: 'Leads', it: 'Lead' },
      { en: 'Pipeline & Deals', fr: 'Pipeline et affaires', it: 'Pipeline e deal' },
      { en: 'Activities & Calendar', fr: 'Activites et calendrier', it: 'Attivita e calendario' },
      { en: 'Search & Saved Views', fr: 'Recherche et vues enregistrees', it: 'Ricerca e viste salvate' },
      { en: 'Import & Export', fr: 'Import et export', it: 'Import ed export' },
    ],
  },
  {
    slug: 'sales-billing',
    href: '/portal/docs/sales-billing',
    title: { en: 'Sales & Billing', fr: 'Ventes et facturation', it: 'Vendite e fatturazione' },
    description: {
      en: 'Quote-to-cash flow with products, invoices and payments.',
      fr: 'Flux quote-to-cash avec produits, factures et paiements.',
      it: 'Flusso quote-to-cash con prodotti, fatture e pagamenti.',
    },
    chapters: [
      { en: 'Products & Taxes', fr: 'Produits et taxes', it: 'Prodotti e tasse' },
      { en: 'Quotes', fr: 'Devis', it: 'Preventivi' },
      { en: 'Invoices', fr: 'Factures', it: 'Fatture' },
      { en: 'Payments & Credit Notes', fr: 'Paiements et avoirs', it: 'Pagamenti e note di credito' },
      { en: 'Numbering Sequences', fr: 'Sequences de numerotation', it: 'Sequenze numerazione' },
      { en: 'PDF & Email Templates', fr: 'PDF et modeles email', it: 'PDF e template email' },
    ],
  },
  {
    slug: 'automations',
    href: '/portal/docs/automations',
    title: { en: 'Automations', fr: 'Automatisations', it: 'Automazioni' },
    description: {
      en: 'Workflow builder and execution lifecycle.',
      fr: 'Workflow builder et cycle d execution.',
      it: 'Workflow builder e ciclo di esecuzione.',
    },
    chapters: [
      { en: 'Workflow Builder', fr: 'Workflow builder', it: 'Workflow builder' },
      { en: 'Triggers', fr: 'Declencheurs', it: 'Trigger' },
      { en: 'Conditions', fr: 'Conditions', it: 'Condizioni' },
      { en: 'Actions', fr: 'Actions', it: 'Azioni' },
      { en: 'Webhooks', fr: 'Webhooks', it: 'Webhook' },
      { en: 'Logs, Retry & DLQ', fr: 'Logs, retry et DLQ', it: 'Log, retry e DLQ' },
    ],
  },
  {
    slug: 'ai-pack',
    href: '/portal/docs/ai-pack',
    title: { en: 'AI Pack', fr: 'Pack IA', it: 'Pacchetto IA' },
    description: {
      en: 'AI capabilities for productivity and insights.',
      fr: 'Capacites IA pour productivite et insights.',
      it: 'Funzionalita IA per produttivita e insight.',
    },
    chapters: [
      { en: 'AI Overview', fr: 'Vue IA', it: 'Panoramica IA' },
      { en: 'Summaries', fr: 'Resumes', it: 'Riassunti' },
      { en: 'Lead Scoring', fr: 'Scoring des leads', it: 'Lead scoring' },
      { en: 'AI Writing', fr: 'Redaction IA', it: 'Scrittura IA' },
      { en: 'Activation & Licensing', fr: 'Activation et licence', it: 'Attivazione e licenza' },
    ],
  },
  {
    slug: 'ai-agents',
    href: '/portal/docs/ai-agents',
    title: { en: 'AI Agents', fr: 'Agents IA', it: 'Agenti IA' },
    description: {
      en: 'Agent setup, supervision and guardrails.',
      fr: 'Configuration, supervision et garde-fous agents.',
      it: 'Configurazione, supervisione e guardrail agenti.',
    },
    chapters: [
      { en: 'Agents Overview', fr: 'Vue agents', it: 'Panoramica agenti' },
      { en: 'Create Agent', fr: 'Creer un agent', it: 'Crea agente' },
      { en: 'Configure Agent', fr: 'Configurer un agent', it: 'Configura agente' },
      { en: 'Monitoring', fr: 'Monitoring', it: 'Monitoraggio' },
      { en: 'Assisted vs Auto Mode', fr: 'Mode assiste vs auto', it: 'Modalita assistita vs auto' },
      { en: 'Security & Limits', fr: 'Securite et limites', it: 'Sicurezza e limiti' },
    ],
  },
  {
    slug: 'country-packs',
    href: '/portal/docs/country-packs',
    title: { en: 'Country Packs', fr: 'Packs pays', it: 'Pacchetti paese' },
    description: {
      en: 'Localization and compliance by country.',
      fr: 'Localisation et conformite par pays.',
      it: 'Localizzazione e conformita per paese.',
    },
    chapters: [
      { en: 'Overview', fr: 'Vue d ensemble', it: 'Panoramica' },
      { en: 'Italy: Partita IVA, FatturaPA XML, SDI', fr: 'Italie: P.IVA, FatturaPA XML, SDI', it: 'Italia: P.IVA, FatturaPA XML, SDI' },
      { en: 'Italy: Split, Reverse, Bollo', fr: 'Italie: Split, Reverse, Bollo', it: 'Italia: Split, Reverse, Bollo' },
      { en: 'France: SIREN/SIRET, TVA, mentions legales', fr: 'France: SIREN/SIRET, TVA, mentions legales', it: 'Francia: SIREN/SIRET, IVA, note legali' },
      { en: 'France: Factur-X, Chorus Pro, VIES', fr: 'France: Factur-X, Chorus Pro, VIES', it: 'Francia: Factur-X, Chorus Pro, VIES' },
    ],
  },
  {
    slug: 'configuration',
    href: '/portal/docs/configuration',
    title: { en: 'Configuration', fr: 'Configuration', it: 'Configurazione' },
    description: {
      en: 'Workspace configuration and feature controls.',
      fr: 'Configuration workspace et controles de fonctionnalites.',
      it: 'Configurazione workspace e controlli funzionalita.',
    },
    chapters: [
      { en: 'Global Settings', fr: 'Parametres globaux', it: 'Impostazioni globali' },
      { en: 'Custom Fields', fr: 'Champs personnalises', it: 'Campi personalizzati' },
      { en: 'Layouts', fr: 'Layouts', it: 'Layout' },
      { en: 'Branding', fr: 'Branding', it: 'Branding' },
      { en: 'Workflow Templates', fr: 'Templates workflow', it: 'Template workflow' },
      { en: 'Feature Flags', fr: 'Feature flags', it: 'Feature flag' },
    ],
  },
  {
    slug: 'admin-guide',
    href: '/portal/docs/admin-guide',
    title: { en: 'Admin Guide', fr: 'Guide admin', it: 'Guida admin' },
    description: {
      en: 'Tenant administration, governance and monitoring.',
      fr: 'Administration tenant, gouvernance et monitoring.',
      it: 'Amministrazione tenant, governance e monitoraggio.',
    },
    chapters: [
      { en: 'Tenant Management', fr: 'Gestion du tenant', it: 'Gestione tenant' },
      { en: 'Users & Teams', fr: 'Utilisateurs et equipes', it: 'Utenti e team' },
      { en: 'Advanced Roles & Permissions', fr: 'Roles et permissions avances', it: 'Ruoli e permessi avanzati' },
      { en: 'Licensing', fr: 'Licences', it: 'Licenze' },
      { en: 'Backups & Restore', fr: 'Sauvegarde et restauration', it: 'Backup e restore' },
      { en: 'Audit Logs', fr: 'Logs d audit', it: 'Log di audit' },
      { en: 'Health Monitoring', fr: 'Monitoring de sante', it: 'Health monitoring' },
    ],
  },
  {
    slug: 'portal',
    href: '/portal/docs/portal',
    title: { en: 'Portal', fr: 'Portail', it: 'Portale' },
    description: {
      en: 'Client-facing portal usage and controls.',
      fr: 'Usage du portail client et controles d acces.',
      it: 'Uso del portale cliente e controlli accesso.',
    },
    chapters: [
      { en: 'Portal Overview', fr: 'Vue portail', it: 'Panoramica portale' },
      { en: 'Quote Acceptance', fr: 'Acceptation devis', it: 'Accettazione preventivo' },
      { en: 'Invoice Download', fr: 'Telechargement facture', it: 'Download fattura' },
      { en: 'Access Security', fr: 'Securite d acces', it: 'Sicurezza accesso' },
    ],
  },
  {
    slug: 'technical-reference',
    href: '/portal/docs/technical-reference',
    title: { en: 'Technical Reference', fr: 'Reference technique', it: 'Riferimento tecnico' },
    description: {
      en: 'Architecture and integration reference for developers.',
      fr: 'Reference architecture et integration pour developpeurs.',
      it: 'Riferimento architettura e integrazione per sviluppatori.',
    },
    chapters: [
      { en: 'Architecture Overview', fr: 'Vue architecture', it: 'Panoramica architettura' },
      { en: 'Multi-tenancy', fr: 'Multi-tenant', it: 'Multi-tenant' },
      { en: 'RBAC (Spatie)', fr: 'RBAC (Spatie)', it: 'RBAC (Spatie)' },
      { en: 'API Reference', fr: 'Reference API', it: 'Riferimento API' },
      { en: 'OpenAPI SDK', fr: 'SDK OpenAPI', it: 'SDK OpenAPI' },
      { en: 'Webhooks HMAC', fr: 'Webhooks HMAC', it: 'Webhook HMAC' },
      { en: 'Events & Broadcasting', fr: 'Events et broadcasting', it: 'Eventi e broadcasting' },
      { en: 'Rate Limits', fr: 'Rate limits', it: 'Rate limits' },
      { en: 'Testing', fr: 'Tests', it: 'Testing' },
    ],
  },
  {
    slug: 'deployment',
    href: '/portal/docs/deployment',
    title: { en: 'Deployment', fr: 'Deploiement', it: 'Deploy' },
    description: {
      en: 'SaaS and on-prem deployment patterns.',
      fr: 'Modeles de deploiement SaaS et on-prem.',
      it: 'Pattern di deploy SaaS e on-prem.',
    },
    chapters: [
      { en: 'SaaS Mode', fr: 'Mode SaaS', it: 'Modalita SaaS' },
      { en: 'On-prem Installation', fr: 'Installation on-prem', it: 'Installazione on-prem' },
      { en: 'Docker Setup', fr: 'Setup Docker', it: 'Setup Docker' },
      { en: 'Environment Variables', fr: 'Variables d environnement', it: 'Variabili ambiente' },
      { en: 'Upgrade Process', fr: 'Processus d upgrade', it: 'Processo upgrade' },
      { en: 'Backups', fr: 'Sauvegardes', it: 'Backup' },
    ],
  },
  {
    slug: 'security-compliance',
    href: '/portal/docs/security-compliance',
    title: { en: 'Security & Compliance', fr: 'Securite et conformite', it: 'Sicurezza e conformita' },
    description: {
      en: 'Security controls and regulatory compliance guidance.',
      fr: 'Controles securite et conformite reglementaire.',
      it: 'Controlli sicurezza e conformita normativa.',
    },
    chapters: [
      { en: 'OWASP', fr: 'OWASP', it: 'OWASP' },
      { en: 'GDPR / RGPD', fr: 'RGPD', it: 'GDPR' },
      { en: 'Data Export/Delete', fr: 'Export/suppression donnees', it: 'Export/cancellazione dati' },
      { en: 'Audit Trails', fr: 'Pistes d audit', it: 'Audit trail' },
      { en: 'Encryption', fr: 'Chiffrement', it: 'Cifratura' },
    ],
  },
  {
    slug: 'runbooks',
    href: '/portal/docs/runbooks',
    title: { en: 'Runbooks', fr: 'Runbooks', it: 'Runbook' },
    description: {
      en: 'Operational procedures for incidents and recovery.',
      fr: 'Procedures operationnelles pour incidents et reprise.',
      it: 'Procedure operative per incidenti e recovery.',
    },
    chapters: [
      { en: 'Workflow 500', fr: 'Workflow 500', it: 'Workflow 500' },
      { en: 'PDF 404', fr: 'PDF 404', it: 'PDF 404' },
      { en: 'Queue Failure', fr: 'Erreur queue', it: 'Errore queue' },
      { en: 'Storage Permissions', fr: 'Permissions storage', it: 'Permessi storage' },
    ],
  },
  {
    slug: 'release-notes',
    href: '/portal/docs/release-notes',
    title: { en: 'Release Notes', fr: 'Notes de version', it: 'Note di rilascio' },
    description: {
      en: 'Version history and changelog references.',
      fr: 'Historique versions et changelog.',
      it: 'Storico versioni e changelog.',
    },
    chapters: [
      { en: 'v1.0', fr: 'v1.0', it: 'v1.0' },
      { en: 'v1.1', fr: 'v1.1', it: 'v1.1' },
      { en: 'v1.2', fr: 'v1.2', it: 'v1.2' },
      { en: 'Changelog', fr: 'Changelog', it: 'Changelog' },
    ],
  },
  {
    slug: 'faq',
    href: '/portal/docs/faq',
    title: { en: 'FAQ', fr: 'FAQ', it: 'FAQ' },
    description: {
      en: 'Frequently asked questions by domain.',
      fr: 'Questions frequentes par domaine.',
      it: 'Domande frequenti per dominio.',
    },
    chapters: [
      { en: 'General', fr: 'General', it: 'Generale' },
      { en: 'Billing', fr: 'Facturation', it: 'Fatturazione' },
      { en: 'Country Packs', fr: 'Packs pays', it: 'Pacchetti paese' },
      { en: 'AI', fr: 'IA', it: 'IA' },
      { en: 'Troubleshooting', fr: 'Troubleshooting', it: 'Troubleshooting' },
    ],
  },
];

export const PORTAL_DOC_CATEGORY_BY_SLUG = Object.fromEntries(
  PORTAL_DOC_CATEGORIES.map((category) => [category.slug, category]),
) as Record<string, PortalDocCategory>;

