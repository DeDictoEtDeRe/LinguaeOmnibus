CREATE TABLE german_verb_lexemes (
    lemma TEXT PRIMARY KEY COLLATE NOCASE,
    paradigm_class TEXT NOT NULL CHECK (paradigm_class IN ('strong', 'weak')),
    auxiliary TEXT NOT NULL CHECK (auxiliary IN ('haben', 'sein')),
    imperative_perfect_supported INTEGER NOT NULL DEFAULT 0 CHECK (imperative_perfect_supported IN (0, 1)),
    source_id TEXT NOT NULL REFERENCES dataset_sources(id)
);

CREATE TABLE german_verb_forms (
    lemma TEXT NOT NULL COLLATE NOCASE REFERENCES german_verb_lexemes(lemma) ON UPDATE CASCADE ON DELETE CASCADE,
    form_type TEXT NOT NULL CHECK (
        form_type IN (
            'base',
            'present_3sg',
            'preterite_3sg',
            'past_participle',
            'present_participle',
            'konjunktiv_ii_3sg',
            'imperative_2sg'
        )
    ),
    surface TEXT NOT NULL,
    status TEXT NOT NULL CHECK (status IN ('attested', 'generated')),
    source_id TEXT NOT NULL REFERENCES dataset_sources(id),
    PRIMARY KEY (lemma, form_type)
);

CREATE INDEX german_verb_forms_by_lemma ON german_verb_forms(lemma);

INSERT OR IGNORE INTO dataset_sources
    (id, title, source_url, license_id, license_url, attribution_text, retrieved_on)
VALUES
    (
        'wiktionary-gehen',
        'Wiktionary German entry: gehen',
        'https://en.wiktionary.org/wiki/gehen#German',
        'CC BY-SA 4.0',
        'https://creativecommons.org/licenses/by-sa/4.0/',
        'Wiktionary contributors',
        '2026-12-11'
    );

INSERT OR IGNORE INTO german_verb_lexemes
    (lemma, paradigm_class, auxiliary, imperative_perfect_supported, source_id)
VALUES
    ('gehen', 'strong', 'sein', 1, 'wiktionary-gehen');

INSERT OR IGNORE INTO german_verb_forms (lemma, form_type, surface, status, source_id)
VALUES
    ('gehen', 'base', 'gehen', 'attested', 'wiktionary-gehen'),
    ('gehen', 'present_3sg', 'geht', 'attested', 'wiktionary-gehen'),
    ('gehen', 'preterite_3sg', 'ging', 'attested', 'wiktionary-gehen'),
    ('gehen', 'past_participle', 'gegangen', 'attested', 'wiktionary-gehen'),
    ('gehen', 'present_participle', 'gehend', 'attested', 'wiktionary-gehen'),
    ('gehen', 'konjunktiv_ii_3sg', 'ginge', 'attested', 'wiktionary-gehen'),
    ('gehen', 'imperative_2sg', 'geh', 'attested', 'wiktionary-gehen');
