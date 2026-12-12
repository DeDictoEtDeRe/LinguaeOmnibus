<?php
declare(strict_types=1);

namespace LinguaeOmnibus\Language;

interface NounMorphologyProvider
{
    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function inflect(array $input): array;
}
