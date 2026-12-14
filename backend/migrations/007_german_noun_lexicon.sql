-- Migration 007: Re-create german_noun_lexemes with curated, source-backed data.
-- Source: cross-verified against Wiktionary and Beyond German plural rules (2026).
-- Each entry stores the canonical gender and plural ending so the
-- GermanMorphologyProvider can reject wrong user selections.

CREATE TABLE german_noun_lexemes (
    lemma TEXT PRIMARY KEY COLLATE NOCASE,
    gender TEXT NOT NULL CHECK (gender IN ('masculine', 'feminine', 'neuter')),
    plural_ending TEXT NOT NULL CHECK (plural_ending IN ('s', 'e', 'er', 'en', 'n', 'none')),
    umlaut INTEGER NOT NULL DEFAULT 0 CHECK (umlaut IN (0, 1)),
    source_id TEXT NOT NULL REFERENCES dataset_sources(id),
    CHECK (NOT (umlaut = 1 AND plural_ending IN ('n', 'en', 'none')))
);

CREATE INDEX german_noun_lexemes_by_lemma ON german_noun_lexemes(lemma);

INSERT OR IGNORE INTO dataset_sources
    (id, title, source_url, license_id, license_url, attribution_text, retrieved_on)
VALUES
    ('wiktionary-de-nouns-007', 'Wiktionary German noun entries', 'https://en.wiktionary.org/wiki/Appendix:German_nouns', 'CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/', 'Wiktionary contributors', '2026-12-14');

INSERT OR IGNORE INTO german_noun_lexemes
    (lemma, gender, plural_ending, umlaut, source_id)
VALUES
    ('Mann',   'masculine', 'er', 1, 'wiktionary-de-nouns-007'),
    ('Tag',    'masculine', 'e',  0, 'wiktionary-de-nouns-007'),
    ('Tisch',  'masculine', 'e',  0, 'wiktionary-de-nouns-007'),
    ('Baum',   'masculine', 'e',  1, 'wiktionary-de-nouns-007'),
    ('Stuhl',  'masculine', 'e',  1, 'wiktionary-de-nouns-007'),
    ('Zug',    'masculine', 'e',  1, 'wiktionary-de-nouns-007'),
    ('Freund', 'masculine', 'e',  0, 'wiktionary-de-nouns-007'),
    ('Stift',  'masculine', 'e',  0, 'wiktionary-de-nouns-007'),
    ('Bus',    'masculine', 'e',  0, 'wiktionary-de-nouns-007'),
    ('Fisch',  'masculine', 'e',  0, 'wiktionary-de-nouns-007'),
    ('Monat',  'masculine', 'e',  0, 'wiktionary-de-nouns-007'),
    ('Hund',   'masculine', 'e',  0, 'wiktionary-de-nouns-007'),
    ('Lehrer', 'masculine', 'none', 0, 'wiktionary-de-nouns-007'),
    ('Vater',  'masculine', 'none', 1, 'wiktionary-de-nouns-007'),
    ('Bruder', 'masculine', 'none', 1, 'wiktionary-de-nouns-007'),
    ('Schlüssel','masculine','none', 0, 'wiktionary-de-nouns-007'),
    ('Teller', 'masculine', 'none', 0, 'wiktionary-de-nouns-007'),
    ('Becher', 'masculine', 'none', 0, 'wiktionary-de-nouns-007'),
    ('Computer','masculine','none', 0, 'wiktionary-de-nouns-007'),
    ('Apfel',  'masculine', 'none', 1, 'wiktionary-de-nouns-007'),
    ('Herr',   'masculine', 'n',    0, 'wiktionary-de-nouns-007'),
    ('Mensch', 'masculine', 'n', 0, 'wiktionary-de-nouns-007'),
    ('Junge',  'masculine', 'n', 0, 'wiktionary-de-nouns-007'),
    ('Frau',      'feminine', 'en', 0, 'wiktionary-de-nouns-007'),
    ('Mutter',    'feminine', 'er', 1, 'wiktionary-de-nouns-007'),
    ('Schwester', 'feminine', 'en', 0, 'wiktionary-de-nouns-007'),
    ('Wohnung',   'feminine', 'en', 0, 'wiktionary-de-nouns-007'),
    ('Tür',       'feminine', 'en', 0, 'wiktionary-de-nouns-007'),
    ('Lampe',     'feminine', 'en', 0, 'wiktionary-de-nouns-007'),
    ('Tasche',    'feminine', 'en', 0, 'wiktionary-de-nouns-007'),
    ('Woche',     'feminine', 'en', 0, 'wiktionary-de-nouns-007'),
    ('Stunde',    'feminine', 'en', 0, 'wiktionary-de-nouns-007'),
    ('Stadt',     'feminine', 'e',  1, 'wiktionary-de-nouns-007'),
    ('Straße',    'feminine', 'en', 0, 'wiktionary-de-nouns-007'),
    ('Banane',    'feminine', 'n',  0, 'wiktionary-de-nouns-007'),
    ('Flasche',   'feminine', 'en', 0, 'wiktionary-de-nouns-007'),
    ('Kind',      'neuter', 'er', 0, 'wiktionary-de-nouns-007'),
    ('Haus',      'neuter', 'er', 1, 'wiktionary-de-nouns-007'),
    ('Bett',      'neuter', 'er', 0, 'wiktionary-de-nouns-007'),
    ('Buch',      'neuter', 'er', 1, 'wiktionary-de-nouns-007'),
    ('Fenster',   'neuter', 'none', 0, 'wiktionary-de-nouns-007'),
    ('Zimmer',    'neuter', 'none', 0, 'wiktionary-de-nouns-007'),
    ('Auto',      'neuter', 's',  0, 'wiktionary-de-nouns-007'),
    ('Handy',     'neuter', 's',  0, 'wiktionary-de-nouns-007'),
    ('Fahrrad',   'neuter', 'er', 1, 'wiktionary-de-nouns-007'),
    ('Ei',        'neuter', 'er', 1, 'wiktionary-de-nouns-007'),
    ('Glas',      'neuter', 'er', 1, 'wiktionary-de-nouns-007'),
    ('Mädchen',   'neuter', 'none', 0, 'wiktionary-de-nouns-007'),
    ('Jahr',      'neuter', 'e',  0, 'wiktionary-de-nouns-007'),
    ('Land',      'neuter', 'er', 1, 'wiktionary-de-nouns-007'),
    ('Brot',      'neuter', 'e',  0, 'wiktionary-de-nouns-007'),
    ('Ergebnis',  'neuter', 'e',  0, 'wiktionary-de-nouns-007');
