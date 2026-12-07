<?php

declare(strict_types=1);

namespace App\Services\Learning;

/**
 * Curated visual cheat-cards and real-life verb/grammar focus tracks per learning language.
 */
final class VerbFocusCatalog
{
    /**
     * @return list<array{
     *   key: string,
     *   title_fr: string,
     *   subtitle_fr: string,
     *   level: string,
     *   icon: string,
     *   accent: string,
     *   rule_title_fr: string,
     *   rule_summary_fr: string,
     *   patterns: list<array{trigger: string, example: string, highlight: string}>,
     *   trap_fr: string,
     *   ai_focus_topic: string
     * }>
     */
    public static function tracksFor(string $language = 'fr'): array
    {
        return match (strtolower(trim($language))) {
            'de' => self::germanTracks(),
            'es' => self::spanishTracks(),
            'it' => self::italianTracks(),
            'pt' => self::portugueseTracks(),
            'en' => self::englishTracks(),
            default => self::frenchTracks(),
        };
    }

    /** @return list<array<string, mixed>> */
    public static function tracks(): array
    {
        return self::frenchTracks();
    }

    /** @return ?array<string, mixed> */
    public static function find(string $key, string $language = 'fr'): ?array
    {
        foreach (self::tracksFor($language) as $track) {
            if ($track['key'] === $key) {
                return $track;
            }
        }

        return null;
    }

    /** @return list<array<string, mixed>> */
    private static function frenchTracks(): array
    {
        return [
            [
                'key' => 'subjonctif',
                'title_fr' => 'Subjonctif au quotidien',
                'subtitle_fr' => 'Obligation, doute, souhait et concession',
                'level' => 'B1–B2',
                'icon' => 'sparkles-outline',
                'accent' => 'blue',
                'rule_title_fr' => 'Le réflexe « que + subjonctif »',
                'rule_summary_fr' => 'Dès qu’une phrase exprime un besoin, un doute, une émotion ou une concession, le verbe après « que » bascule au subjonctif.',
                'patterns' => [
                    ['trigger' => 'Il faut que…', 'example' => 'Il faut que tu finisses avant midi.', 'highlight' => 'finisses'],
                    ['trigger' => 'Bien que…', 'example' => 'Bien qu’il soit tard, il répond.', 'highlight' => 'soit'],
                    ['trigger' => 'Je doute que…', 'example' => 'Je doute qu’ils aient le temps.', 'highlight' => 'aient'],
                ],
                'trap_fr' => '« Après que » se construit en principe avec l’indicatif, alors que « avant que » exige toujours le subjonctif.',
                'ai_focus_topic' => 'subjonctif courant dans la vie réelle (il faut que, bien que, avant que, pour que, douter que)',
            ],
            [
                'key' => 'verbe pronominal',
                'title_fr' => 'Verbes pronominaux',
                'subtitle_fr' => 'Se débrouiller, se rendre compte, s’en sortir',
                'level' => 'B1–B2',
                'icon' => 'repeat-outline',
                'accent' => 'amber',
                'rule_title_fr' => 'Toujours avec « être » au passé composé',
                'rule_summary_fr' => 'Le pronom réfléchi change parfois complètement le sens du verbe. Au passé, le participe s’accorde uniquement si le COD est placé avant.',
                'patterns' => [
                    ['trigger' => 'se rendre compte', 'example' => 'Elle s’est rendu compte de l’erreur.', 'highlight' => 'rendu (invariable)'],
                    ['trigger' => 's’occuper de', 'example' => 'Je m’occupe de la réservation.', 'highlight' => 'm’occupe'],
                    ['trigger' => 's’en sortir', 'example' => 'Finalement, on s’en est bien sortis.', 'highlight' => 's’en est sortis'],
                ],
                'trap_fr' => 'Ne jamais écrire « elle s’est rendue compte » : « compte » est COD placé après le verbe, donc « rendu » reste invariable.',
                'ai_focus_topic' => 'verbes pronominaux du quotidien et accord du participe passé',
            ],
            [
                'key' => 'préposition',
                'title_fr' => 'Prépositions « à » ou « de »',
                'subtitle_fr' => 'Réussir à, se souvenir de, tenir à…',
                'level' => 'B1–B2',
                'icon' => 'git-branch-outline',
                'accent' => 'green',
                'rule_title_fr' => 'Le verbe impose sa préposition',
                'rule_summary_fr' => 'En français, la préposition devant un infinitif ou un nom ne se traduit pas mot à mot : elle fait bloc avec le verbe.',
                'patterns' => [
                    ['trigger' => 'Verbes avec « à »', 'example' => 'réussir à · tenir à · s’habituer à · hésiter à', 'highlight' => 'à'],
                    ['trigger' => 'Verbes avec « de »', 'example' => 'se souvenir de · décider de · oublier de · essayer de', 'highlight' => 'de'],
                    ['trigger' => 'Double forme', 'example' => 'décider de partir ≠ se décider à partir', 'highlight' => 'de / à'],
                ],
                'trap_fr' => 'On dit « se souvenir DE quelque chose », mais « se rappeler quelque chose » sans « de ».',
                'ai_focus_topic' => 'prépositions à et de après les verbes courants français',
            ],
            [
                'key' => 'conditionnel',
                'title_fr' => 'Conditionnel & hypothèses',
                'subtitle_fr' => 'Conseils, politesse et regrets au passé',
                'level' => 'B1–B2',
                'icon' => 'compass-outline',
                'accent' => 'blue',
                'rule_title_fr' => 'La règle d’or du « si »',
                'rule_summary_fr' => 'Jamais de conditionnel juste après « si » ! Le « si » porte l’imparfait ou le plus-que-parfait ; le conditionnel arrive dans la conséquence.',
                'patterns' => [
                    ['trigger' => 'Si + imparfait', 'example' => 'Si j’avais le temps, je viendrais.', 'highlight' => 'viendrais'],
                    ['trigger' => 'Si + plus-que-parfait', 'example' => 'Si j’avais su, j’aurais pris un parapluie.', 'highlight' => 'aurais pris'],
                    ['trigger' => 'Conseil naturel', 'example' => 'À ta place, je téléphonerais directement.', 'highlight' => 'téléphonerais'],
                ],
                'trap_fr' => 'Ne jamais dire « si j’aurais su » — toujours « si j’avais su, j’aurais… ».',
                'ai_focus_topic' => 'conditionnel présent et passé, hypothèses avec si, conseils et regrets',
            ],
            [
                'key' => 'temps',
                'title_fr' => 'Imparfait, Passé & Futur',
                'subtitle_fr' => 'Raconter une scène avec le bon temps',
                'level' => 'B1–B2',
                'icon' => 'time-outline',
                'accent' => 'amber',
                'rule_title_fr' => 'Décor continu vs déclic ponctuel',
                'rule_summary_fr' => 'L’imparfait pose le décor ou une action en cours ; le passé composé marque l’événement net qui coupe ou fait avancer l’histoire.',
                'patterns' => [
                    ['trigger' => 'Action en cours', 'example' => 'Pendant que je préparais le dîner, le téléphone a sonné.', 'highlight' => 'préparais'],
                    ['trigger' => 'Futur antérieur', 'example' => 'Dès que nous serons arrivés, nous t’écrirons.', 'highlight' => 'serons arrivés'],
                    ['trigger' => 'Habitude passée', 'example' => 'Avant, on prenait toujours le train de 8 heures.', 'highlight' => 'prenait'],
                ],
                'trap_fr' => 'Après « quand » ou « dès que » dans le futur, le français utilise le futur (ou futur antérieur), jamais le présent comme en anglais.',
                'ai_focus_topic' => 'imparfait vs passé composé, plus-que-parfait et futur antérieur après dès que / quand',
            ],
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function germanTracks(): array
    {
        return [
            [
                'key' => 'konjunktiv',
                'title_fr' => 'Konjunktiv II im Alltag',
                'subtitle_fr' => 'Höfliche Bitten, Ratschläge & Wünsche',
                'level' => 'B1–B2',
                'icon' => 'sparkles-outline',
                'accent' => 'blue',
                'rule_title_fr' => 'hätte, wäre, könnte & würde',
                'rule_summary_fr' => 'Im Alltag nutzt man für Wünsche, Ratschläge und höfliche Bitten direkte Konjunktiv-II-Formen (hätte, wäre, könnte) oder „würde + Infinitiv“.',
                'patterns' => [
                    ['trigger' => 'Wenn ich … hätte', 'example' => 'Wenn ich mehr Zeit hätte, würde ich öfter kochen.', 'highlight' => 'hätte'],
                    ['trigger' => 'An deiner Stelle…', 'example' => 'An deiner Stelle würde ich sofort anrufen.', 'highlight' => 'würde'],
                    ['trigger' => 'Höfliche Bitte', 'example' => 'Könnten Sie mir bitte kurz helfen?', 'highlight' => 'Könnten'],
                ],
                'trap_fr' => 'Bei „sein“, „haben“ und Modalverben klingt „wäre / hätte / könnte“ viel natürlicher als „würde sein / würde haben“.',
                'ai_focus_topic' => 'Konjunktiv II im Alltag (hätte, wäre, könnte, würde, höfliche Bitten und Ratschläge)',
            ],
            [
                'key' => 'trennbar',
                'title_fr' => 'Trennbare Verben',
                'subtitle_fr' => 'Anrufen, abfahren, ausschalten, vorhaben',
                'level' => 'B1–B2',
                'icon' => 'repeat-outline',
                'accent' => 'amber',
                'rule_title_fr' => 'Die Vorsilbe wandert ans Satzende',
                'rule_summary_fr' => 'Im Hauptsatz steht das konjugierte Verb auf Position 2 und die betonte Vorsilbe ganz am Ende. Bei „zu + Infinitiv“ schlüpft „zu“ dazwischen.',
                'patterns' => [
                    ['trigger' => 'Hauptsatz', 'example' => 'Ich rufe dich heute Abend an.', 'highlight' => 'rufe … an'],
                    ['trigger' => 'Mit „zu“', 'example' => 'Vergiss nicht, das Licht auszuschalten.', 'highlight' => 'auszuschalten'],
                    ['trigger' => 'Perfekt', 'example' => 'Der Zug ist pünktlich abgefahren.', 'highlight' => 'abgefahren'],
                ],
                'trap_fr' => 'Untrennbare Vorsilben (be-, ver-, er-, ent-, zer-) bleiben immer fest am Verb und bekommen kein „ge-“ im Perfekt.',
                'ai_focus_topic' => 'trennbare und untrennbare Verben im Alltag (Satzklammer, zu+Infinitiv, Perfekt)',
            ],
            [
                'key' => 'präposition',
                'title_fr' => 'Verben mit Präposition',
                'subtitle_fr' => 'Warten auf, sich freuen über/auf, erinnern an',
                'level' => 'B1–B2',
                'icon' => 'git-branch-outline',
                'accent' => 'green',
                'rule_title_fr' => 'Feste Kombinationen mit Kasus',
                'rule_summary_fr' => 'Viele deutsche Verben verlangen eine feste Präposition und einen bestimmten Fall (Akkusativ oder Dativ), der nicht wörtlich übersetzt wird.',
                'patterns' => [
                    ['trigger' => 'warten auf + Akk.', 'example' => 'Wir warten auf die Antwort.', 'highlight' => 'auf'],
                    ['trigger' => 'sich freuen auf / über', 'example' => 'Ich freue mich auf den Urlaub (Zukunft).', 'highlight' => 'auf / über'],
                    ['trigger' => 'sich erinnern an', 'example' => 'Erinnerst du dich an unseren ersten Tag?', 'highlight' => 'an'],
                ],
                'trap_fr' => '„sich freuen auf“ = Zukunft (Vorfreude), „sich freuen über“ = Gegenwart oder Vergangenheit.',
                'ai_focus_topic' => 'Verben mit festen Präpositionen im Deutschen (warten auf, denken an, sich freuen auf/über, teilnehmen an)',
            ],
            [
                'key' => 'perfekt',
                'title_fr' => 'Perfekt & Präteritum',
                'subtitle_fr' => 'Haben oder sein & starke Partizipien',
                'level' => 'B1–B2',
                'icon' => 'time-outline',
                'accent' => 'amber',
                'rule_title_fr' => 'Bewegung & Zustandswechsel mit „sein“',
                'rule_summary_fr' => 'Im gesprochenen Deutsch ist Perfekt Standard. Verben der Ortsveränderung, Zustandsänderung sowie „sein“ und „bleiben“ nehmen „sein“.',
                'patterns' => [
                    ['trigger' => 'Ortswechsel', 'example' => 'Wir sind zehn Kilometer gewandert.', 'highlight' => 'sind gewandert'],
                    ['trigger' => 'Starkes Verb', 'example' => 'Er hat den Bericht selbst geschrieben.', 'highlight' => 'geschrieben'],
                    ['trigger' => 'bleiben / werden', 'example' => 'Ich bin am Wochenende zu Hause geblieben.', 'highlight' => 'bin geblieben'],
                ],
                'trap_fr' => '„bleiben“ hat keine Bewegung, nimmt aber trotzdem immer „sein“: „ich bin geblieben“.',
                'ai_focus_topic' => 'Perfekt mit haben vs sein, starke Partizipien und Präteritum bei Modalverben/sein/haben',
            ],
            [
                'key' => 'passiv',
                'title_fr' => 'Modalverben & Passiv',
                'subtitle_fr' => 'Dürfen vs. müssen & Vorgangspassiv',
                'level' => 'B1–B2',
                'icon' => 'compass-outline',
                'accent' => 'blue',
                'rule_title_fr' => 'werden + Partizip II',
                'rule_summary_fr' => 'Das Vorgangspassiv betont die Handlung („wird geprüft“). Bei Modalverben steht das konjugierte Modalverb auf Position 2 und „… werden“ am Ende.',
                'patterns' => [
                    ['trigger' => 'Passiv Präsens', 'example' => 'Der Vertrag wird gerade geprüft.', 'highlight' => 'wird geprüft'],
                    ['trigger' => 'Verbot', 'example' => 'Hier darf man nicht parken.', 'highlight' => 'darf nicht'],
                    ['trigger' => 'Mit Modalverb', 'example' => 'Die App soll nächste Woche freigeschaltet werden.', 'highlight' => 'soll … werden'],
                ],
                'trap_fr' => '„must not“ heißt auf Deutsch immer „nicht dürfen“ — „nicht müssen“ bedeutet nur „es ist nicht nötig“.',
                'ai_focus_topic' => 'Vorgangspassiv mit werden und Modalverben (müssen, dürfen, sollen, können)',
            ],
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function spanishTracks(): array
    {
        return [
            ['key' => 'subjuntivo', 'title_fr' => 'Subjuntivo diario', 'subtitle_fr' => 'Deseos, dudas y consejos', 'level' => 'B1–B2', 'icon' => 'sparkles-outline', 'accent' => 'blue', 'rule_title_fr' => 'Cuando cambia el sujeto', 'rule_summary_fr' => 'Usa subjuntivo tras verbos de deseo, duda, emoción o recomendación con «que».', 'patterns' => [['trigger' => 'Espero que…', 'example' => 'Espero que tengas tiempo hoy.', 'highlight' => 'tengas'], ['trigger' => 'Es mejor que…', 'example' => 'Es mejor que salgamos temprano.', 'highlight' => 'salgamos'], ['trigger' => 'Aunque…', 'example' => 'Aunque llueva, iremos.', 'highlight' => 'llueva']], 'trap_fr' => 'Con «creo que» en afirmativo va indicativo; en negativo («no creo que») va subjuntivo.', 'ai_focus_topic' => 'presente de subjuntivo español en situaciones reales'],
            ['key' => 'ser-estar', 'title_fr' => 'Ser vs. Estar', 'subtitle_fr' => 'Identidad, estado y ubicación', 'level' => 'B1–B2', 'icon' => 'compass-outline', 'accent' => 'amber', 'rule_title_fr' => 'Esencia frente a estado', 'rule_summary_fr' => '«Ser» define rasgos y eventos; «estar» expresa ubicación física, estados y resultados.', 'patterns' => [['trigger' => 'Ubicación', 'example' => 'La reunión está en el tercer piso.', 'highlight' => 'está'], ['trigger' => 'Evento', 'example' => 'La cena es a las nueve.', 'highlight' => 'es'], ['trigger' => 'Cambio de sentido', 'example' => 'Es listo (inteligente) ≠ Está listo (preparado).', 'highlight' => 'listo']], 'trap_fr' => 'Para la ubicación de un evento (fiesta, concierto, reunión) se usa «ser», no «estar».', 'ai_focus_topic' => 'contraste real entre ser y estar en español B1-B2'],
            ['key' => 'pasado', 'title_fr' => 'Indefinido vs. Imperfecto', 'subtitle_fr' => 'Narrar escenas del pasado', 'level' => 'B1–B2', 'icon' => 'time-outline', 'accent' => 'green', 'rule_title_fr' => 'Escenario vs. acción puntual', 'rule_summary_fr' => 'El imperfecto describe el fondo o hábitos; el indefinido marca acciones cerradas.', 'patterns' => [['trigger' => 'Interrupción', 'example' => 'Mientras cenaba, sonó el teléfono.', 'highlight' => 'cenaba / sonó'], ['trigger' => 'Acción cerrada', 'example' => 'Ayer terminé el informe.', 'highlight' => 'terminé'], ['trigger' => 'Hábito', 'example' => 'Antes viajábamos mucho en tren.', 'highlight' => 'viajábamos']], 'trap_fr' => '«Sabía» (conocimiento continuo) ≠ «Supe» (me enteré en ese momento).', 'ai_focus_topic' => 'contraste pretérito indefinido e imperfecto en español'],
            ['key' => 'por-para', 'title_fr' => 'Por vs. Para', 'subtitle_fr' => 'Causa, destino y plazos', 'level' => 'B1–B2', 'icon' => 'git-branch-outline', 'accent' => 'blue', 'rule_title_fr' => 'Motivo vs. objetivo', 'rule_summary_fr' => '«Por» expresa causa, medio o duración; «para» marca finalidad, destinatario o fecha límite.', 'patterns' => [['trigger' => 'Plazo', 'example' => 'El proyecto es para el viernes.', 'highlight' => 'para'], ['trigger' => 'Causa', 'example' => 'Gracias por tu ayuda.', 'highlight' => 'por'], ['trigger' => 'Medio', 'example' => 'Te lo envío por correo.', 'highlight' => 'por']], 'trap_fr' => 'Con fechas límite siempre «para» («para mañana»), nunca «por».', 'ai_focus_topic' => 'usos reales de por y para en español B1-B2'],
            ['key' => 'pronominal', 'title_fr' => 'Verbos pronominales', 'subtitle_fr' => 'Quedarse, darse cuenta, acordarse', 'level' => 'B1–B2', 'icon' => 'repeat-outline', 'accent' => 'amber', 'rule_title_fr' => 'El pronombre cambia el matiz', 'rule_summary_fr' => 'Muchos verbos cotidianos cambian de significado al añadir «se».', 'patterns' => [['trigger' => 'darse cuenta de', 'example' => 'No me di cuenta del error.', 'highlight' => 'me di cuenta'], ['trigger' => 'acordarse de', 'example' => '¿Te acuerdas de aquel café?', 'highlight' => 'te acuerdas'], ['trigger' => 'quedarse', 'example' => 'Nos quedamos una noche más.', 'highlight' => 'nos quedamos']], 'trap_fr' => '«Acordarse DE algo» lleva «de», pero «recordar algo» va sin «de».', 'ai_focus_topic' => 'verbos pronominales frecuentes en español cotidiano'],
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function italianTracks(): array
    {
        return [
            ['key' => 'congiuntivo', 'title_fr' => 'Congiuntivo quotidiano', 'subtitle_fr' => 'Opinioni, dubbi e desideri', 'level' => 'B1–B2', 'icon' => 'sparkles-outline', 'accent' => 'blue', 'rule_title_fr' => 'Penso che + congiuntivo', 'rule_summary_fr' => 'Dopo verbi di opinione, dubbio o volontà si usa il congiuntivo.', 'patterns' => [['trigger' => 'Penso che…', 'example' => 'Penso che sia una buona idea.', 'highlight' => 'sia'], ['trigger' => 'Prima che…', 'example' => 'Chiamami prima che partano.', 'highlight' => 'partano'], ['trigger' => 'Nonostante…', 'example' => 'Nonostante piova, usciamo.', 'highlight' => 'piova']], 'trap_fr' => 'Con «secondo me» si usa l’indicativo, mentre con «credo che» il congiuntivo.', 'ai_focus_topic' => 'congiuntivo presente e passato italiano nella vita reale'],
            ['key' => 'pronominali', 'title_fr' => 'Verbi pronominali', 'subtitle_fr' => 'Farcela, andarsene, metterci', 'level' => 'B1–B2', 'icon' => 'repeat-outline', 'accent' => 'amber', 'rule_title_fr' => 'Espressioni naturali con ci / ne', 'rule_summary_fr' => 'I verbi pronominali rendono l’italiano spontaneo e idiomatico.', 'patterns' => [['trigger' => 'farcela', 'example' => 'Non preoccuparti, ce la faccio!', 'highlight' => 'ce la faccio'], ['trigger' => 'metterci', 'example' => 'Ci mettiamo venti minuti in treno.', 'highlight' => 'ci mettiamo'], ['trigger' => 'andarsene', 'example' => 'È tardi, me ne vado.', 'highlight' => 'me ne vado']], 'trap_fr' => 'In «farcela» al passato prossimo si accorda sempre al femminile: «ce l’ho fatta».', 'ai_focus_topic' => 'verbi pronominali italiani (farcela, andarsene, metterci, volerci)'],
            ['key' => 'preposizioni', 'title_fr' => 'Preposizioni verbali', 'subtitle_fr' => 'Riuscire a, decidere di, pensare a', 'level' => 'B1–B2', 'icon' => 'git-branch-outline', 'accent' => 'green', 'rule_title_fr' => 'Ogni verbo regge la sua preposizione', 'rule_summary_fr' => 'Davanti a un infinito, «a» o «di» dipendono dal verbo principale.', 'patterns' => [['trigger' => 'Con «a»', 'example' => 'riuscire a · abituarsi a · iniziare a', 'highlight' => 'a'], ['trigger' => 'Con «di»', 'example' => 'decidere di · cercare di · dimenticare di', 'highlight' => 'di'], ['trigger' => 'Senza', 'example' => 'preferisco restare · devo partire', 'highlight' => '—']], 'trap_fr' => 'Si dice «pensare DI fare qualcosa» (intenzione) ma «pensare A qualcuno».', 'ai_focus_topic' => 'preposizioni a e di con i verbi italiani'],
            ['key' => 'passato', 'title_fr' => 'Passato prossimo & Imperfetto', 'subtitle_fr' => 'Essere vs. avere e narrazione', 'level' => 'B1–B2', 'icon' => 'time-outline', 'accent' => 'amber', 'rule_title_fr' => 'Sfondo continuo vs. evento', 'rule_summary_fr' => 'L’imperfetto descrive il contesto; il passato prossimo segna l’azione compiuta.', 'patterns' => [['trigger' => 'Azione in corso', 'example' => 'Mentre cucinavo, è arrivato Marco.', 'highlight' => 'cucinavo'], ['trigger' => 'Con «essere»', 'example' => 'Siamo rimasti a Roma tre giorni.', 'highlight' => 'siamo rimasti'], ['trigger' => 'Abitudine', 'example' => 'Da piccolo andavo al mare.', 'highlight' => 'andavo']], 'trap_fr' => 'Con l’ausiliare «essere», il participio si accorda sempre con il soggetto.', 'ai_focus_topic' => 'passato prossimo vs imperfetto in italiano'],
            ['key' => 'condizionale', 'title_fr' => 'Condizionale & Ipotesi', 'subtitle_fr' => 'Consigli, cortesia e rimpianti', 'level' => 'B1–B2', 'icon' => 'compass-outline', 'accent' => 'blue', 'rule_title_fr' => 'Se + congiuntivo → condizionale', 'rule_summary_fr' => 'Mai il condizionale subito dopo «se» nel periodo ipotetico.', 'patterns' => [['trigger' => 'Cortesia', 'example' => 'Potresti inviarmi il file?', 'highlight' => 'Potresti'], ['trigger' => 'Ipotesi', 'example' => 'Se avessi tempo, verrei subito.', 'highlight' => 'verrei'], ['trigger' => 'Passato', 'example' => 'Avrei voluto dirtelo prima.', 'highlight' => 'Avrei voluto']], 'trap_fr' => 'Mai dire «se avrei tempo» — sempre «se avessi tempo».', 'ai_focus_topic' => 'condizionale presente e passato e periodo ipotetico italiano'],
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function portugueseTracks(): array
    {
        return [
            ['key' => 'conjuntivo', 'title_fr' => 'Conjuntivo no dia a dia', 'subtitle_fr' => 'Dúvida, desejo e futuro do conjuntivo', 'level' => 'B1–B2', 'icon' => 'sparkles-outline', 'accent' => 'blue', 'rule_title_fr' => 'Quando / Se + futuro do conjuntivo', 'rule_summary_fr' => 'Em português, ações futuras após «quando» ou «se» pedem o futuro do conjuntivo.', 'patterns' => [['trigger' => 'Quando…', 'example' => 'Quando chegares, avisa-me.', 'highlight' => 'chegares'], ['trigger' => 'Espero que…', 'example' => 'Espero que corra tudo bem.', 'highlight' => 'corra'], ['trigger' => 'Se…', 'example' => 'Se tiveres tempo, passamos lá.', 'highlight' => 'tiveres']], 'trap_fr' => 'Nunca uses o presente após «quando» no futuro: diz «quando fores», não «quando vais».', 'ai_focus_topic' => 'presente e futuro do conjuntivo em português real'],
            ['key' => 'preposicoes', 'title_fr' => 'Preposições com verbos', 'subtitle_fr' => 'Precisar de, gostar de, conseguir…', 'level' => 'B1–B2', 'icon' => 'git-branch-outline', 'accent' => 'green', 'rule_title_fr' => 'Regência verbal natural', 'rule_summary_fr' => 'Certos verbos exigem preposição fixa («de», «a», «em», «com»).', 'patterns' => [['trigger' => 'Com «de»', 'example' => 'precisar de · gostar de · lembrar-se de', 'highlight' => 'de'], ['trigger' => 'Com «em»', 'example' => 'pensar em · acreditar em · insistir em', 'highlight' => 'em'], ['trigger' => 'Com «a»', 'example' => 'habituar-se a · ajudar a · começar a', 'highlight' => 'a']], 'trap_fr' => 'Diz-se «lembrar-se DE algo», mas «recordar algo» sem preposição.', 'ai_focus_topic' => 'regência verbal e preposições em português B1-B2'],
            ['key' => 'pronominal', 'title_fr' => 'Verbos pronominais & clíticos', 'subtitle_fr' => 'Dar-se bem, aperceber-se, safar-se', 'level' => 'B1–B2', 'icon' => 'repeat-outline', 'accent' => 'amber', 'rule_title_fr' => 'Posição do pronome', 'rule_summary_fr' => 'Com negação, «que» ou advérbios («já», «nunca»), o pronome passa para antes do verbo.', 'patterns' => [['trigger' => 'Afirmativa', 'example' => 'Apercebi-me do erro a tempo.', 'highlight' => 'Apercebi-me'], ['trigger' => 'Negativa', 'example' => 'Não me lembrei da reunião.', 'highlight' => 'Não me lembrei'], ['trigger' => 'Com «já»', 'example' => 'Já te disse isso ontem.', 'highlight' => 'Já te disse']], 'trap_fr' => 'Após «não», «nunca», «já» ou «que», o pronome vem antes do verbo.', 'ai_focus_topic' => 'colocação pronominal e verbos pronominais em português'],
            ['key' => 'tempos', 'title_fr' => 'Perfeito vs. Imperfeito', 'subtitle_fr' => 'Contar histórias com precisão', 'level' => 'B1–B2', 'icon' => 'time-outline', 'accent' => 'amber', 'rule_title_fr' => 'Cenário vs. ação concluída', 'rule_summary_fr' => 'O imperfeito cria o fundo ou hábitos; o perfeito marca o facto pontual.', 'patterns' => [['trigger' => 'Interrupção', 'example' => 'Enquanto preparava o jantar, tocou a campainha.', 'highlight' => 'preparava'], ['trigger' => 'Concluído', 'example' => 'Ontem resolvi o problema.', 'highlight' => 'resolvi'], ['trigger' => 'Hábito', 'example' => 'Antigamente íamos de comboio.', 'highlight' => 'íamos']], 'trap_fr' => 'Em português europeu, «estar a + infinitivo» expressa a ação em curso.', 'ai_focus_topic' => 'pretérito perfeito vs imperfeito em português'],
            ['key' => 'condicional', 'title_fr' => 'Condicional & Hipóteses', 'subtitle_fr' => 'Conselhos, cortesia e hipóteses', 'level' => 'B1–B2', 'icon' => 'compass-outline', 'accent' => 'blue', 'rule_title_fr' => 'Se + imperfeito do conjuntivo', 'rule_summary_fr' => 'Usa o imperfeito do conjuntivo após «se» e o condicional (ou imperfeito) na consequência.', 'patterns' => [['trigger' => 'Hipótese', 'example' => 'Se soubesse, teria trazido guarda-chuva.', 'highlight' => 'soubesse'], ['trigger' => 'Cortesia', 'example' => 'Poderia enviar-me o documento?', 'highlight' => 'Poderia'], ['trigger' => 'Conselho', 'example' => 'No teu lugar, ligaria já.', 'highlight' => 'ligaria']], 'trap_fr' => 'Nunca uses condicional logo depois de «se».', 'ai_focus_topic' => 'condicional e frases hipotéticas com se em português'],
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function englishTracks(): array
    {
        return [
            ['key' => 'phrasal', 'title_fr' => 'Everyday Phrasal Verbs', 'subtitle_fr' => 'Figure out, put off, catch up, run into', 'level' => 'B1–B2', 'icon' => 'repeat-outline', 'accent' => 'amber', 'rule_title_fr' => 'Separable vs. inseparable', 'rule_summary_fr' => 'With a pronoun («it», «them»), separable phrasal verbs must split: «figure it out».', 'patterns' => [['trigger' => 'figure out', 'example' => 'Don’t worry, we’ll figure it out.', 'highlight' => 'figure it out'], ['trigger' => 'put off', 'example' => 'Stop putting off that call.', 'highlight' => 'putting off'], ['trigger' => 'look forward to', 'example' => 'I look forward to seeing you.', 'highlight' => 'seeing']], 'trap_fr' => 'Never say «figure out it» — pronouns always go in the middle.', 'ai_focus_topic' => 'natural B1-B2 English phrasal verbs in daily work and life'],
            ['key' => 'tenses', 'title_fr' => 'Present Perfect vs. Past', 'subtitle_fr' => 'Finished time vs. link to now', 'level' => 'B1–B2', 'icon' => 'time-outline', 'accent' => 'blue', 'rule_title_fr' => 'Past marker = Past Simple', 'rule_summary_fr' => 'Use Past Simple with finished time words («yesterday», «in 2023»); Present Perfect for experience or results now.', 'patterns' => [['trigger' => 'Finished time', 'example' => 'I sent the invoice yesterday.', 'highlight' => 'sent'], ['trigger' => 'Link to now', 'example' => 'Have you ever worked in Basel?', 'highlight' => 'Have you ever'], ['trigger' => 'Duration', 'example' => 'She has lived here for three years.', 'highlight' => 'has lived']], 'trap_fr' => 'Never pair Present Perfect with «yesterday» or «last week».', 'ai_focus_topic' => 'present perfect vs past simple in everyday English'],
            ['key' => 'conditionals', 'title_fr' => 'Conditionals & Wishes', 'subtitle_fr' => '2nd & 3rd conditionals in real talk', 'level' => 'B1–B2', 'icon' => 'compass-outline', 'accent' => 'blue', 'rule_title_fr' => 'No «would» inside the if-clause', 'rule_summary_fr' => 'Keep the past or past perfect after «if», and put «would» in the main clause.', 'patterns' => [['trigger' => '2nd conditional', 'example' => 'If I had more time, I would learn Italian.', 'highlight' => 'had / would'], ['trigger' => '3rd conditional', 'example' => 'If I had known, I would have brought an umbrella.', 'highlight' => 'had known'], ['trigger' => 'Advice', 'example' => 'If I were you, I’d call them directly.', 'highlight' => 'were']], 'trap_fr' => 'Avoid «If I would have known» — use «If I had known».', 'ai_focus_topic' => 'second and third conditionals and wishes in real English'],
            ['key' => 'prepositions', 'title_fr' => 'Verb + Preposition Pairs', 'subtitle_fr' => 'Depend on, insist on, apologize for', 'level' => 'B1–B2', 'icon' => 'git-branch-outline', 'accent' => 'green', 'rule_title_fr' => 'Preposition + -ing', 'rule_summary_fr' => 'After any preposition («for», «on», «about», «to» in «look forward to»), verbs take -ing.', 'patterns' => [['trigger' => 'depend on', 'example' => 'It depends on the weather.', 'highlight' => 'on'], ['trigger' => 'apologize for', 'example' => 'She apologized for being late.', 'highlight' => 'for being'], ['trigger' => 'succeed in', 'example' => 'They succeeded in closing the deal.', 'highlight' => 'in closing']], 'trap_fr' => 'Always «depend ON» (never «depend of»), and «interested IN».', 'ai_focus_topic' => 'tricky English verb prepositions and gerunds'],
            ['key' => 'modals', 'title_fr' => 'Modals & Polite Nuance', 'subtitle_fr' => 'Must have, should have, might', 'level' => 'B1–B2', 'icon' => 'sparkles-outline', 'accent' => 'amber', 'rule_title_fr' => 'Deduction & past regret', 'rule_summary_fr' => 'Use «must have» for strong deduction and «should have» for regret or missed advice.', 'patterns' => [['trigger' => 'Deduction', 'example' => 'He must have forgotten his keys.', 'highlight' => 'must have'], ['trigger' => 'Regret', 'example' => 'We should have left earlier.', 'highlight' => 'should have'], ['trigger' => 'Permission', 'example' => 'You don’t have to stay late.', 'highlight' => 'don’t have to']], 'trap_fr' => '«Must not» = forbidden; «don’t have to» = not necessary.', 'ai_focus_topic' => 'English modal verbs of deduction, regret, and obligation'],
        ];
    }
}
