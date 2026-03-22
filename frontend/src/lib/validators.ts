export function isE164Phone(value: string): boolean {
  // E.164: + followed by 1-15 digits, no spaces or symbols
  return /^\+?[1-9]\d{1,14}$/.test(value);
}

export function nonEmpty(value: string | null | undefined): boolean {
  return !!value && value.trim().length > 0;
}

export function isDomain(value: string): boolean {
  // Basic domain regex: labels 1-63 chars, TLD 2+ letters, no scheme or path
  // Accepts subdomains like foo.bar.example.com
  return /^(?!-)[A-Za-z0-9-]{1,63}(?<!-)(\.[A-Za-z0-9-]{1,63})*\.[A-Za-z]{2,}$/.test(value.trim());
}

export function isUrl(value: string): boolean {
  try {
    const u = new URL(value);
    return !!u.protocol && !!u.host;
  } catch {
    return false;
  }
}
