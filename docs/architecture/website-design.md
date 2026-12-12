# LinguaeOmnibus website design paradigm

The interface should feel like a multilingual scholarly dictionary and grammar,
not a software dashboard. Japanese is the first language module, while the
shared page structure can later accommodate the European-language grammars.

## Page hierarchy and reading flow

```mermaid
flowchart TB
    subgraph Shell["Scholarly reference shell"]
        Masthead["LinguaeOmnibus masthead<br/>Serif title · restrained editorial identity"]
        Navigation["Conventional navigation<br/>Dictionary · Grammar · Sources"]
        Language["Language selector<br/>Japanese first · later language modules"]
        Search["Prominent lookup<br/>Lemma · kanji/kana · reading · inflected form"]
        Masthead --> Navigation
        Navigation --> Language
        Language --> Search
    end

    Search --> Results["Compact result list<br/>Keep homographs and analyses distinct"]
    Results --> Entry["Lexeme reference page"]

    subgraph EntryPage["Lexeme page: editorial hierarchy"]
        Entry --> Headword["Headword<br/>Reading · script · transliteration · pronunciation"]
        Headword --> Senses["Senses and usage<br/>Gloss language · register · examples · citations"]
        Senses --> Grammar["Grammar profile<br/>POS · lexical features · source provenance"]
        Grammar --> Morphology["Morphology section"]
        Morphology --> VerbTable["Verb forms<br/>Bases · auxiliaries · constructions · rule provenance"]
        Morphology --> NounView["Noun behavior<br/>Invariant lemma · particles as separate elements"]
        VerbTable --> Status["Form status<br/>Attested · generated · inferred · unavailable · disputed"]
    end

    Navigation --> GrammarIndex["Language grammar index"]
    Navigation --> Sources["Sources and licenses"]
    Sources --> Dataset["Dataset record<br/>Release · license · attribution · import history"]

    classDef paper fill:#fbf8f0,stroke:#9b927f,color:#24231f,stroke-width:1px
    classDef ink fill:#25364a,stroke:#25364a,color:#fffaf0,stroke-width:1px
    classDef accent fill:#6d2839,stroke:#6d2839,color:#fffaf0,stroke-width:1px
    class Masthead,Navigation,Language,Search,Results,Headword,Senses,Grammar,Morphology,VerbTable,NounView,Status,GrammarIndex,Sources,Dataset paper
    class Entry accent
```

## Request and responsibility boundary

The browser handles interaction and presentation only. Lexical classification,
conjugation rules, noun/particle behavior, and provenance belong to backend
services. Dictionary persistence and source-backed attestations are future
work; this diagram does not imply they are implemented yet.

```mermaid
flowchart LR
    Visitor["Reader"]
    Form["Typed lookup controls<br/>Verb class · noun particles"]
    Renderer["TypeScript renderer<br/>Labels · tables · status · components"]
    Api["Versioned JSON API"]
    VerbService["PHP Japanese verb service<br/>Conjugation · construction rules"]
    NounService["PHP Japanese noun service<br/>Invariant noun · particle constructions"]
    FutureStore["Future lexical/source store<br/>Attestations · citations · licenses"]

    Visitor --> Form
    Form -->|"lemma + explicit class or particles"| Api
    Api --> VerbService
    Api --> NounService
    VerbService -->|"forms + features + rule IDs"| Api
    NounService -->|"noun behavior + constructions"| Api
    Api -->|"validated JSON response"| Renderer
    Renderer --> Visitor
    VerbService -. "future source-backed validation" .-> FutureStore
    NounService -. "future lexical metadata" .-> FutureStore

    classDef paper fill:#fbf8f0,stroke:#9b927f,color:#24231f,stroke-width:1px
    classDef ink fill:#25364a,stroke:#25364a,color:#fffaf0,stroke-width:1px
    classDef accent fill:#6d2839,stroke:#6d2839,color:#fffaf0,stroke-width:1px
    class Visitor,Form,Renderer,FutureStore paper
    class Api ink
    class VerbService,NounService accent
```

## Visual and interaction principles

- Use warm paper backgrounds, ink-like text, muted navy structure, and restrained
  burgundy accents. Keep contrast accessible.
- Set major headings, headwords, and long explanations in a legible serif;
  reserve sans-serif typography for controls and compact metadata.
- Prefer aligned columns, thin rules, whitespace, and clearly titled sections to
  oversized cards or dashboard grids.
- Preserve original Japanese labels alongside concise English glosses.
- Keep paradigms responsive with horizontal scrolling when needed; give tables
  semantic row and column headers and keyboard-accessible controls.
- Show all plausible analyses for an ambiguous spelling, and make the form's
  status and source/rule provenance visible rather than implied.
