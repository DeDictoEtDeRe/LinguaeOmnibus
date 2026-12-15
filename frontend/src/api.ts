import type {
  AdjectiveResult,
  AdverbResult,
  ApiError,
  AuthResponse,
  ConjunctionResult,
  DeterminerResult,
  LanguageInfo,
  LanguageInputField,
  LanguageInputOption,
  LanguageOperation,
  LexemeMeaning,
  MemberInfo,
  NumeralResult,
  NounForm,
  NounResult,
  PrepositionResult,
  PronounResult,
  SentenceResult,
  VerbBase,
  VerbForm,
  VerbResult,
} from "./types";

const isRecord = (value: unknown): value is Record<string, unknown> =>
  typeof value === "object" && value !== null && !Array.isArray(value);

const isStringRecord = (value: unknown): value is Record<string, string> =>
  isRecord(value) && Object.values(value).every((item) => typeof item === "string");

const isLanguageInputOption = (value: unknown): value is LanguageInputOption =>
  isRecord(value)
  && typeof value.value === "string"
  && typeof value.label === "string";

const isLanguageInputField = (value: unknown): value is LanguageInputField =>
  isRecord(value)
  && typeof value.name === "string"
  && typeof value.label === "string"
  && (value.type === "select" || value.type === "checkboxes" || value.type === "text")
  && typeof value.required === "boolean"
  && ((value.type === "select" || value.type === "checkboxes")
      ? Array.isArray(value.options) && value.options.every(isLanguageInputOption)
      : (value.options === undefined || Array.isArray(value.options)))
  && (value.description === undefined || typeof value.description === "string")
  && (value.placeholder === undefined || typeof value.placeholder === "string");

const isLanguageOperation = (value: unknown): value is LanguageOperation =>
  isRecord(value)
  && (value.status === "available" || value.status === "planned")
  && (value.coverage === "limited" || value.coverage === "broad")
  && (value.description === undefined || typeof value.description === "string")
  && Array.isArray(value.fields)
  && value.fields.every(isLanguageInputField);

const isLanguageInfo = (value: unknown): value is LanguageInfo =>
  isRecord(value)
  && typeof value.code === "string"
  && typeof value.name === "string"
  && typeof value.nativeName === "string"
  && typeof value.exampleLemma === "string"
  && (value.exampleNoun === undefined || typeof value.exampleNoun === "string")
  && Array.isArray(value.groups)
  && value.groups.length > 0
  && value.groups.every((group) => typeof group === "string")
  && Array.isArray(value.scripts)
  && value.scripts.every((script) => typeof script === "string")
  && (value.direction === "ltr" || value.direction === "rtl")
  && isRecord(value.morphology)
  && isLanguageOperation(value.morphology.verbs)
  && isLanguageOperation(value.morphology.nouns);

const isVerbForm = (value: unknown): value is VerbForm =>
  isRecord(value)
  && typeof value.id === "string"
  && typeof value.label === "string"
  && typeof value.surface === "string"
  && typeof value.status === "string"
  && typeof value.ruleId === "string"
  && isStringRecord(value.features)
  && (value.section === undefined || typeof value.section === "string")
  && (value.requirement === undefined || value.requirement === "mandatory" || value.requirement === "optional")
  && (value.source === undefined || typeof value.source === "string")
  && (value.sourceTitle === undefined || typeof value.sourceTitle === "string")
  && (value.sourceLicense === undefined || typeof value.sourceLicense === "string")
  && (value.sourceLicenseUrl === undefined || typeof value.sourceLicenseUrl === "string")
  && (value.sourceAttribution === undefined || typeof value.sourceAttribution === "string")
  && (value.variantOf === undefined || typeof value.variantOf === "string")
  && (value.components === undefined || (Array.isArray(value.components) && value.components.every((part) => typeof part === "string")))
  && (value.note === undefined || typeof value.note === "string");

const isVerbBase = (value: unknown): value is VerbBase =>
  isRecord(value)
  && typeof value.id === "string"
  && typeof value.label === "string"
  && typeof value.surface === "string";

const isLexemeMeaning = (value: unknown): value is LexemeMeaning =>
  isRecord(value)
  && typeof value.gloss === "string"
  && value.glossLanguage === "en"
  && typeof value.sourceTitle === "string"
  && typeof value.sourceUrl === "string"
  && typeof value.license === "string"
  && typeof value.licenseUrl === "string"
  && typeof value.attribution === "string";

const hasValidMeanings = (value: Record<string, unknown>): boolean =>
  value.englishMeanings === undefined
  || (Array.isArray(value.englishMeanings) && value.englishMeanings.every(isLexemeMeaning));

const isVerbResult = (value: unknown): value is VerbResult =>
  isRecord(value)
  && typeof value.language === "string"
  && value.partOfSpeech === "verb"
  && typeof value.lemma === "string"
  && typeof value.paradigmClass === "string"
  && (value.verbClass === undefined || ["godan", "ichidan", "suru", "kuru", "database", "weak-simple", "strong-simple"].includes(String(value.verbClass)))
  && (value.transitivity === undefined || ["transitive", "intransitive", "both", "unknown"].includes(String(value.transitivity)))
  && typeof value.generatorVersion === "string"
  && (value.bases === undefined || (Array.isArray(value.bases) && value.bases.every(isVerbBase)))
  && Array.isArray(value.forms)
  && hasValidMeanings(value)
  && (value.notes === undefined || (Array.isArray(value.notes) && value.notes.every((note) => typeof note === "string")))
  && value.forms.every(isVerbForm);

const isNounForm = (value: unknown): value is NounForm =>
  isRecord(value)
  && typeof value.id === "string"
  && typeof value.surface === "string"
  && typeof value.type === "string"
  && typeof value.status === "string"
  && isStringRecord(value.features)
  && (value.label === undefined || typeof value.label === "string")
  && (value.ruleId === undefined || typeof value.ruleId === "string")
  && (value.source === undefined || typeof value.source === "string")
  && (value.particle === undefined || typeof value.particle === "string")
  && (value.function === undefined || typeof value.function === "string");

const isAdjectiveForm = (value: unknown): value is AdjectiveResult["forms"][number] =>
  isRecord(value)
  && typeof value.id === "string"
  && typeof value.surface === "string"
  && isStringRecord(value.features);

const isAdjectiveResult = (value: unknown): value is AdjectiveResult =>
  isRecord(value)
  && typeof value.language === "string"
  && value.partOfSpeech === "adjective"
  && typeof value.lemma === "string"
  && typeof value.generatorVersion === "string"
  && Array.isArray(value.forms)
  && hasValidMeanings(value)
  && value.forms.every(isAdjectiveForm);

const isNounResult = (value: unknown): value is NounResult =>
  isRecord(value)
  && typeof value.language === "string"
  && value.partOfSpeech === "noun"
  && typeof value.lemma === "string"
  && typeof value.generatorVersion === "string"
  && isRecord(value.declension)
  && typeof value.declension.pattern === "string"
  && typeof value.declension.note === "string"
  && Array.isArray(value.forms)
  && hasValidMeanings(value)
  && value.forms.every(isNounForm);

const isGenericResult = (value: unknown, pos: string): boolean =>
  isRecord(value)
  && typeof value.language === "string"
  && (value.partOfSpeech as string) === pos
  && typeof value.lemma === "string"
  && typeof value.generatorVersion === "string"
  && Array.isArray(value.forms)
  && hasValidMeanings(value)
  && value.forms.every(isAdjectiveForm);

const isConjunctionResult = (value: unknown): value is ConjunctionResult => isGenericResult(value, "conjunction");
const isPrepositionResult = (value: unknown): value is PrepositionResult => isGenericResult(value, "preposition") || isGenericResult(value, "particle");
const isAdverbResult = (value: unknown): value is AdverbResult => isGenericResult(value, "adverb");
const isPronounResult = (value: unknown): value is PronounResult => isGenericResult(value, "pronoun");
const isDeterminerResult = (value: unknown): value is DeterminerResult => isGenericResult(value, "determiner");
const isNumeralResult = (value: unknown): value is NumeralResult => isGenericResult(value, "numeral");

// ── Membership / Auth ──────────────────────────────────────────────────

const isMemberInfo = (value: unknown): value is MemberInfo =>
  isRecord(value)
  && typeof value.id === "number"
  && typeof value.email === "string"
  && typeof value.createdAt === "string";

const isAuthResponse = (value: unknown): value is AuthResponse =>
  isRecord(value)
  && typeof value.memberId === "number"
  && typeof value.email === "string"
  && typeof value.token === "string";

// ── Sentence ─────────────────────────────────────────────────────────────

const isSentenceToken = (value: unknown): boolean =>
  isRecord(value)
  && typeof value.index === "number"
  && typeof value.surface === "string"
  && typeof value.pos === "string"
  && typeof value.lemma === "string";

const isSentencePhrase = (value: unknown): boolean =>
  isRecord(value)
  && typeof value.type === "string"
  && typeof value.start === "number"
  && typeof value.end === "number"
  && typeof value.text === "string";

const isSentenceResult = (value: unknown): value is SentenceResult =>
  isRecord(value)
  && typeof value.language === "string"
  && value.partOfSpeech === "sentence"
  && typeof value.sentence === "string"
  && typeof value.generatorVersion === "string"
  && typeof value.tokenCount === "number"
  && Array.isArray(value.tokens)
  && value.tokens.every(isSentenceToken)
  && Array.isArray(value.phrases)
  && value.phrases.every(isSentencePhrase);

// ── HTTP helpers ─────────────────────────────────────────────────────────

const isApiError = (value: unknown): value is ApiError =>
  isRecord(value)
  && isRecord(value.error)
  && typeof value.error.code === "string"
  && typeof value.error.message === "string";

const STORAGE_KEY = "linguaeomnibus.token";
export const getStoredToken = (): string | null => localStorage.getItem(STORAGE_KEY);
export const storeToken = (token: string): void => localStorage.setItem(STORAGE_KEY, token);
export const clearStoredToken = (): void => localStorage.removeItem(STORAGE_KEY);

const authHeaders = (token?: string): Record<string, string> => {
  const headers: Record<string, string> = { "Content-Type": "application/json" };
  const useToken = token ?? getStoredToken();
  if (useToken) headers["Authorization"] = `Bearer ${useToken}`;
  return headers;
};

const parsePayload = async (response: Response): Promise<unknown> => {
  const text = await response.text();
  try {
    return text ? JSON.parse(text) : null;
  } catch {
    return null;
  }
};

const postJson = async <T,>(
  path: string,
  body: unknown,
  isData: (value: unknown) => value is T,
  token?: string,
): Promise<T> => {
  const response = await fetch(path, {
    method: "POST",
    headers: authHeaders(token),
    body: JSON.stringify(body),
  });
  const payload: unknown = await parsePayload(response);

  if (!response.ok) {
    const error = isApiError(payload)
      ? (payload as ApiError).error.message
      : `Request failed (${response.status}).`;
    throw new Error(error);
  }

  if (!isRecord(payload) || !isData(payload.data)) {
    throw new Error("The server returned an invalid response.");
  }
  return (payload as { data: T }).data;
};

const getJson = async <T,>(
  path: string,
  isData: (value: unknown) => value is T,
  token?: string,
): Promise<T> => {
  const response = await fetch(path, {
    headers: token ? { Authorization: `Bearer ${token}` } : {},
  });
  const payload: unknown = await parsePayload(response);

  if (!response.ok) {
    const error = isApiError(payload)
      ? (payload as ApiError).error.message
      : `Request failed (${response.status}).`;
    throw new Error(error);
  }
  if (!isRecord(payload) || !isData(payload.data)) {
    throw new Error("The server returned an invalid response.");
  }
  return (payload as { data: T }).data;
};

// ── Language catalog ─────────────────────────────────────────────────────

const isLanguageList = (value: unknown): value is LanguageInfo[] =>
  Array.isArray(value) && value.every(isLanguageInfo);

export const getLanguages = (): Promise<LanguageInfo[]> =>
  getJson("/api/v1/languages", isLanguageList);

// ── Membership auth ──────────────────────────────────────────────────────

export const registerMember = (email: string, password: string): Promise<AuthResponse> =>
  postJson("/api/v1/auth/register", { email, password }, isAuthResponse);

export const loginMember = (email: string, password: string): Promise<AuthResponse> =>
  postJson("/api/v1/auth/login", { email, password }, isAuthResponse);

export const fetchCurrentMember = (token: string): Promise<MemberInfo> =>
  getJson("/api/v1/auth/me", isMemberInfo, token);

// ── Sentence analysis (member-only) ─────────────────────────────────────

export const analyzeSentence = (
  languageCode: string,
  sentence: string,
  token: string,
): Promise<SentenceResult> => {
  return postJson(
    `/api/v1/languages/${encodeURIComponent(languageCode)}/sentences/analyze`,
    { sentence },
    isSentenceResult,
    token,
  );
};

// ── Morphology endpoints ─────────────────────────────────────────────────

export const conjugateVerb = (
  languageCode: string,
  input: Record<string, string | string[]>,
): Promise<VerbResult> => {
  return postJson(
    `/api/v1/languages/${encodeURIComponent(languageCode)}/verbs/conjugate`,
    input,
    isVerbResult,
  );
};

export const inflectAdjective = (
  languageCode: string,
  input: Record<string, string | string[]>,
): Promise<AdjectiveResult> => {
  return postJson(
    `/api/v1/languages/${encodeURIComponent(languageCode)}/adjectives/inflect`,
    input,
    isAdjectiveResult,
  );
};

export const inflectConjunction = (
  languageCode: string,
  input: Record<string, string | string[]>,
): Promise<ConjunctionResult> => {
  return postJson(
    `/api/v1/languages/${encodeURIComponent(languageCode)}/conjunctions/inflect`,
    input,
    isConjunctionResult,
  );
};

export const inflectPreposition = (
  languageCode: string,
  input: Record<string, string | string[]>,
): Promise<PrepositionResult> => {
  return postJson(
    `/api/v1/languages/${encodeURIComponent(languageCode)}/prepositions/inflect`,
    input,
    isPrepositionResult,
  );
};

export const inflectAdverb = (
  languageCode: string,
  input: Record<string, string | string[]>,
): Promise<AdverbResult> => {
  return postJson(
    `/api/v1/languages/${encodeURIComponent(languageCode)}/adverbs/inflect`,
    input,
    isAdverbResult,
  );
};

export const inflectPronoun = (
  languageCode: string,
  input: Record<string, string | string[]>,
): Promise<PronounResult> => {
  return postJson(
    `/api/v1/languages/${encodeURIComponent(languageCode)}/pronouns/inflect`,
    input,
    isPronounResult,
  );
};

export const inflectDeterminer = (
  languageCode: string,
  input: Record<string, string | string[]>,
): Promise<DeterminerResult> => {
  return postJson(
    `/api/v1/languages/${encodeURIComponent(languageCode)}/determiners/inflect`,
    input,
    isDeterminerResult,
  );
};

export const inflectNumeral = (
  languageCode: string,
  input: Record<string, string | string[]>,
): Promise<NumeralResult> => {
  return postJson(
    `/api/v1/languages/${encodeURIComponent(languageCode)}/numerals/inflect`,
    input,
    isNumeralResult,
  );
};

export const describeNoun = (
  languageCode: string,
  input: Record<string, string | string[]>,
): Promise<NounResult> => {
  return postJson(
    `/api/v1/languages/${encodeURIComponent(languageCode)}/nouns/inflect`,
    input,
    isNounResult,
  );
};
