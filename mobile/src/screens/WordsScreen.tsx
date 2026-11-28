import React from 'react';
import { RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { DailyWord } from '../api/client';
import { SectionKicker, TagPill } from '../components/flat/FlatControls';
import { tabBarClearance } from '../components/GlassTabBar';
import { colors, gap, radius, spacing, type, usePalette } from '../theme';

function formatFrenchDate(isoDate: string): string {
  try {
    const [y, m, d] = isoDate.split('-').map(Number);
    const date = new Date(y, (m ?? 1) - 1, d ?? 1);
    return date.toLocaleDateString('fr-FR', { day: 'numeric', month: 'long' });
  } catch {
    return isoDate;
  }
}

export function WordsScreen({
  words,
  loading,
  onRefresh,
}: {
  words: DailyWord[];
  loading: boolean;
  onRefresh: () => void;
}) {
  const insets = useSafeAreaInsets();
  const pal = usePalette();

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
      <View>
        <SectionKicker label="CARNET DE VOCABULAIRE" />
        <Text style={styles.pageTitle}>Mots du jour</Text>
        <Text style={styles.subtitle}>Expressions et verbes utiles de la vie quotidienne.</Text>
      </View>

      {words.length === 0 ? (
        <View style={[styles.card, { borderColor: pal.line }]}>
          <Text style={styles.emptyTitle}>Aucun mot enregistré</Text>
          <Text style={styles.supportText}>Ouvre l’onglet Aujourd’hui pour découvrir ton premier mot du jour.</Text>
        </View>
      ) : (
        words.map((item) => (
          <View key={item.id} style={[styles.card, { borderColor: pal.line }]}>
            <View style={styles.cardTop}>
              <Text style={styles.dateLabel}>{formatFrenchDate(item.word_date)}</Text>
              <TagPill label={item.level} tone="blue" />
            </View>
            <Text style={styles.wordHeading}>{item.word}</Text>
            <Text style={styles.pos}>{item.part_of_speech}</Text>
            <Text style={styles.body}>{item.definition_fr}</Text>
            <View style={[styles.exampleBox, { backgroundColor: pal.paperWarm }]}>
              <Text style={styles.exampleText}>« {item.example_sentence_fr} »</Text>
            </View>
            <Text style={styles.note}>{item.usage_note_fr}</Text>
          </View>
        ))
      )}
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  screen: { flex: 1, backgroundColor: colors.canvas },
  content: { paddingHorizontal: gap.screen, gap: gap.group },
  pageTitle: { ...type.hero, marginTop: 2 },
  subtitle: { ...type.support, marginTop: 4 },
  card: {
    backgroundColor: colors.paper,
    borderRadius: radius.card,
    borderWidth: 1.5,
    padding: gap.inset + 2,
    gap: gap.stack,
  },
  cardTop: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' },
  dateLabel: { ...type.kicker, color: colors.inkSoft },
  wordHeading: { ...type.title, marginTop: 2 },
  pos: { ...type.detail, color: colors.inkSoft, fontStyle: 'italic' },
  body: { ...type.body },
  exampleBox: {
    borderRadius: radius.control,
    padding: spacing(1.5),
    marginTop: 2,
  },
  exampleText: { ...type.body },
  note: { ...type.footnote },
  emptyTitle: { ...type.cardTitle },
  supportText: { ...type.support },
});
