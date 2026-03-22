export type EntityRef = {
  id: string | number;
  name: string;
};

export type ContactSummary = {
  id: string;
  first_name: string;
  last_name: string;
  email: string | null;
  phone?: string | null;
  company_id?: string | null;
  owner?: EntityRef | null;
  team?: {
    id: string;
    name: string;
  } | null;
};

export type Contact = ContactSummary & {
  job_title?: string | null;
  locale?: string | null;
  timezone?: string | null;
  custom_fields?: Record<string, unknown> | null;
  // Italy pack fields (optional)
  it_tax_code?: string | null;
  it_pec_email?: string | null;
  it_sdi_code?: string | null;
};

export type LeadSummary = {
  id: string;
  name: string;
  status: string;
  source?: string | null;
  score?: number | null;
  amount?: string | number | null;
  currency?: string | null;
  owner?: EntityRef | null;
};

export type Lead = LeadSummary & {
  expected_close_date?: string | null;
  team?: EntityRef | null;
  custom_fields?: Record<string, unknown> | null;
};

export type Paginated<T> = {
  data: T[];
  links?: Record<string, unknown>;
  meta?: {
    total?: number;
    per_page?: number;
    current_page?: number;
    last_page?: number;
  } & Record<string, unknown>;
};

export type CompanySummary = {
  id: string;
  name: string;
  domain?: string | null;
  website?: string | null;
};

export type Company = CompanySummary & {
  notes?: string | null;
  custom_fields?: Record<string, unknown> | null;
  // Italy pack fields (optional)
  it_vat_number?: string | null;
  it_tax_code?: string | null;
  it_pec_email?: string | null;
  it_sdi_code?: string | null;
  it_regime?: string | null;
  it_split_payment?: boolean | null;
  it_reverse_charge?: boolean | null;
  it_bollo_auto?: boolean | null;
};

// Pipelines / Deals / Activities (S2)

export type Pipeline = {
  id: string;
  name: string;
  stages: Stage[];
};

export type Stage = {
  id: string;
  name: string;
  pipeline_id: string;
  position: number;
  // Aggregates (optional)
  deals_count?: number;
  deals_amount?: number;
};

export type DealSummary = {
  id: string;
  name: string;
  amount?: number | null;
  currency?: string | null;
  stage_id: string;
  owner?: EntityRef | null;
  team?: EntityRef | null;
  company?: EntityRef | null;
  contact?: EntityRef | null;
};

export type Deal = DealSummary & {
  probability?: number | null; // 0..100
  expected_close_date?: string | null; // YYYY-MM-DD
  custom_fields?: Record<string, unknown> | null;
  notes?: string | null;
};

export type Activity = {
  id: string;
  subject_type?: 'contact' | 'lead' | 'deal' | string | null;
  subject_id?: string | null;
  type: 'call' | 'email' | 'meeting' | 'task' | string;
  title: string;
  notes?: string | null;
  due_at?: string | null; // ISO
  completed_at?: string | null; // ISO
  owner?: EntityRef | null;
  team?: EntityRef | null;
};

// Sprint 3 — Products / Taxes / Quotes

export type Tax = {
  id: string;
  name: string;
  code: string;
  rate: number; // e.g. 20 for 20%
  active?: boolean;
};

export type Product = {
  id: string;
  sku: string;
  name: string;
  unit_price: number; // in currency minor unit or standard number per backend
  active: boolean;
  tax_id?: string | null;
};

export type QuoteLine = {
  id?: string; // client temp id
  product_id?: string | null;
  sku?: string | null;
  description: string;
  quantity: number;
  unit_price: number;
  discount_type?: 'amount' | 'percent' | null;
  discount_value?: number | null;
  tax_id?: string | null;
  position?: number | null;
};

export type QuoteSummary = {
  id: string;
  number: string;
  status: 'draft' | 'sent' | 'accepted' | 'declined' | string;
  currency: string;
  total: number;
  issue_date?: string | null;
  owner?: EntityRef | null;
  company?: EntityRef | null;
  contact?: EntityRef | null;
};

export type Quote = QuoteSummary & {
  issue_date?: string | null; // YYYY-MM-DD
  due_date?: string | null; // YYYY-MM-DD
  notes?: string | null;
  lines: QuoteLine[];
  discount?: {
    type: 'amount' | 'percent' | string;
    value: number;
  } | null;
  subtotal?: number | null;
  tax_total?: number | null;
  total?: number | null;
  totals?: {
    subtotal: number;
    tax_total: number;
    grand_total: number;
  } | null;
  approval?: {
    required: boolean;
    status: 'pending' | 'approved' | 'rejected' | 'not_required' | string;
    total_discount?: number | null;
    threshold?: number | null;
  } | null;
};

// Sprint 4 — Invoices & Automations

export type InvoiceLine = {
  id?: string; // client temp id
  product_id?: string | null;
  sku?: string | null;
  description: string;
  quantity: number;
  unit_price: number;
  discount_type?: 'amount' | 'percent' | null;
  discount_value?: number | null;
  tax_id?: string | null;
  position?: number | null;
};

export type InvoiceSummary = {
  id: string;
  number: string;
  status: 'draft' | 'sent' | 'paid' | 'overdue' | 'void' | string;
  currency: string;
  total: number;
  balance?: number | null;
  issue_date?: string | null;
  due_date?: string | null;
  owner?: EntityRef | null;
  company?: EntityRef | null;
  contact?: EntityRef | null;
};

export type Invoice = InvoiceSummary & {
  notes?: string | null;
  lines: InvoiceLine[];
  subtotal?: number | null;
  tax_total?: number | null;
  totals?: {
    subtotal: number;
    tax_total: number;
    grand_total: number;
  } | null;
  // Optional aggregates for details view
  payments?: Payment[] | null;
  credit_notes?: CreditNoteSummary[] | null;
  billing_json?: Record<string, unknown> | null;
  shipping_json?: Record<string, unknown> | null;
};

export type Payment = {
  id: string;
  amount: number;
  method: 'cash' | 'transfer' | 'card' | string;
  paid_at?: string | null; // YYYY-MM-DD or ISO
  notes?: string | null;
};

export type CreditNoteSummary = {
  id: string;
  number?: string;
  currency?: string;
  total: number;
  reason?: string | null;
  status?: string; // e.g. issued
};

// Sprint 4 — Automations (Workflows)
export type Workflow = {
  id: string;
  name: string;
  type?: string;
  trigger_type?: string;
  status?: 'draft' | 'active' | 'disabled';
  version?: number;
  active: boolean;
  definition_json?: Record<string, unknown> | null;
  last_ran_at?: string | null;
  created_at?: string | null;
  updated_at?: string | null;
  conditions?: unknown;
  actions?: unknown;
};

// Sprint 8 — Agents (AI)
export type Agent = {
  id: string;
  name: string;
  role?: string | null;
  scope_json?: Record<string, unknown> | null;
  model_provider?: string | null;
  model_name?: string | null;
  is_active: boolean;
  current_config_version_id?: string | null;
  created_at?: string | null;
  updated_at?: string | null;
};

export type AgentConfigVersion = {
  id: string;
  agent_id: string;
  version: number;
  config_json?: Record<string, unknown> | null;
  created_at?: string | null;
};

export type AgentRun = {
  id: string;
  agent_id: string;
  status: string;
  trigger_type?: string;
  score_json?: {
    score: number;
    band: string;
    actions?: number;
    avg_action_score?: number;
  } | null;
  started_at?: string | null;
  ended_at?: string | null;
  created_at?: string | null;
  actions?: AgentAction[];
};

export type AgentAction = {
  id: string;
  agent_id: string;
  agent?: {
    id: string;
    name: string;
  } | null;
  run_id?: string | null;
  status: string;
  action_type: string;
  payload_json?: Record<string, unknown> | null;
  requires_approval?: boolean;
  executed_at?: string | null;
  error_json?: Record<string, unknown> | null;
  execution_json?: Record<string, unknown> | null;
  score_json?: {
    score: number;
    band: string;
    rules?: Array<{
      rule: string;
      impact: number;
      applied: boolean;
    }>;
  } | null;
  approvals?: Array<{
    id: string;
    decision: string;
    comment?: string | null;
    approved_by?: number | null;
    decided_at?: string | null;
  }>;
  created_at?: string | null;
};
