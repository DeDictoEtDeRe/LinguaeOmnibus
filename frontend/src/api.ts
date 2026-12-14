import type {
  ApiError,
  LanguageInfo,
  LanguageInputField,
  LanguageInputOption,
  LanguageOperation,
  LexemeMeaning,
  NounForm,
  NounResult,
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
  && Array.isArray(value.options)
  && value.options.every(isLanguageInputOption)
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

const isApiError = (value: unknown): value is ApiError =>
  isRecord(value)
  && isRecord(value.error)
  && typeof value.error.code === "string"
  && typeof value.error.message === "string";

const postJson = async <T,>(
  path: string,
  body: unknown,
  isData: (value: unknown) => value is T,
): Promise<T> => {
  const response = await fetch(path, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(body),
  });
  const payload: unknown = await response.json();

  if (!response.ok) {
    throw new Error(isApiError(payload)
      ? payload.error.message
      : `Request failed (${response.status}).`);
  }

  if (!isRecord(payload) || !isData(payload.data)) {
    throw new Error("The server returned an invalid response.");
  }
  const envelope = payload as { data: T };
  return envelope.data;
};

const getJson = async <T,>(
  path: string,
  isData: (value: unknown) => value is T,
): Promise<T> => {
  const response = await fetch(path);
  const payload: unknown = await response.json();

  if (!response.ok) {
    throw new Error(isApiError(payload)
      ? payload.error.message
      : `Request failed (${response.status}).`);
  }
  if (!isRecord(payload) || !isData(payload.data)) {
    throw new Error("The server returned an invalid response.");
  }

  return payload.data;
};

const isLanguageList = (value: unknown): value is LanguageInfo[] =>
  Array.isArray(value) && value.every(isLanguageInfo);

export const getLanguages = (): Promise<LanguageInfo[]> =>
  getJson("/api/v1/languages", isLanguageList);

export const conjugateVerb = (
  languageCode: string,
  input: Record<string, string | string[]>,
): Promise<VerbResult> => {
  return postJson<VerbResult>(
    `/api/v1/languages/${encodeURIComponent(languageCode)}/verbs/conjugate`,
    input,
    isVerbResult,
  );
};

export const describeNoun = (
  languageCode: string,
  input: Record<string, string | string[]>,
): Promise<NounResult> => {
  return postJson<NounResult>(
    `/api/v1/languages/${encodeURIComponent(languageCode)}/nouns/inflect`,
    input,
    isNounResult,
  );
};
