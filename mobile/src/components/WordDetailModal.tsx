import { Ionicons } from '@expo/vector-icons';
import React, { useEffect, useState } from 'react';
import { Modal, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { api, DailyWord, DailyWordMiniDrill } from '../api/client';
import { haptic } from '../haptics';
import { formatLocalizedDate, uiStrings } from '../i18n';
import { playWordSpeech, stopSpeech } from '../speech';
import { colors, gap, radius, spacing, type, usePalette } from '../theme';
import { ChoiceCard, ChoiceState, LanguageSwitch, SectionKicker, SpeakButton, TagPill } from './flat/FlatControls';
import { WordArtwork } from './WordArtwork';

const LETTERS = ['A', 'B', 'C'] as const;

export function formatFrenchDate(isoDate: string, lang = 'fr'): string {
  return formatLocalizedDate(isoDate, lang);
}

export function WordDetailModal({
  word,
  learningLanguage = 'fr',
  fallbackLanguage = 'en',
  onWordUpdated,
  onClose,
}: {
  word: DailyWord | null;
  learningLanguage?: string;
  fallbackLanguage?: string;
  onWordUpdated?: (updated: DailyWord) => void;
  onClose: () => void;
}) {
  const insets = useSafeAreaInsets();
  const pal = usePalette();
  const [activeWord, setActiveWord] = useState<DailyWord | null>(word);
  const [showFallback, setShowFallback] = useState(false);
  const [translating, setTranslating] = useState(false);
  const [speechState, setSpeechState] = useState<'idle' | 'loading' | 'playing'>('idle');
  const [speechError, setSpeechError] = useState<string | null>(null);
  const [drillAnswers, setDrillAnswers] = useState<Record<number, string>>({});

  useEffect(() => {
    setActiveWord(word);
    setShowFallback(false);
    setTranslating(false);
    setSpeechError(null);
    setDrillAnswers({});
    stopSpeech();
    setSpeechState('idle');
  }, [word?.id, fallbackLanguage]);

  useEffect(() => {
    return () => {
      stopSpeech();
    };
  }, []);

  if (!activeWord) {
    return null;
  }

  const wordLang = activeWord.language || learningLanguage;
  const displayLang = showFallback ? fallbackLanguage : wordLang;
  const copy = uiStrings(displayLang);

  const extraExamples = activeWord.extra_examples ?? [];
  const synonymsFr = activeWord.synonyms_fr ?? [];
  const synonymsEn = activeWord.synonyms_en ?? [];
  const miniDrill = activeWord.mini_drill ?? [];
  const hasImage = Boolean(activeWord.has_image);

  const displayWord = showFallback && activeWord.word_en ? activeWord.word_en : activeWord.word;
  const displayPos = showFallback && activeWord.part_of_speech_en ? activeWord.part_of_speech_en : activeWord.part_of_speech;
  const displayDefinition = showFallback && activeWord.definition_en ? activeWord.definition_en : activeWord.definition_fr;
  const displayExample = showFallback && activeWord.example_en ? activeWord.example_en : activeWord.example_sentence_fr;
  const displaySynonyms = showFallback && synonymsEn.length > 0 ? synonymsEn : synonymsFr;
  const displayTrap = showFallback && activeWord.trap_en ? activeWord.trap_en : activeWord.trap_fr;
  const displayNote = showFallback && activeWord.usage_note_en ? activeWord.usage_note_en : activeWord.usage_note_fr;

  const handleToggleFallback = async () => {
    stopSpeech();
    setSpeechState('idle');
    if (showFallback) {
      setShowFallback(false);
      return;
    }

    const alreadyTranslated =
      activeWord.fallback_language === fallbackLanguage &&
      Boolean(activeWord.word_en || activeWord.definition_en || activeWord.example_en);

    if (alreadyTranslated) {
      setShowFallback(true);
      return;
    }

    setTranslating(true);
    setSpeechError(null);
    try {
      const res = await api.translateWord(activeWord.id);
      setActiveWord(res.word);
      onWordUpdated?.(res.word);
      setShowFallback(true);
    } catch {
      setShowFallback(Boolean(activeWord.word_en || activeWord.example_en));
    } finally {
      setTranslating(false);
    }
  };

  const handleSpeak = async () => {
    if (speechState !== 'idle') {
      stopSpeech();
      setSpeechState('idle');
      return;
    }

    setSpeechState('loading');
    setSpeechError(null);
    try {
      const lang = showFallback && (activeWord.example_en || activeWord.word_en) ? fallbackLanguage : wordLang;
      const started = await playWordSpeech(activeWord.id, 'example', lang, () => {
        setSpeechState('idle');
      });
      setSpeechState(started ? 'playing' : 'idle');
    } catch {
      setSpeechState('idle');
      setSpeechError('Audio indisponible.');
    }
  };

  const handleDrillPick = (drillIndex: number, option: string, item: DailyWordMiniDrill) => {
    if (drillAnswers[drillIndex] !== undefined) return;
    setDrillAnswers((prev) => ({ ...prev, [drillIndex]: option }));
    if (option.trim().toLowerCase() === item.missing_word.trim().toLowerCase()) {
      haptic.success();
    } else {
      haptic.error();
    }
  };

  return (
    <Modal
      visible={word !== null}
      animationType="slide"
      presentationStyle="pageSheet"
      onRequestClose={() => {
        stopSpeech();
        onClose();
      }}
    >
      <View style={[styles.root, { backgroundColor: pal.canvas }]}>
        <View style={[styles.header, { paddingTop: Math.max(insets.top, spacing(2)), borderBottomColor: pal.line }]}>
          <View style={styles.headerTextWrap}>
            <SectionKicker label={formatLocalizedDate(activeWord.word_date, displayLang)} />
            <Text style={styles.headerTitle} numberOfLines={1}>
              {displayWord}
            </Text>
          </View>
          <Pressable
            accessibilityRole="button"
            onPress={() => {
              haptic.tap();
              stopSpeech();
              onClose();
            }}
            style={[styles.closeBtn, { backgroundColor: pal.paperWarm, borderColor: pal.line }]}
          >
            <Ionicons name="close" size={20} color={pal.ink} />
          </Pressable>
        </View>

        <ScrollView
          contentContainerStyle={[styles.scrollContent, { paddingBottom: insets.bottom + spacing(4) }]}
          showsVerticalScrollIndicator={false}
        >
          <WordArtwork
            wordId={activeWord.id}
            hasImage={hasImage}
            language={wordLang}
            wordLabel={activeWord.word}
            height={210}
            style={styles.heroArt}
          />

          <View style={[styles.card, { borderColor: pal.line }]}>
            <View style={styles.badgesRow}>
              <TagPill label={activeWord.level} tone="blue" />
              <TagPill label={displayPos} tone="neutral" />
            </View>

            <Text style={styles.wordTitle}>{displayWord}</Text>
            <Text style={styles.definition}>{displayDefinition}</Text>

            <View style={[styles.exampleBox, { backgroundColor: pal.paperWarm, borderLeftColor: pal.actionFace }]}>
              <Text style={styles.exampleText}>
                {displayLang === 'fr' ? `« ${displayExample} »` : `“${displayExample}”`}
              </Text>
            </View>

            <View style={styles.controlsRow}>
              <SpeakButton state={speechState} lang={displayLang} onPress={() => void handleSpeak()} />
              <LanguageSwitch
                showingFallback={showFallback}
                learningLanguage={wordLang}
                fallbackLanguage={fallbackLanguage}
                loading={translating}
                onToggle={() => void handleToggleFallback()}
              />
            </View>

            {speechError && <Text style={[styles.errorText, { color: pal.red }]}>{speechError}</Text>}
          </View>

          {extraExamples.length > 0 && (
            <View style={[styles.card, { borderColor: pal.line }]}>
              <SectionKicker label={copy.everydayExamples} />
              {extraExamples.map((ex, i) => (
                <View key={i} style={[styles.extraItem, i > 0 && { borderTopWidth: 1, borderTopColor: pal.line, paddingTop: gap.heading }]}>
                  <Text style={styles.extraFr}>
                    {showFallback && ex.en ? `“${ex.en}”` : displayLang === 'fr' ? `« ${ex.fr} »` : `“${ex.fr}”`}
                  </Text>
                </View>
              ))}
            </View>
          )}

          {(displaySynonyms.length > 0 || displayTrap || displayNote) && (
            <View style={[styles.card, { borderColor: pal.line }]}>
              <SectionKicker label={copy.nuancesAndTips} />
              {displaySynonyms.length > 0 && (
                <View style={styles.synonymWrap}>
                  {displaySynonyms.map((syn) => (
                    <TagPill key={syn} label={syn} tone="green" />
                  ))}
                </View>
              )}
              {displayTrap && (
                <View style={[styles.trapBox, { backgroundColor: pal.amberSoft, borderColor: pal.amber }]}>
                  <View style={styles.trapHead}>
                    <Ionicons name="warning-outline" size={18} color={pal.amberInk} />
                    <Text style={[styles.trapTitle, { color: pal.amberInk }]}>{copy.watchTrap}</Text>
                  </View>
                  <Text style={[styles.trapBody, { color: pal.ink }]}>{displayTrap}</Text>
                </View>
              )}
              <Text style={styles.usageNote}>{displayNote}</Text>
            </View>
          )}

          {miniDrill.length > 0 && (
            <View style={[styles.card, { borderColor: pal.line }]}>
              <View style={styles.drillHeader}>
                <SectionKicker label={copy.miniQuizTitle(miniDrill.length)} />
                <TagPill label={copy.practiceTag} tone="amber" />
              </View>
              <Text style={styles.drillIntro}>{copy.miniQuizIntro(displayWord)}</Text>

              {miniDrill.map((item, idx) => {
                const chosen = drillAnswers[idx];
                const isCorrect =
                  chosen !== undefined &&
                  chosen.trim().toLowerCase() === item.missing_word.trim().toLowerCase();
                const parts = item.sentence_with_blank.split('___');
                const feedbackBody =
                  showFallback && item.explanation_en ? item.explanation_en : item.explanation_fr;

                return (
                  <View
                    key={idx}
                    style={[
                      styles.drillBlock,
                      idx > 0 && { borderTopWidth: 1, borderTopColor: pal.line, paddingTop: gap.inset },
                    ]}
                  >
                    {showFallback && item.sentence_en ? (
                      <Text style={styles.drillSentence}>{item.sentence_en}</Text>
                    ) : (
                      <Text style={styles.drillSentence}>
                        {parts[0] ?? ''}
                        <Text
                          style={[
                            styles.drillBlank,
                            chosen !== undefined
                              ? isCorrect
                                ? { color: pal.green }
                                : { color: pal.red }
                              : { color: pal.actionInk },
                          ]}
                        >
                          {chosen !== undefined ? ` ${item.missing_word} ` : ' _____ '}
                        </Text>
                        {parts.slice(1).join('___')}
                      </Text>
                    )}

                    <View style={styles.choicesStack}>
                      {item.options.map((opt, optIdx) => {
                        let state: ChoiceState = 'idle';
                        if (chosen !== undefined) {
                          if (opt === item.missing_word) {
                            state = 'correct';
                          } else if (opt === chosen && !isCorrect) {
                            state = 'wrong';
                          } else {
                            state = 'dimmed';
                          }
                        }

                        return (
                          <ChoiceCard
                            key={opt}
                            letter={LETTERS[optIdx] ?? '?'}
                            label={opt}
                            state={state}
                            disabled={chosen !== undefined}
                            onPress={() => handleDrillPick(idx, opt, item)}
                          />
                        );
                      })}
                    </View>

                    {chosen !== undefined && (
                      <View
                        style={[
                          styles.drillFeedback,
                          {
                            backgroundColor: isCorrect ? pal.greenSoft : pal.redSoft,
                            borderColor: isCorrect ? pal.green : pal.red,
                          },
                        ]}
                      >
                        <Text style={[styles.drillFeedbackTitle, { color: isCorrect ? pal.green : pal.redDeep }]}>
                          {isCorrect ? copy.exact : `${copy.correctAnswerPrefix}${item.missing_word}`}
                        </Text>
                        <Text style={styles.drillFeedbackBody}>{feedbackBody}</Text>
                      </View>
                    )}
                  </View>
                );
              })}
            </View>
          )}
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
  scrollContent: {
    paddingHorizontal: gap.screen,
    paddingTop: gap.inset,
    gap: gap.group,
  },
  heroArt: {
    borderRadius: radius.card,
  },
  card: {
    backgroundColor: colors.paper,
    borderRadius: radius.card,
    borderWidth: 1.5,
    padding: gap.inset + 2,
    gap: gap.heading,
  },
  badgesRow: { flexDirection: 'row', flexWrap: 'wrap', gap: spacing(0.75) },
  wordTitle: { ...type.title },
  definition: { ...type.body },
  exampleBox: {
    borderRadius: radius.control,
    padding: spacing(1.5),
    borderLeftWidth: 3,
  },
  exampleText: { ...type.body },
  controlsRow: {
    flexDirection: 'row',
    justifyContent: 'flex-end',
    alignItems: 'center',
    gap: spacing(1),
  },
  errorText: { ...type.footnote, fontWeight: '600' },
  extraItem: { gap: spacing(0.5) },
  extraFr: { ...type.body },
  synonymWrap: { flexDirection: 'row', flexWrap: 'wrap', gap: spacing(0.75) },
  trapBox: {
    borderRadius: radius.control,
    borderWidth: 1.5,
    padding: spacing(1.5),
    gap: spacing(0.5),
  },
  trapHead: { flexDirection: 'row', alignItems: 'center', gap: spacing(0.75) },
  trapTitle: { ...type.detail, fontWeight: '700' },
  trapBody: { ...type.detail },
  usageNote: { ...type.support },
  drillHeader: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' },
  drillIntro: { ...type.support },
  drillBlock: { gap: gap.heading },
  drillSentence: { ...type.lead, fontSize: 19, lineHeight: 26 },
  drillBlank: { fontWeight: '800', textDecorationLine: 'underline' },
  choicesStack: { gap: gap.stack },
  drillFeedback: {
    borderRadius: radius.control,
    borderWidth: 1.5,
    padding: spacing(1.5),
    gap: spacing(0.5),
  },
  drillFeedbackTitle: { ...type.detail, fontWeight: '700' },
  drillFeedbackBody: { ...type.detail, color: colors.ink },
});
