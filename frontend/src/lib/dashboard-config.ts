export type DashboardWidgetKey = string;

export type DashboardTemplateWidget = {
  key: DashboardWidgetKey;
  order: number;
  w: 1 | 2;
  span?: 3 | 4 | 6 | 12;
  variant?: 'hero' | 'default';
  defaultHidden: boolean;
};

export type DashboardRoleTemplate = {
  role: string;
  version: number;
  widgets: DashboardTemplateWidget[];
};

export type DashboardWidgetMeta = {
  titleKey: string;
  permission: string | null;
  featureFlag: string | null;
  license: string | null;
  minWidth: number;
  supportsAllTeams: boolean;
};

export type DashboardUserOverrides = {
  hiddenKeys: string[];
  order: string[];
};

export type DashboardConfigPayload = {
  roleTemplate: DashboardRoleTemplate;
  userOverrides: DashboardUserOverrides;
  widgetCatalog: Record<string, DashboardWidgetMeta>;
};

export type MergedDashboardWidget = {
  key: DashboardWidgetKey;
  order: number;
  w: 1 | 2;
  span: 3 | 4 | 6 | 12;
  variant: 'hero' | 'default';
  hidden: boolean;
  defaultHidden: boolean;
  titleKey: string;
  supportsAllTeams: boolean;
};

export type MergedDashboardConfig = {
  all: MergedDashboardWidget[];
  visible: MergedDashboardWidget[];
  hidden: MergedDashboardWidget[];
};

export function mergeDashboardConfig(payload: DashboardConfigPayload): MergedDashboardConfig {
  const catalog = payload.widgetCatalog ?? {};
  const overrides = payload.userOverrides ?? { hiddenKeys: [], order: [] };

  const hiddenByDefault = new Set<string>();
  const templateWidgets = payload.roleTemplate.widgets
    .filter((widget) => !!catalog[widget.key])
    .map((widget) => {
      const meta = catalog[widget.key];
      const minWidth = Number(meta.minWidth || 1);
      const width = Math.max(minWidth, widget.w) >= 2 ? 2 : 1;

      if (widget.defaultHidden) {
        hiddenByDefault.add(widget.key);
      }

      return {
        key: widget.key,
        order: widget.order,
        w: width as 1 | 2,
        span: normalizeSpan(widget.span ?? (width >= 2 ? 12 : 6)),
        variant: widget.variant === 'hero' ? 'hero' : 'default',
        defaultHidden: widget.defaultHidden,
        titleKey: meta.titleKey,
        supportsAllTeams: !!meta.supportsAllTeams,
      };
    });

  const allowedKeys = new Set(templateWidgets.map((widget) => widget.key));
  const hiddenSet = new Set(
    [...hiddenByDefault, ...overrides.hiddenKeys].filter((key) => allowedKeys.has(key)),
  );

  const orderMap = new Map<string, number>();
  overrides.order.forEach((key, index) => {
    if (allowedKeys.has(key) && !orderMap.has(key)) {
      orderMap.set(key, index);
    }
  });

  const all = [...templateWidgets]
    .sort((a, b) => {
      const aOver = orderMap.get(a.key);
      const bOver = orderMap.get(b.key);

      if (aOver !== undefined && bOver !== undefined) {
        return aOver - bOver;
      }
      if (aOver !== undefined) {
        return -1;
      }
      if (bOver !== undefined) {
        return 1;
      }
      return a.order - b.order;
    })
    .map((widget) => ({
      ...widget,
      hidden: hiddenSet.has(widget.key),
    }));

  return {
    all,
    visible: all.filter((widget) => !widget.hidden),
    hidden: all.filter((widget) => widget.hidden),
  };
}

function normalizeSpan(span: number): 3 | 4 | 6 | 12 {
  if (span === 3 || span === 4 || span === 6 || span === 12) {
    return span;
  }
  return 6;
}
