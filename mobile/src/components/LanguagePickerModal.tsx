import { Ionicons } from '@expo/vector-icons';
import React, { useEffect, useState } from 'react';
import { Modal, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { LanguageOverview } from '../api/client';
import { haptic } from '../haptics';
import { LANGUAGE_META, SupportedLang, uiStrings } from '../i18n';
import { colors, gap, radius, spacing, type, usePalette } from '../theme';
import { PrimaryAction, SectionKicker, TagPill } from './flat/FlatControls';

const ALL_CODES: SupportedLang[] = ['fr', 'de', 'es', 'it', 'pt', 'en'];

export function LanguagePickerModal({
  visible,
  learningLanguage,
  fallbackLanguage,
  languagesOverview,
  saving,
  error,
  onClose,
  onSave,
}: {
  visible: boolean;
  learningLanguage: string;
  fallbackLanguage: string;
  languagesOverview: LanguageOverview | null;
  saving: boolean;
  error: string | null;
  onClose: () => void;
  onSave: (learning: string, fallback: string) => void;
}) {
  const insets = useSafeAreaInsets();
  const pal = usePalette();
  const t = uiStrings(learningLanguage);

  const [draftLearning, setDraftLearning] = useState(learningLanguage);
  const [draftFallback, setDraftFallback] = useState(fallbackLanguage);

  useEffect(() => {
    if (visible) {
      setDraftLearning(learningLanguage);
      setDraftFallback(fallbackLanguage);
    }
  }, [visible, learningLanguage, fallbackLanguage]);

  const statsByCode = new Map(
    (languagesOverview?.languages ?? []).map((item) => [item.code, item]),
  );

  const selectLearning = (code: string) => {
    haptic.select();
    setDraftLearning(code);
    if (draftFallback === code) {
      setDraftFallback(code === 'en' ? 'fr' : 'en');
    }
  };

  return (
    <Modal visible={visible} animationType="slide" presentationStyle="pageSheet" onRequestClose={onClose}>
      <View style={[styles.root, { backgroundColor: pal.canvas }]}>
        <View style={[styles.header, { paddingTop: Math.max(insets.top, spacing(2)), borderBottomColor: pal.line }]}>
          <View style={styles.headerTextWrap}>
            <SectionKicker label={t.languagesKicker} />
            <Text style={styles.headerTitle}>{t.languagesTitle}</Text>
          </View>
          <Pressable
            accessibilityRole="button"
            onPress={() => {
              haptic.tap();
              onClose();
            }}
            style={[styles.closeBtn, { backgroundColor: pal.paperWarm, borderColor: pal.line }]}
          >
            <Ionicons name="close" size={20} color={pal.ink} />
          </Pressable>
        </View>

        <ScrollView
          contentContainerStyle={[styles.scroll, { paddingBottom: insets.bottom + spacing(4) }]}
          showsVerticalScrollIndicator={false}
        >
          <View style={[styles.card, { borderColor: pal.line }]}>
            <SectionKicker label={t.learningLangLabel} />
            <View style={styles.listStack}>
              {ALL_CODES.map((code) => {
                const meta = LANGUAGE_META[code];
                const stat = statsByCode.get(code);
                const selected = draftLearning === code;

                return (
                  <Pressable
                    key={code}
                    accessibilityRole="button"
                    onPress={() => selectLearning(code)}
                    style={[
                      styles.langRow,
                      {
                        backgroundColor: selected ? pal.actionSoft : pal.paperWarm,
                        borderColor: selected ? pal.actionFace : pal.line,
                      },
                    ]}
                  >
                    <Text style={styles.flag}>{meta.flag}</Text>
                    <View style={styles.langInfo}>
                      <Text style={[styles.langName, selected && { color: pal.actionInk }]}>
                        {meta.nativeName}
                      </Text>
                      {stat && stat.attempted_count > 0 ? (
                        <Text style={styles.langStats}>
                          {t.attemptedCount(stat.attempted_count)} · {stat.mastered_count} {t.masteredLabel.toLowerCase()}
                          {stat.missed_due_count > 0 ? ` · ${stat.missed_due_count} ${t.toReviewLabel.toLowerCase()}` : ''}
                        </Text>
                      ) : null}
                    </View>
                    {selected && <Ionicons name="checkmark-circle" size={22} color={pal.actionFace} />}
                  </Pressable>
                );
              })}
            </View>
          </View>

          <View style={[styles.card, { borderColor: pal.line }]}>
            <SectionKicker label={t.fallbackLangLabel} />
            <View style={styles.chipWrap}>
              {ALL_CODES.map((code) => {
                const meta = LANGUAGE_META[code];
                const disabled = code === draftLearning;
                const selected = draftFallback === code;

                return (
                  <Pressable
                    key={code}
                    accessibilityRole="button"
                    disabled={disabled}
                    onPress={() => {
                      haptic.select();
                      setDraftFallback(code);
                    }}
                    style={[
                      styles.chip,
                      {
                        backgroundColor: selected ? pal.actionFace : pal.paperWarm,
                        borderColor: selected ? pal.actionFace : pal.line,
                      },
                      disabled && styles.chipDisabled,
                    ]}
                  >
                    <Text style={styles.chipFlag}>{meta.flag}</Text>
                    <Text
                      style={[
                        styles.chipLabel,
                        { color: selected ? pal.inkInverse : pal.ink },
                      ]}
                    >
                      {meta.nativeName}
                    </Text>
                  </Pressable>
                );
              })}
            </View>
          </View>

          {error && <Text style={[styles.errorText, { color: pal.red }]}>{error}</Text>}

          <View style={styles.ctaWrap}>
            <TagPill
              label={`${LANGUAGE_META[draftLearning as SupportedLang]?.flag ?? ''} ${draftLearning.toUpperCase()}  →  ${LANGUAGE_META[draftFallback as SupportedLang]?.flag ?? ''} ${draftFallback.toUpperCase()}`}
              tone="blue"
            />
            <PrimaryAction
              label={saving ? t.saving : t.saveLanguages}
              icon="checkmark"
              disabled={saving || draftLearning === draftFallback}
              onPress={() => onSave(draftLearning, draftFallback)}
            />
          </View>
        </ScrollView>
      </View>
    </Modal>
  );
}

const styles = StyleSheet.create({
  root: { flex: 1 },
  header: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: gap.screen,
    paddingBottom: gap.heading,
    borderBottomWidth: 1,
    gap: gap.stack,
  },
  headerTextWrap: { flex: 1 },
  headerTitle: { ...type.cardTitle, marginTop: 2 },
  closeBtn: {
    width: 40,
    height: 40,
    borderRadius: radius.pill,
    borderWidth: 1.5,
    alignItems: 'center',
    justifyContent: 'center',
  },
  scroll: { paddingHorizontal: gap.screen, paddingTop: gap.inset, gap: gap.group },
  card: {
    backgroundColor: colors.paper,
    borderRadius: radius.card,
    borderWidth: 1.5,
    padding: gap.inset + 2,
    gap: gap.heading,
  },
  listStack: { gap: gap.stack },
  langRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: spacing(1.5),
    borderRadius: radius.control,
    borderWidth: 1.5,
    paddingHorizontal: spacing(1.5),
    paddingVertical: spacing(1.25),
  },
  flag: { fontSize: 22 },
  langInfo: { flex: 1, gap: 2 },
  langName: { ...type.heading, fontSize: 16 },
  langStats: { ...type.footnote },
  chipWrap: { flexDirection: 'row', flexWrap: 'wrap', gap: spacing(1) },
  chip: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: spacing(0.75),
    paddingHorizontal: spacing(1.5),
    paddingVertical: spacing(1),
    borderRadius: radius.pill,
    borderWidth: 1.5,
  },
  chipDisabled: { opacity: 0.32 },
  chipFlag: { fontSize: 16 },
  chipLabel: { ...type.detail, fontWeight: '700' },
  errorText: { ...type.footnote, fontWeight: '700' },
  ctaWrap: { gap: gap.stack },
});
