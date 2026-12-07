import React, { useEffect, useState } from 'react';
import { Image, StyleProp, StyleSheet, Text, View, ViewStyle } from 'react-native';

import { getLanguageMeta } from '../i18n';
import { ensureWordImageCached, getCachedWordImageUri } from '../offline';
import { radius, type, usePalette } from '../theme';

export function WordArtwork({
  wordId,
  hasImage,
  language = 'fr',
  wordLabel,
  height = 176,
  style,
}: {
  wordId: number;
  hasImage: boolean;
  language?: string;
  wordLabel?: string;
  height?: number;
  style?: StyleProp<ViewStyle>;
}) {
  const pal = usePalette();
  const [uri, setUri] = useState<string | null>(() => (hasImage ? getCachedWordImageUri(wordId) : null));
  const langMeta = getLanguageMeta(language);

  useEffect(() => {
    let active = true;

    if (!hasImage) {
      setUri(null);
      return () => {
        active = false;
      };
    }

    const immediate = getCachedWordImageUri(wordId);
    if (immediate) {
      setUri(immediate);
      return () => {
        active = false;
      };
    }

    setUri(null);
    void ensureWordImageCached(wordId).then((downloaded) => {
      if (active && downloaded) {
        setUri(downloaded);
      }
    });

    return () => {
      active = false;
    };
  }, [wordId, hasImage]);

  if (!uri) {
    return (
      <View
        style={[
          styles.placeholder,
          { height, backgroundColor: pal.paperWarm, borderColor: pal.line },
          style,
        ]}
      >
        <Text style={styles.placeholderFlag}>{langMeta.flag}</Text>
        <Text style={[styles.placeholderLang, { color: pal.inkSoft }]} numberOfLines={1}>
          {wordLabel || langMeta.nativeName}
        </Text>
      </View>
    );
  }

  return (
    <View style={[styles.frame, { height, backgroundColor: '#F6F3EC' }, style]}>
      <Image source={{ uri }} style={styles.image} resizeMode="cover" />
    </View>
  );
}

const styles = StyleSheet.create({
  frame: {
    width: '100%',
    borderRadius: radius.control,
    overflow: 'hidden',
  },
  image: {
    width: '100%',
    height: '100%',
  },
  placeholder: {
    width: '100%',
    borderRadius: radius.control,
    borderWidth: 1,
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
    paddingHorizontal: 16,
  },
  placeholderFlag: {
    fontSize: 34,
  },
  placeholderLang: {
    ...type.kicker,
  },
});
