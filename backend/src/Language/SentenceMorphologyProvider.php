<?php
declare(strict_types=1);

namespace LinguaeOmnibus\Language;

interface SentenceMorphologyProvider
{
    /**
     * Perform lexical and syntactic analysis on a sentence.
     *
     * @return array<string, mixed>
     */
    public function analyze(array $input): array;
}
