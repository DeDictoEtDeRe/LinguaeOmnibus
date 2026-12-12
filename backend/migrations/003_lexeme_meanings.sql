CREATE TABLE lexeme_senses (
    language_code TEXT NOT NULL CHECK (language_code IN ('ja', 'la', 'fr', 'de')),
    lemma_key TEXT NOT NULL,
    lemma TEXT NOT NULL,
    part_of_speech TEXT NOT NULL CHECK (part_of_speech IN ('verb', 'noun')),
    sense_number INTEGER NOT NULL CHECK (sense_number > 0),
    gloss_language TEXT NOT NULL CHECK (gloss_language = 'en'),
    gloss TEXT NOT NULL,
    source_id TEXT NOT NULL REFERENCES dataset_sources(id),
    PRIMARY KEY (language_code, lemma_key, part_of_speech, sense_number, gloss_language)
);

CREATE INDEX lexeme_senses_by_lemma
    ON lexeme_senses (language_code, lemma_key, part_of_speech);

INSERT OR IGNORE INTO dataset_sources
    (id, title, source_url, license_id, license_url, attribution_text, retrieved_on)
VALUES
    ('wiktionary-ja-kaku', 'Wiktionary entry: 書く (Japanese)', 'https://en.wiktionary.org/wiki/書く#Japanese', 'CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/', 'Wiktionary contributors', '2026-12-11'),
    ('wiktionary-ja-kau', 'Wiktionary entry: 買う (Japanese)', 'https://en.wiktionary.org/wiki/買う#Japanese', 'CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/', 'Wiktionary contributors', '2026-12-11'),
    ('wiktionary-ja-matsu', 'Wiktionary entry: 待つ (Japanese)', 'https://en.wiktionary.org/wiki/待つ#Japanese', 'CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/', 'Wiktionary contributors', '2026-12-11'),
    ('wiktionary-ja-kaeru', 'Wiktionary entry: 帰る (Japanese)', 'https://en.wiktionary.org/wiki/帰る#Japanese', 'CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/', 'Wiktionary contributors', '2026-12-11'),
    ('wiktionary-ja-shinu', 'Wiktionary entry: 死ぬ (Japanese)', 'https://en.wiktionary.org/wiki/死ぬ#Japanese', 'CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/', 'Wiktionary contributors', '2026-12-11'),
    ('wiktionary-ja-asobu', 'Wiktionary entry: 遊ぶ (Japanese)', 'https://en.wiktionary.org/wiki/遊ぶ#Japanese', 'CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/', 'Wiktionary contributors', '2026-12-11'),
    ('wiktionary-ja-nomu', 'Wiktionary entry: 飲む (Japanese)', 'https://en.wiktionary.org/wiki/飲む#Japanese', 'CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/', 'Wiktionary contributors', '2026-12-11'),
    ('wiktionary-ja-oyogu', 'Wiktionary entry: 泳ぐ (Japanese)', 'https://en.wiktionary.org/wiki/泳ぐ#Japanese', 'CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/', 'Wiktionary contributors', '2026-12-11'),
    ('wiktionary-ja-hanasu', 'Wiktionary entry: 話す (Japanese)', 'https://en.wiktionary.org/wiki/話す#Japanese', 'CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/', 'Wiktionary contributors', '2026-12-11'),
    ('wiktionary-ja-iku', 'Wiktionary entry: 行く (Japanese)', 'https://en.wiktionary.org/wiki/行く#Japanese', 'CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/', 'Wiktionary contributors', '2026-12-11'),
    ('wiktionary-ja-taberu', 'Wiktionary entry: 食べる (Japanese)', 'https://en.wiktionary.org/wiki/食べる#Japanese', 'CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/', 'Wiktionary contributors', '2026-12-11'),
    ('wiktionary-ja-suru', 'Wiktionary entry: する (Japanese)', 'https://en.wiktionary.org/wiki/する#Japanese', 'CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/', 'Wiktionary contributors', '2026-12-11'),
    ('wiktionary-ja-benkyosuru', 'Wiktionary entry: 勉強する (Japanese)', 'https://en.wiktionary.org/wiki/勉強する#Japanese', 'CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/', 'Wiktionary contributors', '2026-12-11'),
    ('wiktionary-ja-kuru', 'Wiktionary entry: 来る (Japanese)', 'https://en.wiktionary.org/wiki/来る#Japanese', 'CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/', 'Wiktionary contributors', '2026-12-11'),
    ('wiktionary-ja-kuru-kana', 'Wiktionary entry: くる (Japanese)', 'https://en.wiktionary.org/wiki/くる#Japanese', 'CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/', 'Wiktionary contributors', '2026-12-11'),
    ('wiktionary-ja-aru', 'Wiktionary entry: ある (Japanese)', 'https://en.wiktionary.org/wiki/ある#Japanese', 'CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/', 'Wiktionary contributors', '2026-12-11'),
    ('wiktionary-ja-neko', 'Wiktionary entry: 猫 (Japanese)', 'https://en.wiktionary.org/wiki/猫#Japanese', 'CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/', 'Wiktionary contributors', '2026-12-11'),
    ('wiktionary-la-amo', 'Wiktionary entry: amō (Latin)', 'https://en.wiktionary.org/wiki/amo#Latin', 'CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/', 'Wiktionary contributors', '2026-12-11'),
    ('wiktionary-la-puella', 'Wiktionary entry: puella (Latin)', 'https://en.wiktionary.org/wiki/puella#Latin', 'CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/', 'Wiktionary contributors', '2026-12-11'),
    ('wiktionary-fr-aller', 'Wiktionary entry: aller (French)', 'https://en.wiktionary.org/wiki/aller#French', 'CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/', 'Wiktionary contributors', '2026-12-11'),
    ('wiktionary-fr-parler', 'Wiktionary entry: parler (French)', 'https://en.wiktionary.org/wiki/parler#French', 'CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/', 'Wiktionary contributors', '2026-12-11'),
    ('wiktionary-fr-voix', 'Wiktionary entry: voix (French)', 'https://en.wiktionary.org/wiki/voix#French', 'CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/', 'Wiktionary contributors', '2026-12-11'),
    ('wiktionary-de-machen', 'Wiktionary entry: machen (German)', 'https://en.wiktionary.org/wiki/machen#German', 'CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/', 'Wiktionary contributors', '2026-12-11'),
    ('wiktionary-de-arbeiten', 'Wiktionary entry: arbeiten (German)', 'https://en.wiktionary.org/wiki/arbeiten#German', 'CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/', 'Wiktionary contributors', '2026-12-11'),
    ('wiktionary-de-auto', 'Wiktionary entry: Auto (German)', 'https://en.wiktionary.org/wiki/Auto#German', 'CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/', 'Wiktionary contributors', '2026-12-11');

INSERT OR IGNORE INTO lexeme_senses
    (language_code, lemma_key, lemma, part_of_speech, sense_number, gloss_language, gloss, source_id)
VALUES
    ('ja', '書く', '書く', 'verb', 1, 'en', 'write; compose', 'wiktionary-ja-kaku'),
    ('ja', '買う', '買う', 'verb', 1, 'en', 'buy; purchase', 'wiktionary-ja-kau'),
    ('ja', '待つ', '待つ', 'verb', 1, 'en', 'wait; wait for', 'wiktionary-ja-matsu'),
    ('ja', '帰る', '帰る', 'verb', 1, 'en', 'return; go home', 'wiktionary-ja-kaeru'),
    ('ja', '死ぬ', '死ぬ', 'verb', 1, 'en', 'die', 'wiktionary-ja-shinu'),
    ('ja', '遊ぶ', '遊ぶ', 'verb', 1, 'en', 'play; spend time', 'wiktionary-ja-asobu'),
    ('ja', '飲む', '飲む', 'verb', 1, 'en', 'drink', 'wiktionary-ja-nomu'),
    ('ja', '泳ぐ', '泳ぐ', 'verb', 1, 'en', 'swim', 'wiktionary-ja-oyogu'),
    ('ja', '話す', '話す', 'verb', 1, 'en', 'speak; talk', 'wiktionary-ja-hanasu'),
    ('ja', '行く', '行く', 'verb', 1, 'en', 'go; travel', 'wiktionary-ja-iku'),
    ('ja', '食べる', '食べる', 'verb', 1, 'en', 'eat', 'wiktionary-ja-taberu'),
    ('ja', 'する', 'する', 'verb', 1, 'en', 'do; perform', 'wiktionary-ja-suru'),
    ('ja', '勉強する', '勉強する', 'verb', 1, 'en', 'study', 'wiktionary-ja-benkyosuru'),
    ('ja', '来る', '来る', 'verb', 1, 'en', 'come; arrive', 'wiktionary-ja-kuru'),
    ('ja', 'くる', 'くる', 'verb', 1, 'en', 'come; arrive', 'wiktionary-ja-kuru-kana'),
    ('ja', 'ある', 'ある', 'verb', 1, 'en', 'exist; be (of inanimate things)', 'wiktionary-ja-aru'),
    ('ja', '猫', '猫', 'noun', 1, 'en', 'cat', 'wiktionary-ja-neko'),
    ('la', 'amo', 'amō', 'verb', 1, 'en', 'I love; I like', 'wiktionary-la-amo'),
    ('la', 'puella', 'puella', 'noun', 1, 'en', 'girl; young woman', 'wiktionary-la-puella'),
    ('fr', 'aller', 'aller', 'verb', 1, 'en', 'go; travel', 'wiktionary-fr-aller'),
    ('fr', 'parler', 'parler', 'verb', 1, 'en', 'speak; talk', 'wiktionary-fr-parler'),
    ('fr', 'voix', 'voix', 'noun', 1, 'en', 'voice', 'wiktionary-fr-voix'),
    ('de', 'gehen', 'gehen', 'verb', 1, 'en', 'go; walk', 'wiktionary-gehen'),
    ('de', 'machen', 'machen', 'verb', 1, 'en', 'make; do', 'wiktionary-de-machen'),
    ('de', 'arbeiten', 'arbeiten', 'verb', 1, 'en', 'work', 'wiktionary-de-arbeiten'),
    ('de', 'auto', 'Auto', 'noun', 1, 'en', 'car; automobile', 'wiktionary-de-auto');
