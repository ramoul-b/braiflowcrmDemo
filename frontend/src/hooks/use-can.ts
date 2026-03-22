'use client';

import { useMemo } from 'react';
import { useAuth } from '@/hooks/use-auth';

export function useCan() {
  const { user } = useAuth();
  const perms = user?.permissions ?? [];

  return useMemo(() => {
    const can = (perm: string): boolean => perms.includes(perm);
    const hasAny = (list: string[]): boolean => list.some((p) => perms.includes(p));
    const hasAll = (list: string[]): boolean => list.every((p) => perms.includes(p));
    return { can, hasAny, hasAll } as const;
  }, [perms]);
}

