<?php
declare(strict_types=1);

namespace LinguaeOmnibus\Language;

use InvalidArgumentException;

final class EnglishMorphologyProvider implements VerbMorphologyProvider, NounMorphologyProvider, AdjectiveMorphologyProvider, ConjunctionMorphologyProvider, PrepositionMorphologyProvider, AdverbMorphologyProvider, PronounMorphologyProvider, DeterminerMorphologyProvider, NumeralMorphologyProvider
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

    


    public function inflectAdjective(array $input): array
    {
        $lemma = MorphologyInput::requiredText($input, 'lemma');
        if (preg_match('/^[A-Za-z]+$/D', $lemma) !== 1) {
            throw new InvalidArgumentException('English adjective lemmas must contain ASCII letters only.');
        }
        $lower = strtolower($lemma);
        // Irregular forms
        $irregular = [
            'good' => ['better', 'best'],
            'bad' => ['worse', 'worst'],
            'far' => ['farther', 'farthest'],
            'little' => ['less', 'least'],
            'many' => ['more', 'most'],
            'much' => ['more', 'most'],
        ];
        if (isset($irregular[$lower])) {
            $comparative = $irregular[$lower][0];
            $superlative = $irregular[$lower][1];
        } elseif (str_ends_with($lower, 'y') && preg_match('/[^aeiou]y$/i', $lower) === 1) {
            $comparative = substr($lemma, 0, -1) . 'ier';
            $superlative = substr($lemma, 0, -1) . 'iest';
        } elseif (str_ends_with($lower, 'e')) {
            $comparative = $lemma . 'r';
            $superlative = 'most ' . $lemma;
        } else {
            $comparative = $lemma . 'r';
            $superlative = 'most ' . $lemma;
        }
        $source = 'https://en.wiktionary.org/wiki/English_adjectives';
        return [
            'language' => 'en',
            'partOfSpeech' => 'adjective',
            'lemma' => $lemma,
            'paradigmClass' => 'english-comparative',
            'generatorVersion' => 'en-adj-1',
            'forms' => [
                ['id' => 'base', 'label' => 'Base form', 'surface' => $lemma, 'features' => ['degree' => 'positive'], 'status' => 'generated', 'ruleId' => 'en.adj.base', 'source' => $source],
                ['id' => 'comparative', 'label' => 'Comparative', 'surface' => $comparative, 'features' => ['degree' => 'comparative'], 'status' => 'generated', 'ruleId' => 'en.adj.comparative', 'source' => $source],
                ['id' => 'superlative', 'label' => 'Superlative', 'surface' => $superlative, 'features' => ['degree' => 'superlative'], 'status' => 'generated', 'ruleId' => 'en.adj.superlative', 'source' => $source],
            ],
        ];
    }


    public function inflectConjunction(array $input): array
    {
        $lemma = MorphologyInput::requiredText($input, 'lemma');
        $type = MorphologyInput::choice($input, 'conjunctionType', ['coordinating', 'subordinating', 'correlative']);
        $source = 'https://en.wiktionary.org/wiki/Category:English_conjunctions';
        $coordinating = ['and','but','or','nor','for','yet','so'];
        $subordinating = ['because','although','when','while','if','unless','since','after','before','until','so that','in order that'];
        $correlative = ['both...and','not only...but also','either...or','neither...nor','whether...or','if...then'];
        $meaning = null;
        if ($type === 'coordinating' && in_array($lemma, $coordinating, true)) $meaning = $lemma;
        elseif ($type === 'subordinating' && in_array($lemma, $subordinating, true)) $meaning = $lemma;
        else throw new \InvalidArgumentException("The conjunction '{$lemma}' is not in the supported {$type} list.");
        return ['language'=>'en','partOfSpeech'=>'conjunction','lemma'=>$lemma,'paradigmClass'=>$type,'generatorVersion'=>'en-conj-1','forms'=>[['id'=>'base','label'=>'Base form','surface'=>$lemma,'features'=>['type'=>$type],'status'=>'attested','ruleId'=>'en.conj.'.$type,'source'=>$source]],'englishMeanings'=>[$meaning]];
    }

    public function inflectPreposition(array $input): array
    {
        $lemma = MorphologyInput::requiredText($input, 'lemma');
        $type = MorphologyInput::choice($input, 'prepositionType', ['simple','complex','verb-preposition']);
        $source = 'https://en.wiktionary.org/wiki/Category:English_prepositions';
        $forms = [['id'=>'base','label'=>'Preposition','surface'=>$lemma,'features'=>['type'=>$type],'status'=>'attested','ruleId'=>'en.prep.'.$type,'source'=>$source]];
        return ['language'=>'en','partOfSpeech'=>'preposition','lemma'=>$lemma,'paradigmClass'=>$type,'generatorVersion'=>'en-prep-1','forms'=>$forms,'notes'=>['English prepositions are invariable; compound prepositions (e.g. because of, in spite of) behave as single units.']];
    }

    public function inflectAdverb(array $input): array
    {
        $lemma = MorphologyInput::requiredText($input, 'lemma');
        $type = MorphologyInput::choice($input, 'adverbType', ['manner','degree','frequency','time','place','certainty']);
        $source = 'https://en.wiktionary.org/wiki/Category:English_adverbs';
        // Adverbs in English are generally uninflected
        $forms = [
            ['id'=>'base','label'=>'Adverb','surface'=>$lemma,'features'=>['role'=>'adverb','type'=>$type],'status'=>'attested','ruleId'=>'en.adv.base','source'=>$source],
            ['id'=>'comparative','label'=>'Comparative','surface'=>'more ' . $lemma,'features'=>['degree'=>'comparative'],'status'=>'generated','ruleId'=>'en.adv.comparative','source'=>$source],
            ['id'=>'superlative','label'=>'Superlative','surface'=>'most ' . $lemma,'features'=>['degree'=>'superlative'],'status'=>'generated','ruleId'=>'en.adv.superlative','source'=>$source],
        ];
        return ['language'=>'en','partOfSpeech'=>'adverb','lemma'=>$lemma,'paradigmClass'=>$type,'generatorVersion'=>'en-adv-1','forms'=>$forms];
    }

    public function inflectPronoun(array $input): array
    {
        $person = MorphologyInput::choice($input, 'person', ['first','second','third']);
        $number = MorphologyInput::choice($input, 'number', ['singular','plural']);
        $type = MorphologyInput::choice($input, 'pronounType', ['personal','possessive','reflexive','demonstrative','interrogative','relative']);
        $source = 'https://en.wiktionary.org/wiki/Category:English_pronouns';
        $personal = [
            'first' => ['singular'=>'I','plural'=>'we'],
            'second' => ['singular'=>'you','plural'=>'you'],
            'third' => ['singular'=>'he / she / it','plural'=>'they'],
        ];
        $possessive = [
            'first' => ['singular'=>'my / mine','plural'=>'our / ours'],
            'second' => ['singular'=>'your / yours','plural'=>'your / yours'],
            'third' => ['singular'=>'his / her / its','plural'=>'their / theirs'],
        ];
        $surface = $type === 'possessive' ? $possessive[$person][$number] : $personal[$person][$number];
        $forms = [['id'=>'prn_' . $type . '_' . $person . '_' . $number,'label'=>ucfirst($person) . ' person ' . $number . ' ' . $type,'surface'=>$surface,'features'=>['person'=>$person,'number'=>$number,'type'=>$type],'status'=>'attested','ruleId'=>'en.pron.' . $type,'source'=>$source]];
        return ['language'=>'en','partOfSpeech'=>'pronoun','lemma'=>$person . ' ' . $number . ' ' . $type,'paradigmClass'=>$type,'generatorVersion'=>'en-pron-1','forms'=>$forms];
    }

    public function inflectDeterminer(array $input): array
    {
        $type = MorphologyInput::choice($input, 'determinerType', ['definite','indefinite','quantifier','demonstrative','possessive','superlative']);
        $number = MorphologyInput::choice($input, 'number', ['singular','plural']);
        $source = 'https://en.wiktionary.org/wiki/Category:English_determiners';
        $values = [
            'definite' => $number === 'singular' ? 'the' : 'the',
            'indefinite' => $number === 'singular' ? 'a / an' : '',
            'quantifier' => 'some / any / many / few / several',
            'demonstrative' => $number === 'singular' ? 'this / that' : 'these / those',
            'possessive' => 'my / your / his / her / its / our / their / your',
            'superlative' => 'the',
        ];
        $forms = [['id'=>'det_' . $type . '_' . $number,'label'=>ucfirst($type) . ' ' . $number,'surface'=>$values[$type] ?? '', 'features'=>['type'=>$type,'number'=>$number],'status'=>'attested','ruleId'=>'en.det.' . $type,'source'=>$source]];
        return ['language'=>'en','partOfSpeech'=>'determiner','lemma'=>$type,'paradigmClass'=>$type,'generatorVersion'=>'en-det-1','forms'=>$forms];
    }

    public function inflectNumeral(array $input): array
    {
        $value = (int) MorphologyInput::requiredText($input, 'value');
        $type = MorphologyInput::choice($input, 'numeralType', ['cardinal','ordinal']);
        $source = 'https://en.wiktionary.org/wiki/Category:English_numerals';
        $cardinals = ['zero','one','two','three','four','five','six','seven','eight','nine','ten','eleven','twelve','thirteen','fourteen','fifteen','sixteen','seventeen','eighteen','nineteen','twenty'];
        $ordinals = ['first','second','third','fourth','fifth','sixth','seventh','eighth','ninth','tenth','eleventh','twelfth','thirteenth','fourteenth','fifteenth','sixteenth','seventeenth','eighteenth','nineteenth','twentieth'];
        $list = $type === 'cardinal' ? $cardinals : $ordinals;
        // Ordinals are 1-based (1→first, 2→second…); cardinals are 0-based.
        $index = $type === 'ordinal' ? $value - 1 : $value;
        $surface = $index >= 0 && $index < count($list) ? $list[$index] : (string)$value;
        $forms = [['id'=>'num_' . $type . '_' . $value,'label'=>ucfirst($type) . ' ' . $value,'surface'=>$surface,'features'=>['value'=>$value,'type'=>$type],'status'=>'attested','ruleId'=>'en.num.' . $type,'source'=>$source]];
        return ['language'=>'en','partOfSpeech'=>'numeral','lemma'=>(string)$value,'paradigmClass'=>$type,'generatorVersion'=>'en-num-1','forms'=>$forms];
    }
}
