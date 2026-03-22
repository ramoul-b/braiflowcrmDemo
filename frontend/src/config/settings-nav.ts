export type SettingsSection = {
  key: string;
  labelKey: string;
  label: string;
  href: string;
};

export const SETTINGS_SECTIONS: SettingsSection[] = [
  { key: 'general', labelKey: 'settings.sections.general', label: 'General', href: '/settings/general' },
  { key: 'branding', labelKey: 'settings.sections.branding', label: 'Branding', href: '/settings/branding' },
  { key: 'custom-fields', labelKey: 'settings.sections.customFields', label: 'Custom fields', href: '/settings/custom-fields' },
  { key: 'workflow-templates', labelKey: 'settings.sections.workflowTemplates', label: 'Workflow templates', href: '/settings/workflow-templates' },
  { key: 'integrations', labelKey: 'settings.sections.integrations', label: 'Integrations', href: '/settings/integrations' },
];
