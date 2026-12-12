# LinguaeOmnibus

Multilingual morphology prototype with a catalog-driven API. The PHP backend
generates language-specific forms; the TypeScript frontend only collects input
and renders API responses.

See the [website design diagram](docs/architecture/website-design.md) for the
scholarly information hierarchy and frontend/backend responsibility boundary.

## Requirements

- PHP 8.2 or newer for the API and test runner.
- The `pdo_sqlite` PHP extension for the verb lexicons and curated lexical meanings.
- Node.js 20 or newer for the TypeScript/Vite frontend.
- lighttpd with FastCGI support and PHP-FPM for deployment.

The SQLite database contains a small, attributed English verb lexicon for
`walk`, `write`, and `be`; additional forms are generated only by explicitly
selected rules. Japanese verb class remains explicit because spelling alone
cannot reliably classify every verb ending in `る`. Generated forms carry a
rule ID and generator version; lexicon-listed forms retain their source status
and attribution.

## Downloading external databases

Large source databases are referenced by
[`data/databases.json`](data/databases.json), not committed to Git. The
manifest currently records the CC-CEDICT SQLite database, its source URL,
license, expected size, and SHA-256 checksum.

From the repository root, download and verify every listed database with:

```text
cd backend
composer run download-databases
```

The downloader writes to `backend/var/`, verifies the exact size and checksum,
and atomically replaces the destination only after verification. The database
files are ignored by Git. The CC-CEDICT database is licensed under CC BY-SA 3.0
and is attributed to MDBG and its community contributors. It is not copied
into the repository; the manifest links to the maintained source repository.

The current Japanese, Latin, French, and German demo/test lexemes also have
English glosses stored as sourced lexical senses. Glosses are attached to a
lemma and part of speech, so generated inflections inherit the lexeme's
meaning rather than receiving unsupported, form-by-form translations. When a
user submits a lemma outside this curated set, the interface explicitly says
that an English gloss is not yet available; morphology generation remains
independent.

Japanese nouns generally do not decline for case or obligatory number. The
noun endpoint returns the unchanged lemma and explicitly requested particle
constructions. It does not invent plural forms.

The rule set covers the main godan/ichidan patterns, `する`, `来る`,
`行く` te/past exceptions, common polite and negative forms, conditionals,
imperatives, volitionals, potential, passive, causative,
causative-passive, productive honorific/humble constructions, and selected
auxiliary/nominalization constructions. It is not a complete model of every
branch in the chart: lexical honorific/humble exceptions, idiomatic
continuations, historical variants, and dialect forms need separate reviewed
rules. Forms should be expanded only with explicit rule IDs and tests.

The chart coverage reference is kept in
[`docs/references/Japanese conjugation.png`](docs/references/Japanese%20conjugation.png).
Constructions expose their component sequence separately from the combined
surface form. Productive honorific/humble patterns are flagged for lexical and
register review; they are not appropriate for every verb.

## Conjugation references

- [Tofugu: Verb conjugation groups](https://www.tofugu.com/japanese-grammar/verb-conjugation-groups/)
- [Tofugu: て form](https://www.tofugu.com/japanese-grammar/te-form/)
- [Tofugu: た form](https://www.tofugu.com/japanese-grammar/verb-past-ta-form/)
- [Tofugu: Potential form](https://www.tofugu.com/japanese-grammar/verb-potential-form-reru/)
- [Tae Kim: Verb basics](https://guidetojapanese.org/learn/grammar/verbs)
- [Tae Kim: Causative and passive](https://guidetojapanese.org/learn/grammar/causepass)
- [Tae Kim: Honorific and humble forms](https://guidetojapanese.org/learn/grammar/honorific)

These are rule-checking references, not source datasets or licenses to copy
their prose and example content. The user-provided conjugation chart remains a
coverage reference; this implementation does not reproduce its artwork.

## API

- `GET /api/v1/languages`
- `GET /api/v1/languages/{code}`
- `POST /api/v1/languages/{code}/verbs/conjugate`
- `POST /api/v1/languages/{code}/nouns/inflect`
- `GET /api/v1/health`

The language catalog describes each language's code, display names, scripts,
direction, operation coverage, and operation-specific input fields. Japanese,
English, Latin, French, and German currently have backend providers. The
European providers cover the limited regular classes and explicitly listed
lexical exceptions described below; the catalog asks for class and auxiliary
metadata rather than guessing irregular forms.

The catalog also supplies hierarchical UI group paths: European Languages
contains Germanic Languages (English, German / Deutsch) and Roman Languages
(Latin, French); Japanese is grouped under Japanese–Ryukyuan Language.
“Roman Languages” is the requested navigation grouping; it does not assert that
Latin is a modern Romance language.

Japanese verb requests accept `{"lemma":"書く","verbClass":"godan"}`. Japanese
noun requests accept `{"lemma":"猫","particles":["は","が"]}`. The earlier
Japanese-specific paths remain supported as aliases. Input errors return `422`;
malformed JSON returns `400`.

## Current European coverage

- **English:** regular weak verb inflection (including an explicitly selected
  final-consonant doubling pattern), plus database-backed principal parts for
  `walk`, `write`, and `be`. The backend constructs present/past/future
  continuous and perfect forms, subjunctive/conditional examples, and passive
  examples only when transitivity is known.
- **Latin:** regular first-conjugation finite indicative and subjunctive
  active/passive forms, present/future imperatives, non-finite forms, and
  representative periphrastic constructions. First-declension noun forms
  require lexical gender.
- **French:** TAM constructions for simple regular `-er`, regular `-ir`, and
  the limited regular `-re` pattern, plus a separately specified irregular
  `aller` profile. The imperative and non-finite forms are also shown;
  regular written noun plurals require lexical gender.
- **German:** curated database principal parts for `gehen` and simple weak verbs
  with an explicitly selected `haben`/`sein` auxiliary. Both paths render 15
  mandatory TAM slots; optional duplicate/alias slots are marked separately,
  and the optional imperative-perfect construction is emitted only for a
  lexeme explicitly flagged for it. German noun search displays Nominativ,
  Genitiv, Akkusativ, and Dativ in singular and plural, with bestimmt and
  unbestimmt forms. The user supplies lexical gender and the plural ending;
  umlaut and irregular alternations are not inferred.

These are initial rule-based vertical slices, not complete grammars. The Latin
verb endpoint models a regular first-conjugation template; it does not infer
lexical principal-part exceptions, deponent/semi-deponent paradigms, or
archaic sigmatic forms outside the source-backed `amo` examples. Passive
perfect participles show gender/number alternatives and must agree with the
subject. Periphrastic entries are representative examples, not full secondary
paradigms. German strong and mixed verbs beyond curated lexicon entries,
prefixed verbs, and unsupplied principal parts are not inferred. The weak-verb
generator applies only to simple verbs whose class and perfect auxiliary are
known. German noun umlaut alternations and irregular nouns, French irregular
verbs other than
`aller`, French `-ger`/`-cer` spelling changes, and English irregular verbs
outside the local lexicon are not generated. The regular `-ir` path excludes
known irregular -ir verbs, and the regular `-re` path excludes known irregular
third-group verbs; other irregular lexemes require separate profiles. French
compound forms require an explicit lexical auxiliary for regular verbs and
show masculine singular past-participle agreement. Its rare past imperative is
enabled only for the reviewed `aller` profile. The progressive example uses `être en train de` as a
periphrastic construction, not a separate French tense. Analytic English
constructions retain their component sequence and grammatical features.
Passive examples are omitted for intransitive or unknown-transitivity verbs.

French TAM output includes 13 mandatory finite slots and optional literary,
periphrastic, imperative, and non-finite forms. The non-finite inventory is
expanded into separate infinitive, participle, and gerund rows so each result
keeps its own feature bundle. Optional literary aliases link to their canonical
form where applicable.

## Verb database and German TAM representation

The English and German providers query their lexeme/form tables and
`dataset_sources` with prepared SQLite statements. Use the `database` verb
class for curated entries; an unknown database lemma is rejected rather than
silently treated as regular. The German `gehen` record supplies source-backed
principal parts, class, and the `sein` auxiliary; other simple weak verbs
require an explicitly selected auxiliary.

German output preserves the requested 15 mandatory indicative, Konjunktiv I,
Konjunktiv II, and imperative slots. The five optional tense/mood aliases are
marked `optional` and link to their corresponding canonical slot using
`variantOf`, rather than implying distinct forms. Imperativ Perfekt is only
included for lexemes explicitly marked as supporting it. The supplied marginal
`Sei gegangen!` example is enabled only for `gehen`, remains generated/optional,
and is flagged for grammar review before broader use. Analytic forms expose
their components and are marked generated; lexicon-listed principal parts
retain their attested status and source/license attribution.

Apply migrations before starting a local API:

```text
php -d extension=pdo_sqlite backend/bin/migrate.php
```

Set `LINGUAEOMNIBUS_DB_PATH` to a persistent, non-public SQLite file when
deploying. The container profile installs `pdo_sqlite`, applies migrations at
startup, and persists the database in a named volume. The seeded Wiktionary records include source URLs, retrieval date, contributor
attribution, and CC BY-SA 4.0 license metadata; retain attribution and
share-alike obligations when redistributing those records.

## Inspecting the local database

The application uses one local SQLite database for the curated verb records and
lexical senses. It is not a downloaded German dictionary: the German noun
search is currently backed only by the curated `lexeme_senses` rows, while
German verb principal parts are stored in `german_verb_lexemes` and
`german_verb_forms`.

Use the read-only command-line browser from the repository root:

```text
php -d extension=pdo_sqlite backend/bin/database_cli.php path
php -d extension=pdo_sqlite backend/bin/database_cli.php tables
php -d extension=pdo_sqlite backend/bin/database_cli.php de nouns
php -d extension=pdo_sqlite backend/bin/database_cli.php de noun Auto
php -d extension=pdo_sqlite backend/bin/database_cli.php de verbs
php -d extension=pdo_sqlite backend/bin/database_cli.php de verb gehen
```

Add `--json` to any command for machine-readable output. The CLI only runs
fixed prepared queries; it does not accept arbitrary SQL.

The current German data is intentionally small:

- `de nouns` currently lists only `Auto`, from the curated `lexeme_senses`
  table.
- `de verbs` currently lists `gehen`, from the curated German verb tables.
- There is no downloaded German dictionary database in
  `data/databases.json`; the manifest currently contains CC-CEDICT, which is
  a Chinese-English database.

## English gloss coverage

Migration `003_lexeme_meanings.sql` adds the normalized `lexeme_senses` table.
The first curated set covers the existing Japanese verb examples and noun
`猫`, Latin `amō`/`puella`, French `aller`/`parler`/`voix`, and German
`gehen`/`machen`/`arbeiten`/`Auto`. The language selector's noun mode uses
these noun examples. Each sense carries an English gloss and a Wiktionary
entry URL, attribution, and CC BY-SA 4.0 license metadata.

This is a deliberately bounded starter vocabulary, not a complete dictionary:
the productive morphology providers accept additional lemmas, but those
lemmas have no English meaning until a sourced sense is added. Distinct senses,
part-of-speech-specific meanings, and additional licensed dictionary imports
can be added without changing the morphology rules.

## Latin verbal forms

The Latin provider generates all six persons for the regular first-conjugation
finite indicative and subjunctive series, including passive perfect-system
constructions with explicit gender/number agreement variants. Imperative
entries show their principal singular/plural forms. The non-finite section
distinguishes active/passive infinitives, participles, gerund cases, and the
restricted supines. Archaic `amāssit` and `amāssō` are source-backed optional
forms only for `amō`; other sigmatic forms such as `faxim` and `ausim` require
their own lexical records. Deponent guidance is displayed as a note and does
not imply that the submitted lexeme is deponent.

## Adding a language

Add a language definition to `LanguageRegistry` with its BCP 47 code, names,
script, direction, operation input fields, and coverage note. Implement the
verb and/or noun provider interface for reviewed, language-specific behavior,
then register the provider; operation availability is derived from those
registrations, and the frontend builds its language selector and input controls
from the catalog. Add provenance, licensing details, and focused tests before
marking an operation available. The response contract and renderer are shared
across the current providers; language-specific dimensions belong in each form's
feature bundle rather than frontend conjugation logic.

## European morphology references

- [Wiktionary: English verbs](https://en.wiktionary.org/wiki/Appendix:English_verbs)
- [Wiktionary: English nouns](https://en.wiktionary.org/wiki/Appendix:English_nouns)
- [Wiktionary: walk](https://en.wiktionary.org/wiki/walk#English), [write](https://en.wiktionary.org/wiki/write#English), and [be](https://en.wiktionary.org/wiki/be#English)
- [Wiktionary: Latin first conjugation](https://en.wiktionary.org/wiki/Appendix:Latin_first_conjugation)
- [Wiktionary: amāssō](https://en.wiktionary.org/wiki/amasso#Latin) and [amāssit](https://en.wiktionary.org/wiki/amassit#Latin)
- [Wiktionary: Latin first declension](https://en.wiktionary.org/wiki/Appendix:Latin_first_declension)
- [Dickinson College Commentaries: Imperative](https://dcc.dickinson.edu/grammar/latin/imperative)
- [Dickinson College Commentaries: Infinitive](https://dcc.dickinson.edu/grammar/latin/infinitive)
- [Dickinson College Commentaries: Participles](https://dcc.dickinson.edu/grammar/latin/uses-participles)
- [Dickinson College Commentaries: Gerund and Gerundive](https://dcc.dickinson.edu/grammar/latin/gerund-and-gerundive)
- [Dickinson College Commentaries: Supine](https://dcc.dickinson.edu/grammar/latin/supine)
- [Dickinson College Commentaries: Periphrastic Conjugations](https://dcc.dickinson.edu/grammar/latin/periphrastic-conjugations)
- [Dickinson College Commentaries: Deponent Verbs](https://dcc.dickinson.edu/grammar/latin/deponent-verbs)
- [Lawless French: regular -er verbs](https://www.lawlessfrench.com/verb-conjugations/regular-er-verbs/)
- [Lawless French: regular -ir verbs](https://www.lawlessfrench.com/verb-conjugations/regular-ir-verbs/)
- [Lawless French: regular -re verbs](https://www.lawlessfrench.com/verb-conjugations/regular-re-verbs/)
- [Lawless French: aller conjugation](https://www.lawlessfrench.com/verb-conjugations/aller/)
- [Lawless French: futur proche](https://www.lawlessfrench.com/grammar/aller-near-future/)
- [Lawless French: être en train de](https://www.lawlessfrench.com/grammar/etre-en-train-de/)
- [Lawless French: past imperative](https://www.lawlessfrench.com/grammar/past-imperative/)
- [Wiktionary: French nouns](https://en.wiktionary.org/wiki/Appendix:French_nouns)
- [Wiktionary: German verbs](https://en.wiktionary.org/wiki/Appendix:German_verbs)
- [Wiktionary: gehen](https://en.wiktionary.org/wiki/gehen#German)
- [Wikipedia: German nouns](https://en.wikipedia.org/wiki/German_nouns)

These links are rule-checking references. Only the small English seed set and
the German `gehen` record are stored in SQLite; no bulk lexical dataset or
source prose is copied. French `aller` is an explicit rule profile checked
against the cited conjugation table, not a bulk import. Review current license
terms before importing data or expanding a provider's coverage.

## Checks

Run the backend's focused rule and database tests with `pdo_sqlite` enabled:

```text
php -d extension=pdo_sqlite backend/tests/run.php
```

Build and type-check the frontend with:

```text
cd frontend
npm install
npm run build
```

## Run on Windows without WSL

The application still runs on Linux, but the included container profile can run
under Docker Desktop's Hyper-V backend. This avoids installing the web stack in
WSL; it does not turn lighttpd or PHP-FPM into native Windows services.

Docker Desktop's Hyper-V backend requires a supported x86-64 Windows edition,
hardware virtualization, and the Hyper-V and Containers features. See the
[Docker Desktop Windows requirements](https://docs.docker.com/desktop/setup/install/windows-install/).
Use an installation configured for the Hyper-V backend, not the WSL 2 backend.

From the repository root, build and start the prototype:

```powershell
docker compose -f deploy/container/compose.yaml up --build -d
Invoke-RestMethod http://127.0.0.1:8080/api/v1/health
```

Open `http://127.0.0.1:8080/` to view the UI. Stop the containers with:

```powershell
docker compose -f deploy/container/compose.yaml down
```

The PHP-FPM service is only reachable on a private internal container network;
only lighttpd is published, bound to the local Windows loopback address. The
images build the frontend and include its static output alongside the PHP API.
The API container applies the SQLite migration on startup and stores the
database in the `linguaeomnibus-data` named volume.
This profile requires Docker Desktop with Linux-container support; it does not
install Docker Desktop or enable Windows features automatically.

## Cross-platform start scripts

The repository includes scripts that build and start the same lighttpd +
PHP-FPM container profile. They use Docker Compose, wait for the health endpoint,
and print the local application URL.

- Linux: `./scripts/start-linux.sh`
- macOS: `./scripts/start-macos.sh`
- Windows PowerShell:
  `powershell -ExecutionPolicy Bypass -File scripts/start-windows.ps1`

Docker Desktop must be running on macOS and Windows. Linux requires Docker
Engine with the Compose plugin or the legacy `docker-compose` command. The
scripts resolve the repository root from their own location, so they can be
invoked from any working directory.

## Linux deployment outline

The non-container deployment target is one Linux host running lighttpd and
PHP-FPM. The PHP pool communicates through `/run/php/linguaeomnibus.sock`; it
does not expose a public TCP FastCGI listener. The sample uses the conventional
`www-data` account/group used by Debian and Ubuntu; adjust both configs together
if the host uses a different service account.

1. Deploy the repository at `/srv/linguaeomnibus` with files readable, but not
   writable, by the web-service account. Install the PHP `pdo_sqlite` extension
   and create a persistent database directory writable by the FPM pool:

   ```sh
   sudo install -d -o www-data -g www-data -m 0750 /var/lib/linguaeomnibus
   sudo -u www-data env LINGUAEOMNIBUS_DB_PATH=/var/lib/linguaeomnibus/linguaeomnibus.sqlite \
     php /srv/linguaeomnibus/backend/bin/migrate.php
   ```
2. Build the frontend and copy only its static build output into the PHP public
   directory. Keep `backend/public/index.php` in place:

   ```sh
   cd /srv/linguaeomnibus/frontend
   npm ci
   npm run build
   cp -a dist/. /srv/linguaeomnibus/backend/public/
   ```

3. Install `deploy/php-fpm/linguaeomnibus.conf` into
   `/etc/php/<version>/fpm/pool.d/linguaeomnibus.conf`.
4. Install `deploy/lighttpd/linguaeomnibus.conf` into lighttpd's
   `conf-available` directory and enable/include it from the main configuration.
   The config routes `/api/v1/...` through the existing PHP front controller,
   serves built assets directly, and falls back to `index.html` for frontend
   routes.
5. Check that the selected lighttpd build provides `mod_fastcgi`, `mod_rewrite`,
   and `mod_setenv`, then validate and reload. Substitute the installed PHP
   version; for PHP 8.5, for example:

   ```sh
   sudo php-fpm8.5 -t
   sudo lighttpd -tt -f /etc/lighttpd/lighttpd.conf
   sudo systemctl reload php8.5-fpm
   sudo systemctl reload lighttpd
   ```

6. Configure HTTPS either in lighttpd using
   `deploy/lighttpd/tls.conf.example` (replace the hostname and certificate
   paths) or through the host's approved TLS termination layer. Install valid
   certificates before enabling the TLS example.

Verify that `/run/php/linguaeomnibus.sock` is owned by the configured lighttpd
user/group with mode `0660`, then test `/api/v1/health` and both morphology
endpoints over HTTP(S), for example:

```sh
curl -fsS https://example.org/api/v1/health
```

Keep PHP-FPM private and do not point the web root above `backend/public/`.

The frontend's development proxy targets the local PHP CLI server on port
8081; change the target in `frontend/vite.config.ts` when your local API
endpoint differs. PHP-FPM itself is not an HTTP server.
