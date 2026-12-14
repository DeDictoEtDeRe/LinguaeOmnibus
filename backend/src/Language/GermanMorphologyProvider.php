<?php
declare(strict_types=1);

namespace LinguaeOmnibus\Language;

use InvalidArgumentException;
use PDO;

final class GermanMorphologyProvider implements VerbMorphologyProvider, NounMorphologyProvider
{
    private const VERB_SOURCE = 'https://en.wiktionary.org/wiki/Appendix:German_verbs';
    private const NOUN_SOURCE = 'https://en.wikipedia.org/wiki/German_nouns';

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
<<<<<<< HEAD
=======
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
>>>>>>> 3b48e0c623bce3c4146b1d8f4d82629aaf2511dc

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
<<<<<<< HEAD
            'generatorVersion' => 'de-noun-3',
            'declension' => [
                'pattern' => 'four-case singular and plural declension',
                'note' => 'This limited pattern returns Nominativ, Genitiv, Akkusativ, and Dativ for singular and plural. '
                    . ($dbRecord !== null
                        ? 'Gender and plural ending cross-validated against the local lexicon.'
                        : 'Gender and the plural ending are user-supplied; the lemma is not in the local lexicon.'),
=======
            'generatorVersion' => 'de-noun-2',
            'declension' => [
                'pattern' => 'four-case singular and plural declension',
                'note' => 'This limited pattern returns Nominativ, Genitiv, Akkusativ, and Dativ for singular and plural. Gender and the plural ending are supplied; umlaut, irregular, and lexical genitive/dative alternations are not inferred.',
>>>>>>> 3b48e0c623bce3c4146b1d8f4d82629aaf2511dc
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
