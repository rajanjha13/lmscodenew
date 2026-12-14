'use client';

import { useEffect, useState, useCallback } from 'react';
import { TOKEN_STORAGE_KEY } from './config';
import type { Student } from './types';

interface PersistedAuth {
  token: string;
  student: Student;
  saved_at: number;
}

export function readAuth(): PersistedAuth | null {
  if (typeof window === 'undefined') return null;
  try {
    const raw = window.localStorage.getItem(TOKEN_STORAGE_KEY);
    if (!raw) return null;
    const parsed = JSON.parse(raw) as PersistedAuth;
    if (!parsed.token || !parsed.student) return null;
    return parsed;
  } catch {
    return null;
  }
}

export function writeAuth(token: string, student: Student): void {
  if (typeof window === 'undefined') return;
  const payload: PersistedAuth = { token, student, saved_at: Date.now() };
  window.localStorage.setItem(TOKEN_STORAGE_KEY, JSON.stringify(payload));
  window.dispatchEvent(new Event('nexedu:auth-changed'));
}

export function clearAuth(): void {
  if (typeof window === 'undefined') return;
  window.localStorage.removeItem(TOKEN_STORAGE_KEY);
  window.dispatchEvent(new Event('nexedu:auth-changed'));
}

export function useAuth() {
  const [auth, setAuth] = useState<PersistedAuth | null>(null);
  const [hydrated, setHydrated] = useState(false);

  useEffect(() => {
    setAuth(readAuth());
    setHydrated(true);
    const h = () => setAuth(readAuth());
    window.addEventListener('storage', h);
    window.addEventListener('nexedu:auth-changed', h);
    return () => {
      window.removeEventListener('storage', h);
      window.removeEventListener('nexedu:auth-changed', h);
    };
  }, []);

  const signOut = useCallback(() => clearAuth(), []);

  return { auth, hydrated, signOut };
}
