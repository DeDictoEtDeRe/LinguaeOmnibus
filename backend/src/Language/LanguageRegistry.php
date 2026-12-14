<?php
declare(strict_types=1);

namespace LinguaeOmnibus\Language;

final class LanguageRegistry
{
    private const DEFINITIONS = [
        'en' => [
            'code' => 'en',
            'name' => 'English',
            'nativeName' => 'English',
            'exampleLemma' => 'walk',
            'groups' => ['European Languages', 'Germanic Languages'],
            'scripts' => ['Latn'],
            'direction' => 'ltr',
            'morphology' => [
                'verbs' => [
                    'coverage' => 'limited',
                    'description' => 'Look up curated principal parts in the local lexicon or explicitly generate a regular verb. Analytic constructions preserve their components; passive forms require transitivity metadata.',
                    'fields' => [
                        [
                            'name' => 'verbClass',
                            'label' => 'Verb class',
                            'type' => 'select',
                            'required' => true,
                            'options' => [
                                ['value' => 'database', 'label' => 'Look up local lexicon (walk, write, be)'],
                                ['value' => 'regular', 'label' => 'Generate regular pattern'],
                            ],
                        ],
                        [
                            'name' => 'spellingPattern',
                            'label' => 'Final-consonant pattern',
                            'type' => 'select',
                            'required' => false,
                            'description' => 'Used only for regular verbs.',
                            'options' => [
                                ['value' => 'standard', 'label' => 'Do not double final consonant'],
                                ['value' => 'double-final-consonant', 'label' => 'Double final consonant'],
                            ],
                        ],
                        [
                            'name' => 'transitivity',
                            'label' => 'Transitivity',
                            'type' => 'select',
                            'required' => true,
                            'description' => 'Used for regular verbs. Passive examples are omitted unless the verb is transitive or both transitive and intransitive.',
                            'options' => [
                                ['value' => 'unknown', 'label' => 'Unknown — omit passive'],
                                ['value' => 'transitive', 'label' => 'Transitive'],
                                ['value' => 'intransitive', 'label' => 'Intransitive'],
                                ['value' => 'both', 'label' => 'Both'],
                            ],
                        ],
                    ],
                ],
                'nouns' => [
                    'coverage' => 'limited',
                    'description' => 'Regular count-noun plural patterns only; irregular and uncountable nouns are not inferred.',
                    'fields' => [[
                        'name' => 'pluralClass',
                        'label' => 'Plural spelling pattern',
                        'type' => 'select',
                        'required' => true,
                        'options' => [
                            ['value' => 's', 'label' => 'Add -s'],
                            ['value' => 'es', 'label' => 'Add -es'],
                            ['value' => 'consonant-y', 'label' => 'Change consonant + y to -ies'],
                        ],
                    ]],
                ],
            ],
        ],
        'la' => [
            'code' => 'la',
            'name' => 'Latin',
            'nativeName' => 'Latina',
            'exampleLemma' => 'amo',
            'exampleNoun' => 'puella',
            'groups' => ['European Languages', 'Roman Languages'],
            'scripts' => ['Latn'],
            'direction' => 'ltr',
            'morphology' => [
                'verbs' => [
                    'coverage' => 'limited',
                    'description' => 'Regular first-conjugation indicative and subjunctive active/passive paradigms, imperatives, infinitives, participles, gerunds, and supines. Lexical irregulars are not inferred.',
                    'fields' => [[
                        'name' => 'conjugation',
                        'label' => 'Conjugation',
                        'type' => 'select',
                        'required' => true,
                        'options' => [['value' => 'first', 'label' => 'First conjugation · -āre']],
                    ]],
                ],
                'nouns' => [
                    'coverage' => 'limited',
                    'description' => 'First-declension case and number forms; specify lexical gender.',
                    'fields' => [
                        [
                            'name' => 'declension',
                            'label' => 'Declension',
                            'type' => 'select',
                            'required' => true,
                            'options' => [['value' => 'first', 'label' => 'First declension']],
                        ],
                        [
                            'name' => 'gender',
                            'label' => 'Lexical gender',
                            'type' => 'select',
                            'required' => true,
                            'options' => [
                                ['value' => 'feminine', 'label' => 'Feminine'],
                                ['value' => 'masculine', 'label' => 'Masculine'],
                            ],
                        ],
                    ],
                ],
            ],
        ],
        'fr' => [
            'code' => 'fr',
            'name' => 'French',
            'nativeName' => 'français',
            'exampleLemma' => 'aller',
            'exampleNoun' => 'voix',
            'groups' => ['European Languages', 'Roman Languages'],
            'scripts' => ['Latn'],
            'direction' => 'ltr',
            'morphology' => [
                'verbs' => [
                    'coverage' => 'limited',
                    'description' => 'TAM constructions for the explicitly supported irregular verb aller and limited regular -er, -ir, and -re patterns. Select the lexeme auxiliary for compound forms.',
                    'fields' => [
                        [
                            'name' => 'verbClass',
                            'label' => 'Verb class',
                            'type' => 'select',
                            'required' => true,
                            'options' => [
                                ['value' => 'irregular-aller', 'label' => 'Irregular aller'],
                                ['value' => 'regular-er', 'label' => 'Regular -er'],
                                ['value' => 'regular-ir', 'label' => 'Regular -ir'],
                                ['value' => 'regular-re', 'label' => 'Regular -re'],
                            ],
                        ],
                        [
                            'name' => 'auxiliary',
                            'label' => 'Perfect auxiliary',
                            'type' => 'select',
                            'required' => true,
                            'description' => 'Ignored for aller (être); for regular verbs, choose the auxiliary supported by the verb lexeme.',
                            'options' => [
                                ['value' => 'avoir', 'label' => 'avoir'],
                                ['value' => 'être', 'label' => 'être'],
                            ],
                        ],
                    ],
                ],
                'nouns' => [
                    'coverage' => 'limited',
                    'description' => 'Regular written plural and lexical gender only; French has no noun case inflection.',
                    'fields' => [[
                        'name' => 'gender',
                        'label' => 'Lexical gender',
                        'type' => 'select',
                        'required' => true,
                        'options' => [
                            ['value' => 'masculine', 'label' => 'Masculine'],
                            ['value' => 'feminine', 'label' => 'Feminine'],
                        ],
                    ]],
                ],
            ],
        ],
        'de' => [
            'code' => 'de',
            'name' => 'German',
            'nativeName' => 'Deutsch',
            'exampleLemma' => 'gehen',
            'exampleNoun' => 'Auto',
            'groups' => ['European Languages', 'Germanic Languages'],
            'scripts' => ['Latn'],
            'direction' => 'ltr',
            'morphology' => [
                'verbs' => [
                    'coverage' => 'limited',
                    'description' => 'Generates the requested German TAM slots for simple weak verbs and curated database entries. Perfect constructions use the lexeme auxiliary; optional duplicate slots are marked separately.',
                    'fields' => [
                        [
                            'name' => 'verbClass',
                            'label' => 'Verb class',
                            'type' => 'select',
                            'required' => true,
                            'options' => [
                                ['value' => 'database', 'label' => 'Look up local lexicon (gehen, essen, finden, sprechen …)'],
                                ['value' => 'weak-simple', 'label' => 'Generate simple weak verb'],
                                ['value' => 'strong-simple', 'label' => 'Generate strong verb (supply principal parts)'],
                            ],
                        ],
                        [
                            'name' => 'auxiliary',
                            'label' => 'Perfect auxiliary',
                            'type' => 'select',
                            'required' => true,
                            'description' => 'Used for generated weak/strong verbs; database entries provide their own auxiliary.',
                            'options' => [
                                ['value' => 'unknown', 'label' => 'Select auxiliary'],
                                ['value' => 'haben', 'label' => 'haben'],
                                ['value' => 'sein', 'label' => 'sein'],
                            ],
                        ],
                        [
                            'name' => 'preterite3sg',
                            'label' => 'Preterite 3rd person singular',
                            'type' => 'text',
                            'required' => false,
                            'description' => 'Required for strong-simple. Example: fand (finden), sprach (sprechen).',
                        ],
                        [
                            'name' => 'pastParticiple',
                            'label' => 'Past participle',
                            'type' => 'text',
                            'required' => false,
                            'description' => 'Required for strong-simple. Example: gefunden (finden), gesprochen (sprechen).',
                        ],
                        [
                            'name' => 'konjunktivIi3sg',
                            'label' => 'Konjunktiv II 3rd person singular',
                            'type' => 'text',
                            'required' => false,
                            'description' => 'Required for strong-simple. Example: fände (finden), spräche (sprechen).',
                        ],
                        [
                            'name' => 'imperative2sg',
                            'label' => 'Imperative 2nd person singular',
                            'type' => 'text',
                            'required' => false,
                            'description' => 'Required for strong-simple. Example: finde (finden), sprich (sprechen).',
                        ],
                    ],
                ],
                'nouns' => [
                    'coverage' => 'limited',
                    'description' => 'Shows Nominativ, Genitiv, Akkusativ, and Dativ in singular and plural, with bestimmt and unbestimmt forms. Supply lexical gender and the plural ending; umlaut and irregular alternations are not inferred.',
                    'fields' => [
                        [
                            'name' => 'gender',
                            'label' => 'Lexical gender',
                            'type' => 'select',
                            'required' => true,
                            'options' => [
                                ['value' => 'masculine', 'label' => 'Masculine'],
                                ['value' => 'feminine', 'label' => 'Feminine'],
                                ['value' => 'neuter', 'label' => 'Neuter'],
                            ],
                        ],
                        [
                            'name' => 'pluralEnding',
                            'label' => 'Plural ending',
                            'type' => 'select',
                            'required' => true,
                            'options' => [
                                ['value' => 's', 'label' => '-s'],
                                ['value' => 'e', 'label' => '-e'],
                                ['value' => 'er', 'label' => '-er'],
                                ['value' => 'en', 'label' => '-en'],
                                ['value' => 'n', 'label' => '-n'],
                                ['value' => 'none', 'label' => 'No ending'],
                            ],
                        ],
                    ],
                ],
            ],
        ],
        'ja' => [
            'code' => 'ja',
            'name' => 'Japanese',
            'nativeName' => '日本語',
            'exampleLemma' => '書く',
            'exampleNoun' => '猫',
            'groups' => ['Japanese–Ryukyuan Language'],
            'scripts' => ['Hani', 'Hira', 'Kana'],
            'direction' => 'ltr',
            'morphology' => [
                'verbs' => [
                    'coverage' => 'limited',
                    'description' => 'Japanese verb rules documented for the supported verb classes; lexical honorific, dialectal, and historical variants remain outside coverage.',
                    'fields' => [[
                        'name' => 'verbClass',
                        'label' => 'Verb class',
                        'type' => 'select',
                        'required' => true,
                        'description' => 'Class is explicit because spelling alone cannot reliably classify every verb ending in る.',
                        'options' => [
                            ['value' => 'godan', 'label' => 'Godan · 五段動詞'],
                            ['value' => 'ichidan', 'label' => 'Ichidan · 一段動詞'],
                            ['value' => 'suru', 'label' => 'する irregular'],
                            ['value' => 'kuru', 'label' => '来る irregular'],
                        ],
                    ]],
                ],
                'nouns' => [
                    'coverage' => 'limited',
                    'description' => 'Japanese nouns are not assigned grammatical gender or obligatory number; particles are separate constructions.',
                    'fields' => [[
                        'name' => 'particles',
                        'label' => 'Separate particles to display',
                        'type' => 'checkboxes',
                        'required' => false,
                        'options' => [
                            ['value' => 'は', 'label' => 'は · topic / contrast'],
                            ['value' => 'が', 'label' => 'が · subject / focus'],
                            ['value' => 'を', 'label' => 'を · direct object / path'],
                            ['value' => 'に', 'label' => 'に · goal / time / location'],
                            ['value' => 'で', 'label' => 'で · means / action location'],
                            ['value' => 'へ', 'label' => 'へ · direction'],
                            ['value' => 'と', 'label' => 'と · with / and / quotation'],
                            ['value' => 'から', 'label' => 'から · from / starting point'],
                            ['value' => 'まで', 'label' => 'まで · until / extent'],
                            ['value' => 'より', 'label' => 'より · comparison / from'],
                            ['value' => 'の', 'label' => 'の · genitive / noun modifier'],
                            ['value' => 'も', 'label' => 'も · also / as well'],
                        ],
                    ]],
                ],
            ],
        ],
    ];

    /** @var array<string, VerbMorphologyProvider> */
    private array $verbProviders;

    /** @var array<string, NounMorphologyProvider> */
    private array $nounProviders;

    public function __construct()
    {
        $japanese = new JapaneseMorphologyProvider();
        $english = new EnglishMorphologyProvider();
        $latin = new LatinMorphologyProvider();
        $french = new FrenchMorphologyProvider();
        $german = new GermanMorphologyProvider();

        $this->verbProviders = [
            'en' => $english,
            'la' => $latin,
            'fr' => $french,
            'de' => $german,
            'ja' => $japanese,
        ];
        $this->nounProviders = [
            'en' => $english,
            'la' => $latin,
            'fr' => $french,
            'de' => $german,
            'ja' => $japanese,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function all(): array
    {
        return array_map(
            fn (array $definition): array => $this->withStatuses($definition),
            array_values(self::DEFINITIONS)
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(string $code): ?array
    {
        $definition = self::DEFINITIONS[$this->normalizeCode($code)] ?? null;
        return $definition === null ? null : $this->withStatuses($definition);
    }

    public function verbProvider(string $code): ?VerbMorphologyProvider
    {
        return $this->verbProviders[$this->normalizeCode($code)] ?? null;
    }

    public function nounProvider(string $code): ?NounMorphologyProvider
    {
        return $this->nounProviders[$this->normalizeCode($code)] ?? null;
    }

    /**
     * @param array<string, mixed> $definition
     * @return array<string, mixed>
     */
    private function withStatuses(array $definition): array
    {
        $code = $definition['code'];
        $definition['morphology']['verbs']['status'] = isset($this->verbProviders[$code])
            ? 'available'
            : 'planned';
        $definition['morphology']['nouns']['status'] = isset($this->nounProviders[$code])
            ? 'available'
            : 'planned';

        return $definition;
    }

    private function normalizeCode(string $code): string
    {
        return strtolower(trim($code));
    }
}
