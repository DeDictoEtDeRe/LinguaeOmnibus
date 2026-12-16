import { useEffect, useState, type FormEvent } from "react";
import {
  conjugateVerb, describeNoun, getLanguages, inflectAdjective,
  inflectConjunction, inflectPreposition, inflectAdverb,
  inflectPronoun, inflectDeterminer, inflectNumeral,
} from "./api";
import type {
  LanguageInfo,
  LanguageInputField,
  LanguageOperation,
  LexemeMeaning,
  AdjectiveResult,
  AdverbResult,
  ConjunctionResult,
  DeterminerResult,
  NumeralResult,
  NounResult,
  PrepositionResult,
  PronounResult,
  VerbForm,
  VerbResult,
} from "./types";
import { MembershipProvider, useMembership } from "./MembershipContext";
import { SignInView } from "./SignInView";
import { CreateAccountView } from "./CreateAccountView";
import { SentenceAnalysis } from "./SentenceAnalysis";

export type ViewMode = "verbs" | "nouns" | "adjectives" | "conjunctions" | "prepositions" | "adverbs" | "pronouns" | "determiners" | "numerals" | "sentences" | "signin" | "create-account";
type InputValue = string | string[];
type InputValues = Record<string, InputValue>;

const defaultInputValues = (fields: LanguageInputField[]): InputValues =>
  fields.reduce<InputValues>((values, field) => {
    values[field.name] = field.type === "checkboxes"
      ? []
      : field.type === "select"
        ? field.options?.[0]?.value ?? ""
        : "";
    return values;
  }, {});

const groupLanguages = (items: LanguageInfo[]): Map<string, LanguageInfo[]> => {
  const groups = new Map<string, LanguageInfo[]>();
  for (const language of items) {
    const path = language.groups.join(" / ");
    const members = groups.get(path) ?? [];
    members.push(language);
    groups.set(path, members);
  }
  return groups;
};

const AppInner = () => {
  const { member, logout, isMember } = useMembership();
  const [languages, setLanguages] = useState<LanguageInfo[]>([]);
  const [selectedLanguageCode, setSelectedLanguageCode] = useState("ja");
  const [mode, setMode] = useState<ViewMode>("verbs");
  const [lemma, setLemma] = useState("書く");
  const [inputValues, setInputValues] = useState<InputValues>({});
  const [result, setResult] = useState<VerbResult | NounResult | AdjectiveResult | ConjunctionResult | PrepositionResult | AdverbResult | PronounResult | DeterminerResult | NumeralResult | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [catalogLoading, setCatalogLoading] = useState(true);
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    let active = true;
    getLanguages()
      .then((items) => {
        if (!active) return;
        setLanguages(items);
        const preferred = items.find((item) => item.code === "ja") ?? items[0];
        if (preferred) {
          setSelectedLanguageCode(preferred.code);
          setLemma(preferred.exampleLemma);
          setInputValues(defaultInputValues(preferred.morphology.verbs.fields));
        }
      })
      .catch((requestError: unknown) => {
        if (active) setError(requestError instanceof Error ? requestError.message : "The language catalog could not be loaded.");
      })
      .finally(() => {
        if (active) setCatalogLoading(false);
      });
    return () => { active = false; };
  }, []);

  const selectedLanguage = languages.find((item) => item.code === selectedLanguageCode) ?? null;
  const operation = mode === "sentences"
    ? null
    : (selectedLanguage?.morphology as Record<string, LanguageOperation | undefined> | undefined)?.[mode] ?? null;
  const languageGroups = groupLanguages(languages);

  const selectLanguage = (code: string) => {
    const language = languages.find((item) => item.code === code);
    setSelectedLanguageCode(code);
    setMode("verbs");
    setLemma(language?.exampleLemma ?? "");
    setInputValues(defaultInputValues(language?.morphology.verbs.fields ?? []));
    setResult(null);
    setError(null);
  };

  const selectMode = (nextMode: ViewMode) => {
    setMode(nextMode);
    if (nextMode !== "sentences" && nextMode !== "signin" && nextMode !== "create-account") {
      setLemma(nextMode === "nouns"
        ? selectedLanguage?.exampleNoun ?? selectedLanguage?.exampleLemma ?? ""
        : selectedLanguage?.exampleLemma ?? "");
      setInputValues(defaultInputValues((selectedLanguage?.morphology as Record<string, LanguageOperation | undefined>)?.[nextMode]?.fields ?? []));
    }
    setResult(null);
    setError(null);
  };

  const toggleOption = (fieldName: string, optionValue: string) => {
    setInputValues((current) => {
      const currentValue = current[fieldName];
      const selected = Array.isArray(currentValue) ? currentValue : [];
      return {
        ...current,
        [fieldName]: selected.includes(optionValue)
          ? selected.filter((value) => value !== optionValue)
          : [...selected, optionValue],
      };
    });
  };

  const submit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    if (selectedLanguage === null || (operation !== null && operation.status !== "available")) return;

    setBusy(true);
    setError(null);
    setResult(null);

    try {
      const request: Record<string, InputValue> = { lemma, ...inputValues };
      const data = mode === "verbs"
        ? await conjugateVerb(selectedLanguage.code, request)
        : mode === "nouns"
          ? await describeNoun(selectedLanguage.code, request)
          : mode === "adjectives"
            ? await inflectAdjective(selectedLanguage.code, request)
            : mode === "conjunctions"
              ? await inflectConjunction(selectedLanguage.code, request)
              : mode === "prepositions"
                ? await inflectPreposition(selectedLanguage.code, request)
                : mode === "adverbs"
                  ? await inflectAdverb(selectedLanguage.code, request)
                  : mode === "pronouns"
                    ? await inflectPronoun(selectedLanguage.code, request)
                    : mode === "determiners"
                      ? await inflectDeterminer(selectedLanguage.code, request)
                      : await inflectNumeral(selectedLanguage.code, request);
      setResult(data);
    } catch (requestError) {
      setError(requestError instanceof Error ? requestError.message : "The request failed.");
    } finally {
      setBusy(false);
    }
  };


  return (
    <main className="page-shell">
      <header className="masthead">
        <div className="masthead-top">
          <div className="masthead-emblem" aria-hidden="true">
            <img src="/emblem-domitus-orbis.jpg" alt="" width="72" height="72" />
          </div>
          <nav className="membership-bar" aria-label="Membership">
            {isMember && member !== null ? (
              <div className="membership-actions">
                <span className="membership-email" title={member.email}>{member.email}</span>
                <button className="membership-action ghost" type="button" onClick={logout}>
                  Sign out
                </button>
              </div>
            ) : (
              <div className="membership-actions">
                <button className="membership-action ghost" type="button" onClick={() => selectMode("signin")}>
                  Sign in
                </button>
                <button className="membership-action primary" type="button" onClick={() => selectMode("create-account")}>
                  Create account
                </button>
              </div>
            )}
          </nav>
        </div>
        <div className="masthead-content">
          <p className="eyebrow">
            LinguaeOmnibus · {selectedLanguage?.name ?? "Language reference"}
          </p>
          <h1>Lexical and morphological reference</h1>
          <p className="intro">
            Choose a language to inspect its available grammatical tools.
            Sentence analysis is reserved for members.
          </p>
        </div>
      </header>

      <section className="language-choice" aria-label="Language selection">
        <label htmlFor="language">Language</label>
        <select
          id="language"
          value={selectedLanguageCode}
          onChange={(event) => selectLanguage(event.currentTarget.value)}
          disabled={catalogLoading || languages.length === 0}
        >
          {Array.from(languageGroups, ([group, members]) => (
            <optgroup label={group} key={group}>
              {members.map((language) => (
                <option key={language.code} value={language.code}>
                  {language.name}{language.nativeName === language.name ? "" : ` · ${language.nativeName}`}
                </option>
              ))}
            </optgroup>
          ))}
        </select>
        {selectedLanguage && (
          <span className="field-note">
            {selectedLanguage.groups.join(" / ")} · {selectedLanguage.code} · {selectedLanguage.scripts.join(", ")}
          </span>
        )}
      </section>

      <nav className="mode-tabs" aria-label={`${selectedLanguage?.name ?? "Language"} morphology`}>
        <button
          type="button"
          aria-pressed={mode === "verbs"}
          disabled={selectedLanguage?.morphology.verbs.status !== "available"}
          onClick={() => selectMode("verbs")}
        >
          Verb conjugation
        </button>
        <button
          type="button"
          aria-pressed={mode === "nouns"}
          disabled={selectedLanguage?.morphology.nouns.status !== "available"}
          onClick={() => selectMode("nouns")}
        >
          Noun forms
        </button>
        <button
          type="button"
          aria-pressed={mode === "adjectives"}
          disabled={selectedLanguage?.morphology.adjectives?.status !== "available"}
          onClick={() => selectMode("adjectives")}
        >
          Adjectives
        </button>
        {(["conjunctions","prepositions","adverbs","pronouns","determiners","numerals"] as ViewMode[]).map((m) => (
          <button
            key={m}
            type="button"
            aria-pressed={mode === m}
            disabled={(selectedLanguage?.morphology as Record<string, LanguageOperation | undefined>)?.[m]?.status !== "available"}
            onClick={() => selectMode(m)}
          >
            {m.charAt(0).toUpperCase() + m.slice(1, -1) + "s"}
          </button>
        ))}
        <button
          type="button"
          aria-pressed={mode === "sentences"}
          onClick={() => selectMode("sentences")}
          className="sentence-tab"
        >
          Sentence analysis
        </button>
      </nav>

      {catalogLoading && <p role="status">Loading language catalog…</p>}
      {error !== null && <p className="error-message" role="alert">{error}</p>}

      {/* Account views */}
      {mode === "signin" && <SignInView />}
      {mode === "create-account" && <CreateAccountView />}

      {/* Morphology form */}
      {!catalogLoading && selectedLanguage !== null && operation !== null && operation.status === "available" && (
        <form className="lookup-form" onSubmit={submit}>
          <p className="operation-note">
            {operation.coverage === "limited" ? "Limited rule set. " : ""}
            {operation.description}
          </p>
          <label htmlFor="lemma">
            Lemma
            <input
              id="lemma"
              lang={selectedLanguage.code}
              dir={selectedLanguage.direction}
              placeholder={selectedLanguage.exampleLemma}
              value={lemma}
              onChange={(event) => setLemma(event.currentTarget.value)}
              autoComplete="off"
              required
            />
          </label>

          {operation.fields.map((field) => {
            const value = inputValues[field.name];
            const fieldId = `field-${field.name}`;

            if (field.type === "select") {
              return (
                <label className="field-control" htmlFor={fieldId} key={field.name}>
                  {field.label}
                  <select
                    id={fieldId}
                    value={typeof value === "string" ? value : ""}
                    required={field.required}
                    onChange={(event) => {
                      const nextValue = event.currentTarget.value;
                      setInputValues((current) => ({
                        ...current,
                        [field.name]: nextValue,
                      }));
                    }}
                  >
                    {(field.options ?? []).map((option) => (
                      <option key={option.value} value={option.value}>{option.label}</option>
                    ))}
                  </select>
                  {field.description && <span className="field-note">{field.description}</span>}
                </label>
              );
            }

            if (field.type === "text") {
              return (
                <label className="field-control" htmlFor={fieldId} key={field.name}>
                  {field.label}
                  <input
                    id={fieldId}
                    type="text"
                    value={typeof value === "string" ? value : ""}
                    placeholder={field.placeholder}
                    required={field.required}
                    onChange={(event) => {
                      const nextValue = event.currentTarget.value;
                      setInputValues((current) => ({
                        ...current,
                        [field.name]: nextValue,
                      }));
                    }}
                  />
                  {field.description && <span className="field-note">{field.description}</span>}
                </label>
              );
            }

            return (
              <fieldset key={field.name}>
                <legend>{field.label}</legend>
                {field.description && <p className="field-note">{field.description}</p>}
                <div className="field-options">
                  {(field.options ?? []).map((option) => (
                    <label className="checkbox-option" key={option.value}>
                      <input
                        type="checkbox"
                        checked={Array.isArray(value) && value.includes(option.value)}
                        onChange={() => toggleOption(field.name, option.value)}
                      />
                      {option.label}
                    </label>
                  ))}
                </div>
              </fieldset>
            );
          })}

          <button className="submit-button" type="submit" disabled={busy}>
            {busy ? "Loading…" : mode === "verbs" ? "Show conjugations" : mode === "nouns" ? "Show noun forms" : "Show forms"}
          </button>
        </form>
      )}

      {/* Sentence analysis (members only) */}
      {!catalogLoading && selectedLanguage !== null && mode === "sentences" && (
        <SentenceAnalysis language={selectedLanguage} />
      )}

      {/* Morphology results */}
      {result !== null && mode !== "sentences" && (
        result.partOfSpeech === "verb"
          ? <VerbResults result={result} />
          : result.partOfSpeech === "adjective"
            ? <AdjectiveResults result={result} />
            : (result as { partOfSpeech: string }).partOfSpeech === "noun"
              ? <NounResults result={result as NounResult} />
              : <GenericResults result={result as ConjunctionResult | PrepositionResult | AdverbResult | PronounResult | DeterminerResult | NumeralResult} />
      )}

    </main>
  );
};

const App = () => (
  <MembershipProvider>
    <AppInner />
  </MembershipProvider>
);

const VerbResults = ({ result }: { result: VerbResult }) => {
  const groupedForms = new Map<string, VerbForm[]>();
  for (const form of result.forms) {
    const section = form.section ?? "";
    const group = groupedForms.get(section) ?? [];
    group.push(form);
    groupedForms.set(section, group);
  }

  return (
    <section className="results" aria-labelledby="verb-results-title">
      <div className="results-heading">
        <div>
          <p className="eyebrow">{result.language} · {result.paradigmClass} · verb paradigm</p>
          <h2 id="verb-results-title">{result.lemma}</h2>
          {result.language !== "en" && <EnglishMeanings meanings={result.englishMeanings ?? []} />}
        </div>
        <p className="version">Rule set {result.generatorVersion}</p>
      </div>
      {result.notes?.map((note) => <p className="field-note" key={note}>{note}</p>)}

      {result.bases && result.bases.length > 0 && (
        <>
          <h3>Conjugation bases</h3>
          <dl className="base-list">
            {result.bases.map((base) => (
              <div key={base.id}>
                <dt>{base.label}</dt>
                <dd lang={result.language}>{base.surface}</dd>
              </div>
            ))}
          </dl>
        </>
      )}

      <h3>Forms</h3>
      <div className="table-scroll">
        <table>
          <thead>
            <tr>
              <th scope="col">Form</th>
              <th scope="col">Surface</th>
              <th scope="col">Features</th>
              <th scope="col">Status</th>
              <th scope="col">Rule / source</th>
            </tr>
          </thead>
          {Array.from(groupedForms, ([section, forms]) => (
            <tbody key={section || "unsectioned"}>
              {section && (
                <tr className="section-heading">
                  <th scope="rowgroup" colSpan={5}>{section}</th>
                </tr>
              )}
              {forms.map((form) => (
                <tr key={form.id}>
                  <th scope="row">{form.label}</th>
                  <td lang={result.language} className="form-surface">{form.surface}</td>
                  <td>
                    {Object.entries(form.features).map(([key, value]) => `${key}: ${value}`).join("; ")}
                    {form.components && <div className="components">Components: {form.components.join(" + ")}</div>}
                    {form.note && <small className="field-note">{form.note}</small>}
                  </td>
                  <td>{form.status}{form.requirement ? ` · ${form.requirement}` : ""}</td>
                  <td>
                    <code>{form.ruleId}</code>
                    {form.variantOf ? ` · variant of ${form.variantOf}` : ""}
                    {form.source && (
                      <div>
                        <a href={form.source} target="_blank" rel="noreferrer">
                          {form.sourceTitle ?? "rule source"}
                        </a>
                      </div>
                    )}
                    {form.sourceAttribution && (
                      <small className="source-attribution">
                        {form.sourceAttribution} · {form.sourceLicense}
                        {form.sourceLicenseUrl && (
                          <> · <a href={form.sourceLicenseUrl} target="_blank" rel="noreferrer">license</a></>
                        )}
                      </small>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          ))}
        </table>
      </div>
    </section>
  );
};

const NounResults = ({ result }: { result: NounResult }) => {
  if (result.language === "de") {
    return <GermanNounResults result={result} />;
  }

  return (
    <section className="results" aria-labelledby="noun-results-title">
      <div className="results-heading">
        <div>
          <p className="eyebrow">{result.language} noun · {result.declension.pattern}</p>
          <h2 id="noun-results-title">{result.lemma}</h2>
          {result.language !== "en" && <EnglishMeanings meanings={result.englishMeanings ?? []} />}
        </div>
      </div>
      <p className="field-note">{result.declension.note}</p>
      {result.validationNote && (
        <p className="validation-note" role="note">{result.validationNote}</p>
      )}
      <ul className="noun-forms">
        {result.forms.map((form) => (
          <li key={form.id}>
            <span className="form-surface" lang={result.language}>{form.surface}</span>
            <span>{form.label ?? (form.particle ? `${form.particle} · ${form.function ?? ""}` : form.type)}</span>
            <span>{Object.entries(form.features).map(([key, value]) => `${key}: ${value}`).join("; ")}</span>
            {form.ruleId && <code>{form.ruleId}</code>}
            {form.source && <a href={form.source} target="_blank" rel="noreferrer">rule source</a>}
          </li>
        ))}
      </ul>
    </section>
  );
};

const germanCases = [
  { id: "nominative", label: "Nominativ" },
  { id: "genitive", label: "Genitiv" },
  { id: "accusative", label: "Akkusativ" },
  { id: "dative", label: "Dativ" },
] as const;

const GermanNounResults = ({ result }: { result: NounResult }) => {
  return (
    <section className="results" aria-labelledby="noun-results-title">
      <div className="results-heading">
        <div>
          <p className="eyebrow">{result.language} noun · {result.declension.pattern}</p>
          <h2 id="noun-results-title">{result.lemma}</h2>
          <EnglishMeanings meanings={result.englishMeanings ?? []} />
        </div>
      </div>
      <p className="field-note">{result.declension.note}</p>
      {result.validationNote && (
        <p className="validation-note" role="note">{result.validationNote}</p>
      )}
      {result.forms[0]?.source && (
        <p className="source-attribution">
          Source: <a href={result.forms[0].source} target="_blank" rel="noreferrer">German noun rules</a>
        </p>
      )}
      <div className="noun-declension">
        <GermanNounTable result={result} number="singular" />
        <GermanNounTable result={result} number="plural" />
      </div>
    </section>
  );
};

const GermanNounTable = ({ result, number }: { result: NounResult; number: "singular" | "plural" }) => {
  const formFor = (caseName: string, articleType: "definite" | "indefinite") =>
    result.forms.find((form) =>
      form.features.number === number
      && form.features.case === caseName
      && form.features.articleType === articleType
    );

  return (
    <div className="table-scroll">
      <table>
        <caption>{number === "singular" ? "Singular" : "Plural"}</caption>
        <thead>
          <tr>
            <th scope="col">Fall</th>
            <th scope="col">Bestimmt</th>
            <th scope="col">{number === "plural" ? "Unbestimmt / ohne Artikel" : "Unbestimmt"}</th>
          </tr>
        </thead>
        <tbody>
          {germanCases.map((caseInfo) => (
            <tr key={caseInfo.id}>
              <th scope="row">{caseInfo.label}</th>
              <td lang="de">{formFor(caseInfo.id, "definite")?.surface ?? "—"}</td>
              <td lang="de">{formFor(caseInfo.id, "indefinite")?.surface ?? "—"}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
};

const AdjectiveResults = ({ result }: { result: AdjectiveResult }) => (
  <section className="results" aria-labelledby="adjective-results-title">
    <div className="results-heading">
      <div>
        <p className="eyebrow">{result.language} adjective · {result.paradigmClass}</p>
        <h2 id="adjective-results-title">{result.lemma}</h2>
      </div>
      <p className="version">Rule set {result.generatorVersion}</p>
    </div>
    {result.notes?.map((note) => <p className="field-note" key={note}>{note}</p>)}
    <ul className="noun-forms">
      {result.forms.map((form) => (
        <li key={form.id}>
          <span className="form-surface" lang={result.language}>{form.surface}</span>
          <span>{form.label}</span>
          <span>{Object.entries(form.features).map(([key, value]) => `${key}: ${value}`).join("; ")}</span>
          <code>{form.ruleId}</code>
        </li>
      ))}
    </ul>
  </section>
);

const GenericResults = ({ result }: { result: ConjunctionResult | PrepositionResult | AdverbResult | PronounResult | DeterminerResult | NumeralResult }) => (
  <section className="results" aria-labelledby="generic-results-title">
    <div className="results-heading">
      <div>
        <p className="eyebrow">{result.language} {result.partOfSpeech} . {result.paradigmClass}</p>
        <h2 id="generic-results-title">{result.lemma}</h2>
        {("englishMeanings" in result && (result as {englishMeanings?: LexemeMeaning[]}).englishMeanings && (result as {englishMeanings?: LexemeMeaning[]}).englishMeanings!.length > 0) && (
          <EnglishMeanings meanings={(result as {englishMeanings?: LexemeMeaning[]}).englishMeanings!} />
        )}
      </div>
      <p className="version">Rule set {result.generatorVersion}</p>
    </div>
    {("notes" in result && (result as {notes?: string[]}).notes) && ((result as {notes?: string[]}).notes ?? []).map((note) => <p className="field-note" key={note}>{note}</p>)}
    <ul className="noun-forms">
      {result.forms.map((form) => (
        <li key={form.id}>
          <span className="form-surface" lang={result.language}>{form.surface}</span>
          <span>{form.label}</span>
          <span>{Object.entries(form.features).map(([key, value]) => key + ": " + value).join("; ")}</span>
          <code>{form.ruleId}</code>
          {form.source && <a href={form.source} target="_blank" rel="noreferrer">source</a>}
        </li>
      ))}
    </ul>
  </section>
);

const EnglishMeanings = ({ meanings }: { meanings: LexemeMeaning[] }) => (
  <div className="english-meanings" lang="en" aria-label="English meanings">
    <strong>English meaning</strong>
    {meanings.length === 0
      ? <p className="field-note">No English gloss is available for this lemma in the current curated lexicon.</p>
      : (
        <ul>
          {meanings.map((meaning) => (
            <li key={`${meaning.sourceUrl}:${meaning.gloss}`}>
              {meaning.gloss}
              {" · "}
              <a href={meaning.sourceUrl} target="_blank" rel="noreferrer">{meaning.sourceTitle}</a>
              <small className="source-attribution">
                {meaning.attribution} · {meaning.license}
                {" · "}
                <a href={meaning.licenseUrl} target="_blank" rel="noreferrer">license</a>
              </small>
            </li>
          ))}
        </ul>
      )}
  </div>
);

export default App;
