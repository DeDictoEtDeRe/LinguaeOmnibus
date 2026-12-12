CREATE TABLE dataset_sources (
    id TEXT PRIMARY KEY,
    title TEXT NOT NULL,
    source_url TEXT NOT NULL,
    license_id TEXT NOT NULL,
    license_url TEXT NOT NULL,
    attribution_text TEXT NOT NULL,
    retrieved_on TEXT NOT NULL
);

CREATE TABLE english_verb_lexemes (
    lemma TEXT PRIMARY KEY COLLATE NOCASE,
    paradigm_class TEXT NOT NULL CHECK (paradigm_class IN ('regular', 'irregular')),
    transitivity TEXT NOT NULL CHECK (transitivity IN ('intransitive', 'transitive', 'both', 'unknown')),
    source_id TEXT NOT NULL REFERENCES dataset_sources(id)
);

CREATE TABLE english_verb_forms (
    lemma TEXT NOT NULL COLLATE NOCASE REFERENCES english_verb_lexemes(lemma) ON UPDATE CASCADE ON DELETE CASCADE,
    form_type TEXT NOT NULL CHECK (
        form_type IN ('base', 'third_person_singular', 'past_simple', 'past_participle', 'present_participle', 'past_subjunctive')
    ),
    surface TEXT NOT NULL,
    status TEXT NOT NULL CHECK (status IN ('attested', 'generated')),
    source_id TEXT NOT NULL REFERENCES dataset_sources(id),
    PRIMARY KEY (lemma, form_type)
);

CREATE INDEX english_verb_forms_by_lemma ON english_verb_forms(lemma);

INSERT OR IGNORE INTO dataset_sources
    (id, title, source_url, license_id, license_url, attribution_text, retrieved_on)
VALUES
    (
        'wiktionary-walk',
        'Wiktionary English entry: walk',
        'https://en.wiktionary.org/wiki/walk#English',
        'CC BY-SA 4.0',
        'https://creativecommons.org/licenses/by-sa/4.0/',
        'Wiktionary contributors',
        '2026-12-11'
    ),
    (
        'wiktionary-write',
        'Wiktionary English entry: write',
        'https://en.wiktionary.org/wiki/write#English',
        'CC BY-SA 4.0',
        'https://creativecommons.org/licenses/by-sa/4.0/',
        'Wiktionary contributors',
        '2026-12-11'
    ),
    (
        'wiktionary-be',
        'Wiktionary English entry: be',
        'https://en.wiktionary.org/wiki/be#English',
        'CC BY-SA 4.0',
        'https://creativecommons.org/licenses/by-sa/4.0/',
        'Wiktionary contributors',
        '2026-12-11'
    );

INSERT OR IGNORE INTO english_verb_lexemes (lemma, paradigm_class, transitivity, source_id)
VALUES
    ('walk', 'regular', 'both', 'wiktionary-walk'),
    ('write', 'irregular', 'transitive', 'wiktionary-write'),
    ('be', 'irregular', 'intransitive', 'wiktionary-be');

INSERT OR IGNORE INTO english_verb_forms (lemma, form_type, surface, status, source_id)
VALUES
    ('walk', 'base', 'walk', 'attested', 'wiktionary-walk'),
    ('walk', 'third_person_singular', 'walks', 'attested', 'wiktionary-walk'),
    ('walk', 'past_simple', 'walked', 'attested', 'wiktionary-walk'),
    ('walk', 'past_participle', 'walked', 'attested', 'wiktionary-walk'),
    ('walk', 'present_participle', 'walking', 'attested', 'wiktionary-walk'),
    ('write', 'base', 'write', 'attested', 'wiktionary-write'),
    ('write', 'third_person_singular', 'writes', 'attested', 'wiktionary-write'),
    ('write', 'past_simple', 'wrote', 'attested', 'wiktionary-write'),
    ('write', 'past_participle', 'written', 'attested', 'wiktionary-write'),
    ('write', 'present_participle', 'writing', 'attested', 'wiktionary-write'),
    ('be', 'base', 'be', 'attested', 'wiktionary-be'),
    ('be', 'third_person_singular', 'is', 'attested', 'wiktionary-be'),
    ('be', 'past_simple', 'was', 'attested', 'wiktionary-be'),
    ('be', 'past_participle', 'been', 'attested', 'wiktionary-be'),
    ('be', 'present_participle', 'being', 'attested', 'wiktionary-be'),
    ('be', 'past_subjunctive', 'were', 'attested', 'wiktionary-be');
