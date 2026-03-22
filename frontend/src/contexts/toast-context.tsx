'use client';

import {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useRef,
  useState,
  type ReactNode,
} from 'react';

type ToastVariant = 'info' | 'success' | 'error' | 'warning';

export type ToastPayload = {
  title?: string;
  description?: string;
  variant?: ToastVariant;
  duration?: number;
};

export type Toast = {
  id: string;
  title?: string;
  description?: string;
  variant: ToastVariant;
  duration: number;
};

type ToastContextValue = {
  toasts: Toast[];
  showToast: (payload: ToastPayload) => string;
  dismissToast: (id: string) => void;
};

const ToastContext = createContext<ToastContextValue | undefined>(undefined);

function generateId(): string {
  if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
    return crypto.randomUUID();
  }

  return `toast_${Math.random().toString(36).slice(2, 10)}`;
}

const DEFAULT_DURATION = 4000;

export function ToastProvider({ children }: { children: ReactNode }): JSX.Element {
  const [toasts, setToasts] = useState<Toast[]>([]);
  const timeoutRefs = useRef<Record<string, number>>({});

  const dismissToast = useCallback((id: string) => {
    setToasts((current) => current.filter((toast) => toast.id !== id));

    const timeoutId = timeoutRefs.current[id];
    if (timeoutId) {
      clearTimeout(timeoutId);
      delete timeoutRefs.current[id];
    }
  }, []);

  const showToast = useCallback(
    (payload: ToastPayload): string => {
      const newToast: Toast = {
        id: generateId(),
        variant: payload.variant ?? 'info',
        title: payload.title,
        description: payload.description,
        duration: payload.duration ?? DEFAULT_DURATION,
      };

      setToasts((current) => [...current, newToast]);

      if (newToast.duration > 0 && typeof window !== 'undefined') {
        const timeoutId = window.setTimeout(() => {
          dismissToast(newToast.id);
        }, newToast.duration);

        timeoutRefs.current[newToast.id] = timeoutId;
      }

      return newToast.id;
    },
    [dismissToast]
  );

  useEffect(() => () => {
    Object.values(timeoutRefs.current).forEach((timeoutId) => {
      clearTimeout(timeoutId);
    });
    timeoutRefs.current = {};
  }, []);

  const value = useMemo<ToastContextValue>(
    () => ({
      toasts,
      showToast,
      dismissToast,
    }),
    [dismissToast, showToast, toasts]
  );

  return <ToastContext.Provider value={value}>{children}</ToastContext.Provider>;
}

export function useToastContext(): ToastContextValue {
  const context = useContext(ToastContext);

  if (!context) {
    throw new Error('useToastContext must be used within a ToastProvider.');
  }

  return context;
}
