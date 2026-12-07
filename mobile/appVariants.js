// Two iPhone apps built from this one codebase, mirroring Taxiny's variant model:
// - local:      "Frenchiny (local)", talks to Bruno's Mac (api.frenchiny.test via mac.frenchiny.com tunnel).
// - production: "Frenchiny", talks to https://api.frenchiny.com/api (for TestFlight / prod server).

const fs = require('node:fs');
const path = require('node:path');

const NATIVE_VARIANT_FILE = path.join(__dirname, 'ios', '.frenchiny-variant');

const variants = {
  local: {
    displayName: 'Frenchiny (local)',
    bundleIdentifier: 'ch.frenchiny.app.local',
    scheme: 'frenchiny-local',
    apiUrl: process.env.FRENCHINY_API_URL || 'https://mac.frenchiny.com/api',
    sendsTunnelPass: true,
  },
  production: {
    displayName: 'Frenchiny',
    bundleIdentifier: 'ch.frenchiny.app',
    scheme: 'frenchiny',
    apiUrl: 'https://api.frenchiny.com/api',
    sendsTunnelPass: false,
  },
};

const DEFAULT_VARIANT = 'local';

function nativeVariant(file) {
  try {
    return fs.readFileSync(file, 'utf8').trim();
  } catch {
    return '';
  }
}

function resolveVariant(env = process.env, nativeVariantFile = NATIVE_VARIANT_FILE) {
  const key = (env.FRENCHINY_APP_VARIANT ?? '').trim() || nativeVariant(nativeVariantFile) || DEFAULT_VARIANT;
  const variant = variants[key];

  if (variant === undefined) {
    throw new Error(`Unknown FRENCHINY_APP_VARIANT "${key}". Use one of: ${Object.keys(variants).join(', ')}.`);
  }

  const tunnelPass = variant.sendsTunnelPass ? (env.FRENCHINY_TUNNEL_PASS ?? '').trim() : '';
  const localUrls =
    key === 'local'
      ? (env.FRENCHINY_LOCAL_API_URLS ?? '')
          .split(',')
          .map((u) => u.trim())
          .filter(Boolean)
      : [];
  const apiUrls = Array.from(new Set([...localUrls, variant.apiUrl]));

  return {
    key,
    displayName: variant.displayName,
    bundleIdentifier: variant.bundleIdentifier,
    scheme: variant.scheme,
    apiUrl: variant.apiUrl,
    apiUrls,
    tunnelPass: tunnelPass === '' ? null : tunnelPass,
  };
}

module.exports = { variants, resolveVariant, DEFAULT_VARIANT };
