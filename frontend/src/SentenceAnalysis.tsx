import { useState, type FormEvent } from "react";
import { useMembership } from "./MembershipContext";
import { analyzeSentence } from "./api";
import type { LanguageInfo, SentenceResult } from "./types";

const POS_LABELS: Record<string, string> = {
  NN: "Noun (singular)",
  NNS: "Noun (plural)",
  VB: "Verb (base)",
  VBD: "Verb (past)",
  VBG: "Verb (gerund)",
  VBN: "Verb (past participle)",
  VBP: "Verb (present plural)",
  VBZ: "Verb (3rd person)",
  MD: "Modal",
  JJ: "Adjective",
  JJR: "Adjective (comparative)",
  JJS: "Adjective (superlative)",
  RB: "Adverb",
  PRP: "Pronoun",
  IN: "Preposition",
  CC: "Conjunction",
  DET: "Determiner",
  DT: "Determiner",
  CRD: "Subordinating",
  PUNCT: "Punctuation",
  UH: "Interjection",
};

export const SentenceAnalysis = ({ language }: { language: LanguageInfo }) => {
  const { token, isMember, loading: memberLoading } = useMembership();
  const [sentence, setSentence] = useState("");
  const [result, setResult] = useState<SentenceResult | null>(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const submit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    if (token === null || sentence.trim() === "") return;
    setBusy(true);
    setError(null);
    setResult(null);
    try {
      const data = await analyzeSentence(language.code, sentence.trim(), token);
      setResult(data);
    } catch (requestError) {
      setError(requestError instanceof Error ? requestError.message : "Analysis failed.");
    } finally {
      setBusy(false);
    }
  };

  if (memberLoading) {
    return <p className="field-note">Checking membership status…</p>;
  }

  if (!isMember || token === null) {
    return (
      <section className="sentence-gate" aria-label="Membership required">
        <h2>Sentence analysis is for members only</h2>
        <p className="field-note">
          Sign in or create an account to access lexical analysis and part-of-speech
          tagging for any language in the catalog.
        </p>
      </section>
    );
  }

  return (
    <section className="sentence-section" aria-label="Sentence analysis">
      <form className="sentence-form" onSubmit={submit}>
        <label className="sentence-label" htmlFor="sentence-input">
          Sentence ({language.name})
          <textarea
            id="sentence-input"
            lang={language.code}
            dir={language.direction}
            rows={3}
            value={sentence}
            onChange={(event) => setSentence(event.currentTarget.value)}
            placeholder="The quick brown fox jumps over the lazy dog."
            required
            maxLength={2000}
          />
        </label>
        <button className="submit-button" type="submit" disabled={busy || sentence.trim() === ""}>
          {busy ? "Analyzing…" : "Analyze sentence"}
        </button>
      </form>

      {error !== null && <p className="error-message" role="alert">{error}</p>}

      {result !== null && (
        <div className="sentence-results">
          <div className="results-heading">
            <div>
              <p className="eyebrow">{result.language} · {result.tokenCount} tokens · rule set {result.generatorVersion}</p>
              <h2 id="sentence-title">{result.sentence}</h2>
            </div>
          </div>

          <h3>Tokens</h3>
          <div className="table-scroll">
            <table>
              <thead>
                <tr>
                  <th scope="col">#</th>
                  <th scope="col">Token</th>
                  <th scope="col">POS</th>
                  <th scope="col">POS label</th>
                  <th scope="col">Lemma</th>
                  <th scope="col">Confidence</th>
                </tr>
              </thead>
              <tbody>
                {result.tokens.map((tok) => (
                  <tr key={tok.index}>
                    <th scope="row">{tok.index}</th>
                    <td lang={result.language} className="form-surface">{tok.surface}</td>
                    <td><code>{tok.pos}</code></td>
                    <td>{POS_LABELS[tok.pos] ?? tok.pos}</td>
                    <td lang={result.language}>{tok.lemma}</td>
                    <td>{tok.confidence}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          {result.phrases.length > 0 && (
            <>
              <h3>Phrases</h3>
              <ul className="sentence-phrases">
                {result.phrases.map((phrase, index) => (
                  <li key={index}>
                    <code className="phrase-type">{phrase.type}</code>
                    <span lang={result.language} className="form-surface">{phrase.text}</span>
                    <span className="field-note">tokens {phrase.start}–{phrase.end}</span>
                  </li>
                ))}
              </ul>
            </>
          )}
        </div>
      )}
    </section>
  );
};
