---
name: linguaeomnibus
description: Build, extend, test, and maintain LinguaeOmnibus, a multilingual lexical and grammatical reference website for English, Latin, French, German, and Japanese using lighttpd, PHP-FPM, and a TypeScript frontend.
---

# LinguaeOmnibus — Copilot Agent Skill

## 1. Mission and product definition

Build **LinguaeOmnibus**, a multilingual lexical, grammatical, and morphological reference website for:

- English (`en`)
- Latin (`la`)
- French (`fr`)
- German / Deutsch (`de`)
- Japanese / 日本語 (`ja`)

This is not merely a translation dictionary. It is a structured linguistic knowledge system. Users must be able to inspect a lexeme, its senses, grammatical roles, inflectional features, complete attested paradigms, and the provenance of the information.

Treat linguistic correctness, traceability, and explicit representation of grammatical distinctions as core product requirements. Never invent a form or grammatical category to make a table look complete.

## 2. Non-negotiable technology constraints

### Web server and backend

- Use **lighttpd** as the HTTP server: <https://www.lighttpd.net/>.
- Use **PHP-FPM** as the PHP application runtime, communicating with lighttpd over FastCGI. Prefer a local Unix socket with restrictive filesystem permissions when both services run on the same host.
- Do not replace lighttpd with Apache, Nginx, Caddy, or a PHP development server.
- Do not substitute `php-cgi` for PHP-FPM. They are not the same process manager.
- Use PHP with strict types where practical, Composer for dependency management, PDO for database access, prepared statements, and a clear service/repository/controller separation.
- Keep PHP-FPM's FastCGI endpoint private. Never expose it to the public Internet. Configure the FPM pool socket ownership and permissions for the lighttpd service account.
- Configure lighttpd's FastCGI integration using the syntax supported by the installed lighttpd version. Verify configuration against the official documentation rather than copying obsolete examples blindly.

### Frontend

- TypeScript is mandatory for application frontend code. Do not write new frontend application logic in plain JavaScript.
- Prefer React + Vite + TypeScript if the repository does not already contain a frontend framework. If the repository already has a working TypeScript framework, retain it unless there is a compelling, documented reason to migrate.
- Enable TypeScript strict mode. Avoid `any`; define explicit types for API responses, lexical entries, grammatical features, forms, and UI state.
- Keep frontend and backend contracts explicit. Use JSON APIs and validate request/response shapes.
- Do not put database credentials, import secrets, or private server configuration in frontend bundles.

### Persistence

- Inspect the existing repository and deployment environment before selecting or changing a database engine.
- Prefer a relational database for lexemes, senses, grammatical features, paradigms, provenance, and licensing metadata. Use migrations and indexes.
- Do not put all morphology into an untyped JSON blob. JSON may preserve source-specific payloads, but normalized queryable fields must represent core grammatical features.

## 3. Product and information architecture

Use a language-aware domain model rather than assuming every language has the same morphology.

Core product areas:

1. **Dictionary / Lexicon** — search by lemma, inflected form, spelling, reading, transliteration, and meaning.
2. **Lexeme detail** — pronunciation, script, senses, grammatical role(s), grammatical features, examples, etymology where sourced, and citations.
3. **Morphology** — conjugation, declension, comparison, inflection tables, and form analysis.
4. **Language grammar** — language-specific explanations and inventories of grammatical categories.
5. **Source catalogue** — dataset identity, version, retrieval date, license, attribution, and import history.
6. **Search and filtering** — language, part of speech, gender, number, tense, aspect, mood, voice, case, degree, and other language-specific features where applicable.

A single spelling can have multiple lexemes, parts of speech, senses, or analyses. Never assume that spelling uniquely identifies a lexical entry.

## 4. Linguistic data acquisition and source governance

### Research and download workflow

For each language and each dataset:

1. Search for authoritative, maintained, downloadable linguistic datasets. Prefer official project pages, university resources, established research projects, and source repositories with clear documentation.
2. Confirm that the source actually contains the fields needed. A dictionary is not automatically a conjugation database; a corpus is not automatically a lexicon.
3. Inspect the schema, sample records, version, update cadence, language coverage, and license before downloading.
4. Record the canonical source URL, download URL, source title, maintainers, version/release or dump date, retrieval date, checksum, license identifier and text, attribution requirements, and any share-alike obligations.
5. Download data into a staging/import directory. Never write directly into production tables from an uninspected file.
6. Parse and validate the source format; preserve the original source record or a durable source-record identifier for traceability.
7. Normalize into LinguaeOmnibus's internal schema without discarding source-specific distinctions.
8. Run validation and duplicate detection, produce an import report, and only then promote the batch.
9. Make imports repeatable and idempotent. Re-running an unchanged import must not create duplicate lexemes or forms.
10. Keep a record of rejected, ambiguous, incomplete, and conflicting records. Do not silently discard them.

Do not scrape websites in violation of terms, robots restrictions, access controls, or copyright. Prefer published dumps and APIs. Do not assume that publicly downloadable means public domain or unrestricted commercial use.

### Initial candidate sources

These are starting points, not a declaration that any source is complete or automatically suitable for every use. Verify the current release and license before every import.

- **Cross-language morphology:** UniMorph — <https://unimorph.github.io/>. Use its feature schema and language datasets where the target language, part of speech, and required features are actually covered. Coverage is uneven; never interpret missing data as proof that a form does not exist.
- **Wiktionary structured data:** Wiktextract / Kaikki raw downloads — <https://kaikki.org/dictionary/rawdata.html>. JSONL downloads are available for multiple Wiktionary editions. Check the relevant edition, extraction date, fields, and underlying Wiktionary licensing/attribution obligations. The English-edition extraction includes entries for many languages; language-specific editions may have different coverage and gloss languages.
- **English:** Open English WordNet — <https://en-word.net/> — for lexical-semantic relations and part-of-speech organization. It is not a complete inflectional paradigm source. Also evaluate English Wiktionary/Wiktextract and UniMorph English data for inflected forms.
- **Latin:** Whitaker's Words — <https://github.com/mk270/whitakers-words> — for Latin dictionary and morphological analysis. Inspect its data and license notices, and preserve distinctions such as case, gender, number, tense, voice, mood, person, and participial forms where supplied. Also evaluate UniMorph Latin data and suitable Wiktionary extracts. Do not assume classical, medieval, and ecclesiastical Latin are interchangeable; label register/period when supported.
- **French:** Lexique — <https://www.lexique.org/> — lexical information including grammatical category, gender, number, lemma links, and frequency-related fields. Check the current release and its CC BY-SA 4.0 terms. Supplement with French Wiktionary/Wiktextract and UniMorph where needed for full paradigms.
- **German:** German Wiktionary/Wiktextract — <https://kaikki.org/dewiktionary/rawdata.html> — and UniMorph German where available. Validate grammatical gender, case, number, adjective inflection, verb forms, and the source's treatment of compound nouns and separable-prefix verbs.
- **Japanese:** JMdict / EDRDG — <https://www.edrdg.org/jmdict/j_jmdict.html> — for lexical entries, readings, senses, and part-of-speech/usage tags; KANJIDIC — <https://www.edrdg.org/wiki/index.php/KANJIDIC_Project> — for kanji information; Japanese Wiktionary/Wiktextract — <https://kaikki.org/jawiktionary/rawdata.html> — for additional lexical and inflectional information. Read the EDRDG license carefully: JMdict and related files use CC BY-SA 4.0 conditions, including attribution and share-alike obligations for adapted material.

### License and provenance requirements

- Store license and attribution metadata at dataset and imported-record level whenever the source permits it.
- Preserve source attribution in an accessible **Sources & Licenses** page.
- Keep share-alike datasets identifiable so that downstream distribution can comply with their terms.
- Do not merge incompatible licenses into one undifferentiated dataset.
- Before publishing or commercially distributing imported data, verify the exact license for the exact release and any third-party components.
- When two sources disagree, retain both analyses with provenance and an explicit conflict state. Do not silently select one as universally correct.

## 5. Shared linguistic data model

Design a normalized model that can represent both shared and language-specific grammatical features.

Minimum conceptual entities:

- `Language`: BCP 47 / ISO identifiers, display names, scripts, directionality, and language-specific grammar profile.
- `DatasetSource`: title, publisher/maintainer, source URL, version, retrieval date, checksum, license, attribution text, and import status.
- `Lexeme`: language, lemma, normalized lookup key, script/orthography, transliteration where appropriate, pronunciation references, and lexical identity.
- `Sense`: lexeme, definition, gloss language, domain/register labels, usage notes, and source provenance.
- `PartOfSpeech`: normalized POS identifier plus original source tag and mapping confidence.
- `LexemePOS`: many-to-many association; one lexeme may have multiple grammatical roles.
- `GrammaticalFeature`: feature namespace, feature name, value, language applicability, and definition.
- `InflectedForm`: surface form, lemma/lexeme relation, feature bundle, segmentation or stem/ending where available, and source provenance.
- `Paradigm`: language, lexeme, paradigm class, dimensions, and source/method.
- `ParadigmCell`: a form or explicitly unavailable/defective cell for a specific feature combination.
- `Example`: sentence, translation, source, and alignment where available.
- `ImportBatch` / `SourceRecord`: reproducible import history and traceability.

Use controlled identifiers for shared concepts (for example, `number=singular`, `mood=subjunctive`) but allow language-specific features and labels. Preserve the original source tag alongside any normalized mapping. A normalized tag must never erase a distinction in the original data.

Represent these states distinctly:

- attested form;
- generated form (with generator/rule version);
- inferred form (with method and confidence);
- defective or unavailable form;
- not applicable grammatical category;
- unknown / not supplied by source;
- disputed or source-conflicting analysis.

Do not encode all of these as an empty string or `NULL` without a status field. An absent record is not proof of grammatical impossibility.

## 6. European-language requirements

Apply the following to **English, Latin, French, and German**, while respecting each language's actual grammar. Do not create a universal Cartesian product of every tense × aspect × mood × voice × person × number. Only represent combinations that are grammatically valid, documented, or attested for that language and variety.

### Verbs

For each verb lexeme, store and display all available valid forms and constructions across the language's grammatical system:

- tense;
- aspect, where grammatically expressed or relevant to the construction;
- mood;
- voice;
- person;
- number;
- non-finite category (infinitive, participle, gerund/gerundive, supine, etc., as applicable);
- polarity/negation where the source models it;
- auxiliary and periphrastic construction information where applicable;
- regular/irregular class, principal parts, stem alternations, and conjugation class where supported.

Important distinctions:

- Keep **tense**, **aspect**, and **mood** as separate grammatical dimensions. Do not call every compound tense an aspect, or every aspect a tense.
- Record periphrastic constructions as constructions with their components and feature bundle, not as if the entire expression were a single inflected token.
- English progressive and perfect constructions, French compound tenses and mood distinctions, German tense/mood/voice and modal constructions, and Latin synthetic/periphrastic forms must each be represented according to the language's own system.
- Do not manufacture a morphological aspect distinction for a language merely to make it parallel to another language.
- Include regional, historical, literary, archaic, or colloquial variants only when source-supported, and label them.
- A paradigm must be able to express gaps, defective verbs, alternate forms, and forms whose use is restricted.

### Nouns

Record, where applicable:

- grammatical gender (masculine, feminine, neuter, common, or source-specific categories);
- number (singular, plural, and additional number categories only where the language/source supports them);
- case and declension class where applicable;
- inflected forms and irregularities.

Do not assign lexical gender to English nouns by analogy with French or German. English natural gender/pronominal reference is not the same as grammatical noun gender. For Latin, case and number are central paradigm dimensions. For German, include case, gender, and number. For French, preserve grammatical gender and number even where the spoken form is not distinct.

### Adjectives

Record, where applicable:

- gender;
- number;
- case;
- attributive/predicative or other syntactic forms where the language distinguishes them;
- positive/base, comparative, and superlative degree;
- irregular comparison and suppletive forms.

Do not create gender or case forms for a language/adjective that does not inflect for them. Preserve the distinction between inflection and derivation.

### Adverbs

Record:

- base form;
- comparative and superlative where the adverb permits or has them;
- irregular forms;
- source-supported usage restrictions.

Do not assume every adverb is gradable. Mark degree as not applicable or unavailable rather than fabricating forms.

### Part of speech and lexical ambiguity

Every lexical entry, in every language, must carry its grammatical role(s) as provided by its source. Map source tags to a normalized POS vocabulary while retaining original tags and provenance. A word may have more than one POS, and a single spelling may map to multiple lexemes or senses. Do not force one POS per spelling.

## 7. Japanese morphology — mandatory reference-driven implementation

The uploaded reference image **`Japanese conjugation.png`** is a required design and coverage reference for the Japanese conjugation module. Keep a copy in the repository, for example `docs/references/japanese-conjugation.png`, and refer to it in Japanese morphology tasks. Do not silently replace it with a simplified textbook table.

### Verb classes

At minimum, classify verbs as:

- **Godan dōshi (五段動詞)**;
- **Ichidan dōshi (一段動詞)**.

Also represent irregular and special classes explicitly (for example, する and 来る), rather than incorrectly forcing them into one of the two regular classes. Store the source's class label and the normalized class.

### Reference diagram coverage

Implement the forms and transformations shown in the attached chart, preserving the distinctions and branches in that chart. The diagram includes, among other things:

- dictionary/plain form and negative/plain forms;
- conjunctive/continuative (`連用形`) forms;
- `未然形` and its different continuations;
- imperative (`命令形`);
- volitional (`推量形` / volitional constructions);
- `て` form and `た` form;
- polite `ます` forms and their negative, past, and conditional variants;
- hypothetical/conditional forms;
- potential, passive, causative, and causative-passive constructions;
- honorific and humble verb forms;
- nominalization and other listed continuations/idiomatic constructions;
- the chart's one-step verb and `一段` / `五段` contrasts.

The chart uses Japanese labels and practical endings/continuations. Preserve its terminology in the Japanese learning UI and provide clear English explanations as a parallel layer. Do not collapse every chart branch into one generic field named `conjugation`.

### Japanese form model

Use a rule/feature model capable of representing:

- verb class and stem/row behavior;
- conjugation base (未然形, 連用形, 終止形, 連体形, 仮定形, 命令形, and other relevant bases as represented by the reference);
- auxiliary or attached element;
- resulting surface form;
- polarity;
- tense/aspect distinctions where relevant to the construction;
- voice/valency transformation (potential, passive, causative, causative-passive);
- politeness/register (plain, polite, honorific, humble);
- construction label and usage/function;
- rule provenance and exception handling.

Distinguish a conjugation base from the full surface form and from a multi-word construction. For example, a base plus an auxiliary may produce a form or construction; store the components and the final form separately.

Japanese does not have grammatical noun gender like German or French. Do not assign masculine/feminine/neuter to Japanese nouns. Record number only when it is lexically or grammatically meaningful and source-supported; Japanese nouns are generally not obligatorily inflected for singular/plural.

### Japanese testing requirements

Create table-driven tests for both godan and ichidan verbs, including multiple godan ending rows and irregular exceptions. Verify every branch shown in the attached chart. Include verbs whose surface forms are easily confused, and test both form generation and reverse analysis where supported. Every generated form must identify the rule that produced it.

## 8. Search, lookup, and morphological analysis

- Search exact lemma, inflected form, alternate spelling, kana/kanji, reading, transliteration, and supported normalized forms.
- Return all plausible analyses when a surface form is ambiguous. Show POS, lemma, grammatical features, and source confidence/provenance.
- Use indexes appropriate to lookup keys and inflected forms. Avoid loading entire dictionaries into PHP memory for ordinary queries.
- Support pagination, filtering, and stable sorting.
- Keep morphological generation separate from lexical lookup and reverse morphological analysis.
- Do not claim that a generated form is source-attested unless it is linked to an attestation.
- Record generator version and rule provenance so a future rule correction can invalidate/recompute generated forms safely.

## 9. European traditional visual design

Use a **European traditional scholarly/editorial layout** rather than a generic modern SaaS dashboard.

Visual direction:

- restrained typography inspired by European dictionaries, grammars, university presses, and classical reference works;
- serif typography for major headings, lexical lemmas, and long-form linguistic explanations; a highly legible sans-serif may be used for navigation, controls, and metadata;
- clear typographic hierarchy, generous whitespace, thin rules, structured columns, and carefully aligned tables;
- a restrained palette (warm paper/ivory backgrounds, ink-like dark text, muted navy/burgundy/forest accents); maintain accessible contrast;
- conventional top-level navigation and a clear language selector;
- dictionary results in a compact list; lexical detail pages with the lemma prominent and grammatical information grouped into labelled sections;
- conjugation/declension tables with consistent row and column headings, clear labels, and responsive horizontal scrolling when necessary;
- visible language labels and original grammatical terminology alongside translations;
- no decorative clutter, oversized dashboard cards, excessive gradients, or gamified visual language.

The result should feel like a carefully edited multilingual dictionary or academic grammar, while remaining responsive and usable on mobile.

## 10. Accessibility and internationalization

- Use semantic HTML and accessible form labels.
- Support Unicode throughout storage, APIs, search, and rendering.
- Test Latin diacritics, French accents, German umlauts and ß, Japanese kana, kanji, and combining characters.
- Normalize search strings carefully (for example NFC/NFKC only where appropriate); never destroy the original display form.
- Use language-appropriate fonts and fallbacks. Ensure Japanese glyphs render correctly.
- Do not hard-code UI labels into linguistic records. Keep UI localization separate from dictionary gloss languages.
- Design tables for screen readers and keyboard navigation.

## 11. API and security requirements

- Expose versioned JSON endpoints, for example `/api/v1/languages`, `/api/v1/lexemes`, `/api/v1/search`, `/api/v1/lexemes/{id}/paradigms`, and `/api/v1/forms/analyze`.
- Validate and constrain all inputs; use prepared SQL statements; escape output according to context.
- Apply rate limits to expensive search/analysis endpoints where appropriate.
- Use CSRF protection for state-changing browser requests, secure session cookies if sessions are used, and a restrictive CORS policy.
- Keep secrets in environment configuration or a secret manager, never in source control.
- Configure HTTPS at deployment; set secure headers and a restrictive Content Security Policy appropriate to the frontend.
- Restrict import/admin operations to authorized operators. Never expose arbitrary file paths, SQL, shell commands, or raw import controls through public endpoints.
- Log errors with correlation/request IDs without leaking credentials or sensitive user input.

## 12. Testing and quality gates

Before declaring a task complete:

1. Run frontend type-checking, linting, and tests.
2. Run PHP syntax checks, static analysis if configured, and backend tests.
3. Run database migration tests against a clean database and an upgrade path.
4. Run import tests on small, representative source fixtures before processing full dumps.
5. Verify Unicode round trips and search normalization.
6. Verify every displayed grammatical form has a feature bundle and a provenance/status.
7. Verify language-specific paradigms against the selected source and trusted grammar references.
8. Run regression tests for ambiguous lemmas, multiple POS values, irregular verbs, defective paradigms, and source conflicts.
9. Check responsive layout and keyboard/screen-reader usability for lexical and paradigm tables.
10. Confirm license/attribution pages and source metadata are present for imported datasets.

Do not mark a language's morphology as complete merely because the UI can render a table. Completion requires documented coverage, source-backed data, validation, and tests.

## 13. Copilot working method

When asked to implement a feature:

1. Inspect the repository structure, existing conventions, installed versions, and tests before editing.
2. Identify the affected language(s), grammatical dimensions, source datasets, API contracts, and database migrations.
3. State assumptions where the linguistic evidence or source coverage is incomplete. Ask one focused question only if a decision blocks safe implementation.
4. Prefer small, reviewable changes. Do not rewrite unrelated subsystems.
5. Add or update schema migrations, typed API contracts, backend tests, frontend tests, and documentation together.
6. For data work, show the source, release, license, fields, import counts, rejected records, and validation results.
7. For grammar work, distinguish source-attested facts from normalized mappings, generated forms, and hypotheses.
8. At the end, summarize files changed, behavior implemented, tests run, known gaps, and any follow-up migration/import action.

If the user requests a plan, produce an implementation plan before changing files. If the user asks to build directly, proceed incrementally and validate after each meaningful layer.

## 14. Suggested repository structure

Adapt to the existing repository, but aim for a clear separation similar to:

```text
linguaeomnibus/
├── .github/
│   └── skills/
│       └── linguaeomnibus/
│           └── SKILL.md
├── docs/
│   ├── architecture/
│   ├── data-sources/
│   └── references/
│       └── japanese-conjugation.png
├── backend/
│   ├── public/
│   ├── src/
│   │   ├── Controller/
│   │   ├── Domain/
│   │   ├── Repository/
│   │   ├── Service/
│   │   └── Import/
│   ├── migrations/
│   └── tests/
├── frontend/
│   ├── src/
│   │   ├── api/
│   │   ├── components/
│   │   ├── features/
│   │   ├── languages/
│   │   ├── pages/
│   │   └── types/
│   └── tests/
├── data/
│   ├── staging/       # downloaded source files; not served publicly
│   ├── manifests/     # source versions, licenses, checksums
│   └── reports/       # import and validation reports
├── deploy/
│   ├── lighttpd/
│   └── php-fpm/
└── README.md
```

Do not commit huge raw dictionaries or copyrighted datasets to Git unless the license and repository policy explicitly permit it. Keep staging data outside the public document root.

## 15. Definition of done

A feature is complete only when:

- it respects the lighttpd + PHP-FPM + TypeScript architecture;
- its data model preserves source tags and grammatical distinctions;
- its linguistic claims are source-backed and language-appropriate;
- imported data has recorded provenance and license metadata;
- forms are distinguished as attested, generated, inferred, defective, unavailable, or not applicable;
- tests and type checks pass;
- the interface follows the traditional European scholarly design direction;
- documentation explains any limitations or incomplete source coverage.

Never trade linguistic accuracy for superficial completeness.
