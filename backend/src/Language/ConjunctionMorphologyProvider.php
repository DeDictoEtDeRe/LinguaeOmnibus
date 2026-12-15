<?php
declare(strict_types=1);

namespace LinguaeOmnibus\Language;

interface ConjunctionMorphologyProvider
{
    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function inflectConjunction(array $input): array;
}