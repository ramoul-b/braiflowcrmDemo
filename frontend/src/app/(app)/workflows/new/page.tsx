'use client';

import { WorkflowWizard } from '@/components/workflow-wizard';

export default function WorkflowNewPage(): JSX.Element | null {
  return (
    <div className="space-y-6">
      <WorkflowWizard />
    </div>
  );
}
