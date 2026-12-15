<?php
declare(strict_types=1);

namespace LinguaeOmnibus\Language;

interface AdjectiveMorphologyProvider
{
    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function inflectAdjective(array $input): array;
}
