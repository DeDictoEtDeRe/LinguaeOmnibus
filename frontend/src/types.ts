export type VerbClass = "godan" | "ichidan" | "suru" | "kuru" | "database" | "weak-simple" | "strong-simple";

export type MorphologyStatus = "available" | "planned";
export type InputControl = "select" | "checkboxes" | "text";

export interface LanguageInputOption {
  value: string;
  label: string;
}

export interface LanguageInputField {
  name: string;
  label: string;
  type: InputControl;
  required: boolean;
  options?: LanguageInputOption[];
  description?: string;
  placeholder?: string;
}

export interface LanguageOperation {
  status: MorphologyStatus;
  coverage: "limited" | "broad";
  description?: string;
  fields: LanguageInputField[];
}

export interface LanguageInfo {
  code: string;
  name: string;
  nativeName: string;
  exampleLemma: string;
  exampleNoun?: string;
  groups: string[];
  scripts: string[];
  direction: "ltr" | "rtl";
  morphology: {
    verbs: LanguageOperation;
    nouns: LanguageOperation;
    adjectives?: LanguageOperation;
    conjunctions?: LanguageOperation;
    prepositions?: LanguageOperation;
    adverbs?: LanguageOperation;
    pronouns?: LanguageOperation;
    determiners?: LanguageOperation;
    numerals?: LanguageOperation;
  };
}

export interface VerbForm {
  id: string;
  label: string;
  surface: string;
  features: Record<string, string>;
  status: string;
  ruleId: string;
  section?: string;
  requirement?: "mandatory" | "optional";
  source?: string;
  sourceTitle?: string;
  sourceLicense?: string;
  sourceLicenseUrl?: string;
  sourceAttribution?: string;
  variantOf?: string;
  components?: string[];
  note?: string;
}

export interface VerbBase {
  id: string;
  label: string;
  surface: string;
}

export interface LexemeMeaning {
  gloss: string;
  glossLanguage: "en";
  sourceTitle: string;
  sourceUrl: string;
  license: string;
  licenseUrl: string;
  attribution: string;
}

export interface VerbResult {
  language: string;
  partOfSpeech: "verb";
  lemma: string;
  paradigmClass: string;
  verbClass?: VerbClass;
  transitivity?: "transitive" | "intransitive" | "both" | "unknown";
  generatorVersion: string;
  bases?: VerbBase[];
  forms: VerbForm[];
  notes?: string[];
  englishMeanings?: LexemeMeaning[];
}

export interface NounForm {
  id: string;
  surface: string;
  type: string;
  status: string;
  features: Record<string, string>;
  label?: string;
  ruleId?: string;
  source?: string;
  particle?: string;
  function?: string;
}

export interface NounResult {
  language: string;
  partOfSpeech: "noun";
  lemma: string;
  generatorVersion: string;
  declension: {
    pattern: string;
    note: string;
  };
  forms: NounForm[];
  englishMeanings?: LexemeMeaning[];
  validationNote?: string;
}

export interface AdjectiveForm {
  id: string;
  label: string;
  surface: string;
  features: Record<string, string>;
  status: string;
  ruleId: string;
  source?: string;
}

export interface AdjectiveResult {
  language: string;
  partOfSpeech: "adjective";
  lemma: string;
  paradigmClass: string;
  generatorVersion: string;
  forms: AdjectiveForm[];
  notes?: string[];
  englishMeanings?: LexemeMeaning[];
}

export interface ConjunctionResult {
  language: string;
  partOfSpeech: "conjunction";
  lemma: string;
  paradigmClass: string;
  generatorVersion: string;
  forms: AdjectiveForm[];
  englishMeanings?: LexemeMeaning[];
}

export interface PrepositionResult {
  language: string;
  partOfSpeech: "preposition" | "particle";
  lemma: string;
  paradigmClass: string;
  generatorVersion: string;
  forms: AdjectiveForm[];
  notes?: string[];
  englishMeanings?: LexemeMeaning[];
}

export interface AdverbResult {
  language: string;
  partOfSpeech: "adverb";
  lemma: string;
  paradigmClass: string;
  generatorVersion: string;
  forms: AdjectiveForm[];
  englishMeanings?: LexemeMeaning[];
}

export interface PronounResult {
  language: string;
  partOfSpeech: "pronoun";
  lemma: string;
  paradigmClass: string;
  generatorVersion: string;
  forms: AdjectiveForm[];
  englishMeanings?: LexemeMeaning[];
}

export interface DeterminerResult {
  language: string;
  partOfSpeech: "determiner";
  lemma: string;
  paradigmClass: string;
  generatorVersion: string;
  forms: AdjectiveForm[];
  englishMeanings?: LexemeMeaning[];
}

export interface NumeralResult {
  language: string;
  partOfSpeech: "numeral";
  lemma: string;
  paradigmClass: string;
  generatorVersion: string;
  forms: AdjectiveForm[];
  englishMeanings?: LexemeMeaning[];
}

// ── Membership ───────────────────────────────────────────────────────────

export interface MemberInfo {
  id: number;
  email: string;
  createdAt: string;
}

export interface AuthResponse {
  memberId: number;
  email: string;
  token: string;
}

export interface ApiError {
  error: {
    code: string;
    message: string;
  };
  requestId?: string;
}

// ── Sentence analysis ────────────────────────────────────────────────────

export interface SentenceToken {
  index: number;
  surface: string;
  pos: string;
  lemma: string;
  confidence: "high" | "inferred";
}

export interface SentencePhrase {
  type: string;
  start: number;
  end: number;
  text: string;
}

export interface SentenceResult {
  language: string;
  partOfSpeech: "sentence";
  sentence: string;
  generatorVersion: string;
  tokenCount: number;
  tokens: SentenceToken[];
  phrases: SentencePhrase[];
}
