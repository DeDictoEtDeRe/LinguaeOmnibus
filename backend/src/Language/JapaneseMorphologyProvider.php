<?php
declare(strict_types=1);

namespace LinguaeOmnibus\Language;

use InvalidArgumentException;
use LinguaeOmnibus\JapaneseMorphology\JapaneseNounMorphology;
use LinguaeOmnibus\JapaneseMorphology\JapaneseVerbConjugator;
use LinguaeOmnibus\JapaneseMorphology\VerbClass;

final class JapaneseMorphologyProvider implements VerbMorphologyProvider, NounMorphologyProvider, AdjectiveMorphologyProvider, ConjunctionMorphologyProvider, PrepositionMorphologyProvider, AdverbMorphologyProvider, PronounMorphologyProvider, DeterminerMorphologyProvider, NumeralMorphologyProvider
{
    public function conjugate(array $input): array
    {
        $lemma = $input['lemma'] ?? null;
        $classValue = $input['verbClass'] ?? null;
        if (!is_string($lemma) || !is_string($classValue)) {
            throw new InvalidArgumentException('lemma and verbClass are required strings.');
        }

        $verbClass = VerbClass::tryFrom($classValue);
        if ($verbClass === null) {
            throw new InvalidArgumentException('verbClass must be godan, ichidan, suru, or kuru.');
        }

        $result = (new JapaneseVerbConjugator())->conjugate($lemma, $verbClass);
        $result['language'] = 'ja';
        $result['partOfSpeech'] = 'verb';
        $result['paradigmClass'] = $result['verbClass'];

        return $result;
    }

    public function inflect(array $input): array
    {
        $lemma = $input['lemma'] ?? null;
        $particles = $input['particles'] ?? [];
        if (!is_string($lemma) || !is_array($particles)) {
            throw new InvalidArgumentException('lemma must be a string and particles must be an array.');
        }

        $result = (new JapaneseNounMorphology())->describe($lemma, $particles);
        $result['language'] = 'ja';
        $result['partOfSpeech'] = 'noun';
        $result['generatorVersion'] = 'ja-noun-1';

        return $result;
    }




    /**
     * Japanese adjective: i-adjective and na-adjective conjugation.
     */
    public function inflectAdjective(array $input): array
    {
        $lemma = MorphologyInput::requiredText($input, 'lemma');
        $class = MorphologyInput::choice($input, 'adjectiveClass', ['i-adjective', 'na-adjective']);
        $source = 'https://en.wiktionary.org/wiki/Japanese_adjectives';

        $forms = [];
        if ($class === 'i-adjective') {
            $stem = mb_substr($lemma, 0, -1); // strip い
            $forms = [
                ['id' => 'plain',            'label' => '普通体（辞書形）', 'surface' => $lemma,        'features' => ['form' => 'plain'],            'status' => 'generated', 'ruleId' => 'ja.adj.i.plain',       'source' => $source],
                ['id' => 'polite',           'label' => '丁寧体',         'surface' => $lemma . 'です', 'features' => ['form' => 'polite'],         'status' => 'generated', 'ruleId' => 'ja.adj.i.polite',      'source' => $source],
                ['id' => 'negative_present', 'label' => '否定現在',       'surface' => $stem . 'くない', 'features' => ['form' => 'negative_present'], 'status' => 'generated', 'ruleId' => 'ja.adj.i.neg.present', 'source' => $source],
                ['id' => 'negative_past',    'label' => '否定過去',       'surface' => $stem . 'くなかった', 'features' => ['form' => 'negative_past'],  'status' => 'generated', 'ruleId' => 'ja.adj.i.neg.past',  'source' => $source],
                ['id' => 'adverbial',        'label' => '副詞的（て形）', 'surface' => $stem . 'くて',   'features' => ['form' => 'adverbial'],       'status' => 'generated', 'ruleId' => 'ja.adj.i.adverbial',   'source' => $source],
            ];
        } else {
            $stem = mb_substr($lemma, 0, -1); // strip な
            $forms = [
                ['id' => 'plain',            'label' => '連体形',         'surface' => $lemma,          'features' => ['form' => 'plain'],            'status' => 'generated', 'ruleId' => 'ja.adj.na.plain',       'source' => $source],
                ['id' => 'polite',           'label' => '丁寧体',         'surface' => $stem . 'です',   'features' => ['form' => 'polite'],          'status' => 'generated', 'ruleId' => 'ja.adj.na.polite',      'source' => $source],
                ['id' => 'negative_present', 'label' => '否定現在',       'surface' => $stem . 'ではない', 'features' => ['form' => 'negative_present'], 'status' => 'generated', 'ruleId' => 'ja.adj.na.neg.present', 'source' => $source],
                ['id' => 'adverbial',        'label' => '副詞的（て形）', 'surface' => $lemma . 'で',     'features' => ['form' => 'adverbial'],       'status' => 'generated', 'ruleId' => 'ja.adj.na.adverbial',   'source' => $source],
            ];
        }

        return [
            'language' => 'ja',
            'partOfSpeech' => 'adjective',
            'lemma' => $lemma,
            'paradigmClass' => $class,
            'generatorVersion' => 'ja-adj-1',
            'forms' => $forms,
        ];
    }


    public function inflectConjunction(array $input): array
    {
        $lemma = MorphologyInput::requiredText($input, 'lemma');
        $type = MorphologyInput::choice($input, 'conjunctionType', ['coordinating', 'subordinating', 'adverbial']);
        $source = 'https://en.wiktionary.org/wiki/Category:Japanese_conjunctions';
        $coordinating = ['と','が','でも','し','て','から'];
        $subordinating = ['ら','たら','ば','と','れば','まで'];
        $forms = [['id'=>'base','label'=>'Base form','surface'=>$lemma,'features'=>['type'=>$type],'status'=>'attested','ruleId'=>'ja.conj.' . $type,'source'=>$source]];
        return ['language'=>'ja','partOfSpeech'=>'conjunction','lemma'=>$lemma,'paradigmClass'=>$type,'generatorVersion'=>'ja-conj-1','forms'=>$forms];
    }

    public function inflectPreposition(array $input): array
    {
        $lemma = MorphologyInput::requiredText($input, 'lemma');
        $type = MorphologyInput::choice($input, 'particleType', ['topic','subject','object','location','direction','means','companion','genitive','quotative','contrast','purpose','condition','concession','result','time']);
        $source = 'https://en.wiktionary.org/wiki/Category:Japanese_particles';
        $particles = [
            'topic'=>'は','subject'=>'が','object'=>'を','location'=>'に',
            'direction'=>'へ','means'=>'で','companion'=>'と','genitive'=>'の',
            'quotative'=>'と','contrast'=>'も','purpose'=>'ため','condition'=>'ば',
            'concession'=>'でも','result'=>'から','time'=>'時',
        ];
        $surface = $particles[$type] ?? $lemma;
        $forms = [['id'=>'prt_' . $type,'label'=>'Particle (' . $type . ')','surface'=>$surface,'features'=>['type'=>$type],'status'=>'attested','ruleId'=>'ja.prt.' . $type,'source'=>$source]];
        return ['language'=>'ja','partOfSpeech'=>'particle','lemma'=>$lemma,'paradigmClass'=>$type,'generatorVersion'=>'ja-prt-1','forms'=>$forms,'notes'=>['Japanese has no prepositions or postpositions in the Indo-European sense; grammatical relations are marked by particles (助詞) that follow nouns.']];
    }

    public function inflectAdverb(array $input): array
    {
        $lemma = MorphologyInput::requiredText($input, 'lemma');
        $type = MorphologyInput::choice($input, 'adverbType', ['manner','degree','time','place','frequency','negative']);
        $source = 'https://en.wiktionary.org/wiki/Category:Japanese_adverbs';
        $forms = [
            ['id'=>'base','label'=>'Adverb (base)','surface'=>$lemma,'features'=>['role'=>'adverb','type'=>$type],'status'=>'attested','ruleId'=>'ja.adv.base','source'=>$source],
        ];
        return ['language'=>'ja','partOfSpeech'=>'adverb','lemma'=>$lemma,'paradigmClass'=>$type,'generatorVersion'=>'ja-adv-1','forms'=>$forms];
    }

    public function inflectPronoun(array $input): array
    {
        $person = MorphologyInput::choice($input, 'person', ['first','second','third']);
        $number = MorphologyInput::choice($input, 'number', ['singular','plural']);
        $type = MorphologyInput::choice($input, 'pronounType', ['subject','object','possessive','demonstrative','interrogative','reflexive']);
        $source = 'https://en.wiktionary.org/wiki/Category:Japanese_pronouns';
        $subject = ['first'=>['singular'=>'私 / わたし','plural'=>'私たち'],'second'=>['singular'=>'あなた / 君','plural'=>'君たち'],'third'=>['singular'=>'彼 / 彼女','plural'=>'彼ら']];
        $object = ['first'=>['singular'=>'私 / わたし','plural'=>'私たち'],'second'=>['singular'=>'あなた / 君','plural'=>'君たち'],'third'=>['singular'=>'彼 / 彼女','plural'=>'彼ら']];
        $possessive = ['first'=>['singular'=>'私の','plural'=>'私たちの'],'second'=>['singular'=>'あなたの / 君の','plural'=>'君たちの'],'third'=>['singular'=>'彼の / 彼女の','plural'=>'彼らの']];
        $surface = match($type) { 'subject'=>$subject[$person][$number], 'object'=>$object[$person][$number], 'possessive'=>$possessive[$person][$number], 'demonstrative'=>'これ / 那れ / あれ / これら','interrogative'=>'誰 / なん','reflexive'=>'自分', default=>'—' };
        $forms = [['id'=>'prn_' . $type . '_' . $person . '_' . $number,'label'=>ucfirst($type) . ' ' . $person . ' ' . $number,'surface'=>$surface,'features'=>['person'=>$person,'number'=>$number,'type'=>$type],'status'=>'attested','ruleId'=>'ja.pron.' . $type,'source'=>$source]];
        return ['language'=>'ja','partOfSpeech'=>'pronoun','lemma'=>$person . ' ' . $number . ' ' . $type,'paradigmClass'=>$type,'generatorVersion'=>'ja-pron-1','forms'=>$forms];
    }

    public function inflectDeterminer(array $input): array
    {
        $type = MorphologyInput::choice($input, 'determinerType', ['demonstrative','indefinite','quantifier']);
        $number = MorphologyInput::choice($input, 'number', ['singular','plural']);
        $source = 'https://en.wiktionary.org/wiki/Category:Japanese_determiners';
        $demonstrative = ['これ / 那れ / あれ / これら','これ / 那れ / あれ / これら'];
        $indefinite = ['一つ / いくつか','いくつか'];
        $quantifier = ['多','少','全て'];
        $surface = match($type) { 'demonstrative'=>$demonstrative[$number === 'singular' ? 0 : 1], 'indefinite'=>$indefinite[$number === 'singular' ? 0 : 1], default=>$quantifier[0] };
        $forms = [['id'=>'det_' . $type . '_' . $number,'label'=>ucfirst($type) . ' ' . $number,'surface'=>$surface,'features'=>['type'=>$type,'number'=>$number],'status'=>'attested','ruleId'=>'ja.det.' . $type,'source'=>$source]];
        return ['language'=>'ja','partOfSpeech'=>'determiner','lemma'=>$type,'paradigmClass'=>$type,'generatorVersion'=>'ja-det-1','forms'=>$forms];
    }

    public function inflectNumeral(array $input): array
    {
        $value = (int) MorphologyInput::requiredText($input, 'value');
        $type = MorphologyInput::choice($input, 'numeralType', ['cardinal','ordinal','counter']);
        $source = 'https://en.wiktionary.org/wiki/Category:Japanese_numerals';
        $cardinals = ['零','一','二','三','四','五','六','七','八','九','十','十一','十二','十三','十四','十五','十六','十七','十八','十九','二十'];
        $ordinals = ['目','一','二','三','四','五','六','七','八','九','十'];
        $counters = ['個','回','年','月','日','人','冊'];
        $list = match($type) { 'cardinal'=>$cardinals, 'ordinal'=>$ordinals, 'counter'=>$counters };
        // Ordinals and counters are 1-based; cardinals are 0-based.
        $index = in_array($type, ['ordinal','counter'], true) ? $value - 1 : $value;
        $surface = $index >= 0 && $index < count($list) ? $list[$index] : (string)$value;
        $forms = [['id'=>'num_' . $type . '_' . $value,'label'=>ucfirst($type) . ' ' . $value,'surface'=>$surface,'features'=>['value'=>$value,'type'=>$type],'status'=>'attested','ruleId'=>'ja.num.' . $type,'source'=>$source]];
        return ['language'=>'ja','partOfSpeech'=>'numeral','lemma'=>(string)$value,'paradigmClass'=>$type,'generatorVersion'=>'ja-num-1','forms'=>$forms];
    }
}
