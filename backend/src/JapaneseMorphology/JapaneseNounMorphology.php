<?php
declare(strict_types=1);

namespace LinguaeOmnibus\JapaneseMorphology;

use InvalidArgumentException;

final class JapaneseNounMorphology
{
    private const PARTICLES = [
        'は' => 'topic / contrast',
        'が' => 'subject / focus',
        'を' => 'direct object / path',
        'に' => 'goal / time / location',
        'で' => 'means / location of action',
        'へ' => 'direction',
        'と' => 'with / and / quotation',
        'から' => 'from / starting point',
        'まで' => 'until / extent',
        'より' => 'comparison / from',
        'の' => 'genitive / noun modifier',
        'も' => 'also / as well',
    ];

    /**
     * Japanese nouns generally do not decline for case or obligatory number.
     * This service returns the invariant lemma and explicitly requested
     * particle constructions; it does not invent plural forms.
     *
     * @param list<string> $particles
     * @return array{lemma: string, declension: array<string, string>, forms: list<array<string, mixed>>}
     */
    public function describe(string $lemma, array $particles = []): array
    {
        $lemma = trim($lemma);
        if ($lemma === '' || strlen($lemma) > 120) {
            throw new InvalidArgumentException('lemma must contain 1 to 120 bytes.');
        }

        $forms = [[
            'id' => 'base',
            'surface' => $lemma,
            'type' => 'invariant_lemma',
            'status' => 'base',
            'features' => ['number' => 'not obligatorily marked', 'case' => 'not inflected'],
        ]];

        foreach ($particles as $particle) {
            if (!is_string($particle) || !isset(self::PARTICLES[$particle])) {
                throw new InvalidArgumentException('One or more particles are not supported.');
            }

            $forms[] = [
                'id' => 'particle_' . bin2hex($particle),
                'surface' => $lemma . $particle,
                'type' => 'particle_construction',
                'status' => 'constructed',
                'particle' => $particle,
                'function' => self::PARTICLES[$particle],
                'features' => ['case' => 'expressed by a separate particle, not noun inflection'],
            ];
        }

        return [
            'lemma' => $lemma,
            'declension' => [
                'pattern' => 'invariant',
                'note' => 'Japanese nouns generally do not inflect for case or obligatory singular/plural number. Particles are separate grammatical elements.',
            ],
            'forms' => $forms,
        ];
    }
}
