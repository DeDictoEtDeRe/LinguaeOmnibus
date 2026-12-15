<?php
declare(strict_types=1);

namespace LinguaeOmnibus\Language;

interface NumeralMorphologyProvider
{
    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function inflectNumeral(array $input): array;
}