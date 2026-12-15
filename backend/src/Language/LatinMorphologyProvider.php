<?php
declare(strict_types=1);

namespace LinguaeOmnibus\Language;

use InvalidArgumentException;

final class LatinMorphologyProvider implements VerbMorphologyProvider, NounMorphologyProvider, AdjectiveMorphologyProvider, ConjunctionMorphologyProvider, PrepositionMorphologyProvider, AdverbMorphologyProvider, PronounMorphologyProvider, DeterminerMorphologyProvider, NumeralMorphologyProvider
{
    private const VERB_SOURCE = 'https://en.wiktionary.org/wiki/Appendix:Latin_first_conjugation';
    private const SIGMATIC_FUTURE_SOURCE = 'https://en.wiktionary.org/wiki/amasso#Latin';
    private const SIGMATIC_AORIST_SOURCE = 'https://en.wiktionary.org/wiki/amassit#Latin';
    private const NOUN_SOURCE = 'https://en.wiktionary.org/wiki/Appendix:Latin_first_declension';

    public function conjugate(array $input): array
    {
        $lemma = MorphologyInput::requiredText($input, 'lemma');
        MorphologyInput::choice($input, 'conjugation', ['first']);
        if (preg_match('/^\p{L}+$/u', $lemma) !== 1) {
            throw new InvalidArgumentException('Latin first-conjugation lemmas must be a single word.');
        }

        if (str_ends_with($lemma, 'ō')) {
            $root = substr($lemma, 0, -strlen('ō'));
        } elseif (str_ends_with(strtolower($lemma), 'o')) {
            $root = substr($lemma, 0, -1);
        } else {
            throw new InvalidArgumentException('Enter the first-person singular present form of a first-conjugation verb, ending in -o or -ō.');
        }
        if ($root === '') {
            throw new InvalidArgumentException('The Latin verb stem cannot be empty.');
        }

        $persons = [
            ['1sg', '1st person singular', 'first', 'singular'],
            ['2sg', '2nd person singular', 'second', 'singular'],
            ['3sg', '3rd person singular', 'third', 'singular'],
            ['1pl', '1st person plural', 'first', 'plural'],
            ['2pl', '2nd person plural', 'second', 'plural'],
            ['3pl', '3rd person plural', 'third', 'plural'],
        ];

        $forms = [];
        $addForm = function (
            string $section,
            string $id,
            string $label,
            string $surface,
            array $features,
            string $ruleId,
            string $requirement = 'mandatory',
            ?array $components = null,
            ?string $note = null,
            ?string $variantOf = null,
            ?string $formSource = null,
            string $status = 'generated'
        ) use (&$forms): void {
            $forms[] = GeneratedForm::verb(
                $id,
                $label,
                $surface,
                $features,
                $ruleId,
                $formSource ?? self::VERB_SOURCE,
                $status,
                $components,
                $section,
                $requirement,
                $variantOf,
                $note
            );
        };
        $addFiniteSeries = function (
            string $idPrefix,
            string $section,
            string $mood,
            string $tense,
            string $time,
            string $aspect,
            string $voice,
            array $endings,
            string $note
        ) use ($persons, $root, $addForm): void {
            foreach ($persons as $index => [$personId, $personLabel, $person, $number]) {
                $surface = $root . $endings[$index];
                $addForm(
                    $section,
                    $idPrefix . '_' . $personId,
                    $mood . ' · ' . $tense . ' · ' . $voice . ' · ' . $personLabel,
                    $surface,
                    [
                        'category' => 'finite',
                        'mood' => $mood,
                        'tense' => $tense,
                        'time' => $time,
                        'aspect' => $aspect,
                        'voice' => $voice,
                        'person' => $person,
                        'number' => $number,
                    ],
                    'la.verb.first-conjugation.' . strtolower(str_replace(' ', '-', $mood)) . '.' . $idPrefix,
                    'mandatory',
                    null,
                    $note
                );
            }
        };

        $deponentActiveNote = 'In deponent verbs, this active-form slot is absent; the corresponding passive-form morphology carries active or reflexive meaning (e.g. hortātur).';
        $deponentPassiveNote = 'In deponent verbs, this passive-form morphology carries active or reflexive meaning, not passive meaning (e.g. hortātur).';
        $deponentPerfectActiveNote = 'Deponents lack this active perfect-system form; semi-deponents may use passive-form morphology in the perfect system (e.g. ausus est).';
        $deponentPerfectPassiveNote = 'Deponent perfect participles generally have active meaning; sense and agreement remain lexeme-dependent.';

        $indicativeSeries = [
            ['present', 'Indicative', 'Present', 'Present', 'Infectum (Imperfective)', 'Active', ['ō', 'ās', 'at', 'āmus', 'ātis', 'ant'], $deponentActiveNote],
            ['imperfect', 'Indicative', 'Imperfect', 'Past', 'Infectum (Imperfective)', 'Active', ['ābam', 'ābās', 'ābat', 'ābāmus', 'ābātis', 'ābant'], $deponentActiveNote],
            ['future', 'Indicative', 'Future (Future I)', 'Future', 'Infectum (Imperfective)', 'Active', ['ābō', 'ābis', 'ābit', 'ābimus', 'ābitis', 'ābunt'], $deponentActiveNote],
            ['indicative_present_passive', 'Indicative', 'Present', 'Present', 'Infectum (Imperfective)', 'Passive', ['or', 'āris', 'ātur', 'āmur', 'āminī', 'antur'], $deponentPassiveNote],
            ['indicative_imperfect_passive', 'Indicative', 'Imperfect', 'Past', 'Infectum (Imperfective)', 'Passive', ['ābar', 'ābāris', 'ābātur', 'ābāmur', 'ābāminī', 'ābantur'], $deponentPassiveNote],
            ['indicative_future_passive', 'Indicative', 'Future (Future I)', 'Future', 'Infectum (Imperfective)', 'Passive', ['ābor', 'āberis', 'ābitur', 'ābimur', 'ābiminī', 'ābuntur'], $deponentPassiveNote],
            ['indicative_perfect_active', 'Indicative', 'Perfect', 'Past / Present Result', 'Perfectum (Perfective)', 'Active', ['āvī', 'āvistī', 'āvit', 'āvimus', 'āvistis', 'āvērunt'], $deponentPerfectActiveNote],
            ['indicative_pluperfect_active', 'Indicative', 'Pluperfect', 'Past (Anterior)', 'Perfectum (Perfective)', 'Active', ['āveram', 'āverās', 'āverat', 'āverāmus', 'āverātis', 'āverant'], $deponentPerfectActiveNote],
            ['indicative_future_perfect_active', 'Indicative', 'Future Perfect (Future II)', 'Future (Anterior)', 'Perfectum (Perfective)', 'Active', ['āverō', 'āveris', 'āverit', 'āverīmus', 'āverītis', 'āverint'], $deponentPerfectActiveNote],
        ];
        foreach ($indicativeSeries as [$idPrefix, $mood, $tense, $time, $aspect, $voice, $endings, $note]) {
            $addFiniteSeries($idPrefix, 'Indicative', $mood, $tense, $time, $aspect, $voice, $endings, $note);
        }

        $perfectParticiple = $root . 'ātus';
        $singularParticiple = $perfectParticiple . ' (-a, -um)';
        $pluralParticiple = $root . 'ātī (-ae, -a)';
        $passiveIndicative = [
            ['indicative_perfect_passive', 'Perfect', 'Past / Present Result', 'Perfectum (Perfective)', ['sum', 'es', 'est', 'sumus', 'estis', 'sunt']],
            ['indicative_pluperfect_passive', 'Pluperfect', 'Past (Anterior)', 'Perfectum (Perfective)', ['eram', 'erās', 'erat', 'erāmus', 'erātis', 'erant']],
            ['indicative_future_perfect_passive', 'Future Perfect (Future II)', 'Future (Anterior)', 'Perfectum (Perfective)', ['erō', 'eris', 'erit', 'erimus', 'eritis', 'erunt']],
        ];
        foreach ($passiveIndicative as [$idPrefix, $tense, $time, $aspect, $auxiliaries]) {
            foreach ($persons as $index => [$personId, $personLabel, $person, $number]) {
                $participle = $number === 'singular' ? $singularParticiple : $pluralParticiple;
                $auxiliary = $auxiliaries[$index];
                $addForm(
                    'Indicative',
                    $idPrefix . '_' . $personId,
                    'Indicative · ' . $tense . ' · Passive · ' . $personLabel,
                    $participle . ' ' . $auxiliary,
                    [
                        'category' => 'finite',
                        'mood' => 'Indicative',
                        'tense' => $tense,
                        'time' => $time,
                        'aspect' => $aspect,
                        'voice' => 'Passive',
                        'person' => $person,
                        'number' => $number,
                        'agreement' => $number === 'singular' ? 'masculine/feminine/neuter' : 'masculine/feminine/neuter plural',
                    ],
                    'la.verb.first-conjugation.' . $idPrefix,
                    'mandatory',
                    [$participle, $auxiliary],
                    $deponentPerfectPassiveNote
                );
            }
        }

        $addForm(
            'Indicative',
            'indicative_future_perfect_double_compound_3sg',
            'Indicative · Future Perfect (Double-Compound / Resultative) · Passive',
            $singularParticiple . ' fuerit',
            [
                'category' => 'finite',
                'mood' => 'Indicative',
                'tense' => 'Future Perfect (Double-Compound / Resultative)',
                'time' => 'Future (Anterior State)',
                'aspect' => 'Perfectum (Stative)',
                'voice' => 'Passive',
                'person' => 'third',
                'number' => 'singular',
                'agreement' => 'masculine/feminine/neuter',
            ],
            'la.verb.first-conjugation.passive.double-compound',
            'optional',
            [$singularParticiple, 'fuerit'],
            'Resultative/double-compound usage is less common and context-sensitive; it is not a distinct universal tense.',
            'indicative_future_perfect_passive_3sg'
        );

        $subjunctiveSeries = [
            ['subjunctive_present_active', 'Subjunctive', 'Present', 'Present / Future', 'Infectum (Imperfective)', 'Active', ['em', 'ēs', 'et', 'ēmus', 'ētis', 'ent'], $deponentActiveNote],
            ['subjunctive_imperfect_active', 'Subjunctive', 'Imperfect', 'Past / Present Counterfactual', 'Infectum (Imperfective)', 'Active', ['ārem', 'ārēs', 'āret', 'ārēmus', 'ārētis', 'ārent'], $deponentActiveNote],
            ['subjunctive_perfect_active', 'Subjunctive', 'Perfect', 'Past / Anterior', 'Perfectum (Perfective)', 'Active', ['āverim', 'āverīs', 'āverit', 'āverīmus', 'āverītis', 'āverint'], $deponentPerfectActiveNote],
            ['subjunctive_pluperfect_active', 'Subjunctive', 'Pluperfect', 'Past Counterfactual / Anterior', 'Perfectum (Perfective)', 'Active', ['āvissem', 'āvissēs', 'āvisset', 'āvissēmus', 'āvissētis', 'āvissent'], $deponentPerfectActiveNote],
            ['subjunctive_present_passive', 'Subjunctive', 'Present', 'Present / Future', 'Infectum (Imperfective)', 'Passive', ['er', 'ēris', 'ētur', 'ēmur', 'ēminī', 'entur'], $deponentPassiveNote],
            ['subjunctive_imperfect_passive', 'Subjunctive', 'Imperfect', 'Past / Present Counterfactual', 'Infectum (Imperfective)', 'Passive', ['ārer', 'ārēris', 'ārētur', 'ārēmur', 'ārēminī', 'ārentur'], $deponentPassiveNote],
        ];
        foreach ($subjunctiveSeries as [$idPrefix, $mood, $tense, $time, $aspect, $voice, $endings, $note]) {
            $addFiniteSeries($idPrefix, 'Subjunctive', $mood, $tense, $time, $aspect, $voice, $endings, $note);
        }

        $passiveSubjunctive = [
            ['subjunctive_perfect_passive', 'Perfect', 'Past / Anterior', 'Perfectum (Perfective)', ['sim', 'sīs', 'sit', 'sīmus', 'sītis', 'sint']],
            ['subjunctive_pluperfect_passive', 'Pluperfect', 'Past Counterfactual / Anterior', 'Perfectum (Perfective)', ['essem', 'essēs', 'esset', 'essēmus', 'essētis', 'essent']],
        ];
        foreach ($passiveSubjunctive as [$idPrefix, $tense, $time, $aspect, $auxiliaries]) {
            foreach ($persons as $index => [$personId, $personLabel, $person, $number]) {
                $participle = $number === 'singular' ? $singularParticiple : $pluralParticiple;
                $auxiliary = $auxiliaries[$index];
                $addForm(
                    'Subjunctive',
                    $idPrefix . '_' . $personId,
                    'Subjunctive · ' . $tense . ' · Passive · ' . $personLabel,
                    $participle . ' ' . $auxiliary,
                    [
                        'category' => 'finite',
                        'mood' => 'Subjunctive',
                        'tense' => $tense,
                        'time' => $time,
                        'aspect' => $aspect,
                        'voice' => 'Passive',
                        'person' => $person,
                        'number' => $number,
                        'agreement' => $number === 'singular' ? 'masculine/feminine/neuter' : 'masculine/feminine/neuter plural',
                    ],
                    'la.verb.first-conjugation.' . $idPrefix,
                    'mandatory',
                    [$participle, $auxiliary],
                    $deponentPerfectPassiveNote
                );
            }
        }

        $imperativeRows = [
            [
                'imperative_present_active',
                'Present',
                'Active',
                $root . 'ā! (pl. ' . $root . 'āte!)',
                ['category' => 'finite', 'mood' => 'Imperative', 'tense' => 'Present', 'time' => 'Present', 'aspect' => 'Infectum (Imperfective)', 'voice' => 'Active', 'person' => 'second', 'number' => 'singular/plural'],
                [$root . 'ā', $root . 'āte'],
                'mandatory',
                $deponentActiveNote,
            ],
            [
                'imperative_present_passive',
                'Present',
                'Passive',
                $root . 'āre! (pl. ' . $root . 'āminī!)',
                ['category' => 'finite', 'mood' => 'Imperative', 'tense' => 'Present', 'time' => 'Present', 'aspect' => 'Infectum (Imperfective)', 'voice' => 'Passive', 'person' => 'second', 'number' => 'singular/plural'],
                [$root . 'āre', $root . 'āminī'],
                'mandatory',
                $deponentPassiveNote,
            ],
            [
                'imperative_future_active',
                'Future',
                'Active',
                $root . 'ātō! (pl. ' . $root . 'ātōte! / ' . $root . 'antō!)',
                ['category' => 'finite', 'mood' => 'Imperative', 'tense' => 'Future', 'time' => 'Future', 'aspect' => 'Infectum (Imperfective)', 'voice' => 'Active', 'person' => 'second/third', 'number' => 'singular/plural'],
                [$root . 'ātō', $root . 'ātōte', $root . 'antō'],
                'optional',
                $deponentActiveNote,
            ],
            [
                'imperative_future_passive',
                'Future',
                'Passive',
                $root . 'ātor! (pl. ' . $root . 'ātōminī! / ' . $root . 'antor!)',
                ['category' => 'finite', 'mood' => 'Imperative', 'tense' => 'Future', 'time' => 'Future', 'aspect' => 'Infectum (Imperfective)', 'voice' => 'Passive', 'person' => 'second/third', 'number' => 'singular/plural'],
                [$root . 'ātor', $root . 'ātōminī', $root . 'antor'],
                'optional',
                $deponentPassiveNote,
            ],
        ];
        foreach ($imperativeRows as [$id, $tense, $voice, $surface, $features, $components, $requirement, $note]) {
            $addForm(
                'Imperative',
                $id,
                'Imperative · ' . $tense . ' · ' . $voice,
                $surface,
                $features,
                'la.verb.first-conjugation.' . $id,
                $requirement,
                $components,
                $note
            );
        }

        $nonFiniteRows = [
            ['present_active_infinitive', 'Present active infinitive', $root . 'āre', ['category' => 'non-finite', 'nonFinite' => 'infinitive', 'tense' => 'Present', 'voice' => 'Active'], 'mandatory', [$root . 'āre'], null],
            ['present_passive_infinitive', 'Present passive infinitive', $root . 'ārī', ['category' => 'non-finite', 'nonFinite' => 'infinitive', 'tense' => 'Present', 'voice' => 'Passive'], 'mandatory', [$root . 'ārī'], null],
            ['perfect_active_infinitive', 'Perfect active infinitive', $root . 'āvisse', ['category' => 'non-finite', 'nonFinite' => 'infinitive', 'tense' => 'Perfect', 'voice' => 'Active'], 'mandatory', [$root . 'āvisse'], null],
            ['perfect_passive_infinitive', 'Perfect passive infinitive', $singularParticiple . ' esse', ['category' => 'non-finite', 'nonFinite' => 'infinitive', 'tense' => 'Perfect', 'voice' => 'Passive', 'agreement' => 'gender/number variants'], 'mandatory', [$singularParticiple, 'esse'], 'Perfect passive participle agrees in gender and number.'],
            ['future_active_infinitive', 'Future active infinitive', $root . 'ātūrus (-a, -um) esse', ['category' => 'non-finite', 'nonFinite' => 'infinitive', 'tense' => 'Future', 'voice' => 'Active', 'agreement' => 'gender/number variants'], 'mandatory', [$root . 'ātūrus (-a, -um)', 'esse'], 'The future active participle agrees in gender and number.'],
            ['future_passive_infinitive', 'Future passive infinitive', $root . 'ātum īrī', ['category' => 'non-finite', 'nonFinite' => 'infinitive', 'tense' => 'Future', 'voice' => 'Passive'], 'mandatory', [$root . 'ātum', 'īrī'], 'This supine + passive infinitive construction is rare.'],
            ['present_active_participle', 'Present active participle', $root . 'āns', ['category' => 'non-finite', 'nonFinite' => 'participle', 'tense' => 'Present', 'voice' => 'Active', 'declension' => 'third'], 'mandatory', [$root . 'āns'], 'There is no regular present passive participle.'],
            ['perfect_passive_participle', 'Perfect passive participle', $singularParticiple, ['category' => 'non-finite', 'nonFinite' => 'participle', 'tense' => 'Perfect', 'voice' => 'Passive', 'agreement' => 'gender/number variants', 'declension' => 'first/second'], 'mandatory', [$singularParticiple], 'There is no regular perfect active participle.'],
            ['future_active_participle', 'Future active participle', $root . 'ātūrus (-a, -um)', ['category' => 'non-finite', 'nonFinite' => 'participle', 'tense' => 'Future', 'voice' => 'Active', 'agreement' => 'gender/number variants', 'declension' => 'first/second'], 'mandatory', [$root . 'ātūrus (-a, -um)'], null],
            ['future_passive_participle', 'Future passive participle / gerundive', $root . 'andus (-a, -um)', ['category' => 'non-finite', 'nonFinite' => 'participle', 'tense' => 'Future', 'voice' => 'Passive', 'agreement' => 'gender/number variants', 'declension' => 'first/second'], 'mandatory', [$root . 'andus (-a, -um)'], 'The gerundive has passive force and often expresses necessity or obligation.'],
            ['gerund_genitive', 'Gerund · Genitive', $root . 'andī', ['category' => 'non-finite', 'nonFinite' => 'gerund', 'case' => 'genitive', 'gender' => 'neuter'], 'mandatory', [$root . 'andī'], 'The nominative function is supplied by the infinitive.'],
            ['gerund_dative', 'Gerund · Dative', $root . 'andō', ['category' => 'non-finite', 'nonFinite' => 'gerund', 'case' => 'dative', 'gender' => 'neuter'], 'mandatory', [$root . 'andō'], null],
            ['gerund_accusative', 'Gerund · Accusative', $root . 'andum', ['category' => 'non-finite', 'nonFinite' => 'gerund', 'case' => 'accusative', 'gender' => 'neuter'], 'mandatory', [$root . 'andum'], null],
            ['gerund_ablative', 'Gerund · Ablative', $root . 'andō', ['category' => 'non-finite', 'nonFinite' => 'gerund', 'case' => 'ablative', 'gender' => 'neuter'], 'mandatory', [$root . 'andō'], null],
            ['supine_accusative', 'Supine · Accusative', $root . 'ātum', ['category' => 'non-finite', 'nonFinite' => 'supine', 'case' => 'accusative'], 'optional', [$root . 'ātum'], 'The accusative supine is used especially after verbs of motion to express purpose.'],
            ['supine_ablative', 'Supine · Ablative', $root . 'ātū', ['category' => 'non-finite', 'nonFinite' => 'supine', 'case' => 'ablative'], 'optional', [$root . 'ātū'], 'The ablative supine is restricted, especially to use with certain adjectives.'],
        ];
        foreach ($nonFiniteRows as [$id, $label, $surface, $features, $requirement, $components, $note]) {
            $addForm(
                'Non-finite',
                $id,
                $label,
                $surface,
                $features,
                'la.verb.first-conjugation.' . $id,
                $requirement,
                $components,
                $note
            );
        }

        $addForm(
            'Periphrastic Constructions',
            'active_periphrastic_present_3sg',
            'Active periphrastic · Present indicative · 3rd person singular',
            $root . 'ātūrus est',
            ['category' => 'construction', 'mood' => 'Indicative', 'tense' => 'Present', 'aspect' => 'Prospective', 'voice' => 'Active', 'person' => 'third', 'number' => 'singular'],
            'la.verb.first-conjugation.periphrastic.active',
            'optional',
            [$root . 'ātūrus', 'est'],
            'Representative construction only; the future participle agrees with its subject.'
        );
        $addForm(
            'Periphrastic Constructions',
            'passive_periphrastic_present_3sg',
            'Passive periphrastic · Present indicative · 3rd person singular',
            $root . 'andus est',
            ['category' => 'construction', 'mood' => 'Indicative', 'tense' => 'Present', 'aspect' => 'Obligative', 'voice' => 'Passive', 'person' => 'third', 'number' => 'singular'],
            'la.verb.first-conjugation.periphrastic.passive',
            'optional',
            [$root . 'andus', 'est'],
            'Representative construction only; the gerundive agrees with its subject and expresses obligation or necessity.'
        );

        $isAmo = in_array(strtolower($lemma), ['amo', 'amō'], true);
        if ($isAmo) {
            $addForm(
                'Subjunctive',
                'sigmatic_aorist_subjunctive_3sg',
                'Subjunctive (Archaic Sigmatic Aorist) · 3rd person singular',
                'amāssit',
                ['category' => 'finite', 'mood' => 'Subjunctive (Archaic Sigmatic Aorist)', 'tense' => 'Sigmatic Aorist / Optative', 'time' => 'Future / Potential', 'aspect' => 'Perfective / Aoristic', 'voice' => 'Active', 'person' => 'third', 'number' => 'singular', 'register' => 'Old Latin'],
                'la.verb.amo.sigmatic-aorist',
                'optional',
                ['amāssit'],
                'Lexeme-specific Old Latin form; do not generalize this stem to other first-conjugation verbs.',
                null,
                self::SIGMATIC_AORIST_SOURCE,
                'attested'
            );
            $addForm(
                'Indicative',
                'sigmatic_future_indicative_1sg',
                'Indicative (Archaic Sigmatic Future) · 1st person singular',
                'amāssō',
                ['category' => 'finite', 'mood' => 'Indicative (Archaic Sigmatic Future)', 'tense' => 'Sigmatic Future', 'time' => 'Future', 'aspect' => 'Perfective', 'voice' => 'Active', 'person' => 'first', 'number' => 'singular', 'register' => 'Old Latin'],
                'la.verb.amo.sigmatic-future',
                'optional',
                ['amāssō'],
                'Lexeme-specific Old Latin form, especially associated with Plautus and Terence.',
                null,
                self::SIGMATIC_FUTURE_SOURCE,
                'attested'
            );
        }

        return [
            'language' => 'la',
            'partOfSpeech' => 'verb',
            'lemma' => $lemma,
            'paradigmClass' => 'first conjugation · regular',
            'generatorVersion' => 'la-first-conjugation-2',
            'bases' => [],
            'forms' => $forms,
            'notes' => [
                'Finite indicative and subjunctive forms are generated for all six persons; imperative entries show the principal singular/plural forms.',
                'This is a regular first-conjugation template. Lexical perfect stems, irregular first-conjugation verbs, deponent verbs, and semi-deponent paradigms are not inferred.',
                'The deponent notes on individual forms describe how voice morphology differs for deponent lexemes; they do not classify the submitted lemma as deponent.',
                'Archaic sigmatic forms are included only for amo because they are lexeme-specific; faxim, ausim, and other irregular forms require their own lexical records.',
                'Passive perfect participles are shown with gender and number variants; agreement with the subject is required.',
                'The active/passive periphrastic entries are representative 3rd-person singular constructions, not complete periphrastic paradigms.',
            ],
        ];
    }

    public function inflect(array $input): array
    {
        $lemma = MorphologyInput::requiredText($input, 'lemma');
        MorphologyInput::choice($input, 'declension', ['first']);
        $gender = MorphologyInput::choice($input, 'gender', ['feminine', 'masculine']);

        $ending = str_ends_with($lemma, 'ā') ? 'ā' : 'a';
        if (!str_ends_with(strtolower($lemma), strtolower($ending))) {
            throw new InvalidArgumentException('The Latin first-declension nominative singular must end in -a or -ā.');
        }
        $stem = substr($lemma, 0, -strlen($ending));
        if ($stem === '') {
            throw new InvalidArgumentException('The Latin noun stem cannot be empty.');
        }

        $endings = [
            ['singular', 'nominative', 'a'],
            ['singular', 'genitive', 'ae'],
            ['singular', 'dative', 'ae'],
            ['singular', 'accusative', 'am'],
            ['singular', 'ablative', 'a'],
            ['singular', 'vocative', 'a'],
            ['plural', 'nominative', 'ae'],
            ['plural', 'genitive', 'arum'],
            ['plural', 'dative', 'is'],
            ['plural', 'accusative', 'as'],
            ['plural', 'ablative', 'is'],
            ['plural', 'vocative', 'ae'],
        ];
        $forms = [];
        foreach ($endings as [$number, $case, $formEnding]) {
            $forms[] = GeneratedForm::noun(
                $case . '_' . $number,
                ucfirst($case) . ' ' . $number,
                $stem . $formEnding,
                ['case' => $case, 'number' => $number, 'gender' => $gender],
                'la.noun.first-declension.' . $case . '.' . $number,
                self::NOUN_SOURCE
            );
        }

        return [
            'language' => 'la',
            'partOfSpeech' => 'noun',
            'lemma' => $lemma,
            'generatorVersion' => 'la-first-declension-1',
            'declension' => [
                'pattern' => 'first declension',
                'note' => 'Forms use macron-less spellings. A first-declension gender is required because masculine nouns also occur in this class.',
            ],
            'forms' => $forms,
        ];
    }




    /**
     * Latin adjective declension: 1st/2nd, 3rd, and mixed 3rd/1st-2nd classes.
     */
    public function inflectAdjective(array $input): array
    {
        $lemma = MorphologyInput::requiredText($input, 'lemma');
        if (preg_match('/^\p{L}+$/u', $lemma) !== 1) {
            throw new InvalidArgumentException('Latin adjective lemmas must be a single word.');
        }
        $declension = MorphologyInput::choice($input, 'adjectiveDeclension', ['first_second', 'third', 'mixed_third']);
        $source = 'https://en.wiktionary.org/wiki/Appendix:Latin_adjective_declension';
        $cases = ['nominative', 'genitive', 'dative', 'accusative', 'ablative'];
        $caseLabels = ['nominative' => 'Nominativ', 'genitive' => 'Genitiv', 'dative' => 'Dativ', 'accusative' => 'Akkusativ', 'ablative' => 'Ablativ'];

        $forms = [];
        if ($declension === 'first_second') {
        if ($declension === 'first_second') {
            // -us, -a, -um paradigm (e.g. bonus, bona, bonum)
            // Extract stem: user supplies masculine nominative (bonus → bon-)
            $stem = str_ends_with(strtolower($lemma), 'us') ? substr($lemma, 0, -2) : $lemma;
            $masc = ['nominative' => 'us', 'genitive' => 'i', 'dative' => 'ō', 'accusative' => 'um', 'ablative' => 'ō'];
            $fem  = ['nominative' => 'a',  'genitive' => 'ae', 'dative' => 'ae', 'accusative' => 'am', 'ablative' => 'ā'];
            $neut = ['nominative' => 'um', 'genitive' => 'i', 'dative' => 'ō', 'accusative' => 'um', 'ablative' => 'ō'];
            $mascP = ['nominative' => 'ī', 'genitive' => 'ōrum', 'dative' => 'īs', 'accusative' => 'ōs', 'ablative' => 'īs'];
            $femP  = ['nominative' => 'ae', 'genitive' => 'ārum', 'dative' => 'īs', 'accusative' => 'ās', 'ablative' => 'īs'];
            $neutP = ['nominative' => 'a',  'genitive' => 'ōrum', 'dative' => 'īs', 'accusative' => 'a',  'ablative' => 'īs'];
            $genders = ['masculine' => $masc, 'feminine' => $fem, 'neuter' => $neut];
            $plural  = ['masculine' => $mascP, 'feminine' => $femP, 'neuter' => $neutP];
            foreach (['singular', 'plural'] as $number) {
                foreach ($genders as $gender => $endings) {
                    foreach ($cases as $case) {
                        $surface = $stem . ($number === 'plural' ? $plural[$gender][$case] : $endings[$case]);
                        $forms[] = [
                            'id' => "adj_first_second_{$number}_{$gender}_{$case}",
                            'label' => "{$caseLabels[$case]} · {$number} · {$gender}",
                            'surface' => $surface,
                            'features' => ['case' => $case, 'number' => $number, 'gender' => $gender],
                            'status' => 'generated',
                            'ruleId' => "la.adj.first-second.{$number}.{$case}",
                            'source' => $source,
                        ];
                    }
                }
            }
        }
            // 3rd-declension consonant-stem (e.g. fortis, -e, -e)
            $sing = ['nominative' => '', 'genitive' => 'ī', 'dative' => 'ī', 'accusative' => 'em', 'ablative' => 'e'];
            $plur = ['nominative' => 'ēs', 'genitive' => 'ium', 'dative' => 'ibus', 'accusative' => 'ēs', 'ablative' => 'ibus'];
            foreach ($sing as $case => $ending) {
                $forms[] = ['id' => "adj_third_sg_{$case}", 'label' => "{$caseLabels[$case]} · singular", 'surface' => $lemma . $ending, 'features' => ['case' => $case, 'number' => 'singular'], 'status' => 'generated', 'ruleId' => "la.adj.third.singular.{$case}", 'source' => $source];
            }
            foreach ($plur as $case => $ending) {
                $forms[] = ['id' => "adj_third_pl_{$case}", 'label' => "{$caseLabels[$case]} · plural", 'surface' => $lemma . $ending, 'features' => ['case' => $case, 'number' => 'plural'], 'status' => 'generated', 'ruleId' => "la.adj.third.plural.{$case}", 'source' => $source];
            }
        } else {
            // Mixed 3rd/1st-2nd (e.g. miser, -a, -um → miserrimus)
            $masc = ['nominative' => 'er', 'genitive' => 'ī', 'dative' => 'ō', 'accusative' => 'um', 'ablative' => 'ō'];
            $fem  = ['nominative' => 'a',  'genitive' => 'ae', 'dative' => 'ae', 'accusative' => 'am', 'ablative' => 'ā'];
            $neut = ['nominative' => 'um', 'genitive' => 'ī', 'dative' => 'ō', 'accusative' => 'um', 'ablative' => 'ō'];
            $mascP = ['nominative' => 'ī', 'genitive' => 'ōrum', 'dative' => 'īs', 'accusative' => 'ōs', 'ablative' => 'īs'];
            $femP  = ['nominative' => 'ae', 'genitive' => '-ārum', 'dative' => 'īs', 'accusative' => 'ās', 'ablative' => 'īs'];
            $neutP = ['nominative' => 'a',  'genitive' => 'ōrum', 'dative' => 'īs', 'accusative' => 'a',  'ablative' => 'īs'];
            $genders = ['masculine' => $masc, 'feminine' => $fem, 'neuter' => $neut];
            $plural  = ['masculine' => $mascP, 'feminine' => $femP, 'neuter' => $neutP];
            $stem = $lemma; // user supplies the masculine nominative
            foreach (['singular', 'plural'] as $number) {
                foreach ($genders as $gender => $endings) {
                    foreach ($cases as $case) {
                        $forms[] = [
                            'id' => "adj_mixed_{$number}_{$gender}_{$case}",
                            'label' => "{$caseLabels[$case]} · {$number} · {$gender}",
                            'surface' => ($number === 'plural' ? $stem . $plural[$gender][$case] : $stem . $endings[$case]),
                            'features' => ['case' => $case, 'number' => $number, 'gender' => $gender],
                            'status' => 'generated',
                            'ruleId' => "la.adj.mixed.{$number}.{$case}",
                            'source' => $source,
                        ];
                    }
                }
            }
        }

        return [
            'language' => 'la',
            'partOfSpeech' => 'adjective',
            'lemma' => $lemma,
            'paradigmClass' => $declension,
            'generatorVersion' => 'la-adj-1',
            'forms' => $forms,
        ];
    }


    public function inflectConjunction(array $input): array
    {
        $lemma = MorphologyInput::requiredText($input, 'lemma');
        $type = MorphologyInput::choice($input, 'conjunctionType', ['coordinating', 'subordinating']);
        $source = 'https://en.wiktionary.org/wiki/Category:Latin_conjunctions';
        $coordinating = ['et','ac','atque','sed','aut','nec','nam','enim','namque','porro','quidem'];
        $subordinating = ['ut','ne','dum','cum','postquam','priusquam','quod','quamquam','si','nisi','itaque','igitur'];
        $valid = $type === 'coordinating' ? $coordinating : $subordinating;
        if (!in_array($lemma, $valid, true)) throw new \InvalidArgumentException("The conjunction '{$lemma}' is not in the supported {$type} list.");
        $forms = [['id'=>'base','label'=>'Base form','surface'=>$lemma,'features'=>['type'=>$type],'status'=>'attested','ruleId'=>'la.conj.' . $type,'source'=>$source]];
        return ['language'=>'la','partOfSpeech'=>'conjunction','lemma'=>$lemma,'paradigmClass'=>$type,'generatorVersion'=>'la-conj-1','forms'=>$forms];
    }

    public function inflectPreposition(array $input): array
    {
        $lemma = MorphologyInput::requiredText($input, 'lemma');
        $governsCase = MorphologyInput::choice($input, 'governsCase', ['accusative', 'ablative']);
        $source = 'https://en.wiktionary.org/wiki/Category:Latin_prepositions';
        $accusative = ['ad','apud','circum','contra','erga','in','per','trans','versus','super','sub'];
        $ablative = ['ab','a','abs','de','ex','e','extra','post','prae','pro','sine','tenus'];
        $valid = $governsCase === 'accusative' ? $accusative : $ablative;
        if (!in_array($lemma, $valid, true)) throw new \InvalidArgumentException("The preposition '{$lemma}' does not govern the {$governsCase} case.");
        $forms = [['id'=>'base','label'=>'Preposition (' . $governsCase . ')','surface'=>$lemma,'features'=>['governsCase'=>$governsCase],'status'=>'attested','ruleId'=>'la.prep.' . $governsCase,'source'=>$source]];
        return ['language'=>'la','partOfSpeech'=>'preposition','lemma'=>$lemma,'paradigmClass'=>$governsCase,'generatorVersion'=>'la-prep-1','forms'=>$forms,'notes'=>['Latin prepositions govern either the accusative (motion/direction) or the ablative (state/cause). Several prepositions are double-governing.']];
    }

    public function inflectAdverb(array $input): array
    {
        $lemma = MorphologyInput::requiredText($input, 'lemma');
        $type = MorphologyInput::choice($input, 'adverbType', ['manner','degree','time','place','frequency','manner']);
        $source = 'https://en.wiktionary.org/wiki/Category:Latin_adverbs';
        $forms = [
            ['id'=>'base','label'=>'Adverb','surface'=>$lemma,'features'=>['role'=>'adverb','type'=>$type],'status'=>'attested','ruleId'=>'la.adv.base','source'=>$source],
        ];
        return ['language'=>'la','partOfSpeech'=>'adverb','lemma'=>$lemma,'paradigmClass'=>$type,'generatorVersion'=>'la-adv-1','forms'=>$forms];
    }

    public function inflectPronoun(array $input): array
    {
        $person = MorphologyInput::choice($input, 'person', ['first','second','third']);
        $type = MorphologyInput::choice($input, 'pronounType', ['personal','demonstrative','interrogative','relative','reflexive']);
        $source = 'https://en.wiktionary.org/wiki/Category:Latin_pronouns';
        $personal = [
            'first' => ['nominative'=>'ego','genitive'=>'mei','dative'=>'mihi','accusative'=>'me','ablative'=>'me'],
            'second' => ['nominative'=>'tu','genitive'=>'tui','dative'=>'tibi','accusative'=>'te','ablative'=>'te'],
            'third' => ['nominative'=>'ille / illa / illud','genitive'=>'illius','dative'=>'illi','accusative'=>'illum / illam / illud','ablative'=>'illo / illa / illo'],
        ];
        $demonstrative = ['hicc / haec / hoc','ille / illa / illud','ipse / ipsa / ipsum'];
        $forms = [];
        $base = $type === 'personal' ? $personal[$person] : null;
        if ($base !== null) {
            foreach ($base as $case => $val) {
                $forms[] = ['id'=>'prn_' . $type . '_' . $person . '_' . $case,'label'=>ucfirst($case),'surface'=>$val,'features'=>['case'=>$case,'person'=>$person,'type'=>$type],'status'=>'attested','ruleId'=>'la.pron.' . $type,'source'=>$source];
            }
        }
        return ['language'=>'la','partOfSpeech'=>'pronoun','lemma'=>$person . ' person ' . $type,'paradigmClass'=>$type,'generatorVersion'=>'la-pron-1','forms'=>$forms];
    }

    public function inflectDeterminer(array $input): array
    {
        $type = MorphologyInput::choice($input, 'determinerType', ['demonstrative','indefinite','quantifier','superlative']);
        $number = MorphologyInput::choice($input, 'number', ['singular','plural']);
        $gender = MorphologyInput::choice($input, 'gender', ['masculine','feminine','neuter']);
        $source = 'https://en.wiktionary.org/wiki/Category:Latin_determiners';
        $demonstrative = [
            'masculine' => ['singular'=>'hic / ille / ipse','plural'=>'hī / illī / ipsī'],
            'feminine' => ['singular'=>'haec / illa / ipsa','plural'=>'haec / illae / ipsae'],
            'neuter' => ['singular'=>'hoc / illud / ipsum','plural'=>'haec / illa / ipsa'],
        ];
        $indefinite = ['singular'=>'qui / quae / quod (indef.)','plural'=>'qui / quae / quod'];
        $surface = $type === 'demonstrative' ? $demonstrative[$gender][$number] : ($type === 'indefinite' ? $indefinite[$number] : '—');
        $forms = [['id'=>'det_' . $type . '_' . $number . '_' . $gender,'label'=>ucfirst($type) . ' ' . $number . ' ' . $gender,'surface'=>$surface,'features'=>['type'=>$type,'number'=>$number,'gender'=>$gender],'status'=>'attested','ruleId'=>'la.det.' . $type,'source'=>$source]];
        return ['language'=>'la','partOfSpeech'=>'determiner','lemma'=>$type,'paradigmClass'=>$type,'generatorVersion'=>'la-det-1','forms'=>$forms];
    }

    public function inflectNumeral(array $input): array
    {
        $value = (int) MorphologyInput::requiredText($input, 'value');
        $type = MorphologyInput::choice($input, 'numeralType', ['cardinal','ordinal']);
        $source = 'https://en.wiktionary.org/wiki/Category:Latin_numerals';
        $cardinals = ['nullus','unus','duo','tres','quattuor','quinque','sex','septem','octo','novem','decem'];
        $ordinals = ['primus','secundus','tertius','quartus','quintus','sexus','septimus','octavus','nonus','decimus'];
        $list = $type === 'cardinal' ? $cardinals : $ordinals;
        // Ordinals are 1-based (1→primus, 2→secundus…); cardinals are 0-based.
        $index = $type === 'ordinal' ? $value - 1 : $value;
        $surface = $index >= 0 && $index < count($list) ? $list[$index] : (string)$value;
        $forms = [['id'=>'num_' . $type . '_' . $value,'label'=>ucfirst($type) . ' ' . $value,'surface'=>$surface,'features'=>['value'=>$value,'type'=>$type],'status'=>'attested','ruleId'=>'la.num.' . $type,'source'=>$source]];
        return ['language'=>'la','partOfSpeech'=>'numeral','lemma'=>(string)$value,'paradigmClass'=>$type,'generatorVersion'=>'la-num-1','forms'=>$forms];
    }
}
