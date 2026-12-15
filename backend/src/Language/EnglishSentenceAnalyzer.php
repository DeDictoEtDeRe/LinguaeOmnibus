<?php
declare(strict_types=1);

namespace LinguaeOmnibus\Language;

use InvalidArgumentException;

/**
 * Rule-based English sentence analyser.
 * Performs tokenisation, part-of-speech tagging, and basic phrase identification.
 */
final class EnglishSentenceAnalyzer implements SentenceMorphologyProvider
{
    /**
     * Small built-in lexicon: lemma => POS tag.
     */
    private const LEXICON = [
        // Pronouns
        'i' => 'PRON', 'you' => 'PRON', 'he' => 'PRON', 'she' => 'PRON', 'it' => 'PRON',
        'we' => 'PRON', 'they' => 'PRON', 'me' => 'PRON', 'him' => 'PRON', 'her' => 'PRON',
        'us' => 'PRON', 'them' => 'PRON', 'my' => 'PRON', 'your' => 'PRON', 'his' => 'PRON',
        'our' => 'PRON', 'their' => 'PRON', 'mine' => 'PRON', 'yours' => 'PRON', 'ours' => 'PRON',
        'theirs' => 'PRON', 'this' => 'PRON', 'that' => 'PRON', 'these' => 'PRON', 'those' => 'PRON',
        'who' => 'PRON', 'whom' => 'PRON', 'whose' => 'PRON', 'which' => 'PRON', 'what' => 'PRON',
        'someone' => 'PRON', 'something' => 'PRON', 'somebody' => 'PRON', 'anything' => 'PRON',
        'everybody' => 'PRON', 'everyone' => 'PRON',
        // Articles / determiners
        'a' => 'DET', 'an' => 'DET', 'the' => 'DET', 'this' => 'DET', 'that' => 'DET',
        'these' => 'DET', 'those' => 'DET', 'my' => 'DET', 'your' => 'DET', 'his' => 'DET',
        'her' => 'DET', 'its' => 'DET', 'our' => 'DET', 'their' => 'DET', 'some' => 'DET',
        'any' => 'DET', 'no' => 'DET', 'every' => 'DET', 'each' => 'DET', 'another' => 'DET',
        'several' => 'DET', 'few' => 'DET', 'many' => 'DET', 'much' => 'DET',
        // Conjunctions
        'and' => 'CC', 'but' => 'CC', 'or' => 'CC', 'nor' => 'CC', 'for' => 'CC',
        'so' => 'CC', 'yet' => 'CC', 'because' => 'CRD', 'although' => 'CRD',
        'while' => 'CRD', 'when' => 'CRD', 'if' => 'CRD', 'since' => 'CRD', 'until' => 'CRD',
        'before' => 'CRD', 'after' => 'CRD', 'unless' => 'CRD', 'whereas' => 'CRD',
        'provided' => 'CRD', 'where' => 'CRD', 'whoever' => 'CRD', 'whichever' => 'CRD',
        // Prepositions
        'in' => 'IN', 'on' => 'IN', 'at' => 'IN', 'to' => 'IN', 'by' => 'IN',
        'from' => 'IN', 'with' => 'IN', 'without' => 'IN', 'about' => 'IN', 'against' => 'IN',
        'between' => 'IN', 'through' => 'IN', 'during' => 'IN', 'into' => 'IN', 'over' => 'IN',
        'under' => 'IN', 'above' => 'IN', 'below' => 'IN', 'behind' => 'IN', 'beyond' => 'IN',
        'inside' => 'IN', 'outside' => 'IN', 'near' => 'IN', 'around' => 'IN', 'among' => 'IN',
        'upon' => 'IN', 'unto' => 'IN', 'off' => 'IN', 'up' => 'IN', 'down' => 'IN',
        // Common adverbs
        'very' => 'RB', 'quite' => 'RB', 'rather' => 'RB', 'too' => 'RB',
        'also' => 'RB', 'well' => 'RB', 'now' => 'RB', 'then' => 'RB', 'here' => 'RB',
        'there' => 'RB', 'always' => 'RB', 'never' => 'RB', 'often' => 'RB',
        'sometimes' => 'RB', 'soon' => 'RB', 'today' => 'RB', 'tomorrow' => 'RB',
        'yesterday' => 'RB', 'today' => 'RB', 'again' => 'RB', 'once' => 'RB',
        // Common verbs (base form)
        'be' => 'VB', 'is' => 'VBZ', 'are' => 'VBP', 'am' => 'VBP', 'was' => 'VBD',
        'were' => 'VBD', 'be' => 'VB', 'being' => 'VBG', 'been' => 'VBN',
        'have' => 'VB', 'has' => 'VBZ', 'had' => 'VBD', 'having' => 'VBG',
        'do' => 'VB', 'does' => 'VBZ', 'did' => 'VBD', 'doing' => 'VBG',
        'go' => 'VB', 'goes' => 'VBZ', 'went' => 'VBD', 'going' => 'VBG', 'gone' => 'VBN',
        'come' => 'VB', 'comes' => 'VBZ', 'came' => 'VBD', 'coming' => 'VBG',
        'see' => 'VB', 'sees' => 'VBZ', 'saw' => 'VBD', 'seen' => 'VBN',
        'take' => 'VB', 'takes' => 'VBZ', 'took' => 'VBD', 'taken' => 'VBN',
        'make' => 'VB', 'makes' => 'VBZ', 'made' => 'VBD',
        'know' => 'VB', 'knows' => 'VBZ', 'knew' => 'VBD', 'known' => 'VBN',
        'think' => 'VB', 'thinks' => 'VBZ', 'thought' => 'VBD',
        'say' => 'VB', 'says' => 'VBZ', 'said' => 'VBD',
        'get' => 'VB', 'gets' => 'VBZ', 'got' => 'VBD',
        'want' => 'VB', 'wants' => 'VBZ', 'wanted' => 'VBD',
        'need' => 'VB', 'needs' => 'VBZ', 'needed' => 'VBD',
        'look' => 'VB', 'looks' => 'VBZ', 'looked' => 'VBD',
        'work' => 'VB', 'works' => 'VBZ', 'worked' => 'VBD',
        'try' => 'VB', 'tries' => 'VBZ', 'tried' => 'VBD',
        'ask' => 'VB', 'asks' => 'VBZ', 'asked' => 'VBD',
        'tell' => 'VB', 'tells' => 'VBZ', 'told' => 'VBD',
        'find' => 'VB', 'finds' => 'VBZ', 'found' => 'VBD',
        'give' => 'VB', 'gives' => 'VBZ', 'gave' => 'VBD', 'given' => 'VBN',
        'use' => 'VB', 'uses' => 'VBZ', 'used' => 'VBD',
        'call' => 'VB', 'calls' => 'VBZ', 'called' => 'VBD',
        'put' => 'VB', 'puts' => 'VBZ', 'move' => 'VB', 'moves' => 'VBZ', 'moved' => 'VBD',
        'live' => 'VB', 'lives' => 'VBZ', 'lived' => 'VBD',
        'run' => 'VB', 'runs' => 'VBZ', 'ran' => 'VBD',
        'walk' => 'VB', 'walks' => 'VBZ', 'walked' => 'VBD',
        'read' => 'VB', 'reads' => 'VBZ', 'write' => 'VB', 'writes' => 'VBZ', 'wrote' => 'VBD',
        'eat' => 'VB', 'eats' => 'VBZ', 'ate' => 'VBD', 'drunk' => 'VBN',
        'drink' => 'VB', 'drinks' => 'VBZ', 'drank' => 'VBD',
        'build' => 'VB', 'builds' => 'VBZ', 'built' => 'VBD',
        'learn' => 'VB', 'learns' => 'VBZ', 'learned' => 'VBD',
        'study' => 'VB', 'studies' => 'VBZ', 'studied' => 'VBD',
        'speak' => 'VB', 'speaks' => 'VBZ', 'spoke' => 'VBD',
        'listen' => 'VB', 'listens' => 'VBZ', 'heard' => 'VBD',
        'hear' => 'VB', 'hears' => 'VBZ',
        // Common nouns
        'man' => 'NN', 'woman' => 'NN', 'child' => 'NN', 'children' => 'NNS',
        'person' => 'NN', 'people' => 'NNS', 'day' => 'NN', 'days' => 'NNS',
        'time' => 'NN', 'year' => 'NN', 'years' => 'NNS',
        'way' => 'NN', 'world' => 'NN', 'life' => 'NN', 'hand' => 'NN',
        'eye' => 'NN', 'place' => 'NN', 'case' => 'NN', 'part' => 'NN',
        'question' => 'NN', 'work' => 'NN', 'company' => 'NN', 'number' => 'NN',
        'group' => 'NN', 'government' => 'NN', 'word' => 'NN',
        'city' => 'NN', 'home' => 'NN', 'country' => 'NN', 'school' => 'NN',
        'house' => 'NN', 'room' => 'NN', 'door' => 'NN', 'table' => 'NN',
        'book' => 'NN', 'books' => 'NNS', 'page' => 'NN',
        'letter' => 'NN', 'words' => 'NNS', 'sentence' => 'NN',
        'language' => 'NN', 'languages' => 'NNS', 'word' => 'NN',
        'idea' => 'NN', 'thought' => 'NN', 'problem' => 'NN',
        'answer' => 'NN', 'result' => 'NN', 'example' => 'NN',
        'animal' => 'NN', 'animals' => 'NNS', 'dog' => 'NN', 'cat' => 'NN',
        'tree' => 'NN', 'trees' => 'NNS', 'flower' => 'NN', 'birds' => 'NNS',
        'water' => 'NN', 'fire' => 'NN', 'earth' => 'NN', 'wind' => 'NN',
        'stone' => 'NN', 'road' => 'NN', 'river' => 'NN', 'mountain' => 'NN',
        'king' => 'NN', 'queen' => 'NN', 'emperor' => 'NN', 'prince' => 'NN',
        'war' => 'NN', 'peace' => 'NN', 'love' => 'NN', 'hope' => 'NN',
        'fear' => 'NN', 'joy' => 'NN', 'pain' => 'NN', 'anger' => 'NN',
        'music' => 'NN', 'art' => 'NN', 'science' => 'NN', 'history' => 'NN',
        'math' => 'NN', 'physics' => 'NN', 'chemistry' => 'NN', 'biology' => 'NN',
        'law' => 'NN', 'religion' => 'NN', 'philosophy' => 'NN', 'grammar' => 'NN',
        'moral' => 'NN', 'virtue' => 'NN', 'duty' => 'NN',
        'god' => 'NN', 'gods' => 'NNS', 'angel' => 'NN', 'angels' => 'NNS',
        'soul' => 'NN', 'spirit' => 'NN', 'mind' => 'NN', 'body' => 'NN',
        'heart' => 'NN', 'head' => 'NN', 'foot' => 'NN', 'feet' => 'NNS',
        'arm' => 'NN', 'leg' => 'NN', 'finger' => 'NN',
        // Common adjectives
        'good' => 'JJ', 'bad' => 'JJ', 'great' => 'JJ', 'small' => 'JJ',
        'large' => 'JJ', 'big' => 'JJ', 'little' => 'JJ', 'tall' => 'JJ',
        'short' => 'JJ', 'long' => 'JJ', 'wide' => 'JJ', 'narrow' => 'JJ',
        'old' => 'JJ', 'new' => 'JJ', 'young' => 'JJ', 'young' => 'JJ',
        'old' => 'JJ', 'old' => 'JJ',
        'beautiful' => 'JJ', 'ugly' => 'JJ', 'strong' => 'JJ', 'weak' => 'JJ',
        'fast' => 'JJ', 'slow' => 'JJ', 'quick' => 'JJ', 'rapid' => 'JJ',
        'hard' => 'JJ', 'soft' => 'JJ', 'easy' => 'JJ', 'difficult' => 'JJ',
        'happy' => 'JJ', 'sad' => 'JJ', 'angry' => 'JJ', 'calm' => 'JJ',
        'cold' => 'JJ', 'hot' => 'JJ', 'warm' => 'JJ', 'cool' => 'JJ',
        'dark' => 'JJ', 'light' => 'JJ', 'bright' => 'JJ', 'dim' => 'JJ',
        'clean' => 'JJ', 'dirty' => 'JJ', 'pure' => 'JJ', 'impure' => 'JJ',
        'rich' => 'JJ', 'poor' => 'JJ', 'wealthy' => 'JJ', 'poor' => 'JJ',
        'wise' => 'JJ', 'foolish' => 'JJ', 'clever' => 'JJ', 'stupid' => 'JJ',
        'noble' => 'JJ', 'base' => 'JJ', 'holy' => 'JJ', 'sacred' => 'JJ',
        'divine' => 'JJ', 'mortal' => 'JJ', 'eternal' => 'JJ', 'temporary' => 'JJ',
        'infinite' => 'JJ', 'finite' => 'JJ', 'absolute' => 'JJ', 'relative' => 'JJ',
        'true' => 'JJ', 'false' => 'JJ', 'real' => 'JJ', 'imaginary' => 'JJ',
        'possible' => 'JJ', 'impossible' => 'JJ', 'likely' => 'JJ', 'unlikely' => 'JJ',
        'certain' => 'JJ', 'uncertain' => 'JJ', 'sure' => 'JJ', 'doubtful' => 'JJ',
        // Modal verbs
        'can' => 'MD', 'could' => 'MD', 'shall' => 'MD', 'should' => 'MD',
        'will' => 'MD', 'would' => 'MD', 'may' => 'MD', 'might' => 'MD',
        'must' => 'MD',
        // Interjections
        'oh' => 'UH', 'ah' => 'UH', 'alas' => 'UH', 'hmm' => 'UH',
    ];

    /**
     * @return array<string, mixed>
     */
    public function analyze(array $input): array
    {
        $sentence = $input['sentence'] ?? '';
        if (!is_string($sentence) || trim($sentence) === '') {
            throw new InvalidArgumentException('The "sentence" field is required and must be a non-empty string.');
        }
        $sentence = trim($sentence);
        if (strlen($sentence) > 2000) {
            throw new InvalidArgumentException('Sentences longer than 2000 characters are not supported.');
        }

        $tokens = $this->tokenise($sentence);
        $tagged = $this->tag($tokens);

        return [
            'language' => 'en',
            'partOfSpeech' => 'sentence',
            'sentence' => $sentence,
            'generatorVersion' => 'en-sentence-1',
            'tokenCount' => count($tokens),
            'tokens' => $tagged,
            'phrases' => $this->identifyPhrases($tagged),
        ];
    }

    /**
     * Simple whitespace + punctuation tokeniser.
     *
     * @return list<string>
     */
    private function tokenise(string $sentence): array
    {
        $tokens = [];
        $chars = str_split($sentence);
        $buffer = '';
        foreach ($chars as $char) {
            if (ctype_space($char)) {
                if ($buffer !== '') {
                    $tokens[] = $buffer;
                    $buffer = '';
                }
            } elseif (str_contains('.,;:!?()', $char)) {
                if ($buffer !== '') {
                    $tokens[] = $buffer;
                    $buffer = '';
                }
                $tokens[] = $char;
            } else {
                $buffer .= $char;
            }
        }
        if ($buffer !== '') {
            $tokens[] = $buffer;
        }
        return $tokens;
    }

    /**
     * @param list<string> $tokens
     * @return list<array<string, mixed>>
     */
    private function tag(array $tokens): array
    {
        $result = [];
        $prevTag = '';
        foreach ($tokens as $i => $token) {
            if (str_contains('.,;:!?()', $token)) {
                $result[] = [
                    'index' => $i,
                    'surface' => $token,
                    'pos' => 'PUNCT',
                    'lemma' => $token,
                    'confidence' => 'high',
                ];
                continue;
            }

            $lower = mb_strtolower($token);
            $isCapitalised = $token !== '' && $token[0] === strtoupper($token[0]);

            if (isset(self::LEXICON[$lower])) {
                $pos = self::LEXICON[$lower];
                $result[] = [
                    'index' => $i,
                    'surface' => $token,
                    'pos' => $pos,
                    'lemma' => $lower,
                    'confidence' => 'high',
                ];
                continue;
            }

            // Heuristic suffixes
            if (str_ends_with($lower, 'ly') && strlen($lower) > 4) {
                $pos = 'RB';
            } elseif (str_ends_with($lower, 'ness') || str_ends_with($lower, 'ity') || str_ends_with($lower, 'tion')) {
                $pos = 'NN';
            } elseif (str_ends_with($lower, 'ous') || str_ends_with($lower, 'ful') || str_ends_with($lower, 'ive') || str_ends_with($lower, 'al')) {
                $pos = 'JJ';
            } elseif (str_ends_with($lower, 'ed') && strlen($lower) > 4) {
                $pos = $prevTag === 'MD' ? 'VBD' : 'VBN';
            } elseif (str_ends_with($lower, 'ing') && strlen($lower) > 5) {
                $pos = 'VBG';
            } elseif (str_ends_with($lower, 's') && !str_ends_with($lower, 'ss') && strlen($lower) > 3) {
                // Could be 3rd person singular verb or plural noun
                $pos = ($i === 0 && $isCapitalised) ? 'NN' : 'NN';
                // If preceded by determiner or adjective, more likely noun
            } else {
                $pos = 'NN';
            }

            $result[] = [
                'index' => $i,
                'surface' => $token,
                'pos' => $pos,
                'lemma' => $lower,
                'confidence' => 'inferred',
            ];
            $prevTag = $pos;
        }
        return $result;
    }

    /**
     * @param list<array<string, mixed>> $tokens
     * @return list<array<string, mixed>>
     */
    private function identifyPhrases(array $tokens): array
    {
        $phrases = [];
        $currentStart = null;

        for ($i = 0, $n = count($tokens); $i < $n; $i++) {
            $tag = $tokens[$i]['pos'];

            // NP: (DET|JJ)* (NN|NNS)
            if (in_array($tag, ['NN', 'NNS'], true)) {
                $start = $i;
                while ($start > 0 && in_array($tokens[$start - 1]['pos'], ['DET', 'JJ'], true)) {
                    $start--;
                }
                $phrases[] = [
                    'type' => 'noun-phrase',
                    'start' => $start,
                    'end' => $i,
                    'text' => implode(' ', array_map(fn($t) => $t['surface'], array_slice($tokens, $start, $i - $start + 1))),
                ];
                $currentStart = null;
                continue;
            }

            // VP: (MD)* (VB|VBZ|VBP|VBD|VBN|VBG)
            if (in_array($tag, ['VB', 'VBZ', 'VBP', 'VBD', 'VBN', 'VBG'], true)) {
                $start = $i;
                while ($start > 0 && in_array($tokens[$start - 1]['pos'], ['MD', 'RB'], true)) {
                    $start--;
                }
                $phrases[] = [
                    'type' => 'verb-phrase',
                    'start' => $start,
                    'end' => $i,
                    'text' => implode(' ', array_map(fn($t) => $t['surface'], array_slice($tokens, $start, $i - $start + 1))),
                ];
            }
        }

        return $phrases;
    }
}
