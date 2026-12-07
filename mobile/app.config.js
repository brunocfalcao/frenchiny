const { resolveVariant } = require('./appVariants');

const variant = resolveVariant();

module.exports = {
  expo: {
    name: 'Frenchiny',
    slug: 'frenchiny',
    version: '1.0.0',
    orientation: 'portrait',
    icon: './assets/icon.png',
    scheme: variant.scheme,
    userInterfaceStyle: 'automatic',
    ios: {
      supportsTablet: false,
      bundleIdentifier: variant.bundleIdentifier,
      infoPlist: {
        CFBundleDisplayName: variant.displayName,
        ...(variant.key === 'local'
          ? {
              NSLocalNetworkUsageDescription:
                'Frenchiny (local) se connecte directement à ton Mac sur le Wi-Fi local pour synchroniser tes exercices et illustrations.',
            }
          : {}),
        NSAppTransportSecurity: {
          NSAllowsLocalNetworking: true,
        },
      },
    },
    plugins: [
      './plugins/withSceneLifecycle',
      ['expo-splash-screen', { backgroundColor: '#F6F3EC', dark: { backgroundColor: '#0C111B' } }],
      'expo-font',
      ['expo-audio', { microphonePermission: false }],
      ['expo-secure-store', { faceIDPermission: false }],
    ],
    extra: {
      appVariant: variant.key,
      apiUrl: variant.apiUrl,
      apiUrls: variant.apiUrls,
      ...(variant.tunnelPass ? { tunnelPass: variant.tunnelPass } : {}),
    },
  },
};
