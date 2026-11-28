<?php

declare(strict_types=1);

namespace App\Services\Ai;

/**
 * Curated intermediate (B1–B2) real-life French starter deck.
 * Ensures the app is immediately usable offline or before an AI key is configured.
 */
final class FallbackFrenchDeck
{
    /**
     * @return list<array{word: string, part_of_speech: string, level: string, definition_fr: string, example_sentence_fr: string, usage_note_fr: string}>
     */
    public static function dailyWords(): array
    {
        return [
            [
                'word' => 'se débrouiller',
                'part_of_speech' => 'verbe pronominal',
                'level' => 'B1',
                'definition_fr' => 'Réussir à trouver une solution seul, malgré une difficulté ou un imprévu.',
                'example_sentence_fr' => 'Ne t’inquiète pas pour moi, je vais me débrouiller pour rentrer à la maison.',
                'usage_note_fr' => 'Très fréquent à l’oral. On l’emploie aussi pour un niveau de langue : « Je me débrouille en français ».',
            ],
            [
                'word' => 'avoir beau',
                'part_of_speech' => 'locution verbale',
                'level' => 'B2',
                'definition_fr' => 'Faire un effort inutile qui ne change pas le résultat attendu.',
                'example_sentence_fr' => 'J’ai beau relire ce contrat, je ne comprends toujours pas cette clause.',
                'usage_note_fr' => 'Toujours suivi de l’infinitif. « Beau » reste invariable, même au féminin ou au pluriel.',
            ],
            [
                'word' => 'se rendre compte',
                'part_of_speech' => 'locution verbale',
                'level' => 'B1',
                'definition_fr' => 'Prendre conscience de quelque chose, souvent soudainement.',
                'example_sentence_fr' => 'En arrivant à la gare, je me suis rendu compte que j’avais oublié mon portefeuille.',
                'usage_note_fr' => 'Attention au participe passé : « rendu » reste invariable (« elle s’est rendu compte »).',
            ],
            [
                'word' => 'tenir compte de',
                'part_of_speech' => 'locution verbale',
                'level' => 'B2',
                'definition_fr' => 'Prendre un élément en considération avant de décider ou d’agir.',
                'example_sentence_fr' => 'Il faut tenir compte du trafic avant de fixer l’heure du rendez-vous.',
                'usage_note_fr' => 'Courant au travail et dans la vie quotidienne. On dit aussi « prendre en compte ».',
            ],
            [
                'word' => 's’en sortir',
                'part_of_speech' => 'verbe pronominal',
                'level' => 'B1',
                'definition_fr' => 'Réussir à surmonter une situation compliquée ou stressante.',
                'example_sentence_fr' => 'Avec tous ces dossiers cette semaine, tu arrives à t’en sortir ?',
                'usage_note_fr' => 'Le pronom « en » est indispensable : « je m’en sors », « on s’en est sortis ».',
            ],
            [
                'word' => 'remettre à plus tard',
                'part_of_speech' => 'locution verbale',
                'level' => 'B1',
                'definition_fr' => 'Reporter une tâche ou une décision à un autre moment.',
                'example_sentence_fr' => 'On ne peut plus remettre cette discussion à plus tard, il faut trancher aujourd’hui.',
                'usage_note_fr' => 'On utilise aussi « reporter » dans un registre un peu plus formel.',
            ],
            [
                'word' => 'faire exprès',
                'part_of_speech' => 'locution verbale',
                'level' => 'B1',
                'definition_fr' => 'Agir volontairement, avec l’intention précise de provoquer un effet.',
                'example_sentence_fr' => 'Excuse-moi, je n’ai vraiment pas fait exprès de renverser ton café.',
                'usage_note_fr' => 'Souvent employé à la forme négative pour s’excuser dans la vie de tous les jours.',
            ],
        ];
    }

    /**
     * @return list<array{sentence_with_blank: string, full_sentence: string, sentence_en: string, missing_word: string, options: list<string>, verb_infinitive: ?string, category: string, difficulty: string, explanation_fr: string}>
     */
    public static function exercises(): array
    {
        return [
            [
                'sentence_with_blank' => 'Il faut absolument que tu ___ ce dossier avant midi.',
                'full_sentence' => 'Il faut absolument que tu finisses ce dossier avant midi.',
                'sentence_en' => 'You absolutely have to finish this file before noon.',
                'missing_word' => 'finisses',
                'options' => ['finisses', 'finis', 'finiras'],
                'verb_infinitive' => 'finir',
                'category' => 'subjonctif',
                'difficulty' => 'B1',
                'explanation_fr' => 'Après « il faut que », on utilise toujours le subjonctif présent : « que tu finisses ».',
            ],
            [
                'sentence_with_blank' => 'En arrivant au bureau, elle s’est ___ compte qu’elle avait oublié son badge.',
                'full_sentence' => 'En arrivant au bureau, elle s’est rendu compte qu’elle avait oublié son badge.',
                'sentence_en' => 'When she got to the office, she realized she had forgotten her badge.',
                'missing_word' => 'rendu',
                'options' => ['rendu', 'rendue', 'rendus'],
                'verb_infinitive' => 'se rendre compte',
                'category' => 'verbe pronominal',
                'difficulty' => 'B2',
                'explanation_fr' => 'Dans « se rendre compte », le COD « compte » est placé après le verbe : « rendu » reste donc invariable.',
            ],
            [
                'sentence_with_blank' => 'J’ai réussi ___ convaincre toute l’équipe de décaler la réunion.',
                'full_sentence' => 'J’ai réussi à convaincre toute l’équipe de décaler la réunion.',
                'sentence_en' => 'I managed to convince the whole team to move the meeting.',
                'missing_word' => 'à',
                'options' => ['à', 'de', 'pour'],
                'verb_infinitive' => 'réussir à',
                'category' => 'préposition',
                'difficulty' => 'B1',
                'explanation_fr' => 'Le verbe « réussir » se construit toujours avec la préposition « à » devant un infinitif : réussir à faire quelque chose.',
            ],
            [
                'sentence_with_blank' => 'Si j’avais su qu’il pleuvrait, j’___ pris un parapluie.',
                'full_sentence' => 'Si j’avais su qu’il pleuvrait, j’aurais pris un parapluie.',
                'sentence_en' => 'If I had known it was going to rain, I would have taken an umbrella.',
                'missing_word' => 'aurais',
                'options' => ['aurais', 'avais', 'aurai'],
                'verb_infinitive' => 'prendre',
                'category' => 'conditionnel',
                'difficulty' => 'B2',
                'explanation_fr' => 'Avec « si + plus-que-parfait », la conséquence au passé s’exprime au conditionnel passé : « j’aurais pris ».',
            ],
            [
                'sentence_with_blank' => 'Tu te souviens ___ la dernière fois qu’on a dîné dans ce quartier ?',
                'full_sentence' => 'Tu te souviens de la dernière fois qu’on a dîné dans ce quartier ?',
                'sentence_en' => 'Do you remember the last time we had dinner in this neighborhood?',
                'missing_word' => 'de',
                'options' => ['de', 'à', 'sur'],
                'verb_infinitive' => 'se souvenir de',
                'category' => 'préposition',
                'difficulty' => 'B1',
                'explanation_fr' => 'On dit « se souvenir de quelque chose » (alors qu’on dit « se rappeler quelque chose » sans préposition).',
            ],
            [
                'sentence_with_blank' => 'Bien qu’il ___ très tard, il a tenu à répondre à tous ses messages.',
                'full_sentence' => 'Bien qu’il soit très tard, il a tenu à répondre à tous ses messages.',
                'sentence_en' => 'Even though it was very late, he insisted on replying to all his messages.',
                'missing_word' => 'soit',
                'options' => ['soit', 'est', 'était'],
                'verb_infinitive' => 'être',
                'category' => 'subjonctif',
                'difficulty' => 'B2',
                'explanation_fr' => 'La conjonction « bien que » exige le subjonctif : « bien qu’il soit ».',
            ],
            [
                'sentence_with_blank' => 'On a ___ attendre vingt minutes, le train n’est jamais arrivé.',
                'full_sentence' => 'On a beau attendre vingt minutes, le train n’est jamais arrivé.',
                'sentence_en' => 'Even though we waited twenty minutes, the train never arrived.',
                'missing_word' => 'beau',
                'options' => ['beau', 'bien', 'bon'],
                'verb_infinitive' => 'avoir beau',
                'category' => 'expression',
                'difficulty' => 'B2',
                'explanation_fr' => '« Avoir beau + infinitif » exprime un effort inutile qui ne produit pas le résultat voulu.',
            ],
            [
                'sentence_with_blank' => 'Avant de signer, assure-toi que toutes les dates ___ exactes.',
                'full_sentence' => 'Avant de signer, assure-toi que toutes les dates soient exactes.',
                'sentence_en' => 'Before signing, make sure that all the dates are accurate.',
                'missing_word' => 'soient',
                'options' => ['soient', 'sont', 'seront'],
                'verb_infinitive' => 'être',
                'category' => 'subjonctif',
                'difficulty' => 'B2',
                'explanation_fr' => 'À l’impératif, « assure-toi que » introduit une exigence à vérifier et s’emploie couramment avec le subjonctif : « soient ».',
            ],
            [
                'sentence_with_blank' => 'Pendant que je ___ le dîner, le téléphone n’a pas arrêté de sonner.',
                'full_sentence' => 'Pendant que je préparais le dîner, le téléphone n’a pas arrêté de sonner.',
                'sentence_en' => 'While I was making dinner, the phone wouldn’t stop ringing.',
                'missing_word' => 'préparais',
                'options' => ['préparais', 'préparai', 'ai préparé'],
                'verb_infinitive' => 'préparer',
                'category' => 'temps',
                'difficulty' => 'B1',
                'explanation_fr' => 'Une action en cours interrompue par un événement ponctuel se met à l’imparfait : « pendant que je préparais ».',
            ],
            [
                'sentence_with_blank' => 'Il m’a demandé de m’___ de la réservation pour vendredi soir.',
                'full_sentence' => 'Il m’a demandé de m’occuper de la réservation pour vendredi soir.',
                'sentence_en' => 'He asked me to take care of the reservation for Friday evening.',
                'missing_word' => 'occuper',
                'options' => ['occuper', 'inquiéter', 'intéresser'],
                'verb_infinitive' => 's’occuper de',
                'category' => 'verbe pronominal',
                'difficulty' => 'B1',
                'explanation_fr' => '« S’occuper de quelque chose » signifie prendre en charge une tâche concrète, ici la réservation.',
            ],
            [
                'sentence_with_blank' => 'Je doute vraiment qu’ils ___ le temps de tout livrer cette semaine.',
                'full_sentence' => 'Je doute vraiment qu’ils aient le temps de tout livrer cette semaine.',
                'sentence_en' => 'I really doubt they have time to deliver everything this week.',
                'missing_word' => 'aient',
                'options' => ['aient', 'ont', 'auront'],
                'verb_infinitive' => 'avoir',
                'category' => 'subjonctif',
                'difficulty' => 'B1',
                'explanation_fr' => 'Le verbe « douter que » exprime l’incertitude et demande le subjonctif présent : « qu’ils aient ».',
            ],
            [
                'sentence_with_blank' => 'À ta place, je ___ directement au service client plutôt que d’attendre.',
                'full_sentence' => 'À ta place, je téléphonerais directement au service client plutôt que d’attendre.',
                'sentence_en' => 'If I were you, I would call customer service directly instead of waiting.',
                'missing_word' => 'téléphonerais',
                'options' => ['téléphonerais', 'téléphonerai', 'téléphonais'],
                'verb_infinitive' => 'téléphoner',
                'category' => 'conditionnel',
                'difficulty' => 'B1',
                'explanation_fr' => 'Pour donner un conseil avec « à ta place », on utilise le conditionnel présent : « je téléphonerais ».',
            ],
            [
                'sentence_with_blank' => 'Elle tient absolument ___ ce que tout le monde participe à la décision.',
                'full_sentence' => 'Elle tient absolument à ce que tout le monde participe à la décision.',
                'sentence_en' => 'She really wants everyone to take part in the decision.',
                'missing_word' => 'à',
                'options' => ['à', 'de', 'pour'],
                'verb_infinitive' => 'tenir à',
                'category' => 'préposition',
                'difficulty' => 'B2',
                'explanation_fr' => 'On dit « tenir à ce que + subjonctif » pour exprimer qu’une chose nous importe beaucoup.',
            ],
            [
                'sentence_with_blank' => 'Dès que nous ___ arrivés à l’hôtel, nous t’enverrons un message.',
                'full_sentence' => 'Dès que nous serons arrivés à l’hôtel, nous t’enverrons un message.',
                'sentence_en' => 'As soon as we arrive at the hotel, we’ll send you a message.',
                'missing_word' => 'serons',
                'options' => ['serons', 'sommes', 'serions'],
                'verb_infinitive' => 'arriver',
                'category' => 'temps',
                'difficulty' => 'B2',
                'explanation_fr' => 'Après « dès que » dans le futur, l’action achevée en premier prend le futur antérieur : « nous serons arrivés ».',
            ],
        ];
    }
}
