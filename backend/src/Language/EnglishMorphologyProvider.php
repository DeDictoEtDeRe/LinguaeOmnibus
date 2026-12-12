<?php
declare(strict_types=1);

namespace LinguaeOmnibus\Language;

use InvalidArgumentException;

final class EnglishMorphologyProvider implements VerbMorphologyProvider, NounMorphologyProvider
{
    private const VERB_SOURCE = 'https://en.wiktionary.org/wiki/Appendix:English_verbs';
    private const NOUN_SOURCE = 'https://en.wiktionary.org/wiki/Appendix:English_nouns';

    public function conjugate(array $input): array
    {
        $lemma = MorphologyInput::requiredText($input, 'lemma');
        if (preg_match('/^[A-Za-z]+$/D', $lemma) !== 1) {
            throw new InvalidArgumentException('English verb lemmas must contain ASCII letters only.');
        }
        $verbClass = MorphologyInput::choice($input, 'verbClass', ['database', 'regular']);

        if ($verbClass === 'database') {
            $record = EnglishVerbRepository::connect()->findByLemma(strtolower($lemma));
            if ($record === null) {
                throw new InvalidArgumentException(
                    'No English verb record was found for this lemma; choose regular only when that class is known.'
                );
            }

            $principalParts = $record['forms'];
            $paradigmClass = $record['paradigmClass'];
            $transitivity = $record['transitivity'];
        } else {
            $spellingPattern = MorphologyInput::choice(
                $input,
                'spellingPattern',
                ['standard', 'double-final-consonant']
            );
            $transitivity = MorphologyInput::choice(
                $input,
                'transitivity',
                ['unknown', 'transitive', 'intransitive', 'both']
            );
            $principalParts = $this->regularPrincipalParts($lemma, $spellingPattern);
            $paradigmClass = 'regular';
        }

        if (!isset($principalParts['past_subjunctive'])) {
            $principalParts['past_subjunctive'] = [
                'surface' => $principalParts['past_simple']['surface'],
                'status' => 'generated',
                'source' => null,
            ];
        }

        $forms = [];
        $addForm = function (
            string $section,
            string $id,
            string $label,
            string $surface,
            array $features,
            string $ruleId,
            string $status = 'generated',
            ?array $components = null,
            ?array $sourceInfo = null
        ) use (&$forms): void {
            $source = $sourceInfo['url'] ?? self::VERB_SOURCE;
            $form = GeneratedForm::verb(
                $id,
                $label,
                $surface,
                $features,
                $ruleId,
                $source,
                $status,
                $components
            );
            $form['section'] = $section;
            if ($sourceInfo !== null) {
                $form['sourceTitle'] = $sourceInfo['title'];
                $form['sourceLicense'] = $sourceInfo['license'];
                $form['sourceLicenseUrl'] = $sourceInfo['licenseUrl'];
                $form['sourceAttribution'] = $sourceInfo['attribution'];
            }
            $forms[] = $form;
        };
        $addPart = function (
            string $section,
            string $id,
            string $label,
            string $partName,
            array $features,
            string $ruleId
        ) use (&$principalParts, $addForm): void {
            $part = $principalParts[$partName];
            $addForm(
                $section,
                $id,
                $label,
                $part['surface'],
                $features,
                $ruleId,
                $part['status'],
                null,
                $part['source']
            );
        };

        $base = $principalParts['base']['surface'];
        $thirdPerson = $principalParts['third_person_singular']['surface'];
        $past = $principalParts['past_simple']['surface'];
        $pastParticiple = $principalParts['past_participle']['surface'];
        $participle = $principalParts['present_participle']['surface'];
        $pastSubjunctive = $principalParts['past_subjunctive']['surface'];

        $addPart('Core Morphological Forms', 'core_base', 'Base / Plain Form', 'base', ['form' => 'base'], 'en.lexicon.base');
        $addPart(
            'Core Morphological Forms',
            'present_3sg',
            '3rd-Person Singular Present',
            'third_person_singular',
            ['tense' => 'present', 'mood' => 'indicative', 'person' => 'third', 'number' => 'singular'],
            'en.lexicon.third-person-singular'
        );
        $addPart(
            'Core Morphological Forms',
            'past_1sg',
            'Past Simple / Preterite',
            'past_simple',
            ['tense' => 'past', 'mood' => 'indicative'],
            'en.lexicon.past-simple'
        );
        $addPart(
            'Core Morphological Forms',
            'past_participle',
            'Past Participle',
            'past_participle',
            ['nonFinite' => 'past participle'],
            'en.lexicon.past-participle'
        );
        $addPart(
            'Core Morphological Forms',
            'present_participle',
            'Present Participle / Gerund',
            'present_participle',
            ['nonFinite' => 'present participle / gerund'],
            'en.lexicon.present-participle'
        );

        $addForm(
            'Indicative - Present',
            'present_simple_1sg',
            'Present Simple · I',
            'I ' . $base,
            ['tense' => 'present', 'mood' => 'indicative', 'person' => 'first', 'number' => 'singular'],
            'en.construction.present-simple',
            'generated',
            ['I', $base]
        );
        $addForm(
            'Indicative - Present',
            'present_simple_3sg',
            'Present Simple · he',
            'he ' . $thirdPerson,
            ['tense' => 'present', 'mood' => 'indicative', 'person' => 'third', 'number' => 'singular'],
            'en.construction.present-simple',
            'generated',
            ['he', $thirdPerson]
        );
        $addForm(
            'Indicative - Present',
            'present_continuous',
            'Present Continuous',
            'I am ' . $participle,
            ['tense' => 'present', 'aspect' => 'progressive', 'mood' => 'indicative'],
            'en.construction.be-present-participle',
            'generated',
            ['I', 'am', $participle]
        );
        $addForm(
            'Indicative - Present',
            'present_perfect',
            'Present Perfect',
            'I have ' . $pastParticiple,
            ['tense' => 'present', 'aspect' => 'perfect', 'mood' => 'indicative'],
            'en.construction.have-past-participle',
            'generated',
            ['I', 'have', $pastParticiple]
        );
        $addForm(
            'Indicative - Present',
            'present_perfect_continuous',
            'Present Perfect Continuous',
            'I have been ' . $participle,
            ['tense' => 'present', 'aspect' => 'perfect and progressive', 'mood' => 'indicative'],
            'en.construction.have-been-present-participle',
            'generated',
            ['I', 'have', 'been', $participle]
        );

        $addForm(
            'Indicative - Past',
            'past_simple',
            'Past Simple',
            'I ' . $past,
            ['tense' => 'past', 'mood' => 'indicative', 'person' => 'first', 'number' => 'singular'],
            'en.construction.past-simple',
            'generated',
            ['I', $past]
        );
        $addForm(
            'Indicative - Past',
            'past_continuous',
            'Past Continuous',
            'I was ' . $participle,
            ['tense' => 'past', 'aspect' => 'progressive', 'mood' => 'indicative'],
            'en.construction.was-present-participle',
            'generated',
            ['I', 'was', $participle]
        );
        $addForm(
            'Indicative - Past',
            'past_perfect',
            'Past Perfect',
            'I had ' . $pastParticiple,
            ['tense' => 'past', 'aspect' => 'perfect', 'mood' => 'indicative'],
            'en.construction.had-past-participle',
            'generated',
            ['I', 'had', $pastParticiple]
        );
        $addForm(
            'Indicative - Past',
            'past_perfect_continuous',
            'Past Perfect Continuous',
            'I had been ' . $participle,
            ['tense' => 'past', 'aspect' => 'perfect and progressive', 'mood' => 'indicative'],
            'en.construction.had-been-present-participle',
            'generated',
            ['I', 'had', 'been', $participle]
        );

        $addForm(
            'Indicative - Future',
            'future_simple',
            'Future Simple',
            'I will ' . $base,
            ['tense' => 'future', 'mood' => 'indicative'],
            'en.construction.will-base',
            'generated',
            ['I', 'will', $base]
        );
        $addForm(
            'Indicative - Future',
            'future_continuous',
            'Future Continuous',
            'I will be ' . $participle,
            ['tense' => 'future', 'aspect' => 'progressive', 'mood' => 'indicative'],
            'en.construction.will-be-present-participle',
            'generated',
            ['I', 'will', 'be', $participle]
        );
        $addForm(
            'Indicative - Future',
            'future_perfect',
            'Future Perfect',
            'I will have ' . $pastParticiple,
            ['tense' => 'future', 'aspect' => 'perfect', 'mood' => 'indicative'],
            'en.construction.will-have-past-participle',
            'generated',
            ['I', 'will', 'have', $pastParticiple]
        );
        $addForm(
            'Indicative - Future',
            'future_perfect_continuous',
            'Future Perfect Continuous',
            'I will have been ' . $participle,
            ['tense' => 'future', 'aspect' => 'perfect and progressive', 'mood' => 'indicative'],
            'en.construction.will-have-been-present-participle',
            'generated',
            ['I', 'will', 'have', 'been', $participle]
        );

        $addForm(
            'Moods, Conditional & Passive',
            'imperative',
            'Imperative',
            ucfirst($base) . '!',
            ['mood' => 'imperative', 'person' => 'second'],
            'en.construction.imperative-base',
            'generated',
            [$base]
        );
        $addForm(
            'Moods, Conditional & Passive',
            'present_subjunctive',
            'Present Subjunctive',
            'that he ' . $base,
            ['tense' => 'present', 'mood' => 'subjunctive', 'person' => 'third', 'number' => 'singular'],
            'en.construction.present-subjunctive-base',
            'generated',
            ['that', 'he', $base]
        );
        $pastSubjunctivePart = $principalParts['past_subjunctive'];
        $addForm(
            'Moods, Conditional & Passive',
            'past_subjunctive',
            'Past Subjunctive',
            'if I ' . $pastSubjunctive,
            ['tense' => 'past', 'mood' => 'subjunctive', 'usage' => 'irrealis conditional'],
            'en.construction.past-subjunctive',
            $pastSubjunctivePart['status'],
            ['if', 'I', $pastSubjunctive],
            $pastSubjunctivePart['source']
        );
        $addForm(
            'Moods, Conditional & Passive',
            'present_conditional',
            'Present Conditional',
            'I would ' . $base,
            ['mood' => 'conditional', 'temporalReference' => 'present'],
            'en.construction.would-base',
            'generated',
            ['I', 'would', $base]
        );
        $addForm(
            'Moods, Conditional & Passive',
            'continuous_conditional',
            'Continuous Conditional',
            'I would be ' . $participle,
            ['mood' => 'conditional', 'aspect' => 'progressive', 'temporalReference' => 'present'],
            'en.construction.would-be-present-participle',
            'generated',
            ['I', 'would', 'be', $participle]
        );
        $addForm(
            'Moods, Conditional & Passive',
            'perfect_conditional',
            'Perfect Conditional',
            'I would have ' . $pastParticiple,
            ['mood' => 'conditional', 'aspect' => 'perfect', 'temporalReference' => 'past'],
            'en.construction.would-have-past-participle',
            'generated',
            ['I', 'would', 'have', $pastParticiple]
        );
        $addForm(
            'Moods, Conditional & Passive',
            'perfect_continuous_conditional',
            'Perfect Continuous Conditional',
            'I would have been ' . $participle,
            ['mood' => 'conditional', 'aspect' => 'perfect and progressive', 'temporalReference' => 'past'],
            'en.construction.would-have-been-present-participle',
            'generated',
            ['I', 'would', 'have', 'been', $participle]
        );

        if (in_array($transitivity, ['transitive', 'both'], true)) {
            foreach ([
                ['present', 'is', 'Present Passive', ['tense' => 'present']],
                ['past', 'was', 'Past Passive', ['tense' => 'past']],
            ] as [$tense, $auxiliary, $label, $features]) {
                $addForm(
                    'Moods, Conditional & Passive',
                    'passive_' . $tense,
                    $label,
                    'it ' . $auxiliary . ' ' . $pastParticiple,
                    $features + [
                        'mood' => 'indicative',
                        'voice' => 'passive',
                        'person' => 'third',
                        'number' => 'singular',
                    ],
                    'en.construction.be-' . $tense . '-past-participle',
                    'generated',
                    ['it', $auxiliary, $pastParticiple]
                );
            }
        }

        $notes = [];
        if (!in_array($transitivity, ['transitive', 'both'], true)) {
            $notes[] = $transitivity === 'intransitive'
                ? 'Passive forms are omitted because this verb is marked intransitive.'
                : 'Passive forms are omitted because transitivity is unknown.';
        }

        return [
            'language' => 'en',
            'partOfSpeech' => 'verb',
            'lemma' => $lemma,
            'paradigmClass' => $paradigmClass,
            'generatorVersion' => 'en-constructions-2',
            'transitivity' => $transitivity,
            'bases' => [],
            'forms' => $forms,
            'notes' => $notes,
        ];
    }

    /**
     * @return array<string, array{surface: string, status: string, source: null}>
     */
    private function regularPrincipalParts(string $lemma, string $spellingPattern): array
    {
        $lower = strtolower($lemma);
        if ($spellingPattern === 'double-final-consonant') {
            if (preg_match('/[bcdfghjklmnpqrstvwxz]$/', $lower) !== 1) {
                throw new InvalidArgumentException('The doubling pattern requires a final consonant other than w, x, or y.');
            }
            $last = substr($lemma, -1);
            $past = $lemma . $last . 'ed';
            $participle = $lemma . $last . 'ing';
        } elseif (preg_match('/[^aeiou]y$/i', $lemma) === 1) {
            $past = substr($lemma, 0, -1) . 'ied';
            $participle = $lemma . 'ing';
        } elseif (str_ends_with($lower, 'e') && !str_ends_with($lower, 'ee')) {
            $past = $lemma . 'd';
            $participle = substr($lemma, 0, -1) . 'ing';
        } else {
            $past = $lemma . 'ed';
            $participle = $lemma . 'ing';
        }

        if (preg_match('/[^aeiou]y$/i', $lemma) === 1) {
            $thirdPerson = substr($lemma, 0, -1) . 'ies';
        } elseif (preg_match('/(?:s|x|z|ch|sh|o)$/i', $lemma) === 1) {
            $thirdPerson = $lemma . 'es';
        } else {
            $thirdPerson = $lemma . 's';
        }

        $part = static fn (string $surface): array => [
            'surface' => $surface,
            'status' => 'generated',
            'source' => null,
        ];

        return [
            'base' => $part($lemma),
            'third_person_singular' => $part($thirdPerson),
            'past_simple' => $part($past),
            'past_participle' => $part($past),
            'present_participle' => $part($participle),
        ];
    }

    public function inflect(array $input): array
    {
        $lemma = MorphologyInput::requiredText($input, 'lemma');
        if (preg_match('/^[A-Za-z]+$/D', $lemma) !== 1) {
            throw new InvalidArgumentException('English regular noun lemmas must contain ASCII letters only.');
        }
        $pluralClass = MorphologyInput::choice($input, 'pluralClass', ['s', 'es', 'consonant-y']);

        if ($pluralClass === 'consonant-y') {
            if (preg_match('/[^aeiou]y$/i', $lemma) !== 1) {
                throw new InvalidArgumentException('The consonant-y pattern requires a consonant before final y.');
            }
            $plural = substr($lemma, 0, -1) . 'ies';
        } elseif ($pluralClass === 'es') {
            $plural = $lemma . 'es';
        } else {
            $plural = $lemma . 's';
        }

        return [
            'language' => 'en',
            'partOfSpeech' => 'noun',
            'lemma' => $lemma,
            'generatorVersion' => 'en-noun-regular-1',
            'declension' => [
                'pattern' => 'plural-' . $pluralClass,
                'note' => 'This limited paradigm covers count nouns assigned to the selected regular spelling pattern; lexical and irregular plurals are not inferred.',
            ],
            'forms' => [
                GeneratedForm::noun(
                    'singular',
                    'Singular',
                    $lemma,
                    ['number' => 'singular'],
                    'en.noun.singular',
                    self::NOUN_SOURCE
                ),
                GeneratedForm::noun(
                    'plural',
                    'Plural',
                    $plural,
                    ['number' => 'plural'],
                    'en.noun.plural.' . $pluralClass,
                    self::NOUN_SOURCE
                ),
            ],
        ];
    }
}
