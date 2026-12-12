<?php
declare(strict_types=1);

namespace LinguaeOmnibus\JapaneseMorphology;

use InvalidArgumentException;

final class JapaneseVerbConjugator
{
    public const GENERATOR_VERSION = 'ja-rules-0.2.0';

    private const GODAN_ROWS = [
        'う' => ['a' => 'わ', 'i' => 'い', 'e' => 'え', 'o' => 'お'],
        'く' => ['a' => 'か', 'i' => 'き', 'e' => 'け', 'o' => 'こ'],
        'ぐ' => ['a' => 'が', 'i' => 'ぎ', 'e' => 'げ', 'o' => 'ご'],
        'す' => ['a' => 'さ', 'i' => 'し', 'e' => 'せ', 'o' => 'そ'],
        'つ' => ['a' => 'た', 'i' => 'ち', 'e' => 'て', 'o' => 'と'],
        'ぬ' => ['a' => 'な', 'i' => 'に', 'e' => 'ね', 'o' => 'の'],
        'ぶ' => ['a' => 'ば', 'i' => 'び', 'e' => 'べ', 'o' => 'ぼ'],
        'む' => ['a' => 'ま', 'i' => 'み', 'e' => 'め', 'o' => 'も'],
        'る' => ['a' => 'ら', 'i' => 'り', 'e' => 'れ', 'o' => 'ろ'],
    ];

    /**
     * The caller supplies the lexical class because spelling alone cannot
     * reliably distinguish ichidan verbs from godan verbs ending in る.
     *
     * @return array{lemma: string, verbClass: string, generatorVersion: string, bases: list<array<string, string>>, forms: list<array<string, mixed>>}
     */
    public function conjugate(string $lemma, VerbClass $verbClass): array
    {
        $lemma = trim($lemma);
        if ($lemma === '' || strlen($lemma) > 120) {
            throw new InvalidArgumentException('lemma must contain 1 to 120 bytes.');
        }

        $forms = [];
        $bases = [];
        $addForm = static function (
            string $id,
            string $label,
            string $surface,
            array $features,
            string $ruleId,
            ?string $variantOf = null,
            array $components = []
        ) use (&$forms): void {
            $form = [
                'id' => $id,
                'label' => $label,
                'surface' => $surface,
                'features' => $features,
                'status' => 'generated',
                'ruleId' => $ruleId,
            ];
            if ($variantOf !== null) {
                $form['variantOf'] = $variantOf;
            }
            if ($components !== []) {
                $form['components'] = $components;
            }
            $forms[] = $form;
        };
        $addBase = static function (string $id, string $label, string $surface) use (&$bases): void {
            $bases[] = ['id' => $id, 'label' => $label, 'surface' => $surface];
        };

        if ($verbClass === VerbClass::Suru) {
            $this->addSuruForms($lemma, $addForm, $addBase);
        } elseif ($verbClass === VerbClass::Kuru) {
            if (!in_array($lemma, ['来る', 'くる'], true)) {
                throw new InvalidArgumentException('The kuru class requires the lemma 来る or くる.');
            }
            $this->addKuruForms($lemma, $addForm, $addBase);
        } elseif ($verbClass === VerbClass::Ichidan) {
            if (!str_ends_with($lemma, 'る')) {
                throw new InvalidArgumentException('An ichidan verb lemma must end in る.');
            }
            $stem = substr($lemma, 0, -strlen('る'));
            $this->addIchidanForms($lemma, $stem, $addForm, $addBase);
        } else {
            [$stem, $rows, $ending] = $this->godanParts($lemma);
            $this->addGodanForms($lemma, $stem, $rows, $ending, $addForm, $addBase);
        }

        return [
            'lemma' => $lemma,
            'verbClass' => $verbClass->value,
            'generatorVersion' => self::GENERATOR_VERSION,
            'bases' => $bases,
            'forms' => $forms,
        ];
    }

    /**
     * @return array{0: string, 1: array{a: string, i: string, e: string, o: string}, 2: string}
     */
    private function godanParts(string $lemma): array
    {
        foreach (self::GODAN_ROWS as $ending => $rows) {
            if (str_ends_with($lemma, $ending)) {
                return [substr($lemma, 0, -strlen($ending)), $rows, $ending];
            }
        }

        throw new InvalidArgumentException('A godan verb lemma must end in a godan kana.');
    }

    private function addGodanForms(
        string $lemma,
        string $stem,
        array $rows,
        string $ending,
        callable $addForm,
        callable $addBase
    ): void {
        $a = $stem . $rows['a'];
        $i = $stem . $rows['i'];
        $e = $stem . $rows['e'];
        $o = $stem . $rows['o'];
        $te = match ($ending) {
            'う', 'つ', 'る' => $stem . 'って',
            'ぬ', 'ぶ', 'む' => $stem . 'んで',
            'く' => $lemma === '行く' ? '行って' : $stem . 'いて',
            'ぐ' => $stem . 'いで',
            'す' => $stem . 'して',
        };
        $past = match ($ending) {
            'う', 'つ', 'る' => $stem . 'った',
            'ぬ', 'ぶ', 'む' => $stem . 'んだ',
            'く' => $lemma === '行く' ? '行った' : $stem . 'いた',
            'ぐ' => $stem . 'いだ',
            'す' => $stem . 'した',
        };

        $addBase('mizen', '未然形', $a);
        $addBase('renyou', '連用形', $i);
        $addBase('shushi', '終止形', $lemma);
        $addBase('rentaikei', '連体形', $lemma);
        $addBase('katei', '仮定形', $e);
        $addBase('meirei', '命令形', $e);
        $addBase('suiryou', '推量形', $o);

        $negativeStem = $lemma === 'ある' ? '' : $a;
        $this->addCommonForms($lemma, $negativeStem, $i, $e, $e, $o, $te, $past, $addForm);
        $addForm('potential', 'Potential', $e . 'る', ['voice' => 'potential'], 'godan.e.potential');
        $addForm('passive', 'Passive', $a . 'れる', ['voice' => 'passive'], 'godan.a.passive');
        $addForm('causative', 'Causative', $a . 'せる', ['voice' => 'causative'], 'godan.a.causative');
        $addForm(
            'causative_passive',
            'Causative-passive',
            $a . 'せられる',
            ['voice' => 'causative_passive'],
            'godan.a.causative_passive'
        );
        $addForm('negative_classical', 'Negative (ず)', $a . 'ず', ['polarity' => 'negative', 'register' => 'literary'], 'godan.a.zu');
        $addForm('negative_classical_ni', 'Negative conjunctive (ずに)', $a . 'ずに', ['polarity' => 'negative', 'register' => 'literary'], 'godan.a.zuni');
    }

    private function addIchidanForms(string $lemma, string $stem, callable $addForm, callable $addBase): void
    {
        $te = $stem . 'て';
        $past = $stem . 'た';
        $addBase('mizen', '未然形', $stem);
        $addBase('renyou', '連用形', $stem);
        $addBase('shushi', '終止形', $lemma);
        $addBase('rentaikei', '連体形', $lemma);
        $addBase('katei', '仮定形', $stem . 'れ');
        $addBase('meirei', '命令形', $stem . 'ろ');
        $addBase('suiryou', '推量形', $stem . 'よ');

        $this->addCommonForms($lemma, $stem, $stem, $stem . 'れ', $stem . 'ろ', $stem . 'よ', $te, $past, $addForm);
        $addForm('imperative_alternative', 'Imperative (alternative)', $stem . 'よ', ['mood' => 'imperative', 'register' => 'formal/literary'], 'ichidan.stem.imperative_yo', 'imperative');
        $addForm('potential', 'Potential', $stem . 'られる', ['voice' => 'potential'], 'ichidan.stem.potential');
        $addForm('potential_ranuki', 'Potential (ら抜き variant)', $stem . 'れる', ['voice' => 'potential', 'register' => 'colloquial'], 'ichidan.stem.potential_ranuki', 'potential');
        $addForm('passive', 'Passive', $stem . 'られる', ['voice' => 'passive'], 'ichidan.stem.passive');
        $addForm('causative', 'Causative', $stem . 'させる', ['voice' => 'causative'], 'ichidan.stem.causative');
        $addForm('causative_passive', 'Causative-passive', $stem . 'させられる', ['voice' => 'causative_passive'], 'ichidan.stem.causative_passive');
        $addForm('negative_classical', 'Negative (ず)', $stem . 'ず', ['polarity' => 'negative', 'register' => 'literary'], 'ichidan.stem.zu');
        $addForm('negative_classical_ni', 'Negative conjunctive (ずに)', $stem . 'ずに', ['polarity' => 'negative', 'register' => 'literary'], 'ichidan.stem.zuni');
    }

    private function addSuruForms(string $lemma, callable $addForm, callable $addBase): void
    {
        if (!str_ends_with($lemma, 'する')) {
            throw new InvalidArgumentException('The suru class requires a verb ending in する.');
        }
        $prefix = substr($lemma, 0, -strlen('する'));
        $surface = static fn (string $suffix): string => $prefix . $suffix;

        $addBase('mizen', '未然形', $surface('し / さ'));
        $addBase('renyou', '連用形', $surface('し'));
        $addBase('shushi', '終止形', $lemma);
        $addBase('rentaikei', '連体形', $lemma);
        $addBase('katei', '仮定形', $surface('すれ'));
        $addBase('meirei', '命令形', $surface('しろ / せよ'));
        $addBase('suiryou', '推量形', $surface('しよ'));

        $addForm('dictionary', 'Dictionary / plain non-past', $lemma, ['tense' => 'non_past', 'polarity' => 'positive'], 'suru.dictionary');
        $addForm('negative', 'Plain negative', $surface('しない'), ['tense' => 'non_past', 'polarity' => 'negative'], 'suru.negative');
        $addForm('negative_past', 'Plain negative past', $surface('しなかった'), ['tense' => 'past', 'polarity' => 'negative'], 'suru.negative_past');
        $addForm('polite', 'Polite', $surface('します'), ['tense' => 'non_past', 'politeness' => 'polite'], 'suru.polite');
        $addForm('polite_negative', 'Polite negative', $surface('しません'), ['tense' => 'non_past', 'polarity' => 'negative', 'politeness' => 'polite'], 'suru.polite_negative');
        $addForm('polite_past', 'Polite past', $surface('しました'), ['tense' => 'past', 'politeness' => 'polite'], 'suru.polite_past');
        $addForm('polite_negative_past', 'Polite negative past', $surface('しませんでした'), ['tense' => 'past', 'polarity' => 'negative', 'politeness' => 'polite'], 'suru.polite_negative_past');
        $addForm('polite_volitional', 'Polite volitional', $surface('しましょう'), ['mood' => 'volitional', 'politeness' => 'polite'], 'suru.polite_volitional');
        $addForm('polite_te', 'Polite conjunctive', $surface('しまして'), ['politeness' => 'polite', 'form' => 'te'], 'suru.polite_te');
        $addForm('polite_imperative', 'Polite request form', $surface('してください'), ['mood' => 'request', 'politeness' => 'polite'], 'suru.polite_request');
        $addForm('past', 'Plain past', $surface('した'), ['tense' => 'past', 'polarity' => 'positive'], 'suru.past');
        $addForm('te', 'て form', $surface('して'), ['form' => 'te'], 'suru.te');
        $addForm('negative_te', 'Negative て form', $surface('しなくて'), ['polarity' => 'negative', 'form' => 'te'], 'suru.negative_te');
        $addForm('conditional', 'Conditional', $surface('すれば'), ['mood' => 'conditional'], 'suru.conditional');
        $addForm('negative_conditional', 'Negative conditional', $surface('しなければ'), ['mood' => 'conditional', 'polarity' => 'negative'], 'suru.negative_conditional');
        $addForm('imperative', 'Imperative', $surface('しろ'), ['mood' => 'imperative'], 'suru.imperative');
        $addForm('imperative_alternative', 'Imperative (alternative)', $surface('せよ'), ['mood' => 'imperative', 'register' => 'formal/literary'], 'suru.imperative_seyo', 'imperative');
        $addForm('negative_imperative', 'Negative imperative', $lemma . 'な', ['mood' => 'prohibitive'], 'suru.dictionary.na');
        $addForm('volitional', 'Volitional', $surface('しよう'), ['mood' => 'volitional'], 'suru.volitional');
        $addForm('potential', 'Potential', $surface('できる'), ['voice' => 'potential'], 'suru.potential');
        $addForm('passive', 'Passive', $surface('される'), ['voice' => 'passive'], 'suru.passive');
        $addForm('causative', 'Causative', $surface('させる'), ['voice' => 'causative'], 'suru.causative');
        $addForm('causative_passive', 'Causative-passive', $surface('させられる'), ['voice' => 'causative_passive'], 'suru.causative_passive');
        $addForm('negative_classical', 'Negative (ず)', $surface('せず'), ['polarity' => 'negative', 'register' => 'literary'], 'suru.zu');
        $addForm('negative_classical_ni', 'Negative conjunctive (ずに)', $surface('せずに'), ['polarity' => 'negative', 'register' => 'literary'], 'suru.zuni');
        $negative = $surface('しない');
        $this->addConstructionForms(
            $lemma,
            $negative,
            $surface('しな'),
            $surface('して'),
            $surface('した'),
            $surface('しよう'),
            $surface('し'),
            $addForm
        );
        $addForm('honorific', 'Honorific lexical form', $prefix . 'なさる', ['politeness' => 'honorific'], 'suru.honorific.nasaru', null, [$lemma, 'なさる']);
        $addForm('humble', 'Humble lexical form', $prefix . 'いたす', ['politeness' => 'humble'], 'suru.humble.itasu', null, [$lemma, 'いたす']);
    }

    private function addKuruForms(string $lemma, callable $addForm, callable $addBase): void
    {
        $kanji = $lemma === '来る';
        $read = static fn (string $kanjiForm, string $kanaForm): string => $kanji ? $kanjiForm : $kanaForm;
        $addBase('mizen', '未然形', $read('来 / こ', 'こ / き'));
        $addBase('renyou', '連用形', $read('来', 'き'));
        $addBase('shushi', '終止形', $lemma);
        $addBase('rentaikei', '連体形', $lemma);
        $addBase('katei', '仮定形', $read('来れ', 'くれ'));
        $addBase('meirei', '命令形', $read('来い', 'こい'));
        $addBase('suiryou', '推量形', $read('来よ', 'こよ'));

        $addForm('dictionary', 'Dictionary / plain non-past', $lemma, ['tense' => 'non_past', 'polarity' => 'positive'], 'kuru.dictionary');
        $addForm('negative', 'Plain negative', $read('来ない', 'こない'), ['tense' => 'non_past', 'polarity' => 'negative'], 'kuru.negative');
        $addForm('negative_past', 'Plain negative past', $read('来なかった', 'こなかった'), ['tense' => 'past', 'polarity' => 'negative'], 'kuru.negative_past');
        $addForm('polite', 'Polite', $read('来ます', 'きます'), ['tense' => 'non_past', 'politeness' => 'polite'], 'kuru.polite');
        $addForm('polite_negative', 'Polite negative', $read('来ません', 'きません'), ['tense' => 'non_past', 'polarity' => 'negative', 'politeness' => 'polite'], 'kuru.polite_negative');
        $addForm('polite_past', 'Polite past', $read('来ました', 'きました'), ['tense' => 'past', 'politeness' => 'polite'], 'kuru.polite_past');
        $addForm('polite_negative_past', 'Polite negative past', $read('来ませんでした', 'きませんでした'), ['tense' => 'past', 'polarity' => 'negative', 'politeness' => 'polite'], 'kuru.polite_negative_past');
        $addForm('polite_volitional', 'Polite volitional', $read('来ましょう', 'きましょう'), ['mood' => 'volitional', 'politeness' => 'polite'], 'kuru.polite_volitional');
        $addForm('polite_te', 'Polite conjunctive', $read('来まして', 'きまして'), ['politeness' => 'polite', 'form' => 'te'], 'kuru.polite_te');
        $addForm('polite_imperative', 'Polite request form', $read('来てください', 'きてください'), ['mood' => 'request', 'politeness' => 'polite'], 'kuru.polite_request');
        $addForm('past', 'Plain past', $read('来た', 'きた'), ['tense' => 'past', 'polarity' => 'positive'], 'kuru.past');
        $addForm('te', 'て form', $read('来て', 'きて'), ['form' => 'te'], 'kuru.te');
        $addForm('negative_te', 'Negative て form', $read('来なくて', 'こなくて'), ['polarity' => 'negative', 'form' => 'te'], 'kuru.negative_te');
        $addForm('conditional', 'Conditional', $read('来れば', 'くれば'), ['mood' => 'conditional'], 'kuru.conditional');
        $addForm('negative_conditional', 'Negative conditional', $read('来なければ', 'こなければ'), ['mood' => 'conditional', 'polarity' => 'negative'], 'kuru.negative_conditional');
        $addForm('imperative', 'Imperative', $read('来い', 'こい'), ['mood' => 'imperative'], 'kuru.imperative');
        $addForm('negative_imperative', 'Negative imperative', $lemma . 'な', ['mood' => 'prohibitive'], 'kuru.dictionary.na');
        $addForm('volitional', 'Volitional', $read('来よう', 'こよう'), ['mood' => 'volitional'], 'kuru.volitional');
        $addForm('potential', 'Potential', $read('来られる', 'こられる'), ['voice' => 'potential'], 'kuru.potential');
        $addForm('potential_ranuki', 'Potential (ら抜き variant)', $read('来れる', 'これる'), ['voice' => 'potential', 'register' => 'colloquial'], 'kuru.potential_ranuki', 'potential');
        $addForm('passive', 'Passive', $read('来られる', 'こられる'), ['voice' => 'passive'], 'kuru.passive');
        $addForm('causative', 'Causative', $read('来させる', 'こさせる'), ['voice' => 'causative'], 'kuru.causative');
        $addForm('causative_passive', 'Causative-passive', $read('来させられる', 'こさせられる'), ['voice' => 'causative_passive'], 'kuru.causative_passive');
        $addForm('negative_classical', 'Negative (ず)', $read('来ず', 'こず'), ['polarity' => 'negative', 'register' => 'literary'], 'kuru.zu');
        $addForm('negative_classical_ni', 'Negative conjunctive (ずに)', $read('来ずに', 'こずに'), ['polarity' => 'negative', 'register' => 'literary'], 'kuru.zuni');
        $negative = $read('来ない', 'こない');
        $this->addConstructionForms(
            $lemma,
            $negative,
            $read('来な', 'こな'),
            $read('来て', 'きて'),
            $read('来た', 'きた'),
            $read('来よう', 'こよう'),
            $read('来', 'き'),
            $addForm
        );
        $addForm('honorific', 'Honorific lexical form', 'いらっしゃる', ['politeness' => 'honorific'], 'kuru.honorific.irassharu', null, [$lemma, 'いらっしゃる']);
        $addForm('humble', 'Humble lexical form', '参る', ['politeness' => 'humble'], 'kuru.humble.mairu', null, [$lemma, '参る']);
    }

    private function addCommonForms(
        string $lemma,
        string $negativeStem,
        string $politeStem,
        string $conditionalStem,
        string $imperative,
        string $volitionalStem,
        string $te,
        string $past,
        callable $addForm
    ): void {
        $negative = $negativeStem . 'ない';
        $negativeStemForm = substr($negative, 0, -strlen('い'));
        $addForm('dictionary', 'Dictionary / plain non-past', $lemma, ['tense' => 'non_past', 'polarity' => 'positive'], 'verb.dictionary');
        $addForm('negative', 'Plain negative', $negative, ['tense' => 'non_past', 'polarity' => 'negative'], 'verb.a.negative');
        $addForm('negative_past', 'Plain negative past', $negativeStemForm . 'かった', ['tense' => 'past', 'polarity' => 'negative'], 'verb.negative.past');
        $addForm('negative_te', 'Negative て form', $negativeStemForm . 'くて', ['polarity' => 'negative', 'form' => 'te'], 'verb.negative.te');
        $addForm('negative_conditional', 'Negative conditional', $negativeStemForm . 'ければ', ['mood' => 'conditional', 'polarity' => 'negative'], 'verb.negative.conditional');
        $addForm('polite', 'Polite', $politeStem . 'ます', ['tense' => 'non_past', 'politeness' => 'polite'], 'verb.i.masu');
        $addForm('polite_negative', 'Polite negative', $politeStem . 'ません', ['tense' => 'non_past', 'polarity' => 'negative', 'politeness' => 'polite'], 'verb.i.masen');
        $addForm('polite_past', 'Polite past', $politeStem . 'ました', ['tense' => 'past', 'politeness' => 'polite'], 'verb.i.mashita');
        $addForm('polite_negative_past', 'Polite negative past', $politeStem . 'ませんでした', ['tense' => 'past', 'polarity' => 'negative', 'politeness' => 'polite'], 'verb.i.masendeshita');
        $addForm('polite_volitional', 'Polite volitional', $politeStem . 'ましょう', ['mood' => 'volitional', 'politeness' => 'polite'], 'verb.i.mashou');
        $addForm('polite_te', 'Polite conjunctive', $politeStem . 'まして', ['politeness' => 'polite', 'form' => 'te'], 'verb.i.mashite');
        $addForm('polite_imperative', 'Polite request form', $te . 'ください', ['mood' => 'request', 'politeness' => 'polite'], 'verb.te.kudasai');
        $addForm('polite_conditional', 'Polite conditional (restricted)', $politeStem . 'ますれば', ['mood' => 'conditional', 'politeness' => 'polite', 'register' => 'formal/literary'], 'verb.i.masureba');
        $addForm('past', 'Plain past', $past, ['tense' => 'past', 'polarity' => 'positive'], 'verb.ta');
        $addForm('te', 'て form', $te, ['form' => 'te'], 'verb.te');
        $addForm('conditional', 'Conditional', $conditionalStem . 'ば', ['mood' => 'conditional'], 'verb.e.ba');
        $addForm('imperative', 'Imperative', $imperative, ['mood' => 'imperative'], 'verb.imperative');
        $addForm('negative_imperative', 'Negative imperative', $lemma . 'な', ['mood' => 'prohibitive'], 'verb.dictionary.na');
        $addForm('volitional', 'Volitional', $volitionalStem . 'う', ['mood' => 'volitional'], 'verb.o.u');

        $negativeStemForm = substr($negative, 0, -strlen('い'));
        $this->addConstructionForms(
            $lemma,
            $negative,
            $negativeStemForm,
            $te,
            $past,
            $volitionalStem . 'う',
            $politeStem,
            $addForm
        );
        $this->addHonorificConstructions($politeStem, $addForm);
    }

    private function addConstructionForms(
        string $lemma,
        string $negative,
        string $negativeStem,
        string $te,
        string $past,
        string $volitional,
        string $renyouStem,
        callable $addForm
    ): void {
        $addForm('negative_de', 'Without doing (ないで)', $negative . 'で', ['polarity' => 'negative', 'construction' => 'negative_conjunctive'], 'construction.negative.de', null, [$negative, 'で']);
        $addForm('negative_conditional_tara', 'Negative conditional (なかったら)', $negativeStem . 'かったら', ['mood' => 'conditional', 'polarity' => 'negative'], 'construction.negative.tara', null, [$negative, 'past', 'ら']);
        $addForm('necessity_nakereba', 'Necessity (なければならない)', $negativeStem . 'ければならない', ['modality' => 'necessity'], 'construction.necessity.nakereba', null, [$negative, 'conditional', 'ならない']);
        $addForm('necessity_nakute_wa', 'Necessity (なくてはいけない)', $negativeStem . 'くてはいけない', ['modality' => 'necessity'], 'construction.necessity.nakute_wa', null, [$negative, 'くて', 'はいけない']);
        $addForm('necessity_nai_to', 'Necessity (ないといけない)', $negative . 'といけない', ['modality' => 'necessity'], 'construction.necessity.nai_to', null, [$negative, 'と', 'いけない']);
        $addForm('negative_permission', 'Permission (なくてもいい)', $negativeStem . 'くてもいい', ['modality' => 'permission', 'polarity' => 'negative'], 'construction.permission.nakute_mo', null, [$negative, 'くて', 'もいい']);
        $addForm('conditional_tara', 'Conditional (たら)', $past . 'ら', ['mood' => 'conditional'], 'construction.conditional.tara', null, [$past, 'ら']);
        $addForm('permission_te_mo', 'Permission (てもいい)', $te . 'もいい', ['modality' => 'permission'], 'construction.permission.te_mo', null, [$te, 'もいい']);
        $addForm('prohibition_te_wa', 'Prohibition (てはいけない)', $te . 'はいけない', ['modality' => 'prohibition'], 'construction.prohibition.te_wa', null, [$te, 'はいけない']);
        $addForm('aspect_te_iru', 'ている (aspect / state)', $te . 'いる', ['construction' => 'te_iru'], 'construction.te.iru', null, [$te, 'いる']);
        $addForm('preparatory_te_oku', 'ておく (preparatory)', $te . 'おく', ['construction' => 'preparatory'], 'construction.te.oku', null, [$te, 'おく']);
        $addForm('completion_te_shimau', 'てしまう (completion / regret)', $te . 'しまう', ['construction' => 'te_shimau'], 'construction.te.shimau', null, [$te, 'しまう']);
        $addForm('attempt_te_miru', 'てみる (try)', $te . 'みる', ['construction' => 'attempt'], 'construction.te.miru', null, [$te, 'みる']);
        $addForm('direction_te_iku', 'ていく (change away / onward)', $te . 'いく', ['construction' => 'directional_change'], 'construction.te.iku', null, [$te, 'いく']);
        $addForm('direction_te_kuru', 'てくる (change toward / emergence)', $te . 'くる', ['construction' => 'directional_change'], 'construction.te.kuru', null, [$te, 'くる']);
        $addForm('result_te_aru', 'てある (result state; transitivity constrained)', $te . 'ある', ['construction' => 'result_state', 'constraint' => 'typically transitive predicates'], 'construction.te.aru', null, [$te, 'ある']);
        $addForm('nominalization_koto', 'Nominalization (こと)', $lemma . 'こと', ['construction' => 'nominalization'], 'construction.nominalization.koto', null, [$lemma, 'こと']);
        $addForm('nominalization_no', 'Nominalization (の)', $lemma . 'の', ['construction' => 'nominalization'], 'construction.nominalization.no', null, [$lemma, 'の']);
        $addForm('ability_koto_ga_dekiru', 'Ability construction (ことができる)', $lemma . 'ことができる', ['modality' => 'ability'], 'construction.ability.koto_ga_dekiru', null, [$lemma, 'こと', 'が', 'できる']);
        $addForm('volitional_intent', 'Intention (volitional + と思う)', $volitional . 'と思う', ['construction' => 'intention'], 'construction.volitional.to_omou', null, [$volitional, 'と', '思う']);
    }

    private function addHonorificConstructions(string $renyouStem, callable $addForm): void
    {
        $features = ['applicability' => 'productive pattern; confirm lexical and register constraints'];
        $addForm('honorific_productive', 'Productive honorific (お〜になる)', 'お' . $renyouStem . 'になる', $features + ['politeness' => 'honorific', 'construction' => 'o_renyou_ni_naru'], 'construction.honorific.o_ni_naru', null, ['お', $renyouStem, 'になる']);
        $addForm('humble_productive', 'Productive humble (お〜する)', 'お' . $renyouStem . 'する', $features + ['politeness' => 'humble', 'construction' => 'o_renyou_suru'], 'construction.humble.o_suru', null, ['お', $renyouStem, 'する']);
        $addForm('humble_formal', 'Formal humble (お〜いたす)', 'お' . $renyouStem . 'いたす', $features + ['politeness' => 'humble', 'register' => 'formal'], 'construction.humble.o_itasu', null, ['お', $renyouStem, 'いたす']);
    }
}
