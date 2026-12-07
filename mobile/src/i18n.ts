export type SupportedLang = 'fr' | 'de' | 'es' | 'it' | 'pt' | 'en';

export interface LanguageMeta {
  code: SupportedLang;
  nativeName: string;
  flag: string;
  locale: string;
}

export const LANGUAGE_META: Record<SupportedLang, LanguageMeta> = {
  fr: { code: 'fr', nativeName: 'Français', flag: '🇫🇷', locale: 'fr-FR' },
  de: { code: 'de', nativeName: 'Deutsch', flag: '🇩🇪', locale: 'de-DE' },
  es: { code: 'es', nativeName: 'Español', flag: '🇪🇸', locale: 'es-ES' },
  it: { code: 'it', nativeName: 'Italiano', flag: '🇮🇹', locale: 'it-IT' },
  pt: { code: 'pt', nativeName: 'Português', flag: '🇵🇹', locale: 'pt-PT' },
  en: { code: 'en', nativeName: 'English', flag: '🇬🇧', locale: 'en-US' },
};

export function normalizeLang(code?: string | null, fallback: SupportedLang = 'fr'): SupportedLang {
  const clean = (code ?? '').trim().toLowerCase();
  if (clean in LANGUAGE_META) {
    return clean as SupportedLang;
  }
  return fallback;
}

export function getLanguageMeta(code?: string | null): LanguageMeta {
  return LANGUAGE_META[normalizeLang(code, 'fr')];
}

export function formatLocalizedDate(isoDate: string, langCode: string): string {
  try {
    const [y, m, d] = isoDate.split('-').map(Number);
    const date = new Date(y, (m ?? 1) - 1, d ?? 1);
    const locale = getLanguageMeta(langCode).locale;
    return date.toLocaleDateString(locale, { day: 'numeric', month: 'long' });
  } catch {
    return isoDate;
  }
}

export interface UiStrings {
  tabs: { today: string; verbs: string; words: string; mistakes: string; settings: string };
  todayTitle: string;
  wordOfTheDay: string;
  listen: string;
  stop: string;
  audioLoading: string;
  miniQuiz: string;
  dailySeries: string;
  dailyGoalDone: string;
  dailyHeading: string;
  dailyDoneBody: string;
  dailyPromptBody: string;
  startSession: string;
  resumeSession: string;
  keepPracticing: string;
  recentNotebook: string;
  pastWords: string;
  seeAll: string;
  offlineLabel: string;
  streakSuffix: string;
  sessionDone: string;
  sessionQuit: string;
  wellDone: string;
  sentenceOf: (cur: number, total: number) => string;
  nextSentence: string;
  seeSummary: string;
  backToday: string;
  exact: string;
  correctAnswerPrefix: string;
  everydayExamples: string;
  nuancesAndTips: string;
  watchTrap: string;
  practiceTag: string;
  miniQuizTitle: (n: number) => string;
  miniQuizIntro: (word: string) => string;
  verbsKicker: string;
  verbsTitle: string;
  verbsSubtitle: string;
  masteredOf: (m: number, t: number) => string;
  trainPhrases: (n: number) => string;
  generateMoreTopic: string;
  generating: string;
  wordsKicker: string;
  wordsTitle: string;
  wordsSubtitle: string;
  allFilter: string;
  explore: string;
  todayPrefix: string;
  mistakesKicker: string;
  mistakesTitle: string;
  mistakesSubtitle: string;
  daysLabel: string;
  masteredLabel: string;
  toReviewLabel: string;
  reviewMistakes: string;
  generateNew: string;
  allClean: string;
  noMistakesTitle: string;
  noMistakesBody: string;
  yourChoicePrefix: string;
  settingsKicker: string;
  settingsTitle: string;
  settingsSubtitle: string;
  languagesKicker: string;
  languagesTitle: string;
  learningLangLabel: string;
  fallbackLangLabel: string;
  saveLanguages: string;
  clearLocalData: string;
  clearLocalDataConfirmTitle: string;
  clearLocalDataConfirmBody: string;
  clearLocalDataCancel: string;
  clearLocalDataConfirm: string;
  clearLocalDataDone: string;
  clearLocalDataOffline: string;
  clearLocalDataFailed: string;
  contentPreparing: string;
  noWordTitle: string;
  noWordBody: string;
  wordPreparingDay: string;
  dayGoalMet: string;
  dayPartial: string;
  dayNoPractice: string;
  streakThatDay: (n: number) => string;
  saving: string;
  attemptedCount: (n: number) => string;
  loadingSession: string;
  translating: string;
  lookupKicker: string;
  lookupPlaceholder: string;
  lookupSubmit: string;
  lookupHistoryTitle: string;
  lookupGenerating: string;
  lookupFailed: string;
  lookupRetry: string;
  lookupDelete: string;
  lookupDeleteTitle: string;
  lookupDeleteBody: (word: string) => string;
  lookupOfflineError: string;
  lookupSentencesCount: (n: number) => string;
  lookupAllTenses: string;
  dailyNotebookTitle: string;
  lookupSegmentShort: string;
  dailySegmentShort: string;
  lookupEmptyTitle: string;
  lookupEmptyBody: string;
  tenseShort: { present: string; passe_compose: string; imparfait: string; futur: string };
}

const FR: UiStrings = {
  tabs: { today: 'Aujourd’hui', verbs: 'Verbes', words: 'Mots', mistakes: 'À revoir', settings: 'Réglages' },
  todayTitle: 'Aujourd’hui',
  wordOfTheDay: 'MOT DU JOUR',
  listen: 'Écouter',
  stop: 'Stop',
  audioLoading: 'Audio…',
  miniQuiz: 'Mini-quiz',
  dailySeries: 'SÉRIE DU JOUR',
  dailyGoalDone: 'Objectif du jour atteint !',
  dailyHeading: 'Phrases réelles & verbes en contexte',
  dailyDoneBody: 'Tu as terminé ta série du jour. Envie de continuer sur ta lancée ?',
  dailyPromptBody: 'Choisis le bon mot parmi 3 propositions et vois tout de suite pourquoi.',
  startSession: 'Commencer la séance',
  resumeSession: 'Reprendre la séance',
  keepPracticing: 'Continuer à pratiquer',
  recentNotebook: 'CARNET RÉCENT',
  pastWords: 'Mots précédents',
  seeAll: 'Voir tout',
  offlineLabel: 'Hors ligne',
  streakSuffix: 'j de suite',
  sessionDone: 'SÉANCE TERMINÉE',
  sessionQuit: 'Quitter',
  wellDone: 'BIEN JOUÉ',
  sentenceOf: (c, t) => `PHRASE ${c} SUR ${t}`,
  nextSentence: 'Phrase suivante',
  seeSummary: 'Voir le bilan',
  backToday: 'Retour à aujourd’hui',
  exact: 'Exact !',
  correctAnswerPrefix: 'Bonne réponse : ',
  everydayExamples: 'EN CONTEXTE AU QUOTIDIEN',
  nuancesAndTips: 'NUANCES & RÉFLEXES',
  watchTrap: 'Attention au piège',
  practiceTag: 'ANCRAGE',
  miniQuizTitle: (n) => `MINI-QUIZ · ${n} PHRASES`,
  miniQuizIntro: (w) => `Mets tout de suite « ${w} » en pratique :`,
  verbsKicker: 'ATELIER DES VERBES',
  verbsTitle: 'Verbes & réflexes',
  verbsSubtitle: 'Mémos visuels et séances ciblées sur les vrais points qui font progresser.',
  masteredOf: (m, t) => `${m} / ${t} maîtrisées`,
  trainPhrases: (n) => `S’entraîner (${n} phrases)`,
  generateMoreTopic: 'Générer plus sur ce thème',
  generating: 'Génération en cours…',
  wordsKicker: 'CARNET ILLUSTRÉ',
  wordsTitle: 'Mots du jour',
  wordsSubtitle: 'Retrouve le mot d’aujourd’hui et tous les mots précédents avec exemples, audio et mini-quiz.',
  allFilter: 'Tous',
  explore: 'Explorer',
  todayPrefix: 'AUJOURD’HUI · ',
  mistakesKicker: 'PROGRESSION & RÉVISION',
  mistakesTitle: 'À revoir',
  mistakesSubtitle: 'Tes phrases manquées reviennent jusqu’à devenir naturelles.',
  daysLabel: 'Jours',
  masteredLabel: 'Acquises',
  toReviewLabel: 'À revoir',
  reviewMistakes: 'Réviser mes erreurs',
  generateNew: 'Générer de nouvelles phrases',
  allClean: 'TOUT EST PROPRE',
  noMistakesTitle: 'Aucune phrase en attente',
  noMistakesBody: 'Dès que tu hésites sur un verbe ou une tournure, la phrase apparaîtra ici avec son explication.',
  yourChoicePrefix: 'Ton choix : ',
  settingsKicker: 'CONFIGURATION',
  settingsTitle: 'Réglages',
  settingsSubtitle: 'Langues, modèles IA, clés API et réserve hors ligne.',
  languagesKicker: 'LANGUES & SUIVI',
  languagesTitle: 'Langue apprise & langue d’aide',
  learningLangLabel: 'Langue que j’apprends',
  fallbackLangLabel: 'Langue de traduction (secours)',
  saveLanguages: 'Appliquer les langues',
  clearLocalData: 'Effacer les données locales',
  clearLocalDataConfirmTitle: 'Effacer les données locales ?',
  clearLocalDataConfirmBody: 'Les phrases en cache, les images enregistrées et les réponses données hors ligne pas encore synchronisées seront supprimées de cet iPhone. Les réponses non synchronisées seront perdues. Ta connexion et tes langues sont conservées.',
  clearLocalDataCancel: 'Annuler',
  clearLocalDataConfirm: 'Effacer',
  clearLocalDataDone: 'Données locales effacées et rechargées depuis le serveur.',
  clearLocalDataOffline: 'Données locales effacées. Serveur injoignable : rechargement dès son retour.',
  clearLocalDataFailed: 'Impossible d’effacer les données locales.',
  contentPreparing: 'Préparation du contenu en cours…',
  noWordTitle: 'Pas de mot pour ce jour',
  noWordBody: 'Aucun mot n’a pu être préparé pour cette date.',
  wordPreparingDay: 'Le mot de ce jour est en préparation…',
  dayGoalMet: 'Objectif atteint ce jour-là',
  dayPartial: 'Séance commencée, objectif non atteint',
  dayNoPractice: 'Pas de pratique ce jour-là',
  streakThatDay: (n) => `Série : ${n} j de suite`,
  saving: 'Enregistrement…',
  attemptedCount: (n) => `${n} réponses`,
  loadingSession: 'Préparation de ta séance…',
  translating: 'Traduction…',
  lookupKicker: 'EXEMPLES SUR MESURE',
  lookupPlaceholder: 'Écris un mot ou une expression…',
  lookupSubmit: 'Voir les phrases',
  lookupHistoryTitle: 'Tes recherches',
  lookupGenerating: 'Création des phrases en cours…',
  lookupFailed: 'Échec de la génération',
  lookupRetry: 'Réessayer',
  lookupDelete: 'Supprimer',
  lookupDeleteTitle: 'Supprimer cette recherche ?',
  lookupDeleteBody: (w) => `« ${w} » sera retiré de ton historique.`,
  lookupOfflineError: 'Connexion requise pour générer des exemples pour un nouveau mot.',
  lookupSentencesCount: (n) => `${n} phrases`,
  lookupAllTenses: 'Tous les temps',
  dailyNotebookTitle: 'Carnet du jour',
  lookupSegmentShort: 'Recherches',
  dailySegmentShort: 'Mots du jour',
  lookupEmptyTitle: 'Aucune recherche',
  lookupEmptyBody: 'Tape un mot ci-dessus pour voir des phrases au présent, passé composé, imparfait et futur.',
  tenseShort: { present: 'Présent', passe_compose: 'Passé', imparfait: 'Imparfait', futur: 'Futur' },
};

const DE: UiStrings = {
  tabs: { today: 'Heute', verbs: 'Verben', words: 'Wörter', mistakes: 'Üben', settings: 'Setup' },
  todayTitle: 'Heute',
  wordOfTheDay: 'WORT DES TAGES',
  listen: 'Anhören',
  stop: 'Stopp',
  audioLoading: 'Audio…',
  miniQuiz: 'Mini-Quiz',
  dailySeries: 'TAGESZIEL',
  dailyGoalDone: 'Tagesziel erreicht!',
  dailyHeading: 'Echte Sätze & Verben im Kontext',
  dailyDoneBody: 'Du hast dein Tagesziel geschafft. Lust auf noch eine Runde?',
  dailyPromptBody: 'Wähle das richtige Wort aus 3 Optionen und sieh sofort warum.',
  startSession: 'Sitzung starten',
  resumeSession: 'Sitzung fortsetzen',
  keepPracticing: 'Weiter üben',
  recentNotebook: 'LETZTE WÖRTER',
  pastWords: 'Frühere Wörter',
  seeAll: 'Alle ansehen',
  offlineLabel: 'Offline',
  streakSuffix: 'Tage Folge',
  sessionDone: 'SITZUNG BEENDET',
  sessionQuit: 'Beenden',
  wellDone: 'STARK GEMACHT',
  sentenceOf: (c, t) => `SATZ ${c} VON ${t}`,
  nextSentence: 'Nächster Satz',
  seeSummary: 'Ergebnis ansehen',
  backToday: 'Zurück zu Heute',
  exact: 'Genau richtig!',
  correctAnswerPrefix: 'Richtige Antwort: ',
  everydayExamples: 'IM ALLTAG',
  nuancesAndTips: 'NUANCEN & TIPPS',
  watchTrap: 'Achtung, Falle!',
  practiceTag: 'ÜBUNG',
  miniQuizTitle: (n) => `MINI-QUIZ · ${n} SÄTZE`,
  miniQuizIntro: (w) => `Übe „${w}“ direkt im Satz:`,
  verbsKicker: 'VERBEN-ATELIER',
  verbsTitle: 'Verben & Reflexe',
  verbsSubtitle: 'Visuelle Spickzettel und gezielte Übungen für echtes Alltagsdeutsch.',
  masteredOf: (m, t) => `${m} / ${t} gemeistert`,
  trainPhrases: (n) => `Üben (${n} Sätze)`,
  generateMoreTopic: 'Mehr zu diesem Thema erstellen',
  generating: 'Wird erstellt…',
  wordsKicker: 'WORTARCHIV',
  wordsTitle: 'Wörter des Tages',
  wordsSubtitle: 'Alle bisherigen Wörter mit Beispielen, Audio und Mini-Quiz.',
  allFilter: 'Alle',
  explore: 'Öffnen',
  todayPrefix: 'HEUTE · ',
  mistakesKicker: 'FORTSCHRITT & WIEDERHOLUNG',
  mistakesTitle: 'Wiederholen',
  mistakesSubtitle: 'Verpasste Sätze kommen automatisch zurück, bis sie sitzen.',
  daysLabel: 'Tage',
  masteredLabel: 'Gemeistert',
  toReviewLabel: 'Offen',
  reviewMistakes: 'Fehler wiederholen',
  generateNew: 'Neue Sätze generieren',
  allClean: 'ALLES SAUBER',
  noMistakesTitle: 'Keine offenen Fehler',
  noMistakesBody: 'Sobald du bei einem Verb unsicher bist, erscheint der Satz hier mit Erklärung.',
  yourChoicePrefix: 'Deine Wahl: ',
  settingsKicker: 'EINSTELLUNGEN',
  settingsTitle: 'Einstellungen',
  settingsSubtitle: 'Sprachen, KI-Modelle, API-Schlüssel & Offline-Cache.',
  languagesKicker: 'SPRACHEN & VERLAUF',
  languagesTitle: 'Lernsprache & Hilfssprache',
  learningLangLabel: 'Sprache, die ich lerne',
  fallbackLangLabel: 'Übersetzungssprache (Fallback)',
  saveLanguages: 'Sprachen übernehmen',
  clearLocalData: 'Lokale Daten löschen',
  clearLocalDataConfirmTitle: 'Lokale Daten löschen?',
  clearLocalDataConfirmBody: 'Zwischengespeicherte Sätze, gespeicherte Bilder und offline gegebene Antworten, die noch nicht synchronisiert sind, werden von diesem iPhone entfernt. Nicht synchronisierte Antworten gehen verloren. Anmeldung und Spracheinstellungen bleiben erhalten.',
  clearLocalDataCancel: 'Abbrechen',
  clearLocalDataConfirm: 'Löschen',
  clearLocalDataDone: 'Lokale Daten gelöscht und vom Server neu geladen.',
  clearLocalDataOffline: 'Lokale Daten gelöscht. Server nicht erreichbar: Neuladen, sobald er wieder da ist.',
  clearLocalDataFailed: 'Lokale Daten konnten nicht gelöscht werden.',
  contentPreparing: 'Inhalte werden vorbereitet …',
  noWordTitle: 'Kein Wort für diesen Tag',
  noWordBody: 'Für dieses Datum konnte kein Wort vorbereitet werden.',
  wordPreparingDay: 'Das Wort für diesen Tag wird vorbereitet …',
  dayGoalMet: 'Tagesziel an diesem Tag erreicht',
  dayPartial: 'Begonnen, Tagesziel nicht erreicht',
  dayNoPractice: 'An diesem Tag nicht geübt',
  streakThatDay: (n) => `Serie: ${n} Tage Folge`,
  saving: 'Wird gespeichert…',
  attemptedCount: (n) => `${n} Antworten`,
  loadingSession: 'Sitzung wird vorbereitet…',
  translating: 'Übersetze…',
  lookupKicker: 'BEISPIELE NACH MASS',
  lookupPlaceholder: 'Wort oder Ausdruck eingeben…',
  lookupSubmit: 'Sätze zeigen',
  lookupHistoryTitle: 'Deine Suchanfragen',
  lookupGenerating: 'Sätze werden erstellt…',
  lookupFailed: 'Erstellung fehlgeschlagen',
  lookupRetry: 'Erneut versuchen',
  lookupDelete: 'Löschen',
  lookupDeleteTitle: 'Diesen Eintrag löschen?',
  lookupDeleteBody: (w) => `„${w}“ wird aus deinem Verlauf entfernt.`,
  lookupOfflineError: 'Verbindung erforderlich, um neue Wortbeispiele zu erstellen.',
  lookupSentencesCount: (n) => `${n} Sätze`,
  lookupAllTenses: 'Alle Zeiten',
  dailyNotebookTitle: 'Wörter des Tages',
  lookupSegmentShort: 'Suche',
  dailySegmentShort: 'Wörter',
  lookupEmptyTitle: 'Noch keine Suche',
  lookupEmptyBody: 'Gib oben ein Wort ein für Sätze in Gegenwart, Vergangenheit und Zukunft.',
  tenseShort: { present: 'Präsens', passe_compose: 'Perfekt', imparfait: 'Präteritum', futur: 'Futur' },
};

const EN: UiStrings = {
  tabs: { today: 'Today', verbs: 'Verbs', words: 'Words', mistakes: 'Review', settings: 'Settings' },
  todayTitle: 'Today',
  wordOfTheDay: 'WORD OF THE DAY',
  listen: 'Listen',
  stop: 'Stop',
  audioLoading: 'Audio…',
  miniQuiz: 'Mini-quiz',
  dailySeries: 'DAILY GOAL',
  dailyGoalDone: 'Daily goal reached!',
  dailyHeading: 'Real-life sentences & verbs in context',
  dailyDoneBody: 'You finished today’s set. Want to keep your momentum going?',
  dailyPromptBody: 'Pick the right word from 3 options and see immediately why.',
  startSession: 'Start session',
  resumeSession: 'Resume session',
  keepPracticing: 'Keep practicing',
  recentNotebook: 'RECENT NOTEBOOK',
  pastWords: 'Past words',
  seeAll: 'See all',
  offlineLabel: 'Offline',
  streakSuffix: 'd streak',
  sessionDone: 'SESSION COMPLETE',
  sessionQuit: 'Exit',
  wellDone: 'WELL DONE',
  sentenceOf: (c, t) => `SENTENCE ${c} OF ${t}`,
  nextSentence: 'Next sentence',
  seeSummary: 'See summary',
  backToday: 'Back to Today',
  exact: 'Correct!',
  correctAnswerPrefix: 'Answer: ',
  everydayExamples: 'EVERYDAY EXAMPLES',
  nuancesAndTips: 'NUANCES & TIPS',
  watchTrap: 'Watch out for this trap',
  practiceTag: 'PRACTICE',
  miniQuizTitle: (n) => `MINI-QUIZ · ${n} SENTENCES`,
  miniQuizIntro: (w) => `Put “${w}” into practice right away:`,
  verbsKicker: 'VERB WORKSHOP',
  verbsTitle: 'Verbs & patterns',
  verbsSubtitle: 'Visual cheat-cards and focused drills on the patterns that really matter.',
  masteredOf: (m, t) => `${m} / ${t} mastered`,
  trainPhrases: (n) => `Practice (${n} sentences)`,
  generateMoreTopic: 'Generate more on this topic',
  generating: 'Generating…',
  wordsKicker: 'ILLUSTRATED ARCHIVE',
  wordsTitle: 'Daily words',
  wordsSubtitle: 'Browse today’s word and all past words with examples, audio, and mini-quizzes.',
  allFilter: 'All',
  explore: 'Explore',
  todayPrefix: 'TODAY · ',
  mistakesKicker: 'PROGRESS & REVIEW',
  mistakesTitle: 'To review',
  mistakesSubtitle: 'Missed sentences come back until they feel natural.',
  daysLabel: 'Days',
  masteredLabel: 'Mastered',
  toReviewLabel: 'To review',
  reviewMistakes: 'Review my mistakes',
  generateNew: 'Generate new sentences',
  allClean: 'ALL CLEAR',
  noMistakesTitle: 'No sentences waiting',
  noMistakesBody: 'Whenever you miss a verb or phrase, it shows up here with a clear explanation.',
  yourChoicePrefix: 'Your pick: ',
  settingsKicker: 'CONFIGURATION',
  settingsTitle: 'Settings',
  settingsSubtitle: 'Languages, AI models, API keys, and offline cache.',
  languagesKicker: 'LANGUAGES & HISTORY',
  languagesTitle: 'Learning & fallback language',
  learningLangLabel: 'Language I’m learning',
  fallbackLangLabel: 'Fallback translation language',
  saveLanguages: 'Apply languages',
  clearLocalData: 'Clear local data',
  clearLocalDataConfirmTitle: 'Clear local data?',
  clearLocalDataConfirmBody: 'Cached sentences, saved images and answers given offline that are not synced yet will be removed from this iPhone. Unsynced answers will be lost. Your login and language settings are kept.',
  clearLocalDataCancel: 'Cancel',
  clearLocalDataConfirm: 'Clear',
  clearLocalDataDone: 'Local data cleared and reloaded from the server.',
  clearLocalDataOffline: 'Local data cleared. Server unreachable: it reloads when the server is back.',
  clearLocalDataFailed: 'Could not clear local data.',
  contentPreparing: 'Preparing today’s content…',
  noWordTitle: 'No word for this day',
  noWordBody: 'No word could be prepared for this date.',
  wordPreparingDay: 'This day’s word is being prepared…',
  dayGoalMet: 'Daily goal met that day',
  dayPartial: 'Started, daily goal not met',
  dayNoPractice: 'No practice that day',
  streakThatDay: (n) => `Streak: ${n} ${n === 1 ? 'day' : 'days'} in a row`,
  saving: 'Saving…',
  attemptedCount: (n) => `${n} answers`,
  loadingSession: 'Preparing your session…',
  translating: 'Translating…',
  lookupKicker: 'CUSTOM EXAMPLES',
  lookupPlaceholder: 'Type a word or expression…',
  lookupSubmit: 'Show sentences',
  lookupHistoryTitle: 'Your lookups',
  lookupGenerating: 'Writing sentences…',
  lookupFailed: 'Generation failed',
  lookupRetry: 'Try again',
  lookupDelete: 'Delete',
  lookupDeleteTitle: 'Delete this lookup?',
  lookupDeleteBody: (w) => `“${w}” will be removed from your history.`,
  lookupOfflineError: 'Connection required to generate examples for a new word.',
  lookupSentencesCount: (n) => `${n} sentences`,
  lookupAllTenses: 'All tenses',
  dailyNotebookTitle: 'Daily notebook',
  lookupSegmentShort: 'Lookups',
  dailySegmentShort: 'Daily words',
  lookupEmptyTitle: 'No lookups yet',
  lookupEmptyBody: 'Type any word above to see real-life sentences in past, present, imperfect, and future.',
  tenseShort: { present: 'Present', passe_compose: 'Past', imparfait: 'Imperfect', futur: 'Future' },
};

const ES: UiStrings = {
  ...EN,
  tabs: { today: 'Hoy', verbs: 'Verbos', words: 'Palabras', mistakes: 'Repasar', settings: 'Ajustes' },
  todayTitle: 'Hoy',
  wordOfTheDay: 'PALABRA DEL DÍA',
  listen: 'Escuchar',
  dailySeries: 'META DIARIA',
  dailyGoalDone: '¡Meta diaria alcanzada!',
  dailyHeading: 'Frases reales y verbos en contexto',
  startSession: 'Empezar sesión',
  resumeSession: 'Reanudar sesión',
  keepPracticing: 'Seguir practicando',
  pastWords: 'Palabras anteriores',
  seeAll: 'Ver todo',
  exact: '¡Exacto!',
  correctAnswerPrefix: 'Respuesta correcta: ',
  everydayExamples: 'EJEMPLOS DIARIOS',
  nuancesAndTips: 'MATICES Y CONSEJOS',
  watchTrap: 'Cuidado con la trampa',
  verbsTitle: 'Verbos y reflejos',
  wordsTitle: 'Palabras del día',
  mistakesTitle: 'Para repasar',
  settingsTitle: 'Ajustes',
  languagesTitle: 'Idioma de estudio y ayuda',
  learningLangLabel: 'Idioma que aprendo',
  fallbackLangLabel: 'Idioma de traducción',
  saveLanguages: 'Aplicar idiomas',
  clearLocalData: 'Borrar datos locales',
  clearLocalDataConfirmTitle: '¿Borrar los datos locales?',
  clearLocalDataConfirmBody: 'Las frases en caché, las imágenes guardadas y las respuestas dadas sin conexión que aún no se han sincronizado se eliminarán de este iPhone. Las respuestas sin sincronizar se perderán. Tu sesión y tus idiomas se conservan.',
  clearLocalDataCancel: 'Cancelar',
  clearLocalDataConfirm: 'Borrar',
  clearLocalDataDone: 'Datos locales borrados y recargados desde el servidor.',
  clearLocalDataOffline: 'Datos locales borrados. Servidor inaccesible: se recargarán cuando vuelva.',
  clearLocalDataFailed: 'No se pudieron borrar los datos locales.',
  contentPreparing: 'Preparando el contenido…',
  noWordTitle: 'No hay palabra para este día',
  noWordBody: 'No se pudo preparar ninguna palabra para esta fecha.',
  wordPreparingDay: 'La palabra de este día se está preparando…',
  dayGoalMet: 'Meta diaria cumplida ese día',
  dayPartial: 'Empezada, meta diaria no cumplida',
  dayNoPractice: 'Sin práctica ese día',
  streakThatDay: (n) => `Racha: ${n} días seguidos`,
  lookupKicker: 'EJEMPLOS A MEDIDA',
  lookupPlaceholder: 'Escribe una palabra o expresión…',
  lookupSubmit: 'Ver frases',
  lookupHistoryTitle: 'Tus búsquedas',
  lookupGenerating: 'Creando frases…',
  lookupFailed: 'Error al generar',
  lookupRetry: 'Reintentar',
  lookupDelete: 'Eliminar',
  lookupDeleteTitle: '¿Eliminar esta búsqueda?',
  lookupDeleteBody: (w) => `«${w}» se quitará de tu historial.`,
  lookupOfflineError: 'Se necesita conexión para generar ejemplos de una palabra nueva.',
  lookupSentencesCount: (n) => `${n} frases`,
  lookupAllTenses: 'Todos los tiempos',
  dailyNotebookTitle: 'Cuaderno diario',
  lookupSegmentShort: 'Búsquedas',
  dailySegmentShort: 'Del día',
  lookupEmptyTitle: 'Sin búsquedas',
  lookupEmptyBody: 'Escribe una palabra arriba para ver frases en presente, pasado, imperfecto y futuro.',
  tenseShort: { present: 'Presente', passe_compose: 'Pasado', imparfait: 'Imperfecto', futur: 'Futuro' },
};

const IT: UiStrings = {
  ...EN,
  tabs: { today: 'Oggi', verbs: 'Verbi', words: 'Parole', mistakes: 'Ripasso', settings: 'Opzioni' },
  todayTitle: 'Oggi',
  wordOfTheDay: 'PAROLA DEL GIORNO',
  listen: 'Ascolta',
  dailySeries: 'OBIETTIVO DEL GIORNO',
  dailyGoalDone: 'Obiettivo raggiunto!',
  dailyHeading: 'Frasi reali e verbi nel contesto',
  startSession: 'Inizia sessione',
  resumeSession: 'Riprendi sessione',
  keepPracticing: 'Continua a praticare',
  pastWords: 'Parole precedenti',
  seeAll: 'Vedi tutto',
  exact: 'Esatto!',
  correctAnswerPrefix: 'Risposta giusta: ',
  everydayExamples: 'ESEMPI QUOTIDIANI',
  nuancesAndTips: 'SFUMATURE E CONSIGLI',
  watchTrap: 'Attenzione al trabocchetto',
  verbsTitle: 'Verbi e riflessi',
  wordsTitle: 'Parole del giorno',
  mistakesTitle: 'Da ripassare',
  settingsTitle: 'Impostazioni',
  languagesTitle: 'Lingua di studio e aiuto',
  learningLangLabel: 'Lingua che studio',
  fallbackLangLabel: 'Lingua di traduzione',
  saveLanguages: 'Applica lingue',
  clearLocalData: 'Cancella dati locali',
  clearLocalDataConfirmTitle: 'Cancellare i dati locali?',
  clearLocalDataConfirmBody: 'Le frasi in cache, le immagini salvate e le risposte date offline non ancora sincronizzate verranno rimosse da questo iPhone. Le risposte non sincronizzate andranno perse. Accesso e lingue restano invariati.',
  clearLocalDataCancel: 'Annulla',
  clearLocalDataConfirm: 'Cancella',
  clearLocalDataDone: 'Dati locali cancellati e ricaricati dal server.',
  clearLocalDataOffline: 'Dati locali cancellati. Server non raggiungibile: si ricaricheranno al suo ritorno.',
  clearLocalDataFailed: 'Impossibile cancellare i dati locali.',
  contentPreparing: 'Preparazione dei contenuti in corso…',
  noWordTitle: 'Nessuna parola per questo giorno',
  noWordBody: 'Non è stato possibile preparare una parola per questa data.',
  wordPreparingDay: 'La parola di questo giorno è in preparazione…',
  dayGoalMet: 'Obiettivo raggiunto quel giorno',
  dayPartial: 'Iniziato, obiettivo non raggiunto',
  dayNoPractice: 'Nessuna pratica quel giorno',
  streakThatDay: (n) => `Serie: ${n} giorni di fila`,
  lookupKicker: 'ESEMPI SU MISURA',
  lookupPlaceholder: 'Scrivi una parola o espressione…',
  lookupSubmit: 'Mostra frasi',
  lookupHistoryTitle: 'Le tue ricerche',
  lookupGenerating: 'Creazione frasi in corso…',
  lookupFailed: 'Generazione non riuscita',
  lookupRetry: 'Riprova',
  lookupDelete: 'Elimina',
  lookupDeleteTitle: 'Eliminare questa ricerca?',
  lookupDeleteBody: (w) => `«${w}» verrà rimossa dalla cronologia.`,
  lookupOfflineError: 'Connessione richiesta per generare esempi per una nuova parola.',
  lookupSentencesCount: (n) => `${n} frasi`,
  lookupAllTenses: 'Tutti i tempi',
  dailyNotebookTitle: 'Quaderno del giorno',
  lookupSegmentShort: 'Ricerche',
  dailySegmentShort: 'Del giorno',
  lookupEmptyTitle: 'Nessuna ricerca',
  lookupEmptyBody: 'Scrivi una parola qui sopra per vedere frasi al presente, passato, imperfetto e futuro.',
  tenseShort: { present: 'Presente', passe_compose: 'Passato', imparfait: 'Imperfetto', futur: 'Futuro' },
};

const PT: UiStrings = {
  ...EN,
  tabs: { today: 'Hoje', verbs: 'Verbos', words: 'Palavras', mistakes: 'Rever', settings: 'Opções' },
  todayTitle: 'Hoje',
  wordOfTheDay: 'PALAVRA DO DIA',
  listen: 'Ouvir',
  dailySeries: 'META DIÁRIA',
  dailyGoalDone: 'Meta diária concluída!',
  dailyHeading: 'Frases reais e verbos em contexto',
  startSession: 'Começar sessão',
  resumeSession: 'Retomar sessão',
  keepPracticing: 'Continuar a praticar',
  pastWords: 'Palavras anteriores',
  seeAll: 'Ver tudo',
  exact: 'Exato!',
  correctAnswerPrefix: 'Resposta certa: ',
  everydayExamples: 'EXEMPLOS DO DIA A DIA',
  nuancesAndTips: 'NUANCES E DICAS',
  watchTrap: 'Atenção à armadilha',
  verbsTitle: 'Verbos e reflexos',
  wordsTitle: 'Palavras do dia',
  mistakesTitle: 'Para rever',
  settingsTitle: 'Definições',
  languagesTitle: 'Idioma de estudo e tradução',
  learningLangLabel: 'Idioma que estou a aprender',
  fallbackLangLabel: 'Idioma de tradução (apoio)',
  saveLanguages: 'Aplicar idiomas',
  clearLocalData: 'Apagar dados locais',
  clearLocalDataConfirmTitle: 'Apagar os dados locais?',
  clearLocalDataConfirmBody: 'As frases em cache, as imagens guardadas e as respostas dadas offline que ainda não foram sincronizadas serão removidas deste iPhone. As respostas não sincronizadas perdem-se. A tua sessão e os teus idiomas mantêm-se.',
  clearLocalDataCancel: 'Cancelar',
  clearLocalDataConfirm: 'Apagar',
  clearLocalDataDone: 'Dados locais apagados e recarregados do servidor.',
  clearLocalDataOffline: 'Dados locais apagados. Servidor inacessível: recarregam quando voltar.',
  clearLocalDataFailed: 'Não foi possível apagar os dados locais.',
  contentPreparing: 'A preparar o conteúdo…',
  noWordTitle: 'Sem palavra para este dia',
  noWordBody: 'Não foi possível preparar uma palavra para esta data.',
  wordPreparingDay: 'A palavra deste dia está a ser preparada…',
  dayGoalMet: 'Meta diária cumprida nesse dia',
  dayPartial: 'Começada, meta diária não cumprida',
  dayNoPractice: 'Sem prática nesse dia',
  streakThatDay: (n) => `Série: ${n} dias seguidos`,
  lookupKicker: 'EXEMPLOS À MEDIDA',
  lookupPlaceholder: 'Escreve uma palavra ou expressão…',
  lookupSubmit: 'Ver frases',
  lookupHistoryTitle: 'As tuas pesquisas',
  lookupGenerating: 'A criar frases…',
  lookupFailed: 'Falha ao gerar',
  lookupRetry: 'Tentar novamente',
  lookupDelete: 'Apagar',
  lookupDeleteTitle: 'Apagar esta pesquisa?',
  lookupDeleteBody: (w) => `«${w}» será removida do teu histórico.`,
  lookupOfflineError: 'Ligação necessária para gerar exemplos de uma nova palavra.',
  lookupSentencesCount: (n) => `${n} frases`,
  lookupAllTenses: 'Todos os tempos',
  dailyNotebookTitle: 'Caderno diário',
  lookupSegmentShort: 'Pesquisas',
  dailySegmentShort: 'Do dia',
  lookupEmptyTitle: 'Sem pesquisas',
  lookupEmptyBody: 'Escreve uma palavra acima para ver frases no presente, passado, imperfeito e futuro.',
  tenseShort: { present: 'Presente', passe_compose: 'Passado', imparfait: 'Imperfeito', futur: 'Futuro' },
};

const DICTIONARIES: Record<SupportedLang, UiStrings> = {
  fr: FR,
  de: DE,
  es: ES,
  it: IT,
  pt: PT,
  en: EN,
};

export function uiStrings(code?: string | null): UiStrings {
  return DICTIONARIES[normalizeLang(code, 'fr')];
}
