<?php
declare(strict_types=1);

namespace LinguaeOmnibus\Language;

interface PrepositionMorphologyProvider
{
    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function inflectPreposition(array $input): array;
}