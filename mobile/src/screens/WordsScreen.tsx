import { Ionicons } from '@expo/vector-icons';
import React, { useEffect, useMemo, useRef, useState } from 'react';
import {
  ActivityIndicator,
  Keyboard,
  Pressable,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { api, DailyWord, WordLookup } from '../api/client';
import { TagPill } from '../components/flat/FlatControls';
import { tabBarClearance } from '../components/GlassTabBar';
import { WordArtwork } from '../components/WordArtwork';
import { formatFrenchDate, WordDetailModal } from '../components/WordDetailModal';
import { WordLookupModal } from '../components/WordLookupModal';
import { haptic } from '../haptics';
import { uiStrings } from '../i18n';
import { colors, gap, radius, spacing, type, usePalette } from '../theme';

type WordsSegment = 'lookups' | 'daily';
type LevelFilter = 'all' | 'B1' | 'B2';

export function WordsScreen({
  words,
  wordLookups,
  learningLanguage,
  fallbackLanguage,
  isOffline,
  loading,
  onRefresh,
  onWordUpdated,
  onLookupUpserted,
  onLookupDeleted,
}: {
  words: DailyWord[];
  wordLookups: WordLookup[];
  learningLanguage: string;
  fallbackLanguage: string;
  isOffline: boolean;
  loading: boolean;
  onRefresh: () => void;
  onWordUpdated?: (updated: DailyWord) => void;
  onLookupUpserted: (lookup: WordLookup) => void;
  onLookupDeleted: (lookupId: number) => void;
}) {
  const insets = useSafeAreaInsets();
  const pal = usePalette();
  const t = uiStrings(learningLanguage);

  const [segment, setSegment] = useState<WordsSegment>('lookups');
  const [filter, setFilter] = useState<LevelFilter>('all');
  const [selectedWord, setSelectedWord] = useState<DailyWord | null>(null);
  const [selectedLookupId, setSelectedLookupId] = useState<number | null>(null);
  const [queryText, setQueryText] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [lookupError, setLookupError] = useState<string | null>(null);
  const pollSeqRef = useRef(0);

  const selectedLookup = useMemo(
    () => (selectedLookupId !== null ? wordLookups.find((l) => l.id === selectedLookupId) ?? null : null),
    [wordLookups, selectedLookupId],
  );

  const pendingLookupIds = useMemo(
    () => wordLookups.filter((l) => l.status === 'generating').map((l) => l.id),
    [wordLookups],
  );

  useEffect(() => {
    if (pendingLookupIds.length === 0) {
      return;
    }

    const seq = ++pollSeqRef.current;
    let cancelled = false;

    const pollOnce = async () => {
      for (const id of pendingLookupIds) {
        if (cancelled || seq !== pollSeqRef.current) return;
        try {
          const res = await api.getWordLookup(id);
          if (cancelled || seq !== pollSeqRef.current) return;
          if (res.lookup.status !== 'generating') {
            onLookupUpserted(res.lookup);
          }
        } catch {
          // Ignore transient polling failures; next tick retries.
        }
      }
    };

    const timer = setInterval(() => {
      void pollOnce();
    }, 2500);

    return () => {
      cancelled = true;
      clearInterval(timer);
    };
  }, [pendingLookupIds.join(','), onLookupUpserted]);

  const handleSubmitLookup = async () => {
    const clean = queryText.trim();
    if (!clean || submitting) return;

    if (isOffline) {
      setLookupError(t.lookupOfflineError);
      haptic.error();
      return;
    }

    Keyboard.dismiss();
    setSubmitting(true);
    setLookupError(null);
    try {
      const res = await api.createWordLookup(clean);
      onLookupUpserted(res.lookup);
      setQueryText('');
      setSegment('lookups');
      setSelectedLookupId(res.lookup.id);
      haptic.success();
    } catch (err) {
      setLookupError(err instanceof Error ? err.message : t.lookupFailed);
      haptic.error();
    } finally {
      setSubmitting(false);
    }
  };

  const filteredWords = useMemo(() => {
    if (filter === 'all') return words;
    return words.filter((w) => w.level === filter);
  }, [words, filter]);

  const hasText = queryText.trim().length > 0;

  return (
    <>
      <ScrollView
        style={[styles.screen, { backgroundColor: pal.canvas }]}
        contentContainerStyle={[
          styles.content,
          { paddingTop: insets.top + spacing(1.5), paddingBottom: tabBarClearance(insets.bottom) },
        ]}
        keyboardShouldPersistTaps="handled"
        refreshControl={<RefreshControl refreshing={loading} onRefresh={onRefresh} tintColor={pal.actionFace} />}
        showsVerticalScrollIndicator={false}
      >
        <Text style={[styles.largeTitle, { color: pal.ink }]}>{t.tabs.words}</Text>

        {/* Native iOS Search Bar */}
        <View style={styles.searchWrap}>
          <View style={[styles.searchBar, { backgroundColor: pal.paperWarm }]}>
            <Ionicons name="search" size={18} color={pal.inkSoft} />
            <TextInput
              value={queryText}
              onChangeText={(val) => {
                setQueryText(val);
                if (lookupError) setLookupError(null);
              }}
              placeholder={t.lookupPlaceholder}
              placeholderTextColor={pal.inkSoft}
              returnKeyType="search"
              autoCorrect={false}
              autoCapitalize="none"
              maxLength={120}
              onSubmitEditing={() => void handleSubmitLookup()}
              style={[styles.searchInput, { color: pal.ink }]}
            />
            {submitting ? (
              <ActivityIndicator size="small" color={pal.actionFace} />
            ) : hasText ? (
              <View style={styles.searchTrail}>
                <Pressable
                  accessibilityRole="button"
                  accessibilityLabel="Effacer"
                  hitSlop={8}
                  onPress={() => {
                    setQueryText('');
                    setLookupError(null);
                  }}
                  style={styles.clearBtn}
                >
                  <Ionicons name="close-circle" size={18} color={pal.inkFaint} />
                </Pressable>
                <Pressable
                  accessibilityRole="button"
                  accessibilityLabel={t.lookupSubmit}
                  hitSlop={6}
                  onPress={() => void handleSubmitLookup()}
                  style={[styles.goBtn, { backgroundColor: pal.actionFace }]}
                >
                  <Ionicons name="arrow-up" size={16} color={pal.inkInverse} />
                </Pressable>
              </View>
            ) : null}
          </View>
          {lookupError ? (
            <Text style={[styles.errorLine, { color: pal.red }]}>{lookupError}</Text>
          ) : null}
        </View>

        {/* Native iOS Segmented Control */}
        <View style={[styles.segmentedTrack, { backgroundColor: pal.paperWarm }]}>
          {(['lookups', 'daily'] as const).map((key) => {
            const active = segment === key;
            const label =
              key === 'lookups'
                ? wordLookups.length > 0
                  ? `${t.lookupSegmentShort} (${wordLookups.length})`
                  : t.lookupSegmentShort
                : t.dailySegmentShort;
            return (
              <Pressable
                key={key}
                accessibilityRole="tab"
                accessibilityState={{ selected: active }}
                onPress={() => {
                  if (!active) {
                    haptic.select();
                    setSegment(key);
                  }
                }}
                style={[
                  styles.segmentedItem,
                  active && [styles.segmentedItemActive, { backgroundColor: pal.paper }],
                ]}
              >
                <Text
                  numberOfLines={1}
                  style={[
                    styles.segmentedLabel,
                    { color: active ? pal.ink : pal.inkSoft },
                    active && styles.segmentedLabelActive,
                  ]}
                >
                  {label}
                </Text>
              </Pressable>
            );
          })}
        </View>

        {segment === 'lookups' ? (
          wordLookups.length === 0 ? (
            <View style={styles.emptyWrap}>
              <View style={[styles.emptyIconCircle, { backgroundColor: pal.paperWarm }]}>
                <Ionicons name="sparkles-outline" size={26} color={pal.inkSoft} />
              </View>
              <Text style={[styles.emptyTitle, { color: pal.ink }]}>{t.lookupEmptyTitle}</Text>
              <Text style={[styles.emptyBody, { color: pal.inkSoft }]}>{t.lookupEmptyBody}</Text>
            </View>
          ) : (
            <View style={[styles.groupedList, { backgroundColor: pal.paper }]}>
              {wordLookups.map((item, idx) => {
                const isLast = idx === wordLookups.length - 1;
                const totalSentences = item.sentences.reduce((sum, g) => sum + g.examples.length, 0);
                const subtitle =
                  item.status === 'generating'
                    ? t.lookupGenerating
                    : item.status === 'failed'
                      ? item.error_message || t.lookupFailed
                      : item.meaning || t.lookupSentencesCount(totalSentences);

                return (
                  <View key={item.id}>
                    <Pressable
                      accessibilityRole="button"
                      accessibilityLabel={item.canonical_word}
                      onPress={() => {
                        haptic.tap();
                        setSelectedLookupId(item.id);
                      }}
                      style={({ pressed }) => [
                        styles.groupedRow,
                        pressed && { backgroundColor: pal.paperWarm },
                      ]}
                    >
                      <View style={styles.rowBody}>
                        <View style={styles.rowTitleLine}>
                          <Text style={[styles.rowTitle, { color: pal.ink }]} numberOfLines={1}>
                            {item.canonical_word}
                          </Text>
                          {item.status === 'ready' && item.part_of_speech ? (
                            <Text style={[styles.rowPos, { color: pal.inkFaint }]} numberOfLines={1}>
                              {item.part_of_speech}
                            </Text>
                          ) : null}
                        </View>
                        <Text
                          style={[
                            styles.rowSubtitle,
                            { color: item.status === 'failed' ? pal.red : pal.inkSoft },
                          ]}
                          numberOfLines={1}
                        >
                          {subtitle}
                        </Text>
                      </View>
                      <View style={styles.rowTrailing}>
                        {item.status === 'generating' ? (
                          <ActivityIndicator size="small" color={pal.actionFace} />
                        ) : item.status === 'failed' ? (
                          <Ionicons name="alert-circle" size={18} color={pal.red} />
                        ) : (
                          <Ionicons name="chevron-forward" size={16} color={pal.inkFaint} />
                        )}
                      </View>
                    </Pressable>
                    {!isLast && (
                      <View style={[styles.hairline, { backgroundColor: pal.line }]} />
                    )}
                  </View>
                );
              })}
            </View>
          )
        ) : (
          <>
            {words.length > 0 && (
              <View style={styles.filterRow}>
                {(['all', 'B1', 'B2'] as const).map((lvl) => {
                  const active = filter === lvl;
                  const label = lvl === 'all' ? `${t.allFilter} (${words.length})` : lvl;
                  return (
                    <Pressable
                      key={lvl}
                      accessibilityRole="button"
                      onPress={() => {
                        haptic.select();
                        setFilter(lvl);
                      }}
                      style={[
                        styles.filterChip,
                        {
                          backgroundColor: active ? pal.actionFace : pal.paper,
                        },
                      ]}
                    >
                      <Text
                        style={[
                          styles.filterChipText,
                          { color: active ? pal.inkInverse : pal.ink },
                        ]}
                      >
                        {label}
                      </Text>
                    </Pressable>
                  );
                })}
              </View>
            )}

            {filteredWords.length === 0 ? (
              <View style={styles.emptyWrap}>
                <Text style={[styles.emptyTitle, { color: pal.ink }]}>Aucun mot dans ce filtre</Text>
                <Text style={[styles.emptyBody, { color: pal.inkSoft }]}>
                  Ouvre l’onglet Aujourd’hui ou choisis « Tous » pour parcourir ton carnet.
                </Text>
              </View>
            ) : (
              filteredWords.map((item, idx) => (
                <Pressable
                  key={item.id}
                  accessibilityRole="button"
                  accessibilityLabel={`Ouvrir la fiche ${item.word}`}
                  onPress={() => {
                    haptic.tap();
                    setSelectedWord(item);
                  }}
                  style={({ pressed }) => [
                    styles.dailyCard,
                    { backgroundColor: pal.paper },
                    pressed && styles.pressed,
                  ]}
                >
                  <WordArtwork
                    wordId={item.id}
                    hasImage={Boolean(item.has_image)}
                    language={item.language || learningLanguage}
                    wordLabel={item.word}
                    height={164}
                  />

                  <View style={styles.dailyCardBody}>
                    <View style={styles.dailyCardTop}>
                      <Text style={[styles.dateLabel, { color: pal.inkSoft }]}>
                        {idx === 0 && filter === 'all' ? t.todayPrefix : ''}
                        {formatFrenchDate(item.word_date, learningLanguage)}
                      </Text>
                      <TagPill label={item.level} tone="blue" />
                    </View>

                    <Text style={[styles.wordHeading, { color: pal.ink }]}>{item.word}</Text>
                    <Text style={[styles.pos, { color: pal.inkSoft }]}>{item.part_of_speech}</Text>
                    <Text style={[styles.body, { color: pal.ink }]}>{item.definition_fr}</Text>

                    <View style={[styles.exampleBox, { backgroundColor: pal.paperWarm }]}>
                      <Text style={[styles.exampleText, { color: pal.ink }]}>
                        {learningLanguage === 'fr'
                          ? `« ${item.example_sentence_fr} »`
                          : `“${item.example_sentence_fr}”`}
                      </Text>
                    </View>

                    <View style={[styles.cardFooter, { borderTopColor: pal.line }]}>
                      <View style={styles.footerBadges}>
                        <Ionicons name="volume-high-outline" size={15} color={pal.inkSoft} />
                        <Text style={[styles.footerMeta, { color: pal.inkSoft }]}>
                          Audio
                          {(item.mini_drill?.length ?? 0) > 0
                            ? ` · ${item.mini_drill.length} ${t.miniQuiz.toLowerCase()}`
                            : ''}
                        </Text>
                      </View>
                      <View style={styles.openHint}>
                        <Text style={[styles.openHintText, { color: pal.actionInk }]}>{t.explore}</Text>
                        <Ionicons name="chevron-forward" size={15} color={pal.actionInk} />
                      </View>
                    </View>
                  </View>
                </Pressable>
              ))
            )}
          </>
        )}
      </ScrollView>

      <WordDetailModal
        word={selectedWord}
        learningLanguage={learningLanguage}
        fallbackLanguage={fallbackLanguage}
        onWordUpdated={onWordUpdated}
        onClose={() => setSelectedWord(null)}
      />

      <WordLookupModal
        lookup={selectedLookup}
        learningLanguage={learningLanguage}
        fallbackLanguage={fallbackLanguage}
        onLookupUpdated={onLookupUpserted}
        onLookupDeleted={(id) => {
          onLookupDeleted(id);
          setSelectedLookupId(null);
        }}
        onClose={() => setSelectedLookupId(null)}
      />
    </>
  );
}

const styles = StyleSheet.create({
  screen: { flex: 1 },
  content: { paddingHorizontal: spacing(2), gap: spacing(2) },
  largeTitle: {
    ...type.hero,
    paddingHorizontal: spacing(0.5),
  },
  searchWrap: { gap: spacing(0.75) },
  searchBar: {
    height: 44,
    borderRadius: 12,
    paddingLeft: 12,
    paddingRight: 8,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  searchInput: {
    flex: 1,
    fontSize: 17,
    lineHeight: 22,
    paddingVertical: 0,
  },
  searchTrail: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
  },
  clearBtn: {
    width: 28,
    height: 28,
    alignItems: 'center',
    justifyContent: 'center',
  },
  goBtn: {
    width: 30,
    height: 30,
    borderRadius: 15,
    alignItems: 'center',
    justifyContent: 'center',
  },
  errorLine: {
    ...type.footnote,
    fontWeight: '600',
    paddingHorizontal: spacing(0.5),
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
    paddingHorizontal: 8,
  },
  segmentedItemActive: {
    shadowColor: '#000',
    shadowOpacity: 0.08,
    shadowRadius: 3,
    shadowOffset: { width: 0, height: 1 },
  },
  segmentedLabel: {
    fontSize: 14,
    fontWeight: '500',
  },
  segmentedLabelActive: {
    fontWeight: '600',
  },
  groupedList: {
    borderRadius: 14,
    overflow: 'hidden',
  },
  groupedRow: {
    minHeight: 60,
    paddingHorizontal: 16,
    paddingVertical: 12,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
  },
  rowBody: {
    flex: 1,
    gap: 3,
  },
  rowTitleLine: {
    flexDirection: 'row',
    alignItems: 'baseline',
    gap: 8,
  },
  rowTitle: {
    fontSize: 17,
    fontWeight: '600',
    lineHeight: 22,
    flexShrink: 1,
  },
  rowPos: {
    fontSize: 13,
    fontStyle: 'italic',
  },
  rowSubtitle: {
    fontSize: 14,
    lineHeight: 19,
  },
  rowTrailing: {
    width: 24,
    alignItems: 'flex-end',
    justifyContent: 'center',
  },
  hairline: {
    height: StyleSheet.hairlineWidth,
    marginLeft: 16,
  },
  emptyWrap: {
    paddingVertical: spacing(6),
    paddingHorizontal: spacing(3),
    alignItems: 'center',
    gap: spacing(1.25),
  },
  emptyIconCircle: {
    width: 56,
    height: 56,
    borderRadius: 28,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: spacing(0.5),
  },
  emptyTitle: {
    fontSize: 18,
    fontWeight: '600',
    textAlign: 'center',
  },
  emptyBody: {
    fontSize: 15,
    lineHeight: 21,
    textAlign: 'center',
  },
  filterRow: { flexDirection: 'row', gap: spacing(1) },
  filterChip: {
    minHeight: 36,
    paddingHorizontal: spacing(1.75),
    justifyContent: 'center',
    borderRadius: radius.pill,
  },
  filterChipText: { fontSize: 14, fontWeight: '600' },
  dailyCard: {
    borderRadius: 16,
    padding: spacing(1.25),
    gap: gap.heading,
    overflow: 'hidden',
  },
  pressed: { opacity: 0.9 },
  dailyCardBody: { paddingHorizontal: spacing(0.75), paddingBottom: spacing(0.5), gap: gap.stack },
  dailyCardTop: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' },
  dateLabel: { ...type.kicker },
  wordHeading: { ...type.title, marginTop: 2 },
  pos: { ...type.detail, fontStyle: 'italic' },
  body: { ...type.body },
  exampleBox: {
    borderRadius: 12,
    padding: spacing(1.5),
    marginTop: 2,
  },
  exampleText: { ...type.body },
  cardFooter: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    borderTopWidth: StyleSheet.hairlineWidth,
    paddingTop: spacing(1.25),
    marginTop: spacing(0.5),
  },
  footerBadges: { flexDirection: 'row', alignItems: 'center', gap: spacing(0.75) },
  footerMeta: { ...type.footnote, fontWeight: '600' },
  openHint: { flexDirection: 'row', alignItems: 'center', gap: 2 },
  openHintText: { ...type.detail, fontWeight: '600' },
});
