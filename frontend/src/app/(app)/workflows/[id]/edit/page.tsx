'use client';

import { useParams, useRouter } from 'next/navigation';
import { WorkflowForm } from '@/components/workflow-form';

export default function WorkflowEditPage(): JSX.Element | null {
  const params = useParams<{ id: string }>();
  const id = params?.id as string;
  const router = useRouter();
  if (!id) return null;
  return (
    <div className="space-y-6">
      <WorkflowForm workflowId={id} onSaved={() => router.replace('/workflows')} />
    </div>
  );
}

