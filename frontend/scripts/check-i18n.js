#!/usr/bin/env node

const fs = require('node:fs');
const path = require('node:path');

const ROOT = path.resolve(__dirname, '..');
const I18N_DIR = path.join(ROOT, 'src', 'i18n');
const LOCALES = ['en', 'fr', 'it'];

function readJson(filePath) {
  return JSON.parse(fs.readFileSync(filePath, 'utf8'));
}

function flattenLeaves(value, prefix = '', out = new Map()) {
  if (Array.isArray(value)) {
    out.set(prefix, { kind: 'array', value });
    return out;
  }
  if (value !== null && typeof value === 'object') {
    const entries = Object.entries(value);
    if (entries.length === 0 && prefix) {
      out.set(prefix, { kind: 'object', value });
    }
    for (const [key, child] of entries) {
      const next = prefix ? `${prefix}.${key}` : key;
      flattenLeaves(child, next, out);
    }
    return out;
  }

  const kind = value === null ? 'null' : typeof value;
  out.set(prefix, { kind, value });
  return out;
}

function looksLikeRawKey(text, knownNamespaces) {
  const v = String(text || '').trim();
  if (!/^[a-z0-9_]+(\.[a-z0-9_]+)+$/i.test(v)) {
    return false;
  }
  const first = v.split('.')[0];
  return knownNamespaces.has(first);
}

function main() {
  const dicts = {};
  for (const locale of LOCALES) {
    const filePath = path.join(I18N_DIR, `${locale}.json`);
    dicts[locale] = flattenLeaves(readJson(filePath));
  }

  const base = dicts.en;
  const knownNamespaces = new Set(
    [...base.keys()]
      .map((key) => String(key || '').split('.')[0])
      .filter((segment) => segment !== '')
  );
  const errors = [];
  const warnings = [];

  for (const locale of LOCALES.filter((l) => l !== 'en')) {
    const current = dicts[locale];
    for (const key of base.keys()) {
      if (!current.has(key)) {
        errors.push(`[${locale}] missing key: ${key}`);
      }
    }
    for (const key of current.keys()) {
      if (!base.has(key)) {
        errors.push(`[${locale}] extra key: ${key}`);
      }
    }
  }

  for (const locale of LOCALES) {
    const current = dicts[locale];
    for (const [key, leaf] of current.entries()) {
      if (leaf.kind === 'string') {
        const text = String(leaf.value);
        if (text.trim() === key || looksLikeRawKey(text, knownNamespaces)) {
          warnings.push(`[${locale}] suspicious translation at "${key}" => "${text}"`);
        }
      }
    }
  }

  if (errors.length > 0) {
    console.error('i18n check failed:');
    for (const error of errors) console.error(`- ${error}`);
    process.exit(1);
  }

  console.log(`i18n key parity OK across locales: ${LOCALES.join(', ')}`);
  if (warnings.length > 0) {
    console.warn(`i18n suspicious values detected: ${warnings.length}`);
    for (const warning of warnings.slice(0, 50)) console.warn(`- ${warning}`);
    if (warnings.length > 50) {
      console.warn(`... and ${warnings.length - 50} more`);
    }
  } else {
    console.log('i18n suspicious-value check OK');
  }
}

main();
