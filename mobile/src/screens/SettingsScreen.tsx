import { Ionicons } from '@expo/vector-icons';
import React, { useEffect, useState } from 'react';
import { Alert, Pressable, RefreshControl, ScrollView, StyleSheet, Text, TextInput, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { AiSettingsSummary, api, LanguageOverview } from '../api/client';
import { PrimaryAction, SecondaryAction, SectionKicker, TagPill } from '../components/flat/FlatControls';
import { tabBarClearance } from '../components/GlassTabBar';
import { haptic } from '../haptics';
import { getLanguageMeta, uiStrings } from '../i18n';
import { colors, gap, radius, spacing, tap, type, usePalette } from '../theme';

type CapabilityKey = 'text' | 'voice' | 'images';
type SlotKey = 'primary' | 'fallback';

interface DraftSlot {
  provider: string;
  model: string;
  effort: string;
  custom_api_key: string;
}

const LANE_TITLES: Record<CapabilityKey, { kicker: string; title: string }> = {
  text: { kicker: 'TEXTE & SERVEUR', title: 'Phrases & Mot du jour' },
  voice: { kicker: 'VOIX', title: 'Lecture audio des phrases' },
  images: { kicker: 'IMAGES', title: 'Visuels & illustrations' },
};

function buildDraftLanes(
  summary: AiSettingsSummary | null,
): Record<CapabilityKey, Record<SlotKey, DraftSlot>> {
  const empty = (provider: string, model: string, effort: string): DraftSlot => ({
    provider,
    model,
    effort,
    custom_api_key: '',
  });

  if (!summary) {
    return {
      text: {
        primary: empty('anthropic', 'claude-haiku-5-5', 'medium'),
        fallback: empty('openai', 'gpt-6.2-sol', 'medium'),
      },
      voice: {
        primary: empty('elevenlabs', 'eleven_multilingual_v2', 'none'),
        fallback: empty('openai', 'gpt-4o-mini-tts', 'none'),
      },
      images: {
        primary: empty('google', 'gemini-hydrogen', 'medium'),
        fallback: empty('openai', 'gpt-6.2-sol', 'medium'),
      },
    };
  }

  const pick = (cap: CapabilityKey, slot: SlotKey): DraftSlot => {
    const src = summary.lanes[cap][slot];
    return {
      provider: src.provider,
      model: src.model,
      effort: src.effort,
      custom_api_key: '',
    };
  };

  return {
    text: { primary: pick('text', 'primary'), fallback: pick('text', 'fallback') },
    voice: { primary: pick('voice', 'primary'), fallback: pick('voice', 'fallback') },
    images: { primary: pick('images', 'primary'), fallback: pick('images', 'fallback') },
  };
}

export function SettingsScreen({
  settings,
  learningLanguage,
  fallbackLanguage,
  languagesOverview,
  offlineCacheCount,
  pendingSyncCount,
  isOffline,
  loading,
  onRefresh,
  onClearLocalData,
  onOpenLanguagePicker,
  onSettingsSaved,
}: {
  settings: AiSettingsSummary | null;
  learningLanguage: string;
  fallbackLanguage: string;
  languagesOverview: LanguageOverview | null;
  offlineCacheCount: number;
  pendingSyncCount: number;
  isOffline: boolean;
  loading: boolean;
  onRefresh: () => void;
  /** Clears the phone cache and reloads from the server; resolves true when the server reload succeeded. */
  onClearLocalData: () => Promise<boolean>;
  onOpenLanguagePicker: () => void;
  onSettingsSaved: (next: AiSettingsSummary) => void;
}) {
  const insets = useSafeAreaInsets();
  const pal = usePalette();
  const t = uiStrings(learningLanguage);
  const learningMeta = getLanguageMeta(learningLanguage);
  const fallbackMeta = getLanguageMeta(fallbackLanguage);

  const [activeLane, setActiveLane] = useState<CapabilityKey>('text');
  const [providerKeys, setProviderKeys] = useState<Record<string, string>>({
    openai: '',
    anthropic: '',
    google: '',
    elevenlabs: '',
  });
  const [lanes, setLanes] = useState(() => buildDraftLanes(settings));
  const [saving, setSaving] = useState(false);
  const [feedback, setFeedback] = useState<{ ok: boolean; text: string } | null>(null);
  const [clearing, setClearing] = useState(false);
  const [clearFeedback, setClearFeedback] = useState<{ kind: 'done' | 'offline' | 'error'; text: string } | null>(null);

  useEffect(() => {
    if (settings) {
      setLanes(buildDraftLanes(settings));
    }
  }, [settings]);

  const updateSlot = (cap: CapabilityKey, slot: SlotKey, patch: Partial<DraftSlot>) => {
    setLanes((prev) => ({
      ...prev,
      [cap]: {
        ...prev[cap],
        [slot]: { ...prev[cap][slot], ...patch },
      },
    }));
  };

  const handleSave = async () => {
    setSaving(true);
    setFeedback(null);
    try {
      const cleanKeys: Record<string, string> = {};
      for (const [k, v] of Object.entries(providerKeys)) {
        if (v.trim() !== '') cleanKeys[k] = v.trim();
      }

      const cleanLanes: Record<
        string,
        Record<string, { provider: string; model: string; effort: string; custom_api_key?: string }>
      > = {};

      (['text', 'voice', 'images'] as const).forEach((cap) => {
        cleanLanes[cap] = {};
        (['primary', 'fallback'] as const).forEach((slot) => {
          const d = lanes[cap][slot];
          cleanLanes[cap][slot] = {
            provider: d.provider,
            model: d.model.trim(),
            effort: d.effort,
            ...(d.custom_api_key.trim() !== '' ? { custom_api_key: d.custom_api_key.trim() } : {}),
          };
        });
      });

      const res = await api.saveSettings({
        provider_keys: cleanKeys,
        lanes: cleanLanes,
      });

      onSettingsSaved(res.settings);
      setProviderKeys({ openai: '', anthropic: '', google: '', elevenlabs: '' });
      setFeedback({ ok: true, text: 'Réglages IA enregistrés sur ton serveur.' });
      haptic.success();
    } catch {
      setFeedback({ ok: false, text: 'Impossible d’enregistrer (serveur hors ligne ?).' });
      haptic.error();
    } finally {
      setSaving(false);
    }
  };

  const runClearLocalData = async () => {
    setClearing(true);
    setClearFeedback(null);
    try {
      const reloaded = await onClearLocalData();
      setClearFeedback(
        reloaded ? { kind: 'done', text: t.clearLocalDataDone } : { kind: 'offline', text: t.clearLocalDataOffline },
      );
      haptic.success();
    } catch {
      setClearFeedback({ kind: 'error', text: t.clearLocalDataFailed });
      haptic.error();
    } finally {
      setClearing(false);
    }
  };

  const confirmClearLocalData = () => {
    Alert.alert(t.clearLocalDataConfirmTitle, t.clearLocalDataConfirmBody, [
      { text: t.clearLocalDataCancel, style: 'cancel' },
      { text: t.clearLocalDataConfirm, style: 'destructive', onPress: () => void runClearLocalData() },
    ]);
  };

  const providers = settings ? Object.values(settings.providers) : [];
  const efforts = settings?.efforts ?? ['none', 'minimal', 'low', 'medium', 'high', 'xhigh', 'max'];
  const laneProviders = providers.filter((p) => p.capabilities.includes(activeLane));

  return (
    <ScrollView
      style={styles.screen}
      contentContainerStyle={[
        styles.content,
        { paddingTop: insets.top + gap.inset, paddingBottom: tabBarClearance(insets.bottom) },
      ]}
      refreshControl={<RefreshControl refreshing={loading} onRefresh={onRefresh} tintColor={pal.actionFace} />}
      showsVerticalScrollIndicator={false}
    >
      <View style={styles.topRow}>
        <View>
          <SectionKicker label={t.settingsKicker} />
          <Text style={styles.pageTitle}>{t.settingsTitle}</Text>
          <Text style={styles.subtitle}>{t.settingsSubtitle}</Text>
        </View>
        {isOffline && <TagPill label={t.offlineLabel} tone="amber" />}
      </View>

      <View style={[styles.card, { borderColor: pal.line }]}>
        <SectionKicker label={t.languagesKicker} />
        <Text style={styles.cardTitle}>{t.languagesTitle}</Text>
        <View style={styles.statsRow}>
          <View style={[styles.miniStat, { backgroundColor: pal.paperWarm }]}>
            <Text style={styles.miniValue}>{learningMeta.flag}</Text>
            <Text style={styles.miniLabel}>{learningMeta.nativeName}</Text>
          </View>
          <View style={[styles.miniStat, { backgroundColor: pal.paperWarm }]}>
            <Text style={styles.miniValue}>{fallbackMeta.flag}</Text>
            <Text style={styles.miniLabel}>{fallbackMeta.nativeName}</Text>
          </View>
        </View>
        {languagesOverview && (
          <View style={styles.chipRow}>
            {languagesOverview.languages
              .filter((l) => l.attempted_count > 0)
              .map((l) => (
                <TagPill
                  key={l.code}
                  label={`${l.flag} ${l.code.toUpperCase()} · ${l.attempted_count}`}
                  tone={l.code === learningLanguage ? 'blue' : 'neutral'}
                />
              ))}
          </View>
        )}
        <PrimaryAction
          label={t.languagesTitle}
          icon="language-outline"
          disabled={isOffline}
          onPress={onOpenLanguagePicker}
        />
      </View>

      <View style={[styles.card, { borderColor: pal.line }]}>
        <SectionKicker label="MODE HORS LIGNE" />
        <Text style={styles.cardTitle}>Réserve sur cet iPhone</Text>
        <View style={styles.statsRow}>
          <View style={[styles.miniStat, { backgroundColor: pal.paperWarm }]}>
            <Text style={styles.miniValue}>{offlineCacheCount}</Text>
            <Text style={styles.miniLabel}>Phrases en cache</Text>
          </View>
          <View style={[styles.miniStat, { backgroundColor: pal.paperWarm }]}>
            <Text style={styles.miniValue}>{pendingSyncCount}</Text>
            <Text style={styles.miniLabel}>À synchroniser</Text>
          </View>
        </View>
        <Text style={styles.supportText}>
          Ton iPhone garde toujours une réserve de 10 phrases pour pratiquer même sans réseau. Tes réponses se synchronisent dès le retour du serveur.
        </Text>
        <SecondaryAction
          label={loading ? 'Synchronisation…' : 'Synchroniser et recharger le cache'}
          icon="cloud-download-outline"
          disabled={loading}
          onPress={onRefresh}
        />
        <Pressable
          accessibilityRole="button"
          accessibilityLabel={t.clearLocalData}
          disabled={clearing || loading}
          onPress={() => {
            haptic.tap();
            confirmClearLocalData();
          }}
          style={({ pressed }) => [
            styles.clearButton,
            { borderColor: pal.red, backgroundColor: pal.paper },
            (clearing || loading) && styles.clearButtonDisabled,
            pressed && styles.clearButtonPressed,
          ]}
        >
          <Ionicons name="trash-outline" size={20} color={pal.red} />
          <Text style={[styles.clearLabel, { color: pal.red }]}>{t.clearLocalData}</Text>
        </Pressable>
        {clearFeedback && (
          <Text
            style={[
              styles.feedback,
              {
                color:
                  clearFeedback.kind === 'done' ? pal.green : clearFeedback.kind === 'offline' ? pal.amberInk : pal.red,
              },
            ]}
          >
            {clearFeedback.text}
          </Text>
        )}
      </View>

      <View style={[styles.card, { borderColor: pal.line }]}>
        <SectionKicker label="CLÉS API (CHIFFRÉES SUR LE SERVEUR)" />
        <Text style={styles.cardTitle}>Fournisseurs IA</Text>
        {providers.map((p) => (
          <View key={p.code} style={styles.fieldGroup}>
            <View style={styles.labelRow}>
              <Text style={styles.fieldLabel}>{p.label}</Text>
              <TagPill
                label={p.has_key ? p.masked_key ?? 'OK' : 'Absente'}
                tone={p.has_key ? 'green' : 'amber'}
              />
            </View>
            <TextInput
              value={providerKeys[p.code] ?? ''}
              onChangeText={(txt) => setProviderKeys((prev) => ({ ...prev, [p.code]: txt }))}
              placeholder="Coller une nouvelle clé…"
              placeholderTextColor={pal.inkFaint}
              secureTextEntry
              autoCapitalize="none"
              autoCorrect={false}
              style={[styles.input, { borderColor: pal.line, color: pal.ink, backgroundColor: pal.paperWarm }]}
            />
          </View>
        ))}
      </View>

      <View style={[styles.card, { borderColor: pal.line }]}>
        <SectionKicker label="MODÈLES & EFFORT PAR USAGE" />
        <Text style={styles.cardTitle}>{LANE_TITLES[activeLane].title}</Text>

        <View style={styles.chipRow}>
          {(['text', 'voice', 'images'] as const).map((cap) => {
            const active = activeLane === cap;
            return (
              <Pressable
                key={cap}
                onPress={() => {
                  haptic.select();
                  setActiveLane(cap);
                }}
                style={[
                  styles.chip,
                  {
                    backgroundColor: active ? pal.actionFace : pal.paperWarm,
                    borderColor: active ? pal.actionFace : pal.line,
                  },
                ]}
              >
                <Text style={[styles.chipText, { color: active ? pal.inkInverse : pal.ink }]}>
                  {cap === 'text' ? 'Texte' : cap === 'voice' ? 'Voix' : 'Images'}
                </Text>
              </Pressable>
            );
          })}
        </View>

        {(['primary', 'fallback'] as const).map((slot) => {
          const draft = lanes[activeLane][slot];
          const savedSlot = settings?.lanes[activeLane]?.[slot];
          const activeProviderMeta = laneProviders.find((p) => p.code === draft.provider) ?? laneProviders[0];
          const modelsForProvider =
            activeProviderMeta?.models.filter((m) => m.capabilities.includes(activeLane)) ?? [];

          return (
            <View
              key={slot}
              style={[styles.slotBox, { borderColor: pal.line, backgroundColor: pal.paperWarm }]}
            >
              <Text style={[styles.slotTitle, { color: pal.actionInk }]}>
                {slot === 'primary' ? 'PRINCIPAL' : 'SECOURS (FALLBACK)'}
              </Text>

              <Text style={styles.fieldLabel}>Fournisseur</Text>
              <View style={styles.chipRow}>
                {laneProviders.map((p) => {
                  const chosen = draft.provider === p.code;
                  return (
                    <Pressable
                      key={p.code}
                      onPress={() => {
                        haptic.select();
                        const firstModel =
                          p.models.find((m) => m.capabilities.includes(activeLane))?.id ?? draft.model;
                        updateSlot(activeLane, slot, { provider: p.code, model: firstModel });
                      }}
                      style={[
                        styles.chip,
                        {
                          backgroundColor: chosen ? pal.actionSoft : pal.paper,
                          borderColor: chosen ? pal.actionFace : pal.line,
                        },
                      ]}
                    >
                      <Text style={[styles.chipText, { color: chosen ? pal.actionInk : pal.ink }]}>
                        {p.label.split(' ')[0]}
                      </Text>
                    </Pressable>
                  );
                })}
              </View>

              <Text style={styles.fieldLabel}>Modèle</Text>
              <View style={styles.chipRow}>
                {modelsForProvider.map((m) => {
                  const chosen = draft.model === m.id;
                  return (
                    <Pressable
                      key={m.id}
                      onPress={() => {
                        haptic.select();
                        updateSlot(activeLane, slot, { model: m.id });
                      }}
                      style={[
                        styles.chip,
                        {
                          backgroundColor: chosen ? pal.actionSoft : pal.paper,
                          borderColor: chosen ? pal.actionFace : pal.line,
                        },
                      ]}
                    >
                      <Text style={[styles.chipText, { color: chosen ? pal.actionInk : pal.ink }]}>
                        {m.label}
                      </Text>
                    </Pressable>
                  );
                })}
              </View>
              <TextInput
                value={draft.model}
                onChangeText={(txt) => updateSlot(activeLane, slot, { model: txt })}
                placeholder="ID du modèle (ex: gpt-6.2-sol, claude-haiku-5-5, gemini-hydrogen)"
                placeholderTextColor={pal.inkFaint}
                autoCapitalize="none"
                autoCorrect={false}
                style={[styles.input, { borderColor: pal.line, color: pal.ink, backgroundColor: pal.paper }]}
              />

              <Text style={styles.fieldLabel}>Effort</Text>
              <View style={styles.chipRow}>
                {efforts.map((eff) => {
                  const chosen = draft.effort === eff;
                  return (
                    <Pressable
                      key={eff}
                      onPress={() => {
                        haptic.select();
                        updateSlot(activeLane, slot, { effort: eff });
                      }}
                      style={[
                        styles.chipSmall,
                        {
                          backgroundColor: chosen ? pal.actionSoft : pal.paper,
                          borderColor: chosen ? pal.actionFace : pal.line,
                        },
                      ]}
                    >
                      <Text style={[styles.chipTextSmall, { color: chosen ? pal.actionInk : pal.ink }]}>
                        {eff}
                      </Text>
                    </Pressable>
                  );
                })}
              </View>

              <View style={styles.labelRow}>
                <Text style={styles.fieldLabel}>
                  {slot === 'fallback' ? 'Clé API secours dédiée' : 'Clé API dédiée (optionnelle)'}
                </Text>
                {savedSlot?.has_custom_key && (
                  <TagPill label={savedSlot.masked_custom_key ?? 'OK'} tone="green" />
                )}
              </View>
              <TextInput
                value={draft.custom_api_key}
                onChangeText={(txt) => updateSlot(activeLane, slot, { custom_api_key: txt })}
                placeholder="Vide = clé du fournisseur ci-dessus"
                placeholderTextColor={pal.inkFaint}
                secureTextEntry
                autoCapitalize="none"
                autoCorrect={false}
                style={[styles.input, { borderColor: pal.line, color: pal.ink, backgroundColor: pal.paper }]}
              />
            </View>
          );
        })}

        {feedback && (
          <Text style={[styles.feedback, { color: feedback.ok ? pal.green : pal.red }]}>
            {feedback.text}
          </Text>
        )}

        <PrimaryAction
          label={saving ? 'Enregistrement…' : 'Enregistrer les réglages'}
          icon="checkmark"
          disabled={saving || isOffline}
          onPress={() => void handleSave()}
        />
      </View>
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  screen: { flex: 1, backgroundColor: colors.canvas },
  content: { paddingHorizontal: gap.screen, gap: gap.group },
  topRow: { flexDirection: 'row', alignItems: 'flex-start', justifyContent: 'space-between', gap: gap.stack },
  pageTitle: { ...type.hero, marginTop: 2 },
  subtitle: { ...type.support, marginTop: 4 },
  card: {
    backgroundColor: colors.paper,
    borderRadius: radius.card,
    borderWidth: 1.5,
    padding: gap.inset + 2,
    gap: gap.heading,
  },
  cardTitle: { ...type.cardTitle },
  supportText: { ...type.support },
  statsRow: { flexDirection: 'row', gap: gap.stack },
  miniStat: {
    flex: 1,
    borderRadius: radius.control,
    paddingVertical: spacing(1.5),
    paddingHorizontal: spacing(1.25),
    alignItems: 'center',
    gap: 2,
  },
  miniValue: { ...type.title },
  miniLabel: { ...type.footnote, fontWeight: '600' },
  fieldGroup: { gap: spacing(0.75) },
  labelRow: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', gap: gap.stack },
  fieldLabel: { ...type.detail, fontWeight: '700', color: colors.ink },
  input: {
    minHeight: 44,
    borderRadius: radius.stamp,
    borderWidth: 1.5,
    paddingHorizontal: spacing(1.5),
    paddingVertical: spacing(1),
    fontSize: 15,
  },
  slotBox: {
    borderRadius: radius.control,
    borderWidth: 1.5,
    padding: gap.inset,
    gap: gap.stack,
  },
  slotTitle: { ...type.kicker },
  chipRow: { flexDirection: 'row', flexWrap: 'wrap', gap: spacing(0.75) },
  chip: {
    minHeight: 36,
    borderRadius: radius.pill,
    borderWidth: 1.5,
    paddingHorizontal: spacing(1.5),
    justifyContent: 'center',
  },
  chipText: { ...type.detail, fontWeight: '700' },
  chipSmall: {
    minHeight: 32,
    borderRadius: radius.pill,
    borderWidth: 1.5,
    paddingHorizontal: spacing(1.25),
    justifyContent: 'center',
  },
  chipTextSmall: { ...type.footnote, fontWeight: '700' },
  feedback: { ...type.detail, fontWeight: '700' },
  clearButton: {
    minHeight: tap.minimum,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: spacing(1),
    borderRadius: radius.control,
    borderWidth: 1.5,
    paddingHorizontal: spacing(1.5),
  },
  clearButtonDisabled: { opacity: 0.5 },
  clearButtonPressed: { opacity: 0.88 },
  clearLabel: { ...type.detail, fontWeight: '800' },
});
