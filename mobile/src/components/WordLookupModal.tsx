import { Ionicons } from '@expo/vector-icons';
import React, { useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  Modal,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { api, WordLookup } from '../api/client';
import { haptic } from '../haptics';
import { uiStrings } from '../i18n';
import { playWordLookupSpeech, stopSpeech } from '../speech';
import { spacing, type, usePalette } from '../theme';
import { LanguageSwitch } from './flat/FlatControls';

export function WordLookupModal({
  lookup,
  learningLanguage = 'fr',
  fallbackLanguage = 'en',
  onLookupUpdated,
  onLookupDeleted,
  onClose,
}: {
  lookup: WordLookup | null;
  learningLanguage?: string;
  fallbackLanguage?: string;
  onLookupUpdated?: (updated: WordLookup) => void;
  onLookupDeleted?: (lookupId: number) => void;
  onClose: () => void;
}) {
  const insets = useSafeAreaInsets();
  const pal = usePalette();
  const [active, setActive] = useState<WordLookup | null>(lookup);
  const [showFallback, setShowFallback] = useState(false);
  const [translating, setTranslating] = useState(false);
  const [selectedTense, setSelectedTense] = useState<string>('present');
  const [playingKey, setPlayingKey] = useState<string | null>(null);
  const [loadingAudioKey, setLoadingAudioKey] = useState<string | null>(null);
  const [audioError, setAudioError] = useState<string | null>(null);
  const [deleting, setDeleting] = useState(false);
  const [retrying, setRetrying] = useState(false);

  useEffect(() => {
    setActive(lookup);
  }, [lookup]);

  useEffect(() => {
    setShowFallback(false);
    setTranslating(false);
    setSelectedTense(lookup?.sentences?.[0]?.tense_key ?? 'present');
    setAudioError(null);
    setPlayingKey(null);
    setLoadingAudioKey(null);
    stopSpeech();
  }, [lookup?.id, fallbackLanguage]);

  useEffect(() => {
    if (active && active.sentences.length > 0) {
      const exists = active.sentences.some((g) => g.tense_key === selectedTense);
      if (!exists) {
        setSelectedTense(active.sentences[0].tense_key);
      }
    }
  }, [active, selectedTense]);

  useEffect(() => {
    return () => {
      stopSpeech();
    };
  }, []);

  if (!active) {
    return null;
  }

  const wordLang = active.language || learningLanguage;
  const displayLang = showFallback ? fallbackLanguage : wordLang;
  const copy = uiStrings(displayLang);
  const ui = uiStrings(learningLanguage);

  const displayWord =
    showFallback && active.word_translation ? active.word_translation : active.canonical_word;
  const displayPos =
    showFallback && active.part_of_speech_translation
      ? active.part_of_speech_translation
      : active.part_of_speech;
  const displayMeaning =
    showFallback && active.meaning_translation ? active.meaning_translation : active.meaning;

  const activeGroup =
    active.sentences.find((g) => g.tense_key === selectedTense) ?? active.sentences[0] ?? null;

  const shortTenseLabel = (tenseKey: string, fallbackLabel: string): string => {
    if (tenseKey === 'present') return ui.tenseShort.present;
    if (tenseKey === 'passe_compose') return ui.tenseShort.passe_compose;
    if (tenseKey === 'imparfait') return ui.tenseShort.imparfait;
    if (tenseKey === 'futur') return ui.tenseShort.futur;
    return fallbackLabel;
  };

  const handleToggleFallback = async () => {
    stopSpeech();
    setPlayingKey(null);
    setLoadingAudioKey(null);

    if (showFallback) {
      setShowFallback(false);
      return;
    }

    const alreadyTranslated =
      active.fallback_language === fallbackLanguage &&
      (active.has_fallback_translation || Boolean(active.word_translation || active.meaning_translation));

    if (alreadyTranslated) {
      setShowFallback(true);
      return;
    }

    setTranslating(true);
    setAudioError(null);
    try {
      const res = await api.translateWordLookup(active.id);
      setActive(res.lookup);
      onLookupUpdated?.(res.lookup);
      setShowFallback(true);
    } catch {
      setShowFallback(Boolean(active.word_translation || active.meaning_translation));
    } finally {
      setTranslating(false);
    }
  };

  const handleSpeak = async (key: string, tense?: string, index?: number) => {
    if (playingKey === key || loadingAudioKey === key) {
      stopSpeech();
      setPlayingKey(null);
      setLoadingAudioKey(null);
      return;
    }

    setPlayingKey(null);
    setLoadingAudioKey(key);
    setAudioError(null);
    try {
      const started = await playWordLookupSpeech(
        active.id,
        displayLang,
        () => setPlayingKey(null),
        tense,
        index,
      );
      setLoadingAudioKey(null);
      if (started) {
        setPlayingKey(key);
      }
    } catch {
      setLoadingAudioKey(null);
      setPlayingKey(null);
      setAudioError('Audio indisponible pour le moment.');
    }
  };

  const handleRetry = async () => {
    if (retrying) return;
    setRetrying(true);
    try {
      const res = await api.retryWordLookup(active.id);
      setActive(res.lookup);
      onLookupUpdated?.(res.lookup);
      haptic.success();
    } catch {
      haptic.error();
    } finally {
      setRetrying(false);
    }
  };

  const confirmDelete = () => {
    Alert.alert(ui.lookupDeleteTitle, ui.lookupDeleteBody(active.canonical_word), [
      { text: ui.clearLocalDataCancel, style: 'cancel' },
      {
        text: ui.lookupDelete,
        style: 'destructive',
        onPress: () => {
          void (async () => {
            setDeleting(true);
            try {
              await api.deleteWordLookup(active.id);
              stopSpeech();
              onLookupDeleted?.(active.id);
              onClose();
            } catch {
              haptic.error();
            } finally {
              setDeleting(false);
            }
          })();
        },
      },
    ]);
  };

  const wordPlaying = playingKey === 'word';
  const wordLoading = loadingAudioKey === 'word';

  return (
    <Modal visible animationType="slide" presentationStyle="pageSheet" onRequestClose={onClose}>
      <View style={[styles.container, { backgroundColor: pal.canvas }]}>
        {/* Native iOS Sheet Grabber */}
        <View style={styles.grabberWrap}>
          <View style={[styles.grabber, { backgroundColor: pal.line }]} />
        </View>

        {/* Clean Borderless Sheet Top Bar */}
        <View style={styles.topBar}>
          <View style={styles.topBarLeft}>
            {active.status === 'ready' && wordLang !== fallbackLanguage ? (
              <LanguageSwitch
                learningLanguage={wordLang}
                fallbackLanguage={fallbackLanguage}
                showingFallback={showFallback}
                loading={translating}
                onToggle={() => void handleToggleFallback()}
              />
            ) : null}
          </View>
          <Pressable
            accessibilityRole="button"
            accessibilityLabel="Fermer"
            onPress={() => {
              haptic.tap();
              onClose();
            }}
            style={styles.closeHit}
          >
            <View style={[styles.closeCircle, { backgroundColor: pal.paperWarm }]}>
              <Ionicons name="close" size={18} color={pal.inkSoft} />
            </View>
          </Pressable>
        </View>

        <ScrollView
          style={styles.scroll}
          contentContainerStyle={[
            styles.content,
            { paddingBottom: Math.max(insets.bottom, spacing(3)) + spacing(2) },
          ]}
          showsVerticalScrollIndicator={false}
        >
          {/* Borderless iOS Title Block */}
          <View style={styles.titleBlock}>
            <View style={styles.titleRow}>
              <Text style={[styles.wordTitle, { color: pal.ink }]}>{displayWord}</Text>
              {active.status === 'ready' && (
                <Pressable
                  accessibilityRole="button"
                  accessibilityLabel={wordPlaying ? copy.stop : copy.listen}
                  onPress={() => {
                    haptic.tap();
                    void handleSpeak('word');
                  }}
                  style={styles.audioHit}
                >
                  <View
                    style={[
                      styles.audioCircle,
                      {
                        backgroundColor: wordPlaying ? pal.actionFace : pal.actionSoft,
                      },
                    ]}
                  >
                    {wordLoading ? (
                      <ActivityIndicator size="small" color={pal.actionInk} />
                    ) : (
                      <Ionicons
                        name={wordPlaying ? 'stop' : 'volume-high'}
                        size={18}
                        color={wordPlaying ? pal.inkInverse : pal.actionInk}
                      />
                    )}
                  </View>
                </Pressable>
              )}
            </View>

            {displayPos ? (
              <Text style={[styles.pos, { color: pal.inkSoft }]}>{displayPos}</Text>
            ) : null}

            {displayMeaning ? (
              <Text style={[styles.meaning, { color: pal.ink }]}>{displayMeaning}</Text>
            ) : null}

            {audioError ? (
              <Text style={[styles.errorNote, { color: pal.red }]}>{audioError}</Text>
            ) : null}
          </View>

          {/* Generating State */}
          {active.status === 'generating' && (
            <View style={[styles.groupedCard, styles.stateInner, { backgroundColor: pal.paper }]}>
              <ActivityIndicator color={pal.actionFace} />
              <Text style={[styles.stateText, { color: pal.inkSoft }]}>{ui.lookupGenerating}</Text>
            </View>
          )}

          {/* Failed State */}
          {active.status === 'failed' && (
            <View style={[styles.groupedCard, { backgroundColor: pal.paper }]}>
              <View style={styles.stateInner}>
                <Ionicons name="alert-circle-outline" size={26} color={pal.red} />
                <Text style={[styles.stateText, { color: pal.ink }]}>
                  {active.error_message || ui.lookupFailed}
                </Text>
              </View>
              <View style={[styles.hairlineFull, { backgroundColor: pal.line }]} />
              <Pressable
                accessibilityRole="button"
                disabled={retrying}
                onPress={() => void handleRetry()}
                style={({ pressed }) => [
                  styles.actionRow,
                  pressed && { backgroundColor: pal.paperWarm },
                ]}
              >
                <Text style={[styles.actionRowLabel, { color: pal.actionInk }]}>
                  {retrying ? ui.generating : ui.lookupRetry}
                </Text>
              </Pressable>
            </View>
          )}

          {/* Ready State: 4-Segment iOS Control + Inset-Grouped Scenario List */}
          {active.status === 'ready' && active.sentences.length > 0 && (
            <>
              <View style={[styles.segmentedTrack, { backgroundColor: pal.paperWarm }]}>
                {active.sentences.map((group) => {
                  const isSelected = group.tense_key === activeGroup?.tense_key;
                  return (
                    <Pressable
                      key={group.tense_key}
                      accessibilityRole="tab"
                      accessibilityState={{ selected: isSelected }}
                      onPress={() => {
                        if (!isSelected) {
                          haptic.select();
                          setSelectedTense(group.tense_key);
                        }
                      }}
                      style={[
                        styles.segmentedItem,
                        isSelected && [styles.segmentedItemActive, { backgroundColor: pal.paper }],
                      ]}
                    >
                      <Text
                        numberOfLines={1}
                        adjustsFontSizeToFit
                        minimumFontScale={0.82}
                        style={[
                          styles.segmentedLabel,
                          { color: isSelected ? pal.ink : pal.inkSoft },
                          isSelected && styles.segmentedLabelActive,
                        ]}
                      >
                        {shortTenseLabel(group.tense_key, group.tense_label)}
                      </Text>
                    </Pressable>
                  );
                })}
              </View>

              {activeGroup && (
                <View style={styles.sectionBlock}>
                  <Text style={[styles.sectionHeader, { color: pal.inkSoft }]}>
                    {activeGroup.tense_label}
                  </Text>

                  <View style={[styles.groupedCard, { backgroundColor: pal.paper }]}>
                    {activeGroup.examples.map((ex, idx) => {
                      const key = `${activeGroup.tense_key}:${idx}`;
                      const isPlaying = playingKey === key;
                      const isLoading = loadingAudioKey === key;
                      const isLast = idx === activeGroup.examples.length - 1;
                      const scenarioLabel =
                        showFallback && ex.scenario_translation
                          ? ex.scenario_translation
                          : ex.scenario;
                      const sentenceText =
                        showFallback && ex.translation ? ex.translation : ex.sentence;

                      return (
                        <View key={key}>
                          <Pressable
                            accessibilityRole="button"
                            accessibilityLabel={`${scenarioLabel}. ${sentenceText}`}
                            onPress={() => {
                              haptic.tap();
                              void handleSpeak(key, activeGroup.tense_key, idx);
                            }}
                            style={({ pressed }) => [
                              styles.scenarioRow,
                              pressed && { backgroundColor: pal.paperWarm },
                            ]}
                          >
                            <View style={styles.scenarioMain}>
                              <Text style={[styles.scenarioTag, { color: pal.actionInk }]}>
                                {scenarioLabel}
                              </Text>
                              <Text style={[styles.sentenceText, { color: pal.ink }]}>
                                {sentenceText}
                              </Text>
                              {!showFallback && ex.translation ? (
                                <Text style={[styles.translationText, { color: pal.inkSoft }]}>
                                  {ex.translation}
                                </Text>
                              ) : null}
                            </View>

                            <View
                              style={[
                                styles.rowAudioIcon,
                                isPlaying && { backgroundColor: pal.actionFace },
                              ]}
                            >
                              {isLoading ? (
                                <ActivityIndicator size="small" color={pal.actionInk} />
                              ) : (
                                <Ionicons
                                  name={isPlaying ? 'stop' : 'volume-high-outline'}
                                  size={18}
                                  color={isPlaying ? pal.inkInverse : pal.actionInk}
                                />
                              )}
                            </View>
                          </Pressable>

                          {!isLast && (
                            <View style={[styles.hairlineInset, { backgroundColor: pal.line }]} />
                          )}
                        </View>
                      );
                    })}
                  </View>
                </View>
              )}
            </>
          )}

          {/* Native iOS Destructive Action Row */}
          <View style={[styles.groupedCard, styles.deleteGroup, { backgroundColor: pal.paper }]}>
            <Pressable
              accessibilityRole="button"
              disabled={deleting}
              onPress={() => {
                haptic.tap();
                confirmDelete();
              }}
              style={({ pressed }) => [
                styles.actionRow,
                pressed && { backgroundColor: pal.paperWarm },
              ]}
            >
              <Text style={[styles.actionRowLabel, { color: pal.red }]}>
                {deleting ? ui.saving : ui.lookupDelete}
              </Text>
            </Pressable>
          </View>
        </ScrollView>
      </View>
    </Modal>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1 },
  grabberWrap: {
    alignItems: 'center',
    paddingTop: 10,
    paddingBottom: 4,
  },
  grabber: {
    width: 36,
    height: 5,
    borderRadius: 2.5,
  },
  topBar: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: spacing(2),
    paddingVertical: spacing(0.5),
  },
  topBarLeft: { flex: 1 },
  closeHit: {
    width: 44,
    height: 44,
    alignItems: 'flex-end',
    justifyContent: 'center',
  },
  closeCircle: {
    width: 30,
    height: 30,
    borderRadius: 15,
    alignItems: 'center',
    justifyContent: 'center',
  },
  scroll: { flex: 1 },
  content: {
    paddingHorizontal: spacing(2),
    paddingTop: spacing(0.5),
    gap: spacing(2.5),
  },
  titleBlock: {
    paddingHorizontal: spacing(0.5),
    gap: 6,
  },
  titleRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: spacing(1.5),
  },
  wordTitle: {
    ...type.hero,
    fontSize: 32,
    lineHeight: 36,
    flex: 1,
  },
  audioHit: {
    width: 44,
    height: 44,
    alignItems: 'flex-end',
    justifyContent: 'center',
  },
  audioCircle: {
    width: 38,
    height: 38,
    borderRadius: 19,
    alignItems: 'center',
    justifyContent: 'center',
  },
  pos: {
    fontSize: 15,
    fontStyle: 'italic',
  },
  meaning: {
    fontSize: 16,
    lineHeight: 22,
    marginTop: 2,
  },
  errorNote: {
    ...type.footnote,
    fontWeight: '600',
  },
  segmentedTrack: {
    flexDirection: 'row',
    borderRadius: 10,
    padding: 3,
    height: 40,
  },
  segmentedItem: {
    flex: 1,
    borderRadius: 8,
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 4,
  },
  segmentedItemActive: {
    shadowColor: '#000',
    shadowOpacity: 0.08,
    shadowRadius: 3,
    shadowOffset: { width: 0, height: 1 },
  },
  segmentedLabel: {
    fontSize: 13.5,
    fontWeight: '500',
  },
  segmentedLabelActive: {
    fontWeight: '600',
  },
  sectionBlock: {
    gap: 8,
  },
  sectionHeader: {
    fontSize: 13,
    fontWeight: '600',
    letterSpacing: 0.5,
    textTransform: 'uppercase',
    paddingHorizontal: 16,
  },
  groupedCard: {
    borderRadius: 14,
    overflow: 'hidden',
  },
  stateInner: {
    padding: spacing(3),
    alignItems: 'center',
    gap: spacing(1.25),
  },
  stateText: {
    fontSize: 15,
    lineHeight: 21,
    textAlign: 'center',
  },
  scenarioRow: {
    paddingHorizontal: 16,
    paddingVertical: 14,
    flexDirection: 'row',
    alignItems: 'flex-start',
    gap: 12,
  },
  scenarioMain: {
    flex: 1,
    gap: 5,
  },
  scenarioTag: {
    fontSize: 13,
    fontWeight: '600',
  },
  sentenceText: {
    fontSize: 17,
    lineHeight: 24,
  },
  translationText: {
    fontSize: 14.5,
    lineHeight: 20,
    marginTop: 2,
  },
  rowAudioIcon: {
    width: 34,
    height: 34,
    borderRadius: 17,
    alignItems: 'center',
    justifyContent: 'center',
    marginTop: 2,
  },
  hairlineInset: {
    height: StyleSheet.hairlineWidth,
    marginLeft: 16,
  },
  hairlineFull: {
    height: StyleSheet.hairlineWidth,
  },
  deleteGroup: {
    marginTop: spacing(1),
  },
  actionRow: {
    minHeight: 50,
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 16,
  },
  actionRowLabel: {
    fontSize: 17,
    fontWeight: '500',
  },
});
