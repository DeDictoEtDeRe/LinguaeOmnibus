<?php
declare(strict_types=1);

namespace LinguaeOmnibus\Language;

interface PronounMorphologyProvider
{
    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function inflectPronoun(array $input): array;
}