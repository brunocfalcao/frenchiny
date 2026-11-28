import { Appearance, ColorValue, DynamicColorIOS, Platform, useColorScheme } from 'react-native';

/**
 * "Cahier Français" — Frenchiny's editorial paper visual identity,
 * built on Taxiny's flat design tokens and native iOS dynamic colors.
 */
const pairs = {
  // Surfaces
  canvas: ['#F6F3EC', '#0C111B'],
  paper: ['#FFFFFF', '#151D2B'],
  paperWarm: ['#EFEAE0', '#1B2536'],
  paperKey: ['#E6DFD1', '#1F2B3F'],
  line: ['#E4DDD1', '#273247'],

  // Ink
  ink: ['#131B29', '#F3F1EA'],
  inkSoft: ['#586475', '#9EABBD'],
  inkFaint: ['#8892A2', '#6C7A8F'],
  inkInverse: ['#FDFCF9', '#FDFCF9'],

  // French cobalt blue — brand & single primary action
  actionFace: ['#1D4ED8', '#2563EB'],
  actionEnd: ['#173FA8', '#1D4ED8'],
  actionSoft: ['#E8EFFD', '#162547'],
  actionInk: ['#173FA8', '#8AB4FF'],

  // Always-dark hero plate (Mot du jour / daily progress)
  night: ['#131D30', '#18243A'],
  nightEnd: ['#1D2B47', '#223252'],
  nightCard: ['#1B2840', '#202E4A'],
  nightLine: ['rgba(255,255,255,0.12)', 'rgba(255,255,255,0.12)'],

  // Semantic learning states
  green: ['#157F58', '#3DD194'],
  greenSoft: ['#E5F4ED', '#113026'],
  greenPlate: ['#116346', '#167554'],
  greenPlateEnd: ['#197B58', '#1F8B65'],

  red: ['#C84332', '#F46B5A'],
  redSoft: ['#FCECE9', '#3B1B18'],
  redDeep: ['#A43022', '#FF988B'],

  amber: ['#B56B0D', '#F3B144'],
  amberSoft: ['#F9EFDC', '#382911'],
  amberInk: ['#7C4806', '#F8CD84'],

  tabHighlight: ['rgba(29,78,216,0.10)', 'rgba(138,180,255,0.16)'],
} as const;

export type ColorName = keyof typeof pairs;

const darkAtLaunch = Appearance?.getColorScheme?.() === 'dark';

function resolve([light, dark]: readonly [string, string]): ColorValue {
  if (Platform?.OS === 'ios' && typeof DynamicColorIOS === 'function') {
    return DynamicColorIOS({ light, dark });
  }

  return darkAtLaunch ? dark : light;
}

export const colors = Object.fromEntries(
  Object.entries(pairs).map(([name, values]) => [name, resolve(values)]),
) as Record<ColorName, ColorValue>;

export const palette = {
  light: Object.fromEntries(Object.entries(pairs).map(([name, [light]]) => [name, light])) as Record<ColorName, string>,
  dark: Object.fromEntries(Object.entries(pairs).map(([name, [, dark]]) => [name, dark])) as Record<ColorName, string>,
};

export function usePalette(): Record<ColorName, string> {
  const scheme = useColorScheme() === 'dark' ? 'dark' : 'light';

  return palette[scheme];
}

export const gloss = {
  onNight: 'rgba(253,252,249,0.74)',
  onNightStrong: 'rgba(253,252,249,0.92)',
  onNightFaint: 'rgba(253,252,249,0.48)',
  hairlineOnNight: 'rgba(255,255,255,0.12)',
} as const;

export const fonts = {
  display: 'Archivo_700Bold',
  displayBlack: 'Archivo_900Black',
  medium: 'Archivo_600SemiBold',
};

export const spacing = (multiplier: number): number => multiplier * 8;

export const gap = {
  tight: spacing(0.5),
  stack: spacing(1),
  heading: spacing(1.5),
  inset: spacing(2),
  screen: spacing(2.5),
  group: spacing(3),
} as const;

export const tap = { minimum: 48, comfortable: 56 } as const;

export const radius = {
  stamp: 10,
  control: 14,
  card: 22,
  plate: 26,
  pill: 999,
} as const;

export const type = {
  hero: { fontFamily: fonts.displayBlack, fontSize: 34, lineHeight: 38, letterSpacing: -0.7, color: colors.ink },
  title: { fontFamily: fonts.displayBlack, fontSize: 28, lineHeight: 33, letterSpacing: -0.5, color: colors.ink },
  wordTitle: { fontFamily: fonts.displayBlack, fontSize: 30, lineHeight: 35, letterSpacing: -0.4, color: colors.inkInverse },
  lead: { fontFamily: fonts.display, fontSize: 21, lineHeight: 29, color: colors.ink },
  cardTitle: { fontFamily: fonts.display, fontSize: 18, lineHeight: 23, color: colors.ink },
  heading: { fontSize: 17, lineHeight: 22, fontWeight: '600' as const, color: colors.ink },
  body: { fontSize: 16.5, lineHeight: 24, color: colors.ink },
  action: { fontSize: 17, fontWeight: '600' as const },
  label: { fontSize: 16, fontWeight: '600' as const },
  support: { fontSize: 15, lineHeight: 21, color: colors.inkSoft },
  detail: { fontSize: 14, lineHeight: 20 },
  footnote: { fontSize: 13, lineHeight: 18, color: colors.inkSoft },
  kicker: { fontSize: 12, lineHeight: 16, fontWeight: '700' as const, letterSpacing: 1, textTransform: 'uppercase' as const },
  badge: { fontFamily: fonts.displayBlack, fontSize: 12, letterSpacing: 0.4, textTransform: 'uppercase' as const },
  tabLabel: { fontSize: 11.5, fontWeight: '600' as const },
  plateFigure: { fontFamily: fonts.displayBlack, fontSize: 36, lineHeight: 40, letterSpacing: -1, color: colors.inkInverse },
} as const;
