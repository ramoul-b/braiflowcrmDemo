'use client';

import { useToastContext } from '@/contexts/toast-context';

export function useToast() {
  return useToastContext();
}
