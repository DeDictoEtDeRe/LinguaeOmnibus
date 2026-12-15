<?php
declare(strict_types=1);

namespace LinguaeOmnibus\Language;

interface DeterminerMorphologyProvider
{
    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function inflectDeterminer(array $input): array;
}