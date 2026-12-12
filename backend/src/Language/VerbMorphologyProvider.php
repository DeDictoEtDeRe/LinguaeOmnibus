<?php
declare(strict_types=1);

namespace LinguaeOmnibus\Language;

interface VerbMorphologyProvider
{
    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function conjugate(array $input): array;
}
