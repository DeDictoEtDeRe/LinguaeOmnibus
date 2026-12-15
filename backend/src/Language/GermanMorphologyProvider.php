<?php
declare(strict_types=1);

namespace LinguaeOmnibus\Language;

use InvalidArgumentException;
use PDO;

final class GermanMorphologyProvider implements VerbMorphologyProvider, NounMorphologyProvider, AdjectiveMorphologyProvider, ConjunctionMorphologyProvider, PrepositionMorphologyProvider, AdverbMorphologyProvider, PronounMorphologyProvider, DeterminerMorphologyProvider, NumeralMorphologyProvider
{
    private const VERB_SOURCE = 'https://en.wiktionary.org/wiki/Appendix:German_verbs';
    private const NOUN_SOURCE = 'https://en.wikipedia.org/wiki/German_nouns';
    private const ADJ_SOURCE = 'https://en.wiktionary.org/wiki/Appendix:German_adjective_endings';

    private ?GermanVerbRepository $repository = null;

    private ?GermanNounRepository $nounRepository = null;

    public function __construct(
        ?GermanVerbRepository $repository = null,
        ?GermanNounRepository $nounRepository = null,
    ) {
        $this->repository = $repository;
        $this->nounRepository = $nounRepository;
    }

    public function conjugate(array $input): array
    {
        $lemma = MorphologyInput::requiredText($input, 'lemma');
        if (preg_match('/^\p{L}+$/u', $lemma) !== 1) {
            throw new InvalidArgumentException('German verb lemmas must be a single word.');
        }

        $requestedClass = MorphologyInput::choice($input, 'verbClass', ['database', 'weak-simple', 'strong-simple']);
        $sourceInfo = null;
        $imperativePerfectSupported = false;

        if ($requestedClass === 'database') {
            $record = ($this->repository ?? GermanVerbRepository::connect())->findByLemma(strtolower($lemma));
            if ($record === null) {
                throw new InvalidArgumentException(
                    'No German verb record was found for this lemma; choose weak-simple or strong-simple when that class is known.'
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

        if ($requestedClass === 'strong-simple') {
            $lower = strtolower($lemma);
            if (!str_ends_with($lower, 'en')) {
                throw new InvalidArgumentException('The supported German strong-verb pattern requires an infinitive ending in -en.');
            }
            $stem = substr($lemma, 0, -2);
            if ($stem === '') {
                throw new InvalidArgumentException('The German verb stem cannot be empty.');
            }

            $auxiliary = MorphologyInput::choice($input, 'auxiliary', ['unknown', 'haben', 'sein']);
            if ($auxiliary === 'unknown') {
                throw new InvalidArgumentException('Choose haben or sein as the strong verb\'s perfect auxiliary.');
            }

            $preterite3sg    = MorphologyInput::requiredText($input, 'preterite3sg');
            $pastParticiple  = MorphologyInput::requiredText($input, 'pastParticiple');
            $konjunktivIi3sg = MorphologyInput::requiredText($input, 'konjunktivIi3sg');
            $imperative      = MorphologyInput::requiredText($input, 'imperative2sg');

            $needsE   = preg_match('/[dt]$/i', $stem) === 1;
            $sibilant = preg_match('/(?:s|ss|s|x|z)$/iu', $stem) === 1;
            $present3sg        = $stem . ($needsE ? 'et' : 't');
            $base              = $lemma;
            $presentParticiple = $lemma . 'd';
            $paradigmClass     = 'strong-simple';
            $principalStatus   = 'generated';
            $pastStem          = $preterite3sg;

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

        if ($requestedClass === 'weak-simple' || $requestedClass === 'strong-simple') {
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
            'er ' . (($requestedClass === 'weak-simple' || $requestedClass === 'strong-simple') ? $pastStem : $preterite3sg),
            ['mood' => 'Indikativ', 'tense' => 'Präteritum', 'time' => 'Past', 'aspect' => 'Simple'] + $thirdPerson,
            'de.construction.indikativ.preterite',
            'mandatory',
            null,
            ['er', ($requestedClass === 'weak-simple' || $requestedClass === 'strong-simple') ? $pastStem : $preterite3sg]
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

    /**
     * Noun inflection with database cross-validation.
     *
     * When the lemma exists in german_noun_lexemes the user-supplied gender
     * and pluralEnding are validated against the stored values.  A mismatch
     * throws an InvalidArgumentException (HTTP 422).  When the lemma is not
     * in the database the user-supplied values are accepted but the result
     * carries a `validationNote` so the UI can flag the output as unverified.
     *
     * If the database is unavailable the endpoint still works: the user-supplied
     * values are accepted and a validationNote is attached.
     */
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

        // --- Cross-validate against the noun lexicon when available ---------
        $dbRecord = null;
        $lexiconUnavailable = false;
        if (in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            try {
                $dbRecord = ($this->nounRepository ??= GermanNounRepository::connect())->findByLemma($lemma);
            } catch (DataStoreUnavailable) {
                $lexiconUnavailable = true;
            }
        }

        $validationNote = null;

        if ($lexiconUnavailable) {
            $validationNote = 'The German noun lexicon is not available; the supplied gender and plural ending are accepted without verification.';
        } elseif ($dbRecord !== null) {
            if ($dbRecord['gender'] !== $gender) {
                throw new InvalidArgumentException(
                    "The lemma '{$lemma}' is recorded as {$dbRecord['gender']} in the lexicon, "
                    . "not {$gender}. Correct the gender selection and resubmit."
                );
            }
            if ($dbRecord['pluralEnding'] !== $pluralEnding) {
                $lexiconEnding = $dbRecord['pluralEnding'] === 'none' ? 'no ending' : '-' . $dbRecord['pluralEnding'];
                $userEnding = $pluralEnding === 'none' ? 'no ending' : '-' . $pluralEnding;
                throw new InvalidArgumentException(
                    "The lemma '{$lemma}' is recorded with plural ending '{$lexiconEnding}' "
                    . "in the lexicon, not '{$userEnding}'. Correct the plural ending and resubmit."
                );
            }
            // Umlaut note: the surface form is built from the base lemma;
            // the umlaut is a phonetic detail the display layer should handle.
            if ($dbRecord['umlaut']) {
                $validationNote = 'Umlaut is expected in the plural form; the surface form shows the base spelling without umlaut marking.';
            }
        } else {
            $validationNote = 'This lemma is not in the local lexicon; the supplied gender and plural ending are accepted without verification.';
        }

        // --- Build the forms -------------------------------------------------
        $plural = $lemma . ($pluralEnding === 'none' ? '' : $pluralEnding);
        $pluralDative = in_array($pluralEnding, ['e', 'er'], true)
            ? $plural . 'n'
            : $plural;
        $singularGenitive = $gender === 'feminine'
            ? $lemma
            : $lemma . (preg_match('/(?:[aeiou]|er|el|en|chen|lein|ismus|us|um|ion|ung|heit|keit|schaft|tt|ik|ie|or|eur|ist)$/iu', $lemma) === 1 ? 's' : 'es');
        $cases = [
            'nominative' => 'Nominativ',
            'genitive' => 'Genitiv',
            'accusative' => 'Akkusativ',
            'dative' => 'Dativ',
        ];
        $forms = [];
        $lexiconBacked = $dbRecord !== null;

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
                    $gender,
                    $lexiconBacked
                );

                if ($number === 'singular') {
                    $indefiniteArticle = self::singularIndefiniteArticle($gender, $case);
                    $forms[] = self::nounForm(
                        $number,
                        $case,
                        $caseLabel,
                        'indefinite',
                        $indefiniteArticle . ' ' . $nounSurface,
                        $gender,
                        $lexiconBacked
                    );
                } else {
                    $forms[] = self::nounForm(
                        $number,
                        $case,
                        $caseLabel,
                        'indefinite',
                        $nounSurface,
                        $gender,
                        $lexiconBacked
                    );
                }
            }
        }

        // Attach source attribution when the lemma came from the database
        if ($dbRecord !== null) {
            $sourceBlock = $dbRecord['source'];
            foreach ($forms as &$form) {
                $form['sourceTitle'] = $sourceBlock['title'];
                $form['sourceLicense'] = $sourceBlock['license'];
                $form['sourceLicenseUrl'] = $sourceBlock['licenseUrl'];
                $form['sourceAttribution'] = $sourceBlock['attribution'];
            }
            unset($form);
        }

        $result = [
            'language' => 'de',
            'partOfSpeech' => 'noun',
            'lemma' => $lemma,
            'generatorVersion' => 'de-noun-3',
            'declension' => [
                'pattern' => 'four-case singular and plural declension',
                'note' => 'This limited pattern returns Nominativ, Genitiv, Akkusativ, and Dativ for singular and plural. '
                    . ($dbRecord !== null
                        ? 'Gender and plural ending cross-validated against the local lexicon.'
                        : 'Gender and the plural ending are user-supplied; the lemma is not in the local lexicon.'),
            ],
            'forms' => $forms,
        ];

        if ($validationNote !== null) {
            $result['validationNote'] = $validationNote;
        }

        return $result;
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
        string $gender,
        bool $lexiconBacked = false
    ): array {
        $articleLabel = $articleType === 'definite' ? 'bestimmt' : 'unbestimmt';
        $form = GeneratedForm::noun(
            $number . '_' . $articleType . '_' . $case,
            $caseLabel . ' ' . $articleLabel,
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
        if ($lexiconBacked) {
            $form['status'] = 'attested';
        }
        return $form;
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


    /**
     * German adjective declension (strong / weak / mixed), adverb,
     * and comparative / superlative.
     *
     * Strong declension  = no article preceding the adjective.
     * Weak declension    = after the definite article (der, die, das).
     * Mixed declension   = after the indefinite article (ein, eine, ein).
     */
    public function inflectAdjective(array $input): array
    {
        $lemma = MorphologyInput::requiredText($input, 'lemma');
        if (preg_match('/^\p{L}+$/u', $lemma) !== 1) {
            throw new InvalidArgumentException('German adjective lemmas must be a single word.');
        }
        $articleType = MorphologyInput::choice($input, 'articleType', ['strong', 'weak', 'mixed']);
        $stem = $lemma;

        // Comparison
        $lower = strtolower($lemma);
        if (in_array($lower, ['gut', 'groß', 'gross'], true)) {
            $comparative = 'besser';
            $superlative = 'am besten';
        } elseif (in_array($lower, ['wohl'], true)) {
            $comparative = 'wohler';
            $superlative = 'am wohlsten';
        } elseif (preg_match('/(?:-el$|-er$|-em$|-es$|-en$)/i', $lemma)) {
            $comparative = $stem . 'er';
            $superlative = 'am ' . $stem . 'sten';
        } else {
            $comparative = $stem . 'er';
            $superlative = 'am ' . $stem . 'sten';
        }

        $adverb = $lemma;

        $strong = [
            'masculine' => ['nominative' => 'er', 'genitive' => 'en', 'accusative' => 'en', 'dative' => 'em'],
            'feminine'  => ['nominative' => 'e',  'genitive' => 'er', 'accusative' => 'e',  'dative' => 'er'],
            'neuter'    => ['nominative' => 'es', 'genitive' => 'en', 'accusative' => 'es', 'dative' => 'em'],
        ];
        $strongPlural = ['nominative' => 'e', 'genitive' => 'er', 'accusative' => 'e', 'dative' => 'en'];

        $weak = [
            'masculine' => ['nominative' => '',    'genitive' => 'en', 'accusative' => 'en', 'dative' => 'en'],
            'feminine'  => ['nominative' => '',    'genitive' => 'en', 'accusative' => '',    'dative' => 'en'],
            'neuter'    => ['nominative' => '',    'genitive' => 'en', 'accusative' => '',    'dative' => 'en'],
        ];
        $weakPlural = ['nominative' => '', 'genitive' => 'en', 'accusative' => '', 'dative' => 'en'];

        $mixed = [
            'masculine' => ['nominative' => 'er', 'genitive' => 'en', 'accusative' => 'en', 'dative' => 'en'],
            'feminine'  => ['nominative' => 'e',  'genitive' => 'en', 'accusative' => 'e',  'dative' => 'en'],
            'neuter'    => ['nominative' => 'es', 'genitive' => 'en', 'accusative' => 'es', 'dative' => 'en'],
        ];
        $mixedPlural = $weakPlural;

        $table = match ($articleType) {
            'strong' => ['singular' => $strong, 'plural' => $strongPlural],
            'weak'   => ['singular' => $weak,   'plural' => $weakPlural],
            'mixed'  => ['singular' => $mixed,  'plural' => $mixedPlural],
        };

        $cases = ['nominative' => 'Nominativ', 'genitive' => 'Genitiv', 'accusative' => 'Akkusativ', 'dative' => 'Dativ'];
        $genders = ['masculine', 'feminine', 'neuter'];

        $forms = [];
        $source = self::ADJ_SOURCE;
        $add = function (string $id, string $label, string $surface, array $features, string $ruleId) use (&$forms, $source): void {
            $forms[] = [
                'id' => $id,
                'label' => $label,
                'surface' => $surface,
                'features' => $features,
                'status' => 'generated',
                'ruleId' => $ruleId,
                'source' => $source,
            ];
        };

        foreach (['singular', 'plural'] as $number) {
            if ($number === 'singular') {
                foreach ($genders as $gender) {
                    foreach ($cases as $case => $caseLabel) {
                        $ending = $table['singular'][$gender][$case];
                        $add(
                            "adj_{$articleType}_sg_{$gender}_{$case}",
                            "{$caseLabel} · {$gender} · singular ({$articleType})",
                            $stem . $ending,
                            ['case' => $case, 'number' => 'singular', 'gender' => $gender, 'articleType' => $articleType],
                            "de.adj.{$articleType}.singular.{$gender}.{$case}"
                        );
                    }
                }
            } else {
                foreach ($cases as $case => $caseLabel) {
                    $ending = $table['plural'][$case];
                    $add(
                        "adj_{$articleType}_pl_{$case}",
                        "{$caseLabel} · plural ({$articleType})",
                        $stem . $ending,
                        ['case' => $case, 'number' => 'plural', 'articleType' => $articleType],
                        "de.adj.{$articleType}.plural.{$case}"
                    );
                }
            }
        }

        $add('adverb', 'Adverb (unflektiert)', $adverb, ['role' => 'adverb'], 'de.adj.adverb');
        $add('comparative', 'Komparativ', $comparative, ['degree' => 'comparative'], 'de.adj.comparative');
        $add('superlative', 'Superlativ', $superlative, ['degree' => 'superlative'], 'de.adj.superlative');

        return [
            'language' => 'de',
            'partOfSpeech' => 'adjective',
            'lemma' => $lemma,
            'paradigmClass' => $articleType,
            'generatorVersion' => 'de-adj-1',
            'forms' => $forms,
            'notes' => [
                'Strong declension: the adjective carries the full case, gender, and number marking when no article is present. '
                . 'Weak declension: after the definite article the ending is usually -e or -en. '
                . 'Mixed declension: after ein/eine/ein the nominative singular uses strong endings; all other slots use weak endings. '
                . 'Adverb form is uninflected for regular adjectives.',
            ],
        ];
    }

    // ─── Conjunctions ───
    public function inflectConjunction(array $input): array
    {
        $lemma = MorphologyInput::requiredText($input, 'lemma');
        $type = MorphologyInput::choice($input, 'conjunctionType', ['coordinating', 'subordinating', 'connecting', 'adverbial']);
        $source = 'https://en.wiktionary.org/wiki/Appendix:German_conjunctions';

        $conjunctions = [
            'coordinating' => [
                'und' => 'and', 'oder' => 'or', 'aber' => 'but', 'denn' => 'for (because)',
                'sondern' => 'but rather', 'sonst' => 'otherwise',
            ],
            'subordinating' => [
                'weil' => 'because', 'dass' => 'that', 'wenn' => 'if / when',
                'obwohl' => 'although', 'während' => 'while', 'damit' => 'so that',
                'dass' => 'that', 'falls' => 'in case', 'bis' => 'until',
            ],
            'connecting' => [
                'deswegen' => 'therefore', 'daher' => 'therefore', 'also' => 'so',
                'folglich' => 'consequently', 'somit' => 'thus', 'insofern' => 'insofar as',
                'jedoch' => 'however', 'demnach' => 'accordingly',
            ],
            'adverbial' => [
                'allerdings' => 'indeed', 'eigentlich' => 'actually', 'übrigens' => 'by the way',
                'natürlich' => 'naturally', 'vielleicht' => 'perhaps', 'allerdings' => 'certainly',
            ],
        ];

        $meaning = $conjunctions[$type][$lemma] ?? null;
        if ($meaning === null) {
            throw new \InvalidArgumentException("The conjunction '{$lemma}' is not in the supported {$type} list.");
        }

        $forms = [
            ['id' => 'base', 'label' => 'Base form', 'surface' => $lemma, 'features' => ['type' => $type], 'status' => 'attested', 'ruleId' => 'de.conj.' . $type, 'source' => $source],
        ];

        return [
            'language' => 'de',
            'partOfSpeech' => 'conjunction',
            'lemma' => $lemma,
            'paradigmClass' => $type,
            'generatorVersion' => 'de-conj-1',
            'forms' => $forms,
            'englishMeanings' => [$meaning],
        ];
    }

    // ─── Prepositions ───
    public function inflectPreposition(array $input): array
    {
        $lemma = MorphologyInput::requiredText($input, 'lemma');
        $governsCase = MorphologyInput::choice($input, 'governsCase', ['accusative', 'dative', 'both', 'genitive']);
        $source = 'https://en.wiktionary.org/wiki/Appendix:German_prepositions';

        $known = [
            'accusative' => ['in', 'an', 'auf', 'hinter', 'über', 'ohne', 'für', 'um', 'durch', 'gegen', 'entlang'],
            'dative'     => ['aus', 'bei', 'mit', 'nach', 'seit', 'von', 'außer', 'gegenüber', 'statt'],
            'both'       => ['an', 'in', 'auf', 'hinter', 'über', 'vor', 'unter', 'zwischen', 'bei'],
            'genitive'   => ['wegen', 'trotz', 'statt', 'während', 'anlässlich'],
        ];

        $meaning = match (true) {
            $governsCase === 'both' => 'accusative (wo?) or dative (woran?/wozu?)',
            $governsCase === 'accusative' => 'accusative',
            $governsCase === 'dative' => 'dative',
            $governsCase === 'genitive' => 'genitive (formal)',
            default => 'unknown',
        };

        $forms = [
            ['id' => 'base', 'label' => 'Preposition (' . $governsCase . ' case)', 'surface' => $lemma, 'features' => ['governsCase' => $governsCase], 'status' => 'attested', 'ruleId' => 'de.prep.' . $governsCase, 'source' => $source],
        ];

        return [
            'language' => 'de',
            'partOfSpeech' => 'preposition',
            'lemma' => $lemma,
            'paradigmClass' => $governsCase,
            'generatorVersion' => 'de-prep-1',
            'forms' => $forms,
            'notes' => ['German two-way prepositions (Wechselpräpositionen) govern the accusative for direction (wohin?) and the dative for location (wo?).'],
        ];
    }

    // ─── Adverbs ───
    public function inflectAdverb(array $input): array
    {
        $lemma = MorphologyInput::requiredText($input, 'lemma');
        $type = MorphologyInput::choice($input, 'adverbType', ['manner', 'time', 'place', 'degree', 'frequency', 'concessive']);
        $source = 'https://en.wiktionary.org/wiki/Appendix:German_adverbs';

        $manner = $lemma; // uninflected
        $comparative = $manner . 'er';
        $superlative = 'am ' . $manner . 'sten';

        $forms = [
            ['id' => 'base', 'label' => 'Adverb (unflektiert)', 'surface' => $manner, 'features' => ['role' => 'adverb', 'type' => $type], 'status' => 'generated', 'ruleId' => 'de.adv.base', 'source' => $source],
            ['id' => 'comparative', 'label' => 'Komparativ', 'surface' => $comparative, 'features' => ['degree' => 'comparative'], 'status' => 'generated', 'ruleId' => 'de.adv.comparative', 'source' => $source],
            ['id' => 'superlative', 'label' => 'Superlativ', 'surface' => $superlative, 'features' => ['degree' => 'superlative'], 'status' => 'generated', 'ruleId' => 'de.adv.superlative', 'source' => $source],
        ];

        return [
            'language' => 'de',
            'partOfSpeech' => 'adverb',
            'lemma' => $lemma,
            'paradigmClass' => $type,
            'generatorVersion' => 'de-adv-1',
            'forms' => $forms,
        ];
    }

    // ─── Pronouns ───
    public function inflectPronoun(array $input): array
    {
        $person = MorphologyInput::choice($input, 'person', ['first', 'second', 'third']);
        $gender = MorphologyInput::choice($input, 'gender', ['masculine', 'feminine', 'neuter', 'plural']);
        $type = MorphologyInput::choice($input, 'pronounType', ['personal', 'possessive', 'reflexive', 'demonstrative', 'interrogative']);
        $source = 'https://en.wiktionary.org/wiki/Appendix:German_pronouns';

        $personal = [
            'first' => ['singular' => 'ich', 'plural' => 'wir'],
            'second' => ['singular' => 'du', 'plural' => 'ihr'],
            'third' => ['masculine' => 'er', 'feminine' => 'sie', 'neuter' => 'es', 'plural' => 'sie'],
        ];

        $cases = ['nominative' => 'Nominativ', 'accusative' => 'Akkusativ', 'dative' => 'Dativ', 'genitive' => 'Genitiv'];

        $forms = [];
        foreach ($cases as $case => $label) {
            $val = match ($case) {
                'nominative' => $personal[$person][$gender === 'plural' ? 'plural' : ($person === 'third' ? $gender : 'singular')] ?? '—',
                'accusative' => match ($person) {
                    'first' => $gender === 'plural' ? 'uns' : 'mich',
                    'second' => $gender === 'plural' ? 'euch' : 'dich',
                    'third' => match ($gender) { 'masculine' => 'ihn', 'feminine' => 'sie', 'neuter' => 'es', 'plural' => 'sie' },
                },
                'dative' => match ($person) {
                    'first' => $gender === 'plural' ? 'uns' : 'mir',
                    'second' => $gender === 'plural' ? 'euch' : 'dir',
                    'third' => match ($gender) { 'masculine' => 'ihm', 'feminine' => 'ihr', 'neuter' => 'ihm', 'plural' => 'ihnen' },
                },
                'genitive' => match ($person) {
                    'third' => match ($gender) { 'masculine' => 'seiner', 'feminine' => 'ihrer', 'neuter' => 'seiner', 'plural' => 'ihrer' },
                    default => '—',
                },
            };
            $forms[] = ['id' => 'personal_' . $case, 'label' => $label, 'surface' => $val, 'features' => ['case' => $case, 'person' => $person, 'gender' => $gender], 'status' => 'attested', 'ruleId' => 'de.pron.personal.' . $case, 'source' => $source];
        }

        return [
            'language' => 'de',
            'partOfSpeech' => 'pronoun',
            'lemma' => $person . ' person ' . $gender,
            'paradigmClass' => $type,
            'generatorVersion' => 'de-pron-1',
            'forms' => $forms,
        ];
    }

    // ─── Determiners ───
    public function inflectDeterminer(array $input): array
    {
        $type = MorphologyInput::choice($input, 'determinerType', ['definite', 'indefinite', 'possessive', 'negative', 'interrogative', 'demonstrative']);
        $gender = MorphologyInput::choice($input, 'gender', ['masculine', 'feminine', 'neuter']);
        $number = MorphologyInput::choice($input, 'number', ['singular', 'plural']);
        $case = MorphologyInput::choice($input, 'case', ['nominative', 'genitive', 'accusative', 'dative']);
        $source = 'https://en.wiktionary.org/wiki/Appendix:German_determiners';

        $tables = [
            'definite' => [
                'masculine' => ['nominative' => 'der', 'genitive' => 'des', 'accusative' => 'den', 'dative' => 'dem'],
                'feminine' => ['nominative' => 'die', 'genitive' => 'der', 'accusative' => 'die', 'dative' => 'der'],
                'neuter' => ['nominative' => 'das', 'genitive' => 'des', 'accusative' => 'das', 'dative' => 'dem'],
                'plural' => ['nominative' => 'die', 'genitive' => 'der', 'accusative' => 'die', 'dative' => 'den'],
            ],
            'indefinite' => [
                'masculine' => ['nominative' => 'ein', 'genitive' => 'eines', 'accusative' => 'einen', 'dative' => 'einem'],
                'feminine' => ['nominative' => 'eine', 'genitive' => 'einer', 'accusative' => 'eine', 'dative' => 'einer'],
                'neuter' => ['nominative' => 'ein', 'genitive' => 'eines', 'accusative' => 'ein', 'dative' => 'einem'],
                'plural' => ['nominative' => '', 'genitive' => '', 'accusative' => '', 'dative' => ''],
            ],
            'possessive' => [
                'masculine' => ['nominative' => 'meiner', 'genitive' => 'meines', 'accusative' => 'meinen', 'dative' => 'meinem'],
                'feminine' => ['nominative' => 'meine', 'genitive' => 'meiner', 'accusative' => 'meine', 'dative' => 'meiner'],
                'neuter' => ['nominative' => 'meines', 'genitive' => 'meines', 'accusative' => 'meines', 'dative' => 'meinem'],
                'plural' => ['nominative' => 'meine', 'genitive' => 'meiner', 'accusative' => 'meine', 'dative' => 'meinen'],
            ],
            'negative' => [
                'masculine' => ['nominative' => 'kein', 'genitive' => 'keines', 'accusative' => 'keinen', 'dative' => 'keinem'],
                'feminine' => ['nominative' => 'keine', 'genitive' => 'keiner', 'accusative' => 'keine', 'dative' => 'keiner'],
                'neuter' => ['nominative' => 'kein', 'genitive' => 'keines', 'accusative' => 'kein', 'dative' => 'keinem'],
                'plural' => ['nominative' => 'keine', 'genitive' => 'keiner', 'accusative' => 'keine', 'dative' => 'keinen'],
            ],
            'interrogative' => [
                'masculine' => ['nominative' => 'welcher', 'genitive' => 'welches', 'accusative' => 'welchen', 'dative' => 'welchem'],
                'feminine' => ['nominative' => 'welche', 'genitive' => 'welcher', 'accusative' => 'welche', 'dative' => 'welcher'],
                'neuter' => ['nominative' => 'welches', 'genitive' => 'welches', 'accusative' => 'welches', 'dative' => 'welchem'],
                'plural' => ['nominative' => 'welche', 'genitive' => 'welcher', 'accusative' => 'welche', 'dative' => 'welchen'],
            ],
            'demonstrative' => [
                'masculine' => ['nominative' => 'dieser', 'genitive' => 'dieses', 'accusative' => 'diesen', 'dative' => 'diesem'],
                'feminine' => ['nominative' => 'diese', 'genitive' => 'dieser', 'accusative' => 'diese', 'dative' => 'dieser'],
                'neuter' => ['nominative' => 'dieses', 'genitive' => 'dieses', 'accusative' => 'dieses', 'dative' => 'diesem'],
                'plural' => ['nominative' => 'diese', 'genitive' => 'dieser', 'accusative' => 'diese', 'dative' => 'diesen'],
            ],
        ];

        $slot = $number === 'plural' ? 'plural' : $gender;
        $surface = $tables[$type][$slot][$case];

        $forms = [
            ['id' => 'det_' . $type . '_' . $number . '_' . $case, 'label' => ucfirst($case) . ' ' . $number . ' ' . $type, 'surface' => $surface, 'features' => ['case' => $case, 'number' => $number, 'gender' => $gender, 'type' => $type], 'status' => 'attested', 'ruleId' => 'det.' . $type . '.' . $case, 'source' => $source],
        ];

        return [
            'language' => 'de',
            'partOfSpeech' => 'determiner',
            'lemma' => $type,
            'paradigmClass' => $type,
            'generatorVersion' => 'de-det-1',
            'forms' => $forms,
        ];
    }

    // ─── Numerals ───
    public function inflectNumeral(array $input): array
    {
        $value = (int) MorphologyInput::requiredText($input, 'value');
        $type = MorphologyInput::choice($input, 'numeralType', ['cardinal', 'ordinal']);
        $source = 'https://en.wiktionary.org/wiki/Appendix:German_numerals';

        $cardinals = ['null','eins','zwei','drei','vier','fünf','sechs','sieben','acht','neun','zehn',
            'elf','zwölf','dreizehn','vierzehn','fünfzehn','sechzehn','siebzehn','achtzehn','neunzehn','zwanzig'];
        $ordinals = ['erster','zweiter','dritter','vierter','fünfter','sechster','siebter','achter','neunter','zehnter'];

        // Ordinals are 1-based (1→erster, 2→zweiter…); cardinals are 0-based.
        $index = $type === 'ordinal' ? $value - 1 : $value;
        $surface = $type === 'cardinal' ? ($index >= 0 && $index < count($cardinals) ? $cardinals[$index] : (string)$value) : ($index >= 0 && $index < count($ordinals) ? $ordinals[$index] : $value . '.');

        $forms = [
            ['id' => 'num_' . $type . '_' . $value, 'label' => ucfirst($type) . ' ' . $value, 'surface' => $surface, 'features' => ['value' => $value, 'type' => $type], 'status' => 'attested', 'ruleId' => 'de.num.' . $type, 'source' => $source],
        ];

        return [
            'language' => 'de',
            'partOfSpeech' => 'numeral',
            'lemma' => (string)$value,
            'paradigmClass' => $type,
            'generatorVersion' => 'de-num-1',
            'forms' => $forms,
        ];
    }
}
