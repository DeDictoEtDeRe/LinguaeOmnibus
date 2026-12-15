<?php
declare(strict_types=1);

namespace LinguaeOmnibus\Language;

use InvalidArgumentException;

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
                        ['name' => 'verbClass', 'label' => 'Verb class', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'database', 'label' => 'Look up local lexicon (walk, write, be)'],
                            ['value' => 'regular', 'label' => 'Generate regular pattern'],
                        ]],
                        ['name' => 'spellingPattern', 'label' => 'Final-consonant pattern', 'type' => 'select', 'required' => false, 'description' => 'Used only for regular verbs.', 'options' => [
                            ['value' => 'standard', 'label' => 'Do not double final consonant'],
                            ['value' => 'double-final-consonant', 'label' => 'Double final consonant'],
                        ]],
                        ['name' => 'transitivity', 'label' => 'Transitivity', 'type' => 'select', 'required' => true, 'description' => 'Used for regular verbs.', 'options' => [
                            ['value' => 'unknown', 'label' => 'Unknown — omit passive'],
                            ['value' => 'transitive', 'label' => 'Transitive'],
                            ['value' => 'intransitive', 'label' => 'Intransitive'],
                            ['value' => 'both', 'label' => 'Both'],
                        ]],
                    ],
                ],
                'nouns' => [
                    'coverage' => 'limited',
                    'description' => 'Regular count-noun plural patterns only; irregular and uncountable nouns are not inferred.',
                    'fields' => [
                        ['name' => 'pluralClass', 'label' => 'Plural spelling pattern', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 's', 'label' => 'Add -s'],
                            ['value' => 'es', 'label' => 'Add -es'],
                            ['value' => 'consonant-y', 'label' => 'Change consonant + y to -ies'],
                        ]],
                    ],
                ],
                'adjectives' => [
                    'coverage' => 'limited',
                    'description' => 'Comparison of regular and irregular adjectives; irregular forms (good→better, bad→worse) are handled explicitly.',
                    'fields' => [],
                ],
                'conjunctions' => [
                    'coverage' => 'limited',
                    'description' => 'Coordinating, subordinating, and correlative conjunctions; forms are uninflected.',
                    'fields' => [
                        ['name' => 'conjunctionType', 'label' => 'Conjunction type', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'coordinating', 'label' => 'Coordinating (and, but, or)'],
                            ['value' => 'subordinating', 'label' => 'Subordinating (because, although, if)'],
                            ['value' => 'correlative', 'label' => 'Correlative (both…and, either…or)'],
                        ]],
                    ],
                ],
                'prepositions' => [
                    'coverage' => 'limited',
                    'description' => 'Simple, complex, and verb-preposition compounds; forms are uninflected.',
                    'fields' => [
                        ['name' => 'prepositionType', 'label' => 'Preposition type', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'simple', 'label' => 'Simple (in, on, at)'],
                            ['value' => 'complex', 'label' => 'Complex (according to, in spite of)'],
                            ['value' => 'verb-preposition', 'label' => 'Verb + preposition (look at, give up)'],
                        ]],
                    ],
                ],
                'adverbs' => [
                    'coverage' => 'limited',
                    'description' => 'Adverb forms with optional comparative/superlative; English adverbs are generally uninflected.',
                    'fields' => [
                        ['name' => 'adverbType', 'label' => 'Adverb type', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'manner', 'label' => 'Manner (how)'],
                            ['value' => 'degree', 'label' => 'Degree (how much)'],
                            ['value' => 'time', 'label' => 'Time (when)'],
                            ['value' => 'place', 'label' => 'Place (where)'],
                            ['value' => 'frequency', 'label' => 'Frequency (how often)'],
                            ['value' => 'certainty', 'label' => 'Certainty (how sure)'],
                        ]],
                    ],
                ],
                'pronouns' => [
                    'coverage' => 'limited',
                    'description' => 'Personal, possessive, reflexive, demonstrative, and interrogative pronouns by person and number.',
                    'fields' => [
                        ['name' => 'person', 'label' => 'Person', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'first', 'label' => 'First'],
                            ['value' => 'second', 'label' => 'Second'],
                            ['value' => 'third', 'label' => 'Third'],
                        ]],
                        ['name' => 'number', 'label' => 'Number', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'singular', 'label' => 'Singular'],
                            ['value' => 'plural', 'label' => 'Plural'],
                        ]],
                        ['name' => 'pronounType', 'label' => 'Pronoun type', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'personal', 'label' => 'Personal (I, you, he)'],
                            ['value' => 'possessive', 'label' => 'Possessive (my, your, his)'],
                            ['value' => 'reflexive', 'label' => 'Reflexive (myself, yourself)'],
                            ['value' => 'demonstrative', 'label' => 'Demonstrative (this, that, these, those)'],
                            ['value' => 'interrogative', 'label' => 'Interrogative (who, what, which)'],
                            ['value' => 'relative', 'label' => 'Relative (who, which, that)'],
                        ]],
                    ],
                ],
                'determiners' => [
                    'coverage' => 'limited',
                    'description' => 'Articles, quantifiers, demonstratives, and possessives by number.',
                    'fields' => [
                        ['name' => 'determinerType', 'label' => 'Determiner type', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'definite', 'label' => 'Definite (the)'],
                            ['value' => 'indefinite', 'label' => 'Indefinite (a, an)'],
                            ['value' => 'quantifier', 'label' => 'Quantifier (some, many, few)'],
                            ['value' => 'demonstrative', 'label' => 'Demonstrative (this, that, these, those)'],
                            ['value' => 'possessive', 'label' => 'Possessive (my, your, his)'],
                            ['value' => 'superlative', 'label' => 'Superlative (the most)'],
                        ]],
                        ['name' => 'number', 'label' => 'Number', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'singular', 'label' => 'Singular'],
                            ['value' => 'plural', 'label' => 'Plural'],
                        ]],
                    ],
                ],
                'numerals' => [
                    'coverage' => 'limited',
                    'description' => 'Cardinal and ordinal numerals up to 20; larger values fall back to digits.',
                    'fields' => [
                        ['name' => 'value', 'label' => 'Value (0-20)', 'type' => 'text', 'required' => true, 'description' => 'Integer 0-20.', 'options' => []],
                        ['name' => 'numeralType', 'label' => 'Numeral type', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'cardinal', 'label' => 'Cardinal (one, two, three)'],
                            ['value' => 'ordinal', 'label' => 'Ordinal (first, second, third)'],
                        ]],
                    ],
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
                    'fields' => [
                        ['name' => 'conjugation', 'label' => 'Conjugation', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'first', 'label' => 'First conjugation · -āre'],
                        ]],
                    ],
                ],
                'nouns' => [
                    'coverage' => 'limited',
                    'description' => 'First-declension case and number forms; specify lexical gender.',
                    'fields' => [
                        ['name' => 'declension', 'label' => 'Declension', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'first', 'label' => 'First declension'],
                        ]],
                        ['name' => 'gender', 'label' => 'Lexical gender', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'feminine', 'label' => 'Feminine'],
                            ['value' => 'masculine', 'label' => 'Masculine'],
                        ]],
                    ],
                ],
                'adjectives' => [
                    'coverage' => 'limited',
                    'description' => 'Latin adjective declension (1st/2nd, 3rd, mixed 3rd/1st-2nd) with gender, number, and case; comparison where attested.',
                    'fields' => [
                        ['name' => 'adjectiveDeclension', 'label' => 'Adjective declension', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'first_second', 'label' => '1st/2nd declension (-us, -a, -um)'],
                            ['value' => 'third', 'label' => '3rd declension (consonant stem)'],
                            ['value' => 'mixed_third', 'label' => 'Mixed 3rd/1st-2nd (-er, -a, -um)'],
                        ]],
                    ],
                ],
                'conjunctions' => [
                    'coverage' => 'limited',
                    'description' => 'Coordinating (et, ac, sed, aut) and subordinating (ut, ne, cum, si, postquam) conjunctions.',
                    'fields' => [
                        ['name' => 'conjunctionType', 'label' => 'Conjunction type', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'coordinating', 'label' => 'Coordinating (et, ac, atque, sed)'],
                            ['value' => 'subordinating', 'label' => 'Subordinating (ut, ne, cum, si, postquam)'],
                        ]],
                    ],
                ],
                'prepositions' => [
                    'coverage' => 'limited',
                    'description' => 'Prepositions governing the accusative (ad, in, per, trans) or the ablative (ab, de, ex, sine, post).',
                    'fields' => [
                        ['name' => 'governsCase', 'label' => 'Governs case', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'accusative', 'label' => 'Accusative (ad, in, per, trans)'],
                            ['value' => 'ablative', 'label' => 'Ablative (ab, de, ex, sine, post)'],
                        ]],
                    ],
                ],
                'adverbs' => [
                    'coverage' => 'limited',
                    'description' => 'Latin adverbs are uninflected; -iter adverbs are formed from adjectives but are treated as separate lexical items.',
                    'fields' => [
                        ['name' => 'adverbType', 'label' => 'Adverb type', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'manner', 'label' => 'Manner (how)'],
                            ['value' => 'degree', 'label' => 'Degree (how much)'],
                            ['value' => 'time', 'label' => 'Time (when)'],
                            ['value' => 'place', 'label' => 'Place (where)'],
                            ['value' => 'frequency', 'label' => 'Frequency (how often)'],
                        ]],
                    ],
                ],
                'pronouns' => [
                    'coverage' => 'limited',
                    'description' => 'Personal pronouns (ego, tu, ille) across all five cases; demonstrative and interrogative pronouns.',
                    'fields' => [
                        ['name' => 'person', 'label' => 'Person', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'first', 'label' => 'First (ego, nos)'],
                            ['value' => 'second', 'label' => 'Second (tu, vos)'],
                            ['value' => 'third', 'label' => 'Third (ille, illa, illud)'],
                        ]],
                        ['name' => 'pronounType', 'label' => 'Pronoun type', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'personal', 'label' => 'Personal (ego, tu, ille)'],
                            ['value' => 'demonstrative', 'label' => 'Demonstrative (hic, iste, ille, isse)'],
                            ['value' => 'interrogative', 'label' => 'Interrogative (quis, quid)'],
                            ['value' => 'relative', 'label' => 'Relative (qui, quae, quod)'],
                            ['value' => 'reflexive', 'label' => 'Reflexive (se, sui)'],
                        ]],
                    ],
                ],
                'determiners' => [
                    'coverage' => 'limited',
                    'description' => 'Demonstrative (hic, ille, ipse), indefinite (qui, quid), and superlative determiners.',
                    'fields' => [
                        ['name' => 'determinerType', 'label' => 'Determiner type', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'demonstrative', 'label' => 'Demonstrative (hic, ille, ipse)'],
                            ['value' => 'indefinite', 'label' => 'Indefinite (qui, quid, alius)'],
                            ['value' => 'quantifier', 'label' => 'Quantifier (tot, tam, quam)'],
                            ['value' => 'superlative', 'label' => 'Superlative (maximus, minimus)'],
                        ]],
                        ['name' => 'number', 'label' => 'Number', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'singular', 'label' => 'Singular'],
                            ['value' => 'plural', 'label' => 'Plural'],
                        ]],
                        ['name' => 'gender', 'label' => 'Gender', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'masculine', 'label' => 'Masculine'],
                            ['value' => 'feminine', 'label' => 'Feminine'],
                            ['value' => 'neuter', 'label' => 'Neuter'],
                        ]],
                    ],
                ],
                'numerals' => [
                    'coverage' => 'limited',
                    'description' => 'Cardinal (unus, duo, tres…) and ordinal (primus, secundus, tertius…) numerals up to 10.',
                    'fields' => [
                        ['name' => 'value', 'label' => 'Value (0-10)', 'type' => 'text', 'required' => true, 'description' => 'Integer 0-10.', 'options' => []],
                        ['name' => 'numeralType', 'label' => 'Numeral type', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'cardinal', 'label' => 'Cardinal (unus, duo, tres)'],
                            ['value' => 'ordinal', 'label' => 'Ordinal (primus, secundus, tertius)'],
                        ]],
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
                        ['name' => 'verbClass', 'label' => 'Verb class', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'irregular-aller', 'label' => 'Irregular aller'],
                            ['value' => 'regular-er', 'label' => 'Regular -er'],
                            ['value' => 'regular-ir', 'label' => 'Regular -ir'],
                            ['value' => 'regular-re', 'label' => 'Regular -re'],
                        ]],
                        ['name' => 'auxiliary', 'label' => 'Perfect auxiliary', 'type' => 'select', 'required' => true, 'description' => 'Ignored for aller (être); for regular verbs, choose the auxiliary supported by the verb lexeme.', 'options' => [
                            ['value' => 'avoir', 'label' => 'avoir'],
                            ['value' => 'être', 'label' => 'être'],
                        ]],
                    ],
                ],
                'nouns' => [
                    'coverage' => 'limited',
                    'description' => 'Regular written plural and lexical gender only; French has no noun case inflection.',
                    'fields' => [
                        ['name' => 'gender', 'label' => 'Lexical gender', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'masculine', 'label' => 'Masculine'],
                            ['value' => 'feminine', 'label' => 'Feminine'],
                        ]],
                    ],
                ],
                'adjectives' => [
                    'coverage' => 'limited',
                    'description' => 'French adjective agreement (masculine/feminine × singular/plural) with comparative/superlative; -ment adverb derivation.',
                    'fields' => [
                        ['name' => 'adjectiveGender', 'label' => 'Base gender', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'masculine', 'label' => 'Masculine base'],
                            ['value' => 'feminine', 'label' => 'Feminine base'],
                        ]],
                    ],
                ],
                'conjunctions' => [
                    'coverage' => 'limited',
                    'description' => 'Coordinating (et, ou, mais, donc, or, ni, car), subordinating (que, pour que, bien que, quand, si), and connecting (en effet, donc, ainsi) conjunctions.',
                    'fields' => [
                        ['name' => 'conjunctionType', 'label' => 'Conjunction type', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'coordinating', 'label' => 'Coordinating (et, ou, mais)'],
                            ['value' => 'subordinating', 'label' => 'Subordinating (que, quand, si)'],
                            ['value' => 'connecting', 'label' => 'Connecting (en effet, donc, ainsi)'],
                        ]],
                    ],
                ],
                'prepositions' => [
                    'coverage' => 'limited',
                    'description' => 'Simple, compound, and locative prepositions; compound prepositions (à cause de, en raison de) are fixed expressions.',
                    'fields' => [
                        ['name' => 'prepositionType', 'label' => 'Preposition type', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'simple', 'label' => 'Simple (de, à, en, dans, sur)'],
                            ['value' => 'compound', 'label' => 'Compound (à cause de, en raison de)'],
                            ['value' => 'locative', 'label' => 'Locative (dans, sur, sous, devant, derrière)'],
                        ]],
                    ],
                ],
                'adverbs' => [
                    'coverage' => 'limited',
                    'description' => 'Uninflected adverbs; -ment adverbs are derived from feminine adjectives but are treated as separate lexical items.',
                    'fields' => [
                        ['name' => 'adverbType', 'label' => 'Adverb type', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'manner', 'label' => 'Manner (how)'],
                            ['value' => 'degree', 'label' => 'Degree (how much)'],
                            ['value' => 'time', 'label' => 'Time (when)'],
                            ['value' => 'place', 'label' => 'Place (where)'],
                            ['value' => 'frequency', 'label' => 'Frequency (how often)'],
                            ['value' => 'negative', 'label' => 'Negative (ne, jamais, plus)'],
                            ['value' => 'interrogative', 'label' => 'Interrogative (comment, quand, où)'],
                        ]],
                    ],
                ],
                'pronouns' => [
                    'coverage' => 'limited',
                    'description' => 'Subject, object, possessive, demonstrative, relative, and interrogative pronouns by person and number.',
                    'fields' => [
                        ['name' => 'person', 'label' => 'Person', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'first', 'label' => 'First (je, nous)'],
                            ['value' => 'second', 'label' => 'Second (tu, vous)'],
                            ['value' => 'third', 'label' => 'Third (il/elle, ils/elles)'],
                        ]],
                        ['name' => 'number', 'label' => 'Number', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'singular', 'label' => 'Singular'],
                            ['value' => 'plural', 'label' => 'Plural'],
                        ]],
                        ['name' => 'pronounType', 'label' => 'Pronoun type', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'subject', 'label' => 'Subject (je, tu, il)'],
                            ['value' => 'object', 'label' => 'Object (me, te, le)'],
                            ['value' => 'possessive', 'label' => 'Possessive (mon, ton, son)'],
                            ['value' => 'demonstrative', 'label' => 'Demonstrative (ce, cet, cette, ces)'],
                            ['value' => 'relative', 'label' => 'Relative (qui, que, dont, lequel)'],
                        ]],
                    ],
                ],
                'determiners' => [
                    'coverage' => 'limited',
                    'description' => 'Definite (le/la/les), indefinite (un/une/des), partitive (du/de la/des), demonstrative (ce/cet/cette/ces), and possessive determiners by gender and number.',
                    'fields' => [
                        ['name' => 'determinerType', 'label' => 'Determiner type', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'definite', 'label' => 'Definite (le, la, les)'],
                            ['value' => 'indefinite', 'label' => 'Indefinite (un, une, des)'],
                            ['value' => 'partitive', 'label' => 'Partitive (du, de la, des)'],
                            ['value' => 'demonstrative', 'label' => 'Demonstrative (ce, cet, cette, ces)'],
                            ['value' => 'possessive', 'label' => 'Possessive (mon, ton, son, ma, ta, sa)'],
                        ]],
                        ['name' => 'gender', 'label' => 'Gender', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'masculine', 'label' => 'Masculine'],
                            ['value' => 'feminine', 'label' => 'Feminine'],
                        ]],
                        ['name' => 'number', 'label' => 'Number', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'singular', 'label' => 'Singular'],
                            ['value' => 'plural', 'label' => 'Plural'],
                        ]],
                    ],
                ],
                'numerals' => [
                    'coverage' => 'limited',
                    'description' => 'Cardinal (un, deux, trois…) and ordinal (premier, deuxième, troisième…) numerals up to 20.',
                    'fields' => [
                        ['name' => 'value', 'label' => 'Value (0-20)', 'type' => 'text', 'required' => true, 'description' => 'Integer 0-20.', 'options' => []],
                        ['name' => 'numeralType', 'label' => 'Numeral type', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'cardinal', 'label' => 'Cardinal (un, deux, trois)'],
                            ['value' => 'ordinal', 'label' => 'Ordinal (premier, deuxième, troisième)'],
                        ]],
                    ],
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
                    'description' => 'Generates the requested German TAM slots for simple weak verbs, strong verbs (principal parts supplied), and curated database entries.',
                    'fields' => [
                        ['name' => 'verbClass', 'label' => 'Verb class', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'database', 'label' => 'Look up local lexicon (gehen, essen, finden, sprechen …)'],
                            ['value' => 'weak-simple', 'label' => 'Generate simple weak verb'],
                            ['value' => 'strong-simple', 'label' => 'Generate strong verb (supply principal parts)'],
                        ]],
                        ['name' => 'auxiliary', 'label' => 'Perfect auxiliary', 'type' => 'select', 'required' => true, 'description' => 'Used for generated weak/strong verbs; database entries provide their own auxiliary.', 'options' => [
                            ['value' => 'unknown', 'label' => 'Select auxiliary'],
                            ['value' => 'haben', 'label' => 'haben'],
                            ['value' => 'sein', 'label' => 'sein'],
                        ]],
                        ['name' => 'preterite3sg', 'label' => 'Preterite 3rd person singular', 'type' => 'text', 'required' => false, 'description' => 'Required for strong-simple. Example: fand (finden).', 'options' => []],
                        ['name' => 'pastParticiple', 'label' => 'Past participle', 'type' => 'text', 'required' => false, 'description' => 'Required for strong-simple. Example: gefunden (finden).', 'options' => []],
                        ['name' => 'konjunktivIi3sg', 'label' => 'Konjunktiv II 3rd person singular', 'type' => 'text', 'required' => false, 'description' => 'Required for strong-simple. Example: fände (finden).', 'options' => []],
                        ['name' => 'imperative2sg', 'label' => 'Imperative 2nd person singular', 'type' => 'text', 'required' => false, 'description' => 'Required for strong-simple. Example: finde (finden).', 'options' => []],
                    ],
                ],
                'nouns' => [
                    'coverage' => 'limited',
                    'description' => 'Shows Nominativ, Genitiv, Akkusativ, and Dativ in singular and plural, with bestimmt and unbestimmt forms. Supply lexical gender and the plural ending; umlaut and irregular alternations are not inferred.',
                    'fields' => [
                        ['name' => 'gender', 'label' => 'Lexical gender', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'masculine', 'label' => 'Masculine'],
                            ['value' => 'feminine', 'label' => 'Feminine'],
                            ['value' => 'neuter', 'label' => 'Neuter'],
                        ]],
                        ['name' => 'pluralEnding', 'label' => 'Plural ending', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 's', 'label' => '-s'],
                            ['value' => 'e', 'label' => '-e'],
                            ['value' => 'er', 'label' => '-er'],
                            ['value' => 'en', 'label' => '-en'],
                            ['value' => 'n', 'label' => '-n'],
                            ['value' => 'none', 'label' => 'No ending'],
                        ]],
                    ],
                ],
                'adjectives' => [
                    'coverage' => 'limited',
                    'description' => 'German adjective declension (strong / weak / mixed) across all four cases and three genders, singular and plural; adverb and comparative/superlative forms.',
                    'fields' => [
                        ['name' => 'articleType', 'label' => 'Article pattern', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'strong', 'label' => 'Strong declension (no article)'],
                            ['value' => 'weak', 'label' => 'Weak declension (der/die/das)'],
                            ['value' => 'mixed', 'label' => 'Mixed declension (ein/eine/ein)'],
                        ]],
                    ],
                ],
                'conjunctions' => [
                    'coverage' => 'limited',
                    'description' => 'Coordinating (und, oder, aber, sondern), subordinating (weil, dass, wenn, obwohl, während, damit), connecting (deswegen, daher, folglich, jedoch), and adverbial (allerdings, eigentlich, übrigens) conjunctions.',
                    'fields' => [
                        ['name' => 'conjunctionType', 'label' => 'Conjunction type', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'coordinating', 'label' => 'Coordinating (und, oder, aber)'],
                            ['value' => 'subordinating', 'label' => 'Subordinating (weil, dass, wenn)'],
                            ['value' => 'connecting', 'label' => 'Connecting (deswegen, daher)'],
                            ['value' => 'adverbial', 'label' => 'Adverbial (allerdings, eigentlich)'],
                        ]],
                    ],
                ],
                'prepositions' => [
                    'coverage' => 'limited',
                    'description' => 'Prepositions governing the accusative (in, auf, über, ohne), dative (aus, bei, mit, von), both (Wechselpräpositionen: an, in, auf, über, vor, unter, zwischen), or genitive (wegen, trotz, statt).',
                    'fields' => [
                        ['name' => 'governsCase', 'label' => 'Governs case', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'accusative', 'label' => 'Accusative (in, auf, über, ohne)'],
                            ['value' => 'dative', 'label' => 'Dative (aus, bei, mit, von)'],
                            ['value' => 'both', 'label' => 'Both — Wechselpräpositionen (an, in, auf)'],
                            ['value' => 'genitive', 'label' => 'Genitive (wegen, trotz, statt)'],
                        ]],
                    ],
                ],
                'adverbs' => [
                    'coverage' => 'limited',
                    'description' => 'Uninflected adverb forms with comparative/superlative; adverbial use of adjectives (e.g. schnell → schneller → am schnellsten).',
                    'fields' => [
                        ['name' => 'adverbType', 'label' => 'Adverb type', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'manner', 'label' => 'Manner (wie?)'],
                            ['value' => 'time', 'label' => 'Time (wann?)'],
                            ['value' => 'place', 'label' => 'Place (wo?)'],
                            ['value' => 'degree', 'label' => 'Degree (wie sehr?)'],
                            ['value' => 'frequency', 'label' => 'Frequency (wie oft?)'],
                            ['value' => 'concessive', 'label' => 'Concessive (dennoch, trotzdem)'],
                        ]],
                    ],
                ],
                'pronouns' => [
                    'coverage' => 'limited',
                    'description' => 'Personal pronouns across 4 cases × person × gender (ich, du, er/sie/es, wir, ihr, sie); possessive (mein, dein, sein, ihr, unser, euer, ihr) and reflexive (mich, dich, sich) forms.',
                    'fields' => [
                        ['name' => 'person', 'label' => 'Person', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'first', 'label' => 'First (ich, wir)'],
                            ['value' => 'second', 'label' => 'Second (du, ihr)'],
                            ['value' => 'third', 'label' => 'Third (er, sie, es, sie)'],
                        ]],
                        ['name' => 'gender', 'label' => 'Gender', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'masculine', 'label' => 'Masculine'],
                            ['value' => 'feminine', 'label' => 'Feminine'],
                            ['value' => 'neuter', 'label' => 'Neuter'],
                            ['value' => 'plural', 'label' => 'Plural'],
                        ]],
                        ['name' => 'pronounType', 'label' => 'Pronoun type', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'personal', 'label' => 'Personal (ich, du, er)'],
                            ['value' => 'possessive', 'label' => 'Possessive (mein, dein, sein)'],
                            ['value' => 'reflexive', 'label' => 'Reflexive (mich, dich, sich)'],
                            ['value' => 'demonstrative', 'label' => 'Demonstrative (dieser, jener)'],
                            ['value' => 'interrogative', 'label' => 'Interrogative (wer, was, welcher)'],
                        ]],
                    ],
                ],
                'determiners' => [
                    'coverage' => 'limited',
                    'description' => 'Definite (der/die/das), indefinite (ein/eine), possessive (meiner/meine), negative (kein/keine), interrogative (welcher/welche), and demonstrative (dieser/diese) determiners across 4 cases × 3 genders × number.',
                    'fields' => [
                        ['name' => 'determinerType', 'label' => 'Determiner type', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'definite', 'label' => 'Definite (der, die, das)'],
                            ['value' => 'indefinite', 'label' => 'Indefinite (ein, eine)'],
                            ['value' => 'possessive', 'label' => 'Possessive (meiner, meine)'],
                            ['value' => 'negative', 'label' => 'Negative (kein, keine)'],
                            ['value' => 'interrogative', 'label' => 'Interrogative (welcher, welche)'],
                            ['value' => 'demonstrative', 'label' => 'Demonstrative (dieser, diese)'],
                        ]],
                        ['name' => 'gender', 'label' => 'Gender', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'masculine', 'label' => 'Masculine'],
                            ['value' => 'feminine', 'label' => 'Feminine'],
                            ['value' => 'neuter', 'label' => 'Neuter'],
                        ]],
                        ['name' => 'number', 'label' => 'Number', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'singular', 'label' => 'Singular'],
                            ['value' => 'plural', 'label' => 'Plural'],
                        ]],
                        ['name' => 'case', 'label' => 'Case', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'nominative', 'label' => 'Nominativ'],
                            ['value' => 'genitive', 'label' => 'Genitiv'],
                            ['value' => 'accusative', 'label' => 'Akkusativ'],
                            ['value' => 'dative', 'label' => 'Dativ'],
                        ]],
                    ],
                ],
                'numerals' => [
                    'coverage' => 'limited',
                    'description' => 'Cardinal (eins, zwei, drei…) and ordinal (erster, zweiter, dritter…) numerals up to 20; larger values fall back to digits.',
                    'fields' => [
                        ['name' => 'value', 'label' => 'Value (0-20)', 'type' => 'text', 'required' => true, 'description' => 'Integer 0-20.', 'options' => []],
                        ['name' => 'numeralType', 'label' => 'Numeral type', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'cardinal', 'label' => 'Cardinal (eins, zwei, drei)'],
                            ['value' => 'ordinal', 'label' => 'Ordinal (erster, zweiter, dritter)'],
                        ]],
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
                    'fields' => [
                        ['name' => 'verbClass', 'label' => 'Verb class', 'type' => 'select', 'required' => true, 'description' => 'Class is explicit because spelling alone cannot reliably classify every verb ending in る.', 'options' => [
                            ['value' => 'godan', 'label' => 'Godan · 五段動詞'],
                            ['value' => 'ichidan', 'label' => 'Ichidan · 一段動詞'],
                            ['value' => 'suru', 'label' => 'する irregular'],
                            ['value' => 'kuru', 'label' => '来る irregular'],
                        ]],
                    ],
                ],
                'nouns' => [
                    'coverage' => 'limited',
                    'description' => 'Japanese nouns are not assigned grammatical gender or obligatory number; particles are separate constructions.',
                    'fields' => [
                        ['name' => 'particles', 'label' => 'Separate particles to display', 'type' => 'checkboxes', 'required' => false, 'options' => [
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
                        ]],
                    ],
                ],
                'adjectives' => [
                    'coverage' => 'limited',
                    'description' => 'i-adjectives (plain, polite, negative present/past, adverbial te-form) and na-adjectives (plain, polite, negative present, adverbial).',
                    'fields' => [
                        ['name' => 'adjectiveClass', 'label' => 'Adjective class', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'i-adjective', 'label' => 'i-adjective (い形容詞)'],
                            ['value' => 'na-adjective', 'label' => 'na-adjective (な形容詞)'],
                        ]],
                    ],
                ],
                'conjunctions' => [
                    'coverage' => 'limited',
                    'description' => 'Coordinating (と, が, でも, し, て, から) and subordinating (ら, たら, ば, と, れば, まで) conjunctions; Japanese uses verb endings rather than separate conjunction words for most logical relations.',
                    'fields' => [
                        ['name' => 'conjunctionType', 'label' => 'Conjunction type', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'coordinating', 'label' => 'Coordinating (と, が, でも)'],
                            ['value' => 'subordinating', 'label' => 'Subordinating (ら, たら, ば)'],
                            ['value' => 'adverbial', 'label' => 'Adverbial (しかし, したがって)'],
                        ]],
                    ],
                ],
                'prepositions' => [
                    'coverage' => 'limited',
                    'description' => 'Japanese has no prepositions or postpositions in the Indo-European sense; grammatical relations are marked by particles (助詞) that follow nouns. Display the particle and its grammatical function.',
                    'fields' => [
                        ['name' => 'particleType', 'label' => 'Particle type', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'topic', 'label' => 'Topic (は)'],
                            ['value' => 'subject', 'label' => 'Subject (が)'],
                            ['value' => 'object', 'label' => 'Object (を)'],
                            ['value' => 'location', 'label' => 'Location / time (に)'],
                            ['value' => 'direction', 'label' => 'Direction (へ)'],
                            ['value' => 'means', 'label' => 'Means / location (で)'],
                            ['value' => 'companion', 'label' => 'Companion / quotation (と)'],
                            ['value' => 'genitive', 'label' => 'Genitive / modifier (の)'],
                            ['value' => 'contrast', 'label' => 'Contrast / also (も)'],
                            ['value' => 'purpose', 'label' => 'Purpose (ため)'],
                            ['value' => 'condition', 'label' => 'Condition (ば)'],
                            ['value' => 'concession', 'label' => 'Concession (でも)'],
                            ['value' => 'result', 'label' => 'Result / cause (から)'],
                            ['value' => 'time', 'label' => 'Time (時)'],
                        ]],
                    ],
                ],
                'adverbs' => [
                    'coverage' => 'limited',
                    'description' => 'Uninflected adverbs by type (manner, degree, time, place, frequency, negative); many adverbs are derived from i-adjectives (e.g. 大きい → 大きくて).',
                    'fields' => [
                        ['name' => 'adverbType', 'label' => 'Adverb type', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'manner', 'label' => 'Manner (どう)'],
                            ['value' => 'degree', 'label' => 'Degree (とても, 少し)'],
                            ['value' => 'time', 'label' => 'Time (今, 明日, 昨日)'],
                            ['value' => 'place', 'label' => 'Place (ここ, そこ, あそこ)'],
                            ['value' => 'frequency', 'label' => 'Frequency (いつも, 時々, 決して)'],
                            ['value' => 'negative', 'label' => 'Negative (ない, まったくない)'],
                        ]],
                    ],
                ],
                'pronouns' => [
                    'coverage' => 'limited',
                    'description' => 'Subject, object, possessive, demonstrative, interrogative, and reflexive pronouns by person and number; Japanese has extensive honorific forms.',
                    'fields' => [
                        ['name' => 'person', 'label' => 'Person', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'first', 'label' => 'First (私, わたし, あたし)'],
                            ['value' => 'second', 'label' => 'Second (あなた, 君, 貴方)'],
                            ['value' => 'third', 'label' => 'Third (彼, 彼女, 当人)'],
                        ]],
                        ['name' => 'number', 'label' => 'Number', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'singular', 'label' => 'Singular'],
                            ['value' => 'plural', 'label' => 'Plural'],
                        ]],
                        ['name' => 'pronounType', 'label' => 'Pronoun type', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'subject', 'label' => 'Subject'],
                            ['value' => 'object', 'label' => 'Object'],
                            ['value' => 'possessive', 'label' => 'Possessive (私の, 君の)'],
                            ['value' => 'demonstrative', 'label' => 'Demonstrative (これ, それ, あれ)'],
                            ['value' => 'interrogative', 'label' => 'Interrogative (誰, なん)'],
                            ['value' => 'reflexive', 'label' => 'Reflexive (自分)'],
                        ]],
                    ],
                ],
                'determiners' => [
                    'coverage' => 'limited',
                    'description' => 'Demonstrative (これ/それ/あれ/これら), indefinite (一つ/いくつか), and quantifier (多/少/全て) determiners; Japanese has no articles.',
                    'fields' => [
                        ['name' => 'determinerType', 'label' => 'Determiner type', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'demonstrative', 'label' => 'Demonstrative (これ, それ, あれ)'],
                            ['value' => 'indefinite', 'label' => 'Indefinite (一つ, いくつか)'],
                            ['value' => 'quantifier', 'label' => 'Quantifier (多, 少, 全て)'],
                        ]],
                        ['name' => 'number', 'label' => 'Number', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'singular', 'label' => 'Singular'],
                            ['value' => 'plural', 'label' => 'Plural'],
                        ]],
                    ],
                ],
                'numerals' => [
                    'coverage' => 'limited',
                    'description' => 'Cardinal (一, 二, 三…), ordinal (一, 二, 三…), and counter (個, 回, 年, 月, 日, 人, 冊) numerals up to 20.',
                    'fields' => [
                        ['name' => 'value', 'label' => 'Value (0-20)', 'type' => 'text', 'required' => true, 'description' => 'Integer 0-20.', 'options' => []],
                        ['name' => 'numeralType', 'label' => 'Numeral type', 'type' => 'select', 'required' => true, 'options' => [
                            ['value' => 'cardinal', 'label' => 'Cardinal (一, 二, 三)'],
                            ['value' => 'ordinal', 'label' => 'Ordinal (一, 二, 三)'],
                            ['value' => 'counter', 'label' => 'Counter (個, 回, 年)'],
                        ]],
                    ],
                ],
            ],
        ],
    ];

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return array_values(array_map(function (array $definition): array {
            $morphology = [];
            foreach ($definition['morphology'] as $operation => $spec) {
                $morphology[$operation] = [
                    'coverage' => $spec['coverage'],
                    'description' => $spec['description'],
                    'fields' => $spec['fields'],
                    'status' => $this->operationStatus($definition['code'], $operation),
                ];
            }

            $entry = [
                'code' => $definition['code'],
                'name' => $definition['name'],
                'nativeName' => $definition['nativeName'],
                'exampleLemma' => $definition['exampleLemma'] ?? null,
                'groups' => $definition['groups'],
                'scripts' => $definition['scripts'],
                'direction' => $definition['direction'],
                'morphology' => $morphology,
            ];
            if (isset($definition['exampleNoun'])) {
                $entry['exampleNoun'] = $definition['exampleNoun'];
            }
            return $entry;
        }, self::DEFINITIONS));
    }

    /**
     * @return array<string, mixed>
     */
    public function find(string $code): array
    {
        foreach (self::DEFINITIONS as $candidate) {
            if (strcasecmp($candidate['code'], $code) === 0) {
                $morphology = [];
                foreach ($candidate['morphology'] as $operation => $spec) {
                    $morphology[$operation] = [
                        'coverage' => $spec['coverage'],
                        'description' => $spec['description'],
                        'fields' => $spec['fields'],
                        'status' => $this->operationStatus($candidate['code'], $operation),
                    ];
                }

                $entry = [
                    'code' => $candidate['code'],
                    'name' => $candidate['name'],
                    'nativeName' => $candidate['nativeName'],
                    'exampleLemma' => $candidate['exampleLemma'] ?? null,
                    'groups' => $candidate['groups'],
                    'scripts' => $candidate['scripts'],
                    'direction' => $candidate['direction'],
                    'morphology' => $morphology,
                ];
                if (isset($candidate['exampleNoun'])) {
                    $entry['exampleNoun'] = $candidate['exampleNoun'];
                }
                return $entry;
            }
        }

        throw new InvalidArgumentException(sprintf('Unsupported language: %s', $code));
    }

    private function operationStatus(string $code, string $operation): string
    {
        // All five languages implement all nine morphology operations.
        return 'available';
    }

    /**
     * @return array<string, mixed>
     */
    public function verbProviders(): array
    {
        return [
            'en' => new EnglishMorphologyProvider(EnglishVerbRepository::connect()),
            'la' => new LatinMorphologyProvider(),
            'fr' => new FrenchMorphologyProvider(),
            'de' => new GermanMorphologyProvider(GermanVerbRepository::connect(), GermanNounRepository::connect()),
            'ja' => new JapaneseMorphologyProvider(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function nounProviders(): array
    {
        return [
            'en' => new EnglishMorphologyProvider(EnglishVerbRepository::connect()),
            'la' => new LatinMorphologyProvider(),
            'fr' => new FrenchMorphologyProvider(),
            'de' => new GermanMorphologyProvider(GermanVerbRepository::connect(), GermanNounRepository::connect()),
            'ja' => new JapaneseMorphologyProvider(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function adjectiveProviders(): array
    {
        return [
            'en' => new EnglishMorphologyProvider(EnglishVerbRepository::connect()),
            'la' => new LatinMorphologyProvider(),
            'fr' => new FrenchMorphologyProvider(),
            'de' => new GermanMorphologyProvider(GermanVerbRepository::connect(), GermanNounRepository::connect()),
            'ja' => new JapaneseMorphologyProvider(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function conjunctionProviders(): array
    {
        return [
            'en' => new EnglishMorphologyProvider(EnglishVerbRepository::connect()),
            'la' => new LatinMorphologyProvider(),
            'fr' => new FrenchMorphologyProvider(),
            'de' => new GermanMorphologyProvider(GermanVerbRepository::connect(), GermanNounRepository::connect()),
            'ja' => new JapaneseMorphologyProvider(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function prepositionProviders(): array
    {
        return [
            'en' => new EnglishMorphologyProvider(EnglishVerbRepository::connect()),
            'la' => new LatinMorphologyProvider(),
            'fr' => new FrenchMorphologyProvider(),
            'de' => new GermanMorphologyProvider(GermanVerbRepository::connect(), GermanNounRepository::connect()),
            'ja' => new JapaneseMorphologyProvider(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function adverbProviders(): array
    {
        return [
            'en' => new EnglishMorphologyProvider(EnglishVerbRepository::connect()),
            'la' => new LatinMorphologyProvider(),
            'fr' => new FrenchMorphologyProvider(),
            'de' => new GermanMorphologyProvider(GermanVerbRepository::connect(), GermanNounRepository::connect()),
            'ja' => new JapaneseMorphologyProvider(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function pronounProviders(): array
    {
        return [
            'en' => new EnglishMorphologyProvider(EnglishVerbRepository::connect()),
            'la' => new LatinMorphologyProvider(),
            'fr' => new FrenchMorphologyProvider(),
            'de' => new GermanMorphologyProvider(GermanVerbRepository::connect(), GermanNounRepository::connect()),
            'ja' => new JapaneseMorphologyProvider(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function determinerProviders(): array
    {
        return [
            'en' => new EnglishMorphologyProvider(EnglishVerbRepository::connect()),
            'la' => new LatinMorphologyProvider(),
            'fr' => new FrenchMorphologyProvider(),
            'de' => new GermanMorphologyProvider(GermanVerbRepository::connect(), GermanNounRepository::connect()),
            'ja' => new JapaneseMorphologyProvider(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function numeralProviders(): array
    {
        return [
            'en' => new EnglishMorphologyProvider(EnglishVerbRepository::connect()),
            'la' => new LatinMorphologyProvider(),
            'fr' => new FrenchMorphologyProvider(),
            'de' => new GermanMorphologyProvider(GermanVerbRepository::connect(), GermanNounRepository::connect()),
            'ja' => new JapaneseMorphologyProvider(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function verbProvider(string $code): ?VerbMorphologyProvider
    {
        $providers = $this->verbProviders();
        return $providers[strtolower($code)] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    public function nounProvider(string $code): ?NounMorphologyProvider
    {
        $providers = $this->nounProviders();
        return $providers[strtolower($code)] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    public function adjectiveProvider(string $code): ?AdjectiveMorphologyProvider
    {
        $providers = $this->adjectiveProviders();
        return $providers[strtolower($code)] ?? null;
    }

    public function conjunctionProvider(string $code): ?ConjunctionMorphologyProvider
    {
        $providers = $this->conjunctionProviders();
        return $providers[strtolower($code)] ?? null;
    }

    public function prepositionProvider(string $code): ?PrepositionMorphologyProvider
    {
        $providers = $this->prepositionProviders();
        return $providers[strtolower($code)] ?? null;
    }

    public function adverbProvider(string $code): ?AdverbMorphologyProvider
    {
        $providers = $this->adverbProviders();
        return $providers[strtolower($code)] ?? null;
    }

    public function pronounProvider(string $code): ?PronounMorphologyProvider
    {
        $providers = $this->pronounProviders();
        return $providers[strtolower($code)] ?? null;
    }

    public function determinerProvider(string $code): ?DeterminerMorphologyProvider
    {
        $providers = $this->determinerProviders();
        return $providers[strtolower($code)] ?? null;
    }

    public function numeralProvider(string $code): ?NumeralMorphologyProvider
    {
        $providers = $this->numeralProviders();
        return $providers[strtolower($code)] ?? null;
    }
}