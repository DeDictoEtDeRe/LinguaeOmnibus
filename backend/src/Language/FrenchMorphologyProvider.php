<?php
declare(strict_types=1);

namespace LinguaeOmnibus\Language;

use InvalidArgumentException;

final class FrenchMorphologyProvider implements VerbMorphologyProvider, NounMorphologyProvider
{
    private const ER_VERB_SOURCE = 'https://www.lawlessfrench.com/verb-conjugations/regular-er-verbs/';
    private const IR_VERB_SOURCE = 'https://www.lawlessfrench.com/verb-conjugations/regular-ir-verbs/';
    private const RE_VERB_SOURCE = 'https://www.lawlessfrench.com/verb-conjugations/regular-re-verbs/';
    private const ALLER_SOURCE = 'https://www.lawlessfrench.com/verb-conjugations/aller/';
    private const NEAR_FUTURE_SOURCE = 'https://www.lawlessfrench.com/grammar/aller-near-future/';
    private const PROGRESSIVE_SOURCE = 'https://www.lawlessfrench.com/grammar/etre-en-train-de/';
    private const PAST_IMPERATIVE_SOURCE = 'https://www.lawlessfrench.com/grammar/past-imperative/';
    private const NOUN_SOURCE = 'https://en.wiktionary.org/wiki/Appendix:French_nouns';
    private const IRREGULAR_IR_LEMMAS = [
        'acquérir', 'assaillir', 'bouillir', 'courir', 'cueillir', 'dormir', 'fuir',
        'mourir', 'mentir', 'offrir', 'ouvrir', 'partir', 'sentir', 'servir', 'sortir',
        'souffrir', 'tenir', 'venir', 'vêtir',
    ];
    private const IRREGULAR_RE_LEMMAS = [
        'avoir', 'aller', 'battre', 'boire', 'conclure', 'connaître', 'coudre',
        'croire', 'dire', 'devoir', 'être', 'faire', 'lire', 'mettre', 'moudre',
        'plaire', 'prendre', 'pouvoir', 'recevoir', 'résoudre', 'rire', 'rompre',
        'savoir', 'suivre', 'taire', 'valoir', 'vivre', 'voir', 'vouloir',
    ];

    public function conjugate(array $input): array
    {
        $lemma = MorphologyInput::requiredText($input, 'lemma');
        $verbClass = MorphologyInput::choice(
            $input,
            'verbClass',
            ['irregular-aller', 'regular-er', 'regular-ir', 'regular-re']
        );
        $lower = strtolower($lemma);
        $isAller = $verbClass === 'irregular-aller';
        $isRegularEr = $verbClass === 'regular-er';
        $isRegularIr = $verbClass === 'regular-ir';
        $isRegularRe = $verbClass === 'regular-re';
        if ($isAller && $lower !== 'aller') {
            throw new InvalidArgumentException('The irregular French profile currently supports only aller.');
        }

        if ($isRegularEr && (!str_ends_with($lower, 'er') || $lower === 'aller')) {
            throw new InvalidArgumentException('The regular -er pattern requires a regular infinitive ending in -er other than aller.');
        }
        if ($isRegularIr && !str_ends_with($lower, 'ir')) {
            throw new InvalidArgumentException('The regular -ir pattern requires an infinitive ending in -ir.');
        }
        if ($isRegularIr && in_array($lower, self::IRREGULAR_IR_LEMMAS, true)) {
            throw new InvalidArgumentException('This -ir verb is irregular and requires a separate lexeme profile.');
        }
        if ($isRegularRe && !str_ends_with($lower, 're')) {
            throw new InvalidArgumentException('The regular -re pattern requires an infinitive ending in -re.');
        }
        if ($isRegularRe && in_array($lower, self::IRREGULAR_RE_LEMMAS, true)) {
            throw new InvalidArgumentException('This -re verb is irregular and requires a separate lexeme profile.');
        }

        if ($isAller) {
            $auxiliary = 'être';
            $present3sg = 'va';
            $imperfect3sg = 'allait';
            $pastSimple3sg = 'alla';
            $future3sg = 'ira';
            $conditional3sg = 'irait';
            $subjunctivePresent3sg = 'aille';
            $subjunctiveImperfect3sg = 'allât';
            $imperative2sg = 'va';
            $pastParticiple = 'allé';
            $presentParticiple = 'allant';
            $source = self::ALLER_SOURCE;
            $rulePrefix = 'fr.verb.aller';
        } elseif ($isRegularEr) {
            $auxiliary = MorphologyInput::choice($input, 'auxiliary', ['avoir', 'être']);
            $stem = substr($lemma, 0, -2);
            if (preg_match('/(?:g|c)$/i', $stem) === 1) {
                throw new InvalidArgumentException('French -ger and -cer spelling-change verbs are not included in this regular pattern.');
            }
            $present3sg = $stem . 'e';
            $imperfect3sg = $stem . 'ait';
            $pastSimple3sg = $stem . 'a';
            $future3sg = $lemma . 'a';
            $conditional3sg = $lemma . 'ait';
            $subjunctivePresent3sg = $stem . 'e';
            $subjunctiveImperfect3sg = $stem . 'ât';
            $imperative2sg = $stem . 'e';
            $pastParticiple = $stem . 'é';
            $presentParticiple = $stem . 'ant';
            $source = self::ER_VERB_SOURCE;
            $rulePrefix = 'fr.verb.regular-er';
        } elseif ($isRegularIr) {
            $auxiliary = MorphologyInput::choice($input, 'auxiliary', ['avoir', 'être']);
            $stem = substr($lemma, 0, -2);
            $present3sg = $stem . 'it';
            $imperfect3sg = $stem . 'issait';
            $pastSimple3sg = $stem . 'it';
            $future3sg = $lemma . 'a';
            $conditional3sg = $lemma . 'ait';
            $subjunctivePresent3sg = $stem . 'isse';
            $subjunctiveImperfect3sg = $stem . 'ît';
            $imperative2sg = $stem . 'is';
            $pastParticiple = $stem . 'i';
            $presentParticiple = $stem . 'issant';
            $source = self::IR_VERB_SOURCE;
            $rulePrefix = 'fr.verb.regular-ir';
        } else {
            $auxiliary = MorphologyInput::choice($input, 'auxiliary', ['avoir', 'être']);
            $stem = substr($lemma, 0, -2);
            $present3sg = $stem;
            $imperfect3sg = $stem . 'ait';
            $pastSimple3sg = $stem . 'it';
            $future3sg = $stem . 'ra';
            $conditional3sg = $stem . 'rait';
            $subjunctivePresent3sg = $stem . 'e';
            $subjunctiveImperfect3sg = $stem . 'ît';
            $imperative2sg = $stem . 's';
            $pastParticiple = $stem . 'u';
            $presentParticiple = $stem . 'ant';
            $source = self::RE_VERB_SOURCE;
            $rulePrefix = 'fr.verb.regular-re';
        }

        $auxiliaryForms = [
            'avoir' => [
                'present' => 'a',
                'imperfect' => 'avait',
                'future' => 'aura',
                'pastSimple' => 'eut',
                'subjunctivePresent' => 'ait',
                'subjunctiveImperfect' => 'eût',
                'conditional' => 'aurait',
                'imperative' => 'Aie',
            ],
            'être' => [
                'present' => 'est',
                'imperfect' => 'était',
                'future' => 'sera',
                'pastSimple' => 'fut',
                'subjunctivePresent' => 'soit',
                'subjunctiveImperfect' => 'fût',
                'conditional' => 'serait',
                'imperative' => 'Sois',
            ],
        ][$auxiliary];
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
            ?string $variantOf = null,
            ?string $formSource = null
        ) use (&$forms, $source): void {
            $forms[] = GeneratedForm::verb(
                $id,
                $label,
                $surface,
                $features,
                $ruleId,
                $formSource ?? $source,
                'generated',
                $components,
                $section,
                $requirement,
                $variantOf
            );
        };
        $thirdSingular = ['person' => 'third', 'number' => 'singular'];

        $presentParadigm = match ($verbClass) {
            'irregular-aller' => [
                ['1sg', '1st person singular', 'first', 'singular', 'vais'],
                ['2sg', '2nd person singular', 'second', 'singular', 'vas'],
                ['3sg', '3rd person singular', 'third', 'singular', 'va'],
                ['1pl', '1st person plural', 'first', 'plural', 'allons'],
                ['2pl', '2nd person plural', 'second', 'plural', 'allez'],
                ['3pl', '3rd person plural', 'third', 'plural', 'vont'],
            ],
            'regular-er' => [
                ['1sg', '1st person singular', 'first', 'singular', $stem . 'e'],
                ['2sg', '2nd person singular', 'second', 'singular', $stem . 'es'],
                ['3sg', '3rd person singular', 'third', 'singular', $stem . 'e'],
                ['1pl', '1st person plural', 'first', 'plural', $stem . 'ons'],
                ['2pl', '2nd person plural', 'second', 'plural', $stem . 'ez'],
                ['3pl', '3rd person plural', 'third', 'plural', $stem . 'ent'],
            ],
            'regular-ir' => [
                ['1sg', '1st person singular', 'first', 'singular', $stem . 'is'],
                ['2sg', '2nd person singular', 'second', 'singular', $stem . 'is'],
                ['3sg', '3rd person singular', 'third', 'singular', $stem . 'it'],
                ['1pl', '1st person plural', 'first', 'plural', $stem . 'issons'],
                ['2pl', '2nd person plural', 'second', 'plural', $stem . 'issez'],
                ['3pl', '3rd person plural', 'third', 'plural', $stem . 'issent'],
            ],
            'regular-re' => [
                ['1sg', '1st person singular', 'first', 'singular', $stem . 's'],
                ['2sg', '2nd person singular', 'second', 'singular', $stem . 's'],
                ['3sg', '3rd person singular', 'third', 'singular', $stem],
                ['1pl', '1st person plural', 'first', 'plural', $stem . 'ons'],
                ['2pl', '2nd person plural', 'second', 'plural', $stem . 'ez'],
                ['3pl', '3rd person plural', 'third', 'plural', $stem . 'ent'],
            ],
        };
        foreach ($presentParadigm as [$id, $personLabel, $person, $number, $surface]) {
            $forms[] = GeneratedForm::verb(
                'present_' . $id,
                'Présent · ' . $personLabel,
                $surface,
                ['tense' => 'present', 'mood' => 'Indicatif', 'person' => $person, 'number' => $number],
                $rulePrefix . '.present',
                $source,
                'generated',
                null,
                'Core Forms'
            );
        }
        $forms[] = GeneratedForm::verb(
            'infinitive',
            'Infinitive',
            $lemma,
            ['nonFinite' => 'infinitive'],
            $rulePrefix . '.infinitive',
            $source,
            'generated',
            null,
            'Core Forms'
        );
        $forms[] = GeneratedForm::verb(
            'past_participle',
            'Past participle',
            $pastParticiple,
            ['nonFinite' => 'past participle'],
            $rulePrefix . '.past-participle',
            $source,
            'generated',
            null,
            'Core Forms'
        );

        $addForm('Indicatif', 'indicatif_present', 'Présent', 'il ' . $present3sg,
            ['mood' => 'Indicatif', 'tense' => 'Présent', 'time' => 'Present', 'aspect' => 'Simple / Imperfective'] + $thirdSingular,
            'fr.construction.indicatif.present', 'mandatory', ['il', $present3sg]);
        $addForm('Indicatif', 'indicatif_passe_compose', 'Passé composé', 'il ' . $auxiliaryForms['present'] . ' ' . $pastParticiple,
            ['mood' => 'Indicatif', 'tense' => 'Passé composé', 'time' => 'Past', 'aspect' => 'Perfect / Accomplished'] + $thirdSingular,
            'fr.construction.indicatif.passe-compose', 'mandatory', ['il', $auxiliaryForms['present'], $pastParticiple]);
        $addForm('Indicatif', 'indicatif_imparfait', 'Imparfait', 'il ' . $imperfect3sg,
            ['mood' => 'Indicatif', 'tense' => 'Imparfait', 'time' => 'Past', 'aspect' => 'Imperfective'] + $thirdSingular,
            'fr.construction.indicatif.imparfait', 'mandatory', ['il', $imperfect3sg]);
        $addForm('Indicatif', 'indicatif_plus_que_parfait', 'Plus-que-parfait', 'il ' . $auxiliaryForms['imperfect'] . ' ' . $pastParticiple,
            ['mood' => 'Indicatif', 'tense' => 'Plus-que-parfait', 'time' => 'Past', 'aspect' => 'Perfect / Accomplished'] + $thirdSingular,
            'fr.construction.indicatif.plus-que-parfait', 'mandatory', ['il', $auxiliaryForms['imperfect'], $pastParticiple]);
        $addForm('Indicatif', 'indicatif_passe_simple', 'Passé simple', 'il ' . $pastSimple3sg,
            ['mood' => 'Indicatif', 'tense' => 'Passé simple', 'time' => 'Past', 'aspect' => 'Simple / Perfective', 'register' => 'literary'] + $thirdSingular,
            'fr.construction.indicatif.passe-simple', 'optional', ['il', $pastSimple3sg]);
        $addForm('Indicatif', 'indicatif_passe_anterieur', 'Passé antérieur', 'il ' . $auxiliaryForms['pastSimple'] . ' ' . $pastParticiple,
            ['mood' => 'Indicatif', 'tense' => 'Passé antérieur', 'time' => 'Past', 'aspect' => 'Perfect / Accomplished', 'register' => 'literary'] + $thirdSingular,
            'fr.construction.indicatif.passe-anterieur', 'optional', ['il', $auxiliaryForms['pastSimple'], $pastParticiple]);
        $addForm('Indicatif', 'indicatif_futur_simple', 'Futur simple', 'il ' . $future3sg,
            ['mood' => 'Indicatif', 'tense' => 'Futur simple', 'time' => 'Future', 'aspect' => 'Simple'] + $thirdSingular,
            'fr.construction.indicatif.futur-simple', 'mandatory', ['il', $future3sg]);
        $addForm('Indicatif', 'indicatif_futur_anterieur', 'Futur antérieur', 'il ' . $auxiliaryForms['future'] . ' ' . $pastParticiple,
            ['mood' => 'Indicatif', 'tense' => 'Futur antérieur', 'time' => 'Future', 'aspect' => 'Perfect / Accomplished'] + $thirdSingular,
            'fr.construction.indicatif.futur-anterieur', 'mandatory', ['il', $auxiliaryForms['future'], $pastParticiple]);
        $addForm('Indicatif', 'indicatif_futur_proche', 'Futur proche (périphrastique)', 'il va ' . $lemma,
            ['mood' => 'Indicatif', 'tense' => 'Futur proche', 'time' => 'Future', 'aspect' => 'Prospective'] + $thirdSingular,
            'fr.construction.indicatif.futur-proche', 'mandatory', ['il', 'va', $lemma], null, self::NEAR_FUTURE_SOURCE);
        $deParticle = preg_match('/^[aeiouyàâäéèêëîïôöùûü]/iu', $lemma) === 1 ? "d'" : 'de ';
        $addForm('Indicatif', 'indicatif_passe_recent', 'Passé récent (périphrastique)', 'il vient ' . $deParticle . $lemma,
            ['mood' => 'Indicatif', 'tense' => 'Passé récent', 'time' => 'Past', 'aspect' => 'Retrospective'] + $thirdSingular,
            'fr.construction.indicatif.passe-recent', 'mandatory', ['il', 'vient', 'de', $lemma]);
        $addForm('Indicatif', 'indicatif_present_progressif', 'Présent progressif (périphrastique)', 'il est en train ' . $deParticle . $lemma,
            ['mood' => 'Indicatif', 'tense' => 'Présent progressif', 'time' => 'Present', 'aspect' => 'Progressive'] + $thirdSingular,
            'fr.construction.indicatif.progressive', 'optional', ['il', 'est', 'en train de', $lemma], null, self::PROGRESSIVE_SOURCE);

        $addForm('Subjonctif', 'subjonctif_present', 'Présent', 'qu’il ' . $subjunctivePresent3sg,
            ['mood' => 'Subjonctif', 'tense' => 'Présent', 'time' => 'Present / Future', 'aspect' => 'Simple / Unaccomplished'] + $thirdSingular,
            'fr.construction.subjonctif.present', 'mandatory', ['qu’il', $subjunctivePresent3sg]);
        $addForm('Subjonctif', 'subjonctif_passe', 'Passé', 'qu’il ' . $auxiliaryForms['subjunctivePresent'] . ' ' . $pastParticiple,
            ['mood' => 'Subjonctif', 'tense' => 'Passé', 'time' => 'Past / Anterior', 'aspect' => 'Perfect / Accomplished'] + $thirdSingular,
            'fr.construction.subjonctif.passe', 'mandatory', ['qu’il', $auxiliaryForms['subjunctivePresent'], $pastParticiple]);
        $addForm('Subjonctif', 'subjonctif_imparfait', 'Imparfait', 'qu’il ' . $subjunctiveImperfect3sg,
            ['mood' => 'Subjonctif', 'tense' => 'Imparfait', 'time' => 'Past', 'aspect' => 'Imperfective', 'register' => 'literary'] + $thirdSingular,
            'fr.construction.subjonctif.imparfait', 'optional', ['qu’il', $subjunctiveImperfect3sg]);
        $subjunctivePluperfect = 'qu’il ' . $auxiliaryForms['subjunctiveImperfect'] . ' ' . $pastParticiple;
        $addForm('Subjonctif', 'subjonctif_plus_que_parfait', 'Plus-que-parfait', $subjunctivePluperfect,
            ['mood' => 'Subjonctif', 'tense' => 'Plus-que-parfait', 'time' => 'Past', 'aspect' => 'Perfect / Accomplished', 'register' => 'literary'] + $thirdSingular,
            'fr.construction.subjonctif.plus-que-parfait', 'optional', ['qu’il', $auxiliaryForms['subjunctiveImperfect'], $pastParticiple]);

        $addForm('Conditionnel', 'conditionnel_present', 'Présent', 'il ' . $conditional3sg,
            ['mood' => 'Conditionnel', 'tense' => 'Présent', 'time' => 'Present / Future-in-Past', 'aspect' => 'Simple / Unaccomplished'] + $thirdSingular,
            'fr.construction.conditionnel.present', 'mandatory', ['il', $conditional3sg]);
        $addForm('Conditionnel', 'conditionnel_passe_premiere_forme', 'Passé (1re forme)', 'il ' . $auxiliaryForms['conditional'] . ' ' . $pastParticiple,
            ['mood' => 'Conditionnel', 'tense' => 'Passé (1re forme)', 'time' => 'Past', 'aspect' => 'Perfect / Accomplished'] + $thirdSingular,
            'fr.construction.conditionnel.passe-premiere-forme', 'mandatory', ['il', $auxiliaryForms['conditional'], $pastParticiple]);
        $addForm('Conditionnel', 'conditionnel_passe_deuxieme_forme', 'Passé (2e forme)', 'il ' . $auxiliaryForms['subjunctiveImperfect'] . ' ' . $pastParticiple,
            ['mood' => 'Conditionnel', 'tense' => 'Passé (2e forme)', 'time' => 'Past', 'aspect' => 'Perfect / Accomplished', 'register' => 'literary'] + $thirdSingular,
            'fr.construction.conditionnel.passe-deuxieme-forme', 'optional',
            ['il', $auxiliaryForms['subjunctiveImperfect'], $pastParticiple], 'subjonctif_plus_que_parfait');

        $addForm('Impératif', 'imperatif_present', 'Présent', ucfirst($imperative2sg) . ' !',
            ['mood' => 'Impératif', 'tense' => 'Présent', 'time' => 'Present', 'aspect' => 'Simple', 'person' => 'second', 'number' => 'singular'],
            'fr.construction.imperatif.present', 'mandatory', [$imperative2sg]);
        if ($isAller) {
            $addForm('Impératif', 'imperatif_passe', 'Passé', 'Sois allé !',
                ['mood' => 'Impératif', 'tense' => 'Passé', 'time' => 'Future Anterior', 'aspect' => 'Perfect / Accomplished', 'person' => 'second', 'number' => 'singular'],
                'fr.construction.imperatif.passe', 'optional', ['Sois', $pastParticiple], null, self::PAST_IMPERATIVE_SOURCE);
        }

        $infinitiveAuxiliary = $auxiliary === 'être' ? 'être' : 'avoir';
        $addForm('Infinitif', 'infinitif_present', 'Présent', $lemma,
            ['mood' => 'Infinitif', 'tense' => 'Présent', 'time' => 'Tenseless', 'aspect' => 'Simple', 'nonFinite' => 'infinitive'],
            'fr.verb.infinitive.present', 'optional', [$lemma]);
        $addForm('Infinitif', 'infinitif_passe', 'Passé', $infinitiveAuxiliary . ' ' . $pastParticiple,
            ['mood' => 'Infinitif', 'tense' => 'Passé', 'time' => 'Anterior', 'aspect' => 'Perfect', 'nonFinite' => 'past infinitive'],
            'fr.verb.infinitive.passe', 'optional', [$infinitiveAuxiliary, $pastParticiple]);
        $addForm('Participe & Gérondif', 'participe_present', 'Participe présent', $presentParticiple,
            ['mood' => 'Participe', 'tense' => 'Présent', 'time' => 'Simultaneous', 'aspect' => 'Imperfective', 'nonFinite' => 'present participle'],
            'fr.verb.participle.present', 'optional', [$presentParticiple]);
        $addForm('Participe & Gérondif', 'participe_passe', 'Participe passé', $pastParticiple,
            ['mood' => 'Participe', 'tense' => 'Passé', 'time' => 'Anterior', 'aspect' => 'Perfect', 'nonFinite' => 'past participle', 'gender' => 'masculine', 'number' => 'singular'],
            'fr.verb.participle.passe', 'optional', [$pastParticiple]);
        $addForm('Participe & Gérondif', 'participe_compose', 'Participe composé', ($auxiliary === 'être' ? 'étant ' : 'ayant ') . $pastParticiple,
            ['mood' => 'Participe', 'tense' => 'Composé', 'time' => 'Anterior', 'aspect' => 'Perfect', 'nonFinite' => 'perfect participle'],
            'fr.verb.participle.compose', 'optional', [$auxiliary === 'être' ? 'étant' : 'ayant', $pastParticiple]);
        $addForm('Participe & Gérondif', 'gerondif_present', 'Gérondif présent', 'en ' . $presentParticiple,
            ['mood' => 'Gérondif', 'tense' => 'Présent', 'time' => 'Simultaneous', 'aspect' => 'Imperfective', 'nonFinite' => 'gerund'],
            'fr.verb.gerund.present', 'optional', ['en', $presentParticiple]);

        return [
            'language' => 'fr',
            'partOfSpeech' => 'verb',
            'lemma' => $lemma,
            'paradigmClass' => match ($verbClass) {
                'irregular-aller' => 'irregular aller',
                'regular-er' => 'regular -er',
                'regular-ir' => 'regular -ir',
                'regular-re' => 'regular -re',
            },
            'generatorVersion' => 'fr-tam-3',
            'bases' => [],
            'forms' => $forms,
            'notes' => [
                'Finite examples use third-person singular; imperative uses second-person singular.',
                'Compound forms show masculine singular past-participle agreement; other agreement patterns are not generated.',
                'Être en train de is a periphrastic progressive construction, not a separate French tense.',
                match ($verbClass) {
                    'irregular-aller' => 'Aller is represented as an explicit irregular profile; other irregular -er verbs are not inferred.',
                    'regular-er' => 'Only simple regular -er stems without -ger/-cer spelling changes are supported; select the lexeme auxiliary explicitly.',
                    'regular-ir' => 'Only the regular second-group -ir pattern is supported; irregular -ir verbs such as venir and partir require a separate profile.',
                    'regular-re' => 'Only the limited regular -re pattern is supported; irregular third-group verbs require separate profiles.',
                },
                !$isAller
                    ? 'The rare optional passé impératif is omitted without lexeme-specific support.'
                    : 'The passé impératif example is included as an optional, rare construction.',
            ],
        ];
    }

    public function inflect(array $input): array
    {
        $lemma = MorphologyInput::requiredText($input, 'lemma');
        $gender = MorphologyInput::choice($input, 'gender', ['masculine', 'feminine']);
        $lower = strtolower($lemma);
        $plural = preg_match('/[sxz]$/i', $lemma) === 1 ? $lemma : $lemma . 's';

        return [
            'language' => 'fr',
            'partOfSpeech' => 'noun',
            'lemma' => $lemma,
            'generatorVersion' => 'fr-noun-regular-1',
            'declension' => [
                'pattern' => 'regular plural -s',
                'note' => 'Gender is lexical metadata; this initial pattern generates only regular written number forms, not case or derived feminine forms.',
            ],
            'forms' => [
                GeneratedForm::noun(
                    'singular',
                    'Singular',
                    $lemma,
                    ['number' => 'singular', 'gender' => $gender],
                    'fr.noun.singular',
                    self::NOUN_SOURCE
                ),
                GeneratedForm::noun(
                    'plural',
                    'Plural',
                    $plural,
                    ['number' => 'plural', 'gender' => $gender],
                    str_ends_with($lower, 's') || str_ends_with($lower, 'x') || str_ends_with($lower, 'z')
                        ? 'fr.noun.plural.invariable-ending'
                        : 'fr.noun.plural.s',
                    self::NOUN_SOURCE
                ),
            ],
        ];
    }
}
