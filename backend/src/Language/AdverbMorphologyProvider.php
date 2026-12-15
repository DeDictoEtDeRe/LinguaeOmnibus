<?php
declare(strict_types=1);

namespace LinguaeOmnibus\Language;

interface AdverbMorphologyProvider
{
    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function inflectAdverb(array $input): array;
}