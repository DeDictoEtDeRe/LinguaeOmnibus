<?php
declare(strict_types=1);

namespace LinguaeOmnibus\Language;

use InvalidArgumentException;
use LinguaeOmnibus\JapaneseMorphology\JapaneseNounMorphology;
use LinguaeOmnibus\JapaneseMorphology\JapaneseVerbConjugator;
use LinguaeOmnibus\JapaneseMorphology\VerbClass;

final class JapaneseMorphologyProvider implements VerbMorphologyProvider, NounMorphologyProvider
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
}
