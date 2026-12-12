<?php
declare(strict_types=1);

namespace LinguaeOmnibus\Language;

use InvalidArgumentException;

final class GermanMorphologyProvider implements VerbMorphologyProvider, NounMorphologyProvider
{
    private const VERB_SOURCE = 'https://en.wiktionary.org/wiki/Appendix:German_verbs';
    private const NOUN_SOURCE = 'https://en.wikipedia.org/wiki/German_nouns';

    public function __construct(private ?GermanVerbRepository $repository = null)
    {
    }

    public function conjugate(array $input): array
    {
        $lemma = MorphologyInput::requiredText($input, 'lemma');
        if (preg_match('/^\p{L}+$/u', $lemma) !== 1) {
            throw new InvalidArgumentException('German verb lemmas must be a single word.');
        }

        $requestedClass = MorphologyInput::choice($input, 'verbClass', ['database', 'weak-simple']);
        $sourceInfo = null;
        $imperativePerfectSupported = false;

        if ($requestedClass === 'database') {
            $record = ($this->repository ?? GermanVerbRepository::connect())->findByLemma(strtolower($lemma));
            if ($record === null) {
                throw new InvalidArgumentException(
                    'No German verb record was found for this lemma; choose weak-simple only when that class is known.'
                );
            }
            $paradigmClass = $record['paradigmClass'];
            $auxiliary = $record['auxiliary'];
            $imperativePerfectSupported = $record['imperativePerfectSupported'];
            $principalParts = $record['forms'];
            $sourceInfo = $principalParts['past_participle']['source'];
            $base = $principalParts['base']['surface'];
            $present3sg = $principalParts['present_3sg']['surface'];
            $preterite3sg = $principalParts['preterite_3sg']['surface'];
            $pastParticiple = $principalParts['past_participle']['surface'];
            $konjunktivIi3sg = $principalParts['konjunktiv_ii_3sg']['surface'];
            $imperative = $principalParts['imperative_2sg']['surface'];
            $presentParticiple = $principalParts['present_participle']['surface'] ?? null;
            $principalStatus = $principalParts['present_3sg']['status'];
        } else {
            $lower = strtolower($lemma);
            if (!str_ends_with($lower, 'en')) {
                throw new InvalidArgumentException('The supported German weak-verb pattern requires an infinitive ending in -en.');
            }
            if (in_array($lower, ['sein', 'haben', 'werden', 'gehen', 'stehen', 'sehen', 'geben', 'nehmen', 'fahren', 'laufen', 'kommen', 'wissen', 'tun'], true)) {
                throw new InvalidArgumentException('This common German verb is irregular and is not part of the weak-verb generator.');
            }
            if (preg_match('/^(be|emp|ent|er|ge|miss|ver|zer|ab|an|auf|aus|bei|ein|mit|nach|vor|weg|zu|zurück|wieder)/u', $lower) === 1) {
                throw new InvalidArgumentException('Prefixed German verbs need separate participle rules and are not included in this provider.');
            }

            $auxiliary = MorphologyInput::choice($input, 'auxiliary', ['unknown', 'haben', 'sein']);
            if ($auxiliary === 'unknown') {
                throw new InvalidArgumentException('Choose haben or sein as the weak verb’s perfect auxiliary.');
            }

            $stem = substr($lemma, 0, -2);
            if ($stem === '') {
                throw new InvalidArgumentException('The German verb stem cannot be empty.');
            }
            $base = $lemma;
            $needsE = preg_match('/[dt]$/i', $stem) === 1;
            $sibilant = preg_match('/(?:s|ss|ß|x|z)$/iu', $stem) === 1;
            $pastStem = $stem . ($needsE ? 'ete' : 'te');
            $pastParticiple = str_ends_with($lower, 'ieren')
                ? $stem . 't'
                : 'ge' . $stem . ($needsE ? 'et' : 't');
            $present3sg = $stem . ($needsE ? 'et' : 't');
            $konjunktivIi3sg = $pastStem;
            $imperative = $needsE ? $stem . 'e' : $stem;
            $presentParticiple = $lemma . 'd';
            $paradigmClass = 'weak-simple';
            $principalStatus = 'generated';

            $presentEndings = [
                ['1sg', '1st person singular', 'first', 'singular', 'e'],
                ['2sg', '2nd person singular', 'second', 'singular', $needsE ? 'est' : ($sibilant ? 't' : 'st')],
                ['3sg', '3rd person singular', 'third', 'singular', $needsE ? 'et' : 't'],
                ['1pl', '1st person plural', 'first', 'plural', 'en'],
                ['2pl', '2nd person plural', 'second', 'plural', $needsE ? 'et' : 't'],
                ['3pl', '3rd person plural', 'third', 'plural', 'en'],
            ];
            $pastEndings = [
                ['1sg', '1st person singular', 'first', 'singular', ''],
                ['2sg', '2nd person singular', 'second', 'singular', 'st'],
                ['3sg', '3rd person singular', 'third', 'singular', ''],
                ['1pl', '1st person plural', 'first', 'plural', 'n'],
                ['2pl', '2nd person plural', 'second', 'plural', 't'],
                ['3pl', '3rd person plural', 'third', 'plural', 'n'],
            ];
        }

        $auxiliaryForms = [
            'haben' => [
                'present' => 'hat',
                'past' => 'hatte',
                'subjunctiveI' => 'habe',
                'subjunctiveII' => 'hätte',
                'imperative' => 'Hab',
            ],
            'sein' => [
                'present' => 'ist',
                'past' => 'war',
                'subjunctiveI' => 'sei',
                'subjunctiveII' => 'wäre',
                'imperative' => 'Sei',
            ],
        ][$auxiliary];
        $konjunktivIPresent = substr($base, 0, -2) . 'e';
        $source = $sourceInfo['url'] ?? self::VERB_SOURCE;

        $forms = [];
        $addForm = function (
            string $section,
            string $id,
            string $label,
            string $surface,
            array $features,
            string $ruleId,
            string $requirement = 'mandatory',
            ?string $variantOf = null,
            ?array $components = null,
            ?string $status = null
        ) use (&$forms, $sourceInfo, $source): void {
            $form = GeneratedForm::verb(
                $id,
                $label,
                $surface,
                $features,
                $ruleId,
                $source,
                $status ?? 'generated',
                $components,
                $section,
                $requirement,
                $variantOf
            );
            if ($sourceInfo !== null) {
                $form['sourceTitle'] = $sourceInfo['title'];
                $form['sourceLicense'] = $sourceInfo['license'];
                $form['sourceLicenseUrl'] = $sourceInfo['licenseUrl'];
                $form['sourceAttribution'] = $sourceInfo['attribution'];
            }
            $forms[] = $form;
        };

        if ($requestedClass === 'weak-simple') {
            foreach ($presentEndings as [$id, $label, $person, $number, $ending]) {
                $forms[] = GeneratedForm::verb(
                    'present_' . $id,
                    'Präsens · ' . $label,
                    $stem . $ending,
                    ['tense' => 'present', 'mood' => 'indicative', 'person' => $person, 'number' => $number],
                    'de.verb.weak.present',
                    self::VERB_SOURCE,
                    'generated',
                    null,
                    'Core Forms'
                );
            }
            foreach ($pastEndings as [$id, $label, $person, $number, $ending]) {
                $forms[] = GeneratedForm::verb(
                    'preterite_' . $id,
                    'Präteritum · ' . $label,
                    $pastStem . $ending,
                    ['tense' => 'preterite', 'mood' => 'indicative', 'person' => $person, 'number' => $number],
                    'de.verb.weak.preterite',
                    self::VERB_SOURCE,
                    'generated',
                    null,
                    'Core Forms'
                );
            }
        } else {
            $forms[] = GeneratedForm::verb(
                'present_3sg',
                'Präsens · 3rd person singular',
                $present3sg,
                ['tense' => 'present', 'mood' => 'indicative', 'person' => 'third', 'number' => 'singular'],
                'de.lexicon.present-3sg',
                $source,
                $principalStatus,
                null,
                'Core Forms'
            );
            $forms[] = GeneratedForm::verb(
                'preterite_3sg',
                'Präteritum · 3rd person singular',
                $preterite3sg,
                ['tense' => 'preterite', 'mood' => 'indicative', 'person' => 'third', 'number' => 'singular'],
                'de.lexicon.preterite-3sg',
                $source,
                $principalParts['preterite_3sg']['status'],
                null,
                'Core Forms'
            );
        }

        $forms[] = GeneratedForm::verb(
            'infinitive',
            'Infinitive',
            $base,
            ['nonFinite' => 'infinitive'],
            'de.verb.infinitive',
            $source,
            'attested',
            null,
            'Core Forms'
        );
        if ($presentParticiple !== null) {
            $forms[] = GeneratedForm::verb(
                'present_participle',
                'Present participle',
                $presentParticiple,
                ['nonFinite' => 'present participle'],
                'de.verb.present-participle',
                $source,
                $requestedClass === 'database' ? $principalParts['present_participle']['status'] : 'generated',
                null,
                'Core Forms'
            );
        }
        $forms[] = GeneratedForm::verb(
            'past_participle',
            'Past participle',
            $pastParticiple,
            ['nonFinite' => 'past participle'],
            'de.verb.past-participle',
            $source,
            $requestedClass === 'database' ? $principalParts['past_participle']['status'] : 'generated',
            null,
            'Core Forms'
        );

        $thirdPerson = ['person' => 'third', 'number' => 'singular'];
        $addForm(
            'Indikativ',
            'indikativ_prasens',
            'Präsens',
            'er ' . $present3sg,
            ['mood' => 'Indikativ', 'tense' => 'Präsens', 'time' => 'Present', 'aspect' => 'Simple'] + $thirdPerson,
            'de.construction.indikativ.present',
            'mandatory',
            null,
            ['er', $present3sg]
        );
        $addForm(
            'Indikativ',
            'indikativ_praeteritum',
            'Präteritum',
            'er ' . ($requestedClass === 'weak-simple' ? $pastStem : $preterite3sg),
            ['mood' => 'Indikativ', 'tense' => 'Präteritum', 'time' => 'Past', 'aspect' => 'Simple'] + $thirdPerson,
            'de.construction.indikativ.preterite',
            'mandatory',
            null,
            ['er', $requestedClass === 'weak-simple' ? $pastStem : $preterite3sg]
        );
        $addForm(
            'Indikativ',
            'indikativ_perfekt',
            'Perfekt',
            'er ' . $auxiliaryForms['present'] . ' ' . $pastParticiple,
            ['mood' => 'Indikativ', 'tense' => 'Perfekt', 'time' => 'Present / Past', 'aspect' => 'Perfect'] + $thirdPerson,
            'de.construction.indikativ.perfect',
            'mandatory',
            null,
            ['er', $auxiliaryForms['present'], $pastParticiple]
        );
        $addForm(
            'Indikativ',
            'indikativ_plusquamperfekt',
            'Plusquamperfekt',
            'er ' . $auxiliaryForms['past'] . ' ' . $pastParticiple,
            ['mood' => 'Indikativ', 'tense' => 'Plusquamperfekt', 'time' => 'Past', 'aspect' => 'Perfect'] + $thirdPerson,
            'de.construction.indikativ.pluperfect',
            'mandatory',
            null,
            ['er', $auxiliaryForms['past'], $pastParticiple]
        );
        $addForm(
            'Indikativ',
            'indikativ_futur_i',
            'Futur I',
            'er wird ' . $base,
            ['mood' => 'Indikativ', 'tense' => 'Futur I', 'time' => 'Future', 'aspect' => 'Simple'] + $thirdPerson,
            'de.construction.indikativ.future-i',
            'mandatory',
            null,
            ['er', 'wird', $base]
        );
        $addForm(
            'Indikativ',
            'indikativ_futur_ii',
            'Futur II',
            'er wird ' . $pastParticiple . ' ' . $auxiliary,
            ['mood' => 'Indikativ', 'tense' => 'Futur II', 'time' => 'Future', 'aspect' => 'Perfect'] + $thirdPerson,
            'de.construction.indikativ.future-ii',
            'mandatory',
            null,
            ['er', 'wird', $pastParticiple, $auxiliary]
        );

        $konjunktivIPerfect = 'er ' . $auxiliaryForms['subjunctiveI'] . ' ' . $pastParticiple;
        $addForm(
            'Konjunktiv I',
            'konjunktiv_i_prasens',
            'Präsens',
            'er ' . $konjunktivIPresent,
            ['mood' => 'Konjunktiv I', 'tense' => 'Präsens', 'time' => 'Present', 'aspect' => 'Simple'] + $thirdPerson,
            'de.construction.konjunktiv-i.present',
            'mandatory',
            null,
            ['er', $konjunktivIPresent]
        );
        $addForm(
            'Konjunktiv I',
            'konjunktiv_i_praeteritum',
            'Präteritum',
            $konjunktivIPerfect,
            ['mood' => 'Konjunktiv I', 'tense' => 'Präteritum', 'time' => 'Past', 'aspect' => 'Simple'] + $thirdPerson,
            'de.construction.konjunktiv-i.past-alias',
            'optional',
            'konjunktiv_i_perfekt',
            ['er', $auxiliaryForms['subjunctiveI'], $pastParticiple]
        );
        $addForm(
            'Konjunktiv I',
            'konjunktiv_i_perfekt',
            'Perfekt',
            $konjunktivIPerfect,
            ['mood' => 'Konjunktiv I', 'tense' => 'Perfekt', 'time' => 'Present / Past', 'aspect' => 'Perfect'] + $thirdPerson,
            'de.construction.konjunktiv-i.perfect',
            'mandatory',
            null,
            ['er', $auxiliaryForms['subjunctiveI'], $pastParticiple]
        );
        $addForm(
            'Konjunktiv I',
            'konjunktiv_i_plusquamperfekt',
            'Plusquamperfekt',
            $konjunktivIPerfect,
            ['mood' => 'Konjunktiv I', 'tense' => 'Plusquamperfekt', 'time' => 'Past', 'aspect' => 'Perfect'] + $thirdPerson,
            'de.construction.konjunktiv-i.pluperfect-alias',
            'optional',
            'konjunktiv_i_perfekt',
            ['er', $auxiliaryForms['subjunctiveI'], $pastParticiple]
        );
        $konjunktivIFutureI = 'er werde ' . $base;
        $addForm(
            'Konjunktiv I',
            'konjunktiv_i_futur_i',
            'Futur I',
            $konjunktivIFutureI,
            ['mood' => 'Konjunktiv I', 'tense' => 'Futur I', 'time' => 'Future', 'aspect' => 'Simple'] + $thirdPerson,
            'de.construction.konjunktiv-i.future-i',
            'mandatory',
            null,
            ['er', 'werde', $base]
        );
        $addForm(
            'Konjunktiv I',
            'konjunktiv_i_futur_ii',
            'Futur II',
            'er werde ' . $pastParticiple . ' ' . $auxiliary,
            ['mood' => 'Konjunktiv I', 'tense' => 'Futur II', 'time' => 'Future', 'aspect' => 'Perfect'] + $thirdPerson,
            'de.construction.konjunktiv-i.future-ii',
            'mandatory',
            null,
            ['er', 'werde', $pastParticiple, $auxiliary]
        );

        $konjunktivIiSynthetic = 'er ' . $konjunktivIi3sg;
        $addForm(
            'Konjunktiv II',
            'konjunktiv_ii_prasens',
            'Präsens',
            $konjunktivIiSynthetic,
            ['mood' => 'Konjunktiv II', 'tense' => 'Präsens', 'time' => 'Present', 'aspect' => 'Simple'] + $thirdPerson,
            'de.construction.konjunktiv-ii.present-alias',
            'optional',
            'konjunktiv_ii_praeteritum',
            ['er', $konjunktivIi3sg]
        );
        $addForm(
            'Konjunktiv II',
            'konjunktiv_ii_praeteritum',
            'Präteritum (synthetisch)',
            $konjunktivIiSynthetic,
            ['mood' => 'Konjunktiv II', 'tense' => 'Präteritum', 'time' => 'Present / General', 'aspect' => 'Simple'] + $thirdPerson,
            'de.construction.konjunktiv-ii.preterite',
            'mandatory',
            null,
            ['er', $konjunktivIi3sg]
        );
        $konjunktivIiWuerde = 'er würde ' . $base;
        $addForm(
            'Konjunktiv II',
            'konjunktiv_ii_wuerde',
            'würde-Form (analytisch)',
            $konjunktivIiWuerde,
            ['mood' => 'Konjunktiv II', 'tense' => 'würde-Form', 'time' => 'Present / General', 'aspect' => 'Simple'] + $thirdPerson,
            'de.construction.konjunktiv-ii.wuerde',
            'optional',
            'konjunktiv_ii_futur_i',
            ['er', 'würde', $base]
        );
        $konjunktivIiPerfect = 'er ' . $auxiliaryForms['subjunctiveII'] . ' ' . $pastParticiple;
        $addForm(
            'Konjunktiv II',
            'konjunktiv_ii_perfekt',
            'Perfekt',
            $konjunktivIiPerfect,
            ['mood' => 'Konjunktiv II', 'tense' => 'Perfekt', 'time' => 'Present / Past', 'aspect' => 'Perfect'] + $thirdPerson,
            'de.construction.konjunktiv-ii.perfect-alias',
            'optional',
            'konjunktiv_ii_plusquamperfekt',
            ['er', $auxiliaryForms['subjunctiveII'], $pastParticiple]
        );
        $addForm(
            'Konjunktiv II',
            'konjunktiv_ii_plusquamperfekt',
            'Plusquamperfekt',
            $konjunktivIiPerfect,
            ['mood' => 'Konjunktiv II', 'tense' => 'Plusquamperfekt', 'time' => 'Past', 'aspect' => 'Perfect'] + $thirdPerson,
            'de.construction.konjunktiv-ii.pluperfect',
            'mandatory',
            null,
            ['er', $auxiliaryForms['subjunctiveII'], $pastParticiple]
        );
        $addForm(
            'Konjunktiv II',
            'konjunktiv_ii_futur_i',
            'Futur I',
            $konjunktivIiWuerde,
            ['mood' => 'Konjunktiv II', 'tense' => 'Futur I', 'time' => 'Future', 'aspect' => 'Simple'] + $thirdPerson,
            'de.construction.konjunktiv-ii.future-i',
            'mandatory',
            null,
            ['er', 'würde', $base]
        );
        $addForm(
            'Konjunktiv II',
            'konjunktiv_ii_futur_ii',
            'Futur II',
            'er würde ' . $pastParticiple . ' ' . $auxiliary,
            ['mood' => 'Konjunktiv II', 'tense' => 'Futur II', 'time' => 'Future', 'aspect' => 'Perfect'] + $thirdPerson,
            'de.construction.konjunktiv-ii.future-ii',
            'mandatory',
            null,
            ['er', 'würde', $pastParticiple, $auxiliary]
        );

        $addForm(
            'Imperativ',
            'imperativ_prasens',
            'Präsens',
            ucfirst($imperative) . '!',
            ['mood' => 'Imperativ', 'tense' => 'Präsens', 'time' => 'Present', 'aspect' => 'Simple', 'person' => 'second'],
            'de.construction.imperative.present',
            'mandatory',
            null,
            [$imperative]
        );
        if ($imperativePerfectSupported) {
            $addForm(
                'Imperativ',
                'imperativ_perfekt',
                'Perfekt',
                $auxiliaryForms['imperative'] . ' ' . $pastParticiple . '!',
                ['mood' => 'Imperativ', 'tense' => 'Perfekt', 'time' => 'Present', 'aspect' => 'Perfect', 'person' => 'second'],
                'de.construction.imperative.perfect',
                'optional',
                null,
                [$auxiliaryForms['imperative'], $pastParticiple]
            );
        }

        if ($sourceInfo !== null) {
            foreach ($forms as &$form) {
                $form['sourceTitle'] = $sourceInfo['title'];
                $form['sourceLicense'] = $sourceInfo['license'];
                $form['sourceLicenseUrl'] = $sourceInfo['licenseUrl'];
                $form['sourceAttribution'] = $sourceInfo['attribution'];
            }
            unset($form);
        }

        return [
            'language' => 'de',
            'partOfSpeech' => 'verb',
            'lemma' => $lemma,
            'paradigmClass' => $paradigmClass,
            'generatorVersion' => 'de-tam-2',
            'transitivity' => 'unknown',
            'bases' => [],
            'forms' => $forms,
            'notes' => $imperativePerfectSupported
                ? ['The optional Imperativ Perfekt follows the supplied TAM specification and is not generalized beyond this lexeme pending grammar review.']
                : ['Imperativ Perfekt is not included unless the lexeme is explicitly marked as supporting it.'],
        ];
    }

    public function inflect(array $input): array
    {
        $lemma = MorphologyInput::requiredText($input, 'lemma');
        if (preg_match('/^\p{L}+$/u', $lemma) !== 1) {
            throw new InvalidArgumentException('German noun lemmas must be a single word.');
        }
        $gender = MorphologyInput::choice($input, 'gender', ['masculine', 'feminine', 'neuter']);
        $pluralEnding = MorphologyInput::choice($input, 'pluralEnding', ['s', 'e', 'er', 'en', 'n', 'none']);
        $plural = $lemma . ($pluralEnding === 'none' ? '' : $pluralEnding);
        $pluralDative = in_array($pluralEnding, ['e', 'er'], true)
            ? $plural . 'n'
            : $plural;
        $singularGenitive = $gender === 'feminine'
            ? $lemma
            : $lemma . (preg_match('/(?:[aeiouäöü]|er|el|en|chen|lein|ismus|us|um|ion|ung|heit|keit|schaft|tät|ik|ie|or|eur|ist)$/iu', $lemma) === 1 ? 's' : 'es');
        $cases = [
            'nominative' => 'Nominativ',
            'genitive' => 'Genitiv',
            'accusative' => 'Akkusativ',
            'dative' => 'Dativ',
        ];
        $forms = [];

        foreach (['singular', 'plural'] as $number) {
            foreach ($cases as $case => $caseLabel) {
                $definiteArticle = $number === 'singular'
                    ? self::singularDefiniteArticle($gender, $case)
                    : self::pluralDefiniteArticle($case);
                $nounSurface = $number === 'singular'
                    ? ($case === 'genitive' ? $singularGenitive : $lemma)
                    : ($case === 'dative' ? $pluralDative : $plural);

                $forms[] = self::nounForm(
                    $number,
                    $case,
                    $caseLabel,
                    'definite',
                    $definiteArticle . ' ' . $nounSurface,
                    $gender
                );

                if ($number === 'singular') {
                    $indefiniteArticle = self::singularIndefiniteArticle($gender, $case);
                    $forms[] = self::nounForm(
                        $number,
                        $case,
                        $caseLabel,
                        'indefinite',
                        $indefiniteArticle . ' ' . $nounSurface,
                        $gender
                    );
                } else {
                    $forms[] = self::nounForm(
                        $number,
                        $case,
                        $caseLabel,
                        'indefinite',
                        $nounSurface,
                        $gender
                    );
                }
            }
        }

        return [
            'language' => 'de',
            'partOfSpeech' => 'noun',
            'lemma' => $lemma,
            'generatorVersion' => 'de-noun-2',
            'declension' => [
                'pattern' => 'four-case singular and plural declension',
                'note' => 'This limited pattern returns Nominativ, Genitiv, Akkusativ, and Dativ for singular and plural. Gender and the plural ending are supplied; umlaut, irregular, and lexical genitive/dative alternations are not inferred.',
            ],
            'forms' => $forms,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function nounForm(
        string $number,
        string $case,
        string $caseLabel,
        string $articleType,
        string $surface,
        string $gender
    ): array {
        $articleLabel = $articleType === 'definite' ? 'bestimmt' : 'unbestimmt';
        return GeneratedForm::noun(
            $number . '_' . $articleType . '_' . $case,
            $caseLabel . ' · ' . $articleLabel,
            $surface,
            [
                'case' => $case,
                'number' => $number,
                'gender' => $gender,
                'articleType' => $articleType,
                'article' => $articleType === 'definite' ? 'definite' : ($number === 'singular' ? 'indefinite' : 'none'),
            ],
            'de.noun.' . $number . '.' . $articleType . '.' . $case,
            self::NOUN_SOURCE
        );
    }

    private static function singularDefiniteArticle(string $gender, string $case): string
    {
        $articles = [
            'masculine' => ['nominative' => 'der', 'genitive' => 'des', 'accusative' => 'den', 'dative' => 'dem'],
            'feminine' => ['nominative' => 'die', 'genitive' => 'der', 'accusative' => 'die', 'dative' => 'der'],
            'neuter' => ['nominative' => 'das', 'genitive' => 'des', 'accusative' => 'das', 'dative' => 'dem'],
        ];

        return $articles[$gender][$case];
    }

    private static function singularIndefiniteArticle(string $gender, string $case): string
    {
        $articles = [
            'masculine' => ['nominative' => 'ein', 'genitive' => 'eines', 'accusative' => 'einen', 'dative' => 'einem'],
            'feminine' => ['nominative' => 'eine', 'genitive' => 'einer', 'accusative' => 'eine', 'dative' => 'einer'],
            'neuter' => ['nominative' => 'ein', 'genitive' => 'eines', 'accusative' => 'ein', 'dative' => 'einem'],
        ];

        return $articles[$gender][$case];
    }

    private static function pluralDefiniteArticle(string $case): string
    {
        return [
            'nominative' => 'die',
            'genitive' => 'der',
            'accusative' => 'die',
            'dative' => 'den',
        ][$case];
    }
}
