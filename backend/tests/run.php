<?php
declare(strict_types=1);

use LinguaeOmnibus\JapaneseMorphology\JapaneseNounMorphology;
use LinguaeOmnibus\JapaneseMorphology\JapaneseVerbConjugator;
use LinguaeOmnibus\JapaneseMorphology\VerbClass;
use LinguaeOmnibus\Language\EnglishMorphologyProvider;
use LinguaeOmnibus\Language\EnglishVerbRepository;
use LinguaeOmnibus\Language\FrenchMorphologyProvider;
use LinguaeOmnibus\Language\GermanMorphologyProvider;
use LinguaeOmnibus\Language\GermanNounRepository;
use LinguaeOmnibus\Language\GermanVerbRepository;
use LinguaeOmnibus\Language\LanguageRegistry;
use LinguaeOmnibus\Language\LexemeMeaningRepository;
use LinguaeOmnibus\Language\LatinMorphologyProvider;
use LinguaeOmnibus\Language\JapaneseMorphologyProvider;
use LinguaeOmnibus\Language\ConjunctionMorphologyProvider;
use LinguaeOmnibus\Language\PrepositionMorphologyProvider;
use LinguaeOmnibus\Language\AdverbMorphologyProvider;
use LinguaeOmnibus\Language\PronounMorphologyProvider;
use LinguaeOmnibus\Language\DeterminerMorphologyProvider;
use LinguaeOmnibus\Language\NumeralMorphologyProvider;

require dirname(__DIR__) . '/src/bootstrap.php';

$conjugator = new JapaneseVerbConjugator();
$nounMorphology = new JapaneseNounMorphology();
$languageRegistry = new LanguageRegistry();
$assertions = 0;

$assertSame = static function (mixed $expected, mixed $actual, string $message) use (&$assertions): void {
    $assertions++;
    if ($expected !== $actual) {
        throw new RuntimeException($message . ': expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
};

$form = static function (array $result, string $id): array {
    foreach ($result['forms'] as $candidate) {
        if ($candidate['id'] === $id) {
            return $candidate;
        }
    }
    throw new RuntimeException('Missing form: ' . $id);
};

$database = new PDO('sqlite::memory:');
$migrationFiles = glob(dirname(__DIR__) . '/migrations/*.sql');
if ($migrationFiles === false) {
    throw new RuntimeException('Database migration fixtures are unavailable.');
}
sort($migrationFiles);
foreach ($migrationFiles as $migrationFile) {
    $migrationSql = file_get_contents($migrationFile);
    if ($migrationSql === false) {
        throw new RuntimeException('Database migration fixture could not be read: ' . basename($migrationFile));
    }
    $database->exec($migrationSql);
}
$englishRepository = new EnglishVerbRepository($database);
$germanRepository = new GermanVerbRepository($database);
$meaningRepository = new LexemeMeaningRepository($database);

$assertSame(
    'write; compose',
    $meaningRepository->findByLemma('ja', '書く', 'verb')[0]['gloss'],
    'Japanese demo verb has an attributed English gloss'
);
$assertSame(
    'cat',
    $meaningRepository->findByLemma('ja', '猫', 'noun')[0]['gloss'],
    'Japanese noun has an attributed English gloss'
);
$assertSame(
    'I love; I like',
    $meaningRepository->findByLemma('la', 'amō', 'verb')[0]['gloss'],
    'Latin macron spelling resolves to the same lexical sense'
);
$assertSame(
    'https://en.wiktionary.org/wiki/amo#Latin',
    $meaningRepository->findByLemma('la', 'amo', 'verb')[0]['sourceUrl'],
    'Latin gloss exposes its verified source entry'
);
$assertSame(
    'go; travel',
    $meaningRepository->findByLemma('fr', 'aller', 'verb')[0]['gloss'],
    'French demo verb has an attributed English gloss'
);
$assertSame(
    'car; automobile',
    $meaningRepository->findByLemma('de', 'AUTO', 'noun')[0]['gloss'],
    'German noun lookup is case-insensitive'
);
$assertSame([], $meaningRepository->findByLemma('ja', '未知語', 'noun'), 'Unknown words have no fabricated gloss');

$assertSame('書かない', $form($conjugator->conjugate('書く', VerbClass::Godan), 'negative')['surface'], 'Godan a-row negative');
$assertSame('書かなかった', $form($conjugator->conjugate('書く', VerbClass::Godan), 'negative_past')['surface'], 'Negative past drops い');
$assertSame('書かなくて', $form($conjugator->conjugate('書く', VerbClass::Godan), 'negative_te')['surface'], 'Negative te-form drops い');
$assertSame('書かなければ', $form($conjugator->conjugate('書く', VerbClass::Godan), 'negative_conditional')['surface'], 'Negative conditional drops い');
$assertSame('書かないで', $form($conjugator->conjugate('書く', VerbClass::Godan), 'negative_de')['surface'], 'Negative conjunctive ないで');
$assertSame('書かなければならない', $form($conjugator->conjugate('書く', VerbClass::Godan), 'necessity_nakereba')['surface'], 'Obligation construction');
$assertSame('書かなくてもいい', $form($conjugator->conjugate('書く', VerbClass::Godan), 'negative_permission')['surface'], 'Negative permission construction');
$assertSame('書いたら', $form($conjugator->conjugate('書く', VerbClass::Godan), 'conditional_tara')['surface'], 'Past conditional たら');
$assertSame('書いている', $form($conjugator->conjugate('書く', VerbClass::Godan), 'aspect_te_iru')['surface'], 'ている aspect construction');
$assertSame(['書いて', 'いる'], $form($conjugator->conjugate('書く', VerbClass::Godan), 'aspect_te_iru')['components'], 'Construction components are preserved');
$assertSame('書こうと思う', $form($conjugator->conjugate('書く', VerbClass::Godan), 'volitional_intent')['surface'], 'Volitional intention construction');
$assertSame('買わない', $form($conjugator->conjugate('買う', VerbClass::Godan), 'negative')['surface'], 'Godan う negative');
$assertSame('買って', $form($conjugator->conjugate('買う', VerbClass::Godan), 'te')['surface'], 'Godan う te-form');
$assertSame('待って', $form($conjugator->conjugate('待つ', VerbClass::Godan), 'te')['surface'], 'Godan te-form つ row');
$assertSame('帰って', $form($conjugator->conjugate('帰る', VerbClass::Godan), 'te')['surface'], 'Godan る te-form');
$assertSame('死んで', $form($conjugator->conjugate('死ぬ', VerbClass::Godan), 'te')['surface'], 'Godan ぬ te-form');
$assertSame('遊んで', $form($conjugator->conjugate('遊ぶ', VerbClass::Godan), 'te')['surface'], 'Godan ぶ te-form');
$assertSame('飲んで', $form($conjugator->conjugate('飲む', VerbClass::Godan), 'te')['surface'], 'Godan んで te-form');
$assertSame('書いて', $form($conjugator->conjugate('書く', VerbClass::Godan), 'te')['surface'], 'Godan く te-form');
$assertSame('飲んだ', $form($conjugator->conjugate('飲む', VerbClass::Godan), 'past')['surface'], 'Godan past んだ row');
$assertSame('泳いで', $form($conjugator->conjugate('泳ぐ', VerbClass::Godan), 'te')['surface'], 'Godan te-form ぐ row');
$assertSame('話して', $form($conjugator->conjugate('話す', VerbClass::Godan), 'te')['surface'], 'Godan す te-form');
$assertSame('話した', $form($conjugator->conjugate('話す', VerbClass::Godan), 'past')['surface'], 'Godan past す row');
$assertSame('行って', $form($conjugator->conjugate('行く', VerbClass::Godan), 'te')['surface'], '行く te exception');
$assertSame('行った', $form($conjugator->conjugate('行く', VerbClass::Godan), 'past')['surface'], '行く past exception');
$assertSame('食べろ', $form($conjugator->conjugate('食べる', VerbClass::Ichidan), 'imperative')['surface'], 'Ichidan imperative');
$assertSame('食べよう', $form($conjugator->conjugate('食べる', VerbClass::Ichidan), 'volitional')['surface'], 'Ichidan volitional');
$assertSame('食べられる', $form($conjugator->conjugate('食べる', VerbClass::Ichidan), 'potential')['surface'], 'Ichidan potential');
$assertSame('食べられる', $form($conjugator->conjugate('食べる', VerbClass::Ichidan), 'passive')['surface'], 'Ichidan passive homograph');
$assertSame('お食べになる', $form($conjugator->conjugate('食べる', VerbClass::Ichidan), 'honorific_productive')['surface'], 'Productive honorific construction');
$assertSame('お食べする', $form($conjugator->conjugate('食べる', VerbClass::Ichidan), 'humble_productive')['surface'], 'Productive humble construction');
$assertSame('しなかった', $form($conjugator->conjugate('する', VerbClass::Suru), 'negative_past')['surface'], 'Suru negative past');
$assertSame('できる', $form($conjugator->conjugate('する', VerbClass::Suru), 'potential')['surface'], 'Suru potential');
$assertSame('勉強しない', $form($conjugator->conjugate('勉強する', VerbClass::Suru), 'negative')['surface'], 'Suru compound negative');
$assertSame('勉強して', $form($conjugator->conjugate('勉強する', VerbClass::Suru), 'te')['surface'], 'Suru compound te-form');
$assertSame('勉強なさる', $form($conjugator->conjugate('勉強する', VerbClass::Suru), 'honorific')['surface'], 'Suru compound honorific');
$assertSame('勉強いたす', $form($conjugator->conjugate('勉強する', VerbClass::Suru), 'humble')['surface'], 'Suru compound humble');
$assertSame('来て', $form($conjugator->conjugate('来る', VerbClass::Kuru), 'te')['surface'], 'Kuru te-form');
$assertSame('こよう', $form($conjugator->conjugate('くる', VerbClass::Kuru), 'volitional')['surface'], 'Kana kuru volitional');
$assertSame('いらっしゃる', $form($conjugator->conjugate('来る', VerbClass::Kuru), 'honorific')['surface'], 'Kuru honorific lexical form');
$assertSame('参る', $form($conjugator->conjugate('来る', VerbClass::Kuru), 'humble')['surface'], 'Kuru humble lexical form');
$assertSame('ない', $form($conjugator->conjugate('ある', VerbClass::Godan), 'negative')['surface'], 'Aru negative exception');
$assertSame('なかった', $form($conjugator->conjugate('ある', VerbClass::Godan), 'negative_past')['surface'], 'Aru negative past exception');

foreach ([
    $conjugator->conjugate('書く', VerbClass::Godan),
    $conjugator->conjugate('食べる', VerbClass::Ichidan),
    $conjugator->conjugate('勉強する', VerbClass::Suru),
    $conjugator->conjugate('来る', VerbClass::Kuru),
] as $verbResult) {
    $formIds = array_column($verbResult['forms'], 'id');
    $assertSame(count($formIds), count(array_unique($formIds)), 'Generated form IDs are unique');
}

$noun = $nounMorphology->describe('猫', ['は', 'が']);
$assertSame('猫', $noun['forms'][0]['surface'], 'Noun base form is unchanged');
$assertSame('猫は', $noun['forms'][1]['surface'], 'Topic particle is kept separate as a construction');
$assertSame('invariant', $noun['declension']['pattern'], 'Japanese noun declension model');
$assertSame(
    ['en', 'la', 'fr', 'de', 'ja'],
    array_column($languageRegistry->all(), 'code'),
    'Language catalog includes the initial language set'
);
$assertSame('available', $languageRegistry->find('ja')['morphology']['verbs']['status'], 'Japanese provider is available');
$assertSame('available', $languageRegistry->find('de')['morphology']['nouns']['status'], 'German noun provider is registered');
$assertSame('猫', $languageRegistry->find('ja')['exampleNoun'], 'Japanese noun mode has a meaningful demo lemma');
$assertSame('puella', $languageRegistry->find('la')['exampleNoun'], 'Latin noun mode has a meaningful demo lemma');
$assertSame('voix', $languageRegistry->find('fr')['exampleNoun'], 'French noun mode has a meaningful demo lemma');
$assertSame('Auto', $languageRegistry->find('de')['exampleNoun'], 'German noun mode has a meaningful demo lemma');
$assertSame(
    ['European Languages', 'Germanic Languages'],
    $languageRegistry->find('en')['groups'],
    'English is grouped under European Germanic languages'
);
$assertSame(
    ['European Languages', 'Germanic Languages'],
    $languageRegistry->find('de')['groups'],
    'German is grouped under European Germanic languages'
);
$assertSame(
    ['European Languages', 'Roman Languages'],
    $languageRegistry->find('la')['groups'],
    'Latin is grouped under European Roman languages'
);
$assertSame(
    ['European Languages', 'Roman Languages'],
    $languageRegistry->find('fr')['groups'],
    'French is grouped under European Roman languages'
);
$assertSame(
    ['Japanese–Ryukyuan Language'],
    $languageRegistry->find('ja')['groups'],
    'Japanese has its own language group'
);
$assertSame('limited', $languageRegistry->find('la')['morphology']['verbs']['coverage'], 'Partial coverage is explicit');
$assertSame(false, $languageRegistry->find('en')['morphology']['nouns']['fields'] === [], 'Language inputs are catalog-driven');
$assertSame('ja', $languageRegistry->find('JA')['code'], 'Language codes are case-insensitive');

$english = new EnglishMorphologyProvider($englishRepository);
$assertSame('studies', $form($english->conjugate([
    'lemma' => 'study',
    'verbClass' => 'regular',
    'spellingPattern' => 'standard',
    'transitivity' => 'unknown',
]), 'present_3sg')['surface'], 'English consonant-y present spelling');
$assertSame('stopped', $form($english->conjugate([
    'lemma' => 'stop',
    'verbClass' => 'regular',
    'spellingPattern' => 'double-final-consonant',
    'transitivity' => 'unknown',
]), 'past_1sg')['surface'], 'English selected consonant-doubling pattern');
$assertSame('cities', $form($english->inflect([
    'lemma' => 'city',
    'pluralClass' => 'consonant-y',
]), 'plural')['surface'], 'English regular consonant-y plural');
$walkParadigm = $english->conjugate(['lemma' => 'walk', 'verbClass' => 'database']);
$assertSame(27, count($walkParadigm['forms']), 'English database lookup returns requested morphology and constructions');
$assertSame('I am walking', $form($walkParadigm, 'present_continuous')['surface'], 'English present continuous construction');
$assertSame(['I', 'have', 'been', 'walking'], $form($walkParadigm, 'present_perfect_continuous')['components'], 'English analytic components are preserved');
$assertSame('it is walked', $form($walkParadigm, 'passive_present')['surface'], 'English present passive requires transitivity');
$assertSame('attested', $form($walkParadigm, 'present_3sg')['status'], 'English lexicon principal part retains source status');
$assertSame('CC BY-SA 4.0', $form($walkParadigm, 'present_3sg')['sourceLicense'], 'English lexicon form retains license metadata');
$assertSame(
    ['Core Morphological Forms', 'Indicative - Present', 'Indicative - Past', 'Indicative - Future', 'Moods, Conditional & Passive'],
    array_values(array_unique(array_column($walkParadigm['forms'], 'section'))),
    'English output preserves the requested section hierarchy'
);
$writeParadigm = $english->conjugate(['lemma' => 'write', 'verbClass' => 'database']);
$assertSame('wrote', $form($writeParadigm, 'past_1sg')['surface'], 'English irregular past is queried from SQLite');
$assertSame('written', $form($writeParadigm, 'past_participle')['surface'], 'English irregular past participle is queried from SQLite');
$assertSame('it was written', $form($writeParadigm, 'passive_past')['surface'], 'English irregular passive uses the database past participle');
$beParadigm = $english->conjugate(['lemma' => 'be', 'verbClass' => 'database']);
$assertSame('if I were', $form($beParadigm, 'past_subjunctive')['surface'], 'English past subjunctive preserves the be exception');
$assertSame(false, in_array('passive_present', array_column($beParadigm['forms'], 'id'), true), 'English intransitive verb omits passive forms');
$assertSame(true, count($beParadigm['notes']) > 0, 'English omitted passive forms are explained');
try {
    $english->conjugate(['lemma' => 'invent', 'verbClass' => 'database']);
    throw new RuntimeException('Expected an unknown database verb to be rejected.');
} catch (InvalidArgumentException) {
    $assertions++;
}

$french = new FrenchMorphologyProvider();
$assertSame('parlons', $form($french->conjugate([
    'lemma' => 'parler',
    'verbClass' => 'regular-er',
    'auxiliary' => 'avoir',
]), 'present_1pl')['surface'], 'French regular -er first-person plural');
$assertSame('parlé', $form($french->conjugate([
    'lemma' => 'parler',
    'verbClass' => 'regular-er',
    'auxiliary' => 'avoir',
]), 'past_participle')['surface'], 'French regular -er past participle');
$parlerParadigm = $french->conjugate([
    'lemma' => 'parler',
    'verbClass' => 'regular-er',
    'auxiliary' => 'avoir',
]);
$assertSame('il parle', $form($parlerParadigm, 'indicatif_present')['surface'], 'French regular present TAM');
$assertSame('il a parlé', $form($parlerParadigm, 'indicatif_passe_compose')['surface'], 'French compound uses selected avoir auxiliary');
$assertSame('il parlera', $form($parlerParadigm, 'indicatif_futur_simple')['surface'], 'French regular future stem');
$assertSame('qu’il parle', $form($parlerParadigm, 'subjonctif_present')['surface'], 'French regular present subjunctive');
$assertSame('il vient de parler', $form($parlerParadigm, 'indicatif_passe_recent')['surface'], 'French recent past uses venir de');
$assertSame('il est en train de parler', $form($parlerParadigm, 'indicatif_present_progressif')['surface'], 'French progressive is rendered as a periphrasis');
$assertSame('generated', $form($parlerParadigm, 'indicatif_passe_compose')['status'], 'French compound construction is marked generated');
$assertSame(13, count(array_filter($parlerParadigm['forms'], static fn (array $candidate): bool => ($candidate['requirement'] ?? null) === 'mandatory')), 'French regular paradigm has 13 mandatory TAM forms');
$assertSame(12, count(array_filter($parlerParadigm['forms'], static fn (array $candidate): bool => ($candidate['requirement'] ?? null) === 'optional')), 'French regular paradigm marks literary and non-finite forms optional');
$finirParadigm = $french->conjugate([
    'lemma' => 'finir',
    'verbClass' => 'regular-ir',
    'auxiliary' => 'avoir',
]);
$assertSame('finissons', $form($finirParadigm, 'present_1pl')['surface'], 'French regular -ir first-person plural');
$assertSame('il finit', $form($finirParadigm, 'indicatif_present')['surface'], 'French regular -ir present TAM');
$assertSame('il finissait', $form($finirParadigm, 'indicatif_imparfait')['surface'], 'French regular -ir imperfect');
$assertSame('il finira', $form($finirParadigm, 'indicatif_futur_simple')['surface'], 'French regular -ir future');
$assertSame('qu’il finisse', $form($finirParadigm, 'subjonctif_present')['surface'], 'French regular -ir present subjunctive');
$assertSame('fini', $form($finirParadigm, 'past_participle')['surface'], 'French regular -ir past participle');
$assertSame('finissant', $form($finirParadigm, 'participe_present')['surface'], 'French regular -ir present participle');
$assertSame('https://www.lawlessfrench.com/verb-conjugations/regular-ir-verbs/', $form($finirParadigm, 'indicatif_present')['source'], 'French regular -ir source is exposed');
$vendreParadigm = $french->conjugate([
    'lemma' => 'vendre',
    'verbClass' => 'regular-re',
    'auxiliary' => 'avoir',
]);
$assertSame('vendons', $form($vendreParadigm, 'present_1pl')['surface'], 'French regular -re first-person plural');
$assertSame('il vend', $form($vendreParadigm, 'indicatif_present')['surface'], 'French regular -re present TAM');
$assertSame('il vendait', $form($vendreParadigm, 'indicatif_imparfait')['surface'], 'French regular -re imperfect');
$assertSame('il vendra', $form($vendreParadigm, 'indicatif_futur_simple')['surface'], 'French regular -re future');
$assertSame('qu’il vende', $form($vendreParadigm, 'subjonctif_present')['surface'], 'French regular -re present subjunctive');
$assertSame('vendu', $form($vendreParadigm, 'past_participle')['surface'], 'French regular -re past participle');
$assertSame('vendant', $form($vendreParadigm, 'participe_present')['surface'], 'French regular -re present participle');
$assertSame('https://www.lawlessfrench.com/verb-conjugations/regular-re-verbs/', $form($vendreParadigm, 'indicatif_present')['source'], 'French regular -re source is exposed');
$allerParadigm = $french->conjugate([
    'lemma' => 'aller',
    'verbClass' => 'irregular-aller',
]);
$assertSame('il va', $form($allerParadigm, 'indicatif_present')['surface'], 'French aller present');
$assertSame('il est allé', $form($allerParadigm, 'indicatif_passe_compose')['surface'], 'French aller compound selects être');
$assertSame('il allait', $form($allerParadigm, 'indicatif_imparfait')['surface'], 'French aller imperfect');
$assertSame('il alla', $form($allerParadigm, 'indicatif_passe_simple')['surface'], 'French literary passé simple');
$assertSame('il fut allé', $form($allerParadigm, 'indicatif_passe_anterieur')['surface'], 'French literary passé antérieur');
$assertSame('il ira', $form($allerParadigm, 'indicatif_futur_simple')['surface'], 'French irregular future');
$assertSame('il va aller', $form($allerParadigm, 'indicatif_futur_proche')['surface'], 'French aller near future construction');
$assertSame("il vient d'aller", $form($allerParadigm, 'indicatif_passe_recent')['surface'], 'French aller recent past with elision');
$assertSame("il est en train d'aller", $form($allerParadigm, 'indicatif_present_progressif')['surface'], 'French aller progressive with elision');
$assertSame('qu’il aille', $form($allerParadigm, 'subjonctif_present')['surface'], 'French irregular present subjunctive');
$assertSame('qu’il soit allé', $form($allerParadigm, 'subjonctif_passe')['surface'], 'French past subjunctive');
$assertSame('qu’il allât', $form($allerParadigm, 'subjonctif_imparfait')['surface'], 'French literary imperfect subjunctive');
$assertSame('qu’il fût allé', $form($allerParadigm, 'subjonctif_plus_que_parfait')['surface'], 'French literary pluperfect subjunctive');
$assertSame('il irait', $form($allerParadigm, 'conditionnel_present')['surface'], 'French conditional present');
$assertSame('il serait allé', $form($allerParadigm, 'conditionnel_passe_premiere_forme')['surface'], 'French conditional perfect');
$assertSame('il fût allé', $form($allerParadigm, 'conditionnel_passe_deuxieme_forme')['surface'], 'French literary conditional alias');
$assertSame('subjonctif_plus_que_parfait', $form($allerParadigm, 'conditionnel_passe_deuxieme_forme')['variantOf'], 'French optional conditional alias points to canonical subjunctive form');
$assertSame('Va !', $form($allerParadigm, 'imperatif_present')['surface'], 'French aller imperative');
$assertSame('Sois allé !', $form($allerParadigm, 'imperatif_passe')['surface'], 'French rare past imperative is supported for aller');
$assertSame('être allé', $form($allerParadigm, 'infinitif_passe')['surface'], 'French past infinitive components');
$assertSame('étant allé', $form($allerParadigm, 'participe_compose')['surface'], 'French perfect participle');
$assertSame('en allant', $form($allerParadigm, 'gerondif_present')['surface'], 'French gerund');
$assertSame(13, count(array_filter($allerParadigm['forms'], static fn (array $candidate): bool => ($candidate['requirement'] ?? null) === 'mandatory')), 'French aller paradigm has 13 mandatory TAM forms');
$assertSame(13, count(array_filter($allerParadigm['forms'], static fn (array $candidate): bool => ($candidate['requirement'] ?? null) === 'optional')), 'French aller includes optional literary, imperative, and non-finite rows');
$assertSame('https://www.lawlessfrench.com/verb-conjugations/aller/', $form($allerParadigm, 'indicatif_present')['source'], 'French aller source is exposed');
$assertSame('voix', $form($french->inflect([
    'lemma' => 'voix',
    'gender' => 'feminine',
]), 'plural')['surface'], 'French noun ending in x remains graphically unchanged in plural');
foreach (['manger'] as $unsupportedFrenchVerb) {
    try {
        $french->conjugate(['lemma' => $unsupportedFrenchVerb, 'verbClass' => 'regular-er', 'auxiliary' => 'avoir']);
        throw new RuntimeException('Expected unsupported French verb class to be rejected.');
    } catch (InvalidArgumentException) {
        $assertions++;
    }
}
foreach ([['venir', 'regular-ir'], ['mettre', 'regular-re']] as [$unsupportedFrenchVerb, $verbClass]) {
    try {
        $french->conjugate([
            'lemma' => $unsupportedFrenchVerb,
            'verbClass' => $verbClass,
            'auxiliary' => 'avoir',
        ]);
        throw new RuntimeException('Expected known irregular French verb to be rejected.');
    } catch (InvalidArgumentException) {
        $assertions++;
    }
}
try {
    $french->conjugate(['lemma' => 'parler', 'verbClass' => 'irregular-aller']);
    throw new RuntimeException('Expected the irregular French profile to reject non-aller lemmas.');
} catch (InvalidArgumentException) {
    $assertions++;
}

$germanNounRepository = new GermanNounRepository($database);
$german = new GermanMorphologyProvider($germanRepository, $germanNounRepository);
$assertSame('machst', $form($german->conjugate([
    'lemma' => 'machen',
    'verbClass' => 'weak-simple',
    'auxiliary' => 'haben',
]), 'present_2sg')['surface'], 'German weak second-person singular');
$assertSame('machte', $form($german->conjugate([
    'lemma' => 'machen',
    'verbClass' => 'weak-simple',
    'auxiliary' => 'haben',
]), 'preterite_1sg')['surface'], 'German weak preterite');
$assertSame('gemacht', $form($german->conjugate([
    'lemma' => 'machen',
    'verbClass' => 'weak-simple',
    'auxiliary' => 'haben',
]), 'past_participle')['surface'], 'German weak past participle');
$assertSame('arbeitete', $form($german->conjugate([
    'lemma' => 'arbeiten',
    'verbClass' => 'weak-simple',
    'auxiliary' => 'haben',
]), 'preterite_1sg')['surface'], 'German weak dental-stem preterite');
$assertSame('gearbeitet', $form($german->conjugate([
    'lemma' => 'arbeiten',
    'verbClass' => 'weak-simple',
    'auxiliary' => 'haben',
]), 'past_participle')['surface'], 'German weak dental-stem past participle');
$gehenParadigm = $german->conjugate(['lemma' => 'gehen', 'verbClass' => 'database']);
$assertSame('er geht', $form($gehenParadigm, 'indikativ_prasens')['surface'], 'German indicative present');
$assertSame('er ging', $form($gehenParadigm, 'indikativ_praeteritum')['surface'], 'German indicative preterite');
$assertSame('er ist gegangen', $form($gehenParadigm, 'indikativ_perfekt')['surface'], 'German perfect uses the lexeme auxiliary');
$assertSame('er war gegangen', $form($gehenParadigm, 'indikativ_plusquamperfekt')['surface'], 'German pluperfect');
$assertSame('er wird gegangen sein', $form($gehenParadigm, 'indikativ_futur_ii')['surface'], 'German future II keeps the auxiliary infinitive');
$assertSame('er gehe', $form($gehenParadigm, 'konjunktiv_i_prasens')['surface'], 'German Konjunktiv I present');
$assertSame('er sei gegangen', $form($gehenParadigm, 'konjunktiv_i_perfekt')['surface'], 'German Konjunktiv I perfect');
$assertSame('er ginge', $form($gehenParadigm, 'konjunktiv_ii_praeteritum')['surface'], 'German synthetic Konjunktiv II');
$assertSame('er wäre gegangen', $form($gehenParadigm, 'konjunktiv_ii_plusquamperfekt')['surface'], 'German Konjunktiv II perfect construction');
$assertSame('Geh!', $form($gehenParadigm, 'imperativ_prasens')['surface'], 'German imperative present');
$assertSame('Sei gegangen!', $form($gehenParadigm, 'imperativ_perfekt')['surface'], 'Optional German imperative perfect');
$mandatoryGermanForms = array_filter($gehenParadigm['forms'], static fn (array $candidate): bool => ($candidate['requirement'] ?? null) === 'mandatory');
$optionalGermanForms = array_filter($gehenParadigm['forms'], static fn (array $candidate): bool => ($candidate['requirement'] ?? null) === 'optional');
$assertSame(15, count($mandatoryGermanForms), 'German database paradigm contains exactly 15 mandatory TAM forms');
$assertSame(6, count($optionalGermanForms), 'German database paradigm contains six optional TAM slots when supported');
$assertSame('konjunktiv_i_perfekt', $form($gehenParadigm, 'konjunktiv_i_praeteritum')['variantOf'], 'German optional duplicate links to its canonical form');
$assertSame('CC BY-SA 4.0', $form($gehenParadigm, 'past_participle')['sourceLicense'], 'German lexeme provenance includes its license');
$weakParadigm = $german->conjugate([
    'lemma' => 'machen',
    'verbClass' => 'weak-simple',
    'auxiliary' => 'haben',
]);
$assertSame('er hat gemacht', $form($weakParadigm, 'indikativ_perfekt')['surface'], 'Generated weak perfect uses the selected auxiliary');
$assertSame(15, count(array_filter($weakParadigm['forms'], static fn (array $candidate): bool => ($candidate['requirement'] ?? null) === 'mandatory')), 'German weak paradigm contains 15 mandatory TAM forms');
$assertSame(5, count(array_filter($weakParadigm['forms'], static fn (array $candidate): bool => ($candidate['requirement'] ?? null) === 'optional')), 'Weak verbs omit unsupported optional imperative perfect');
$assertSame('generated', $form($weakParadigm, 'indikativ_perfekt')['status'], 'German periphrastic constructions are marked generated');
$germanNounParadigm = $german->inflect([
    'lemma' => 'Auto',
    'gender' => 'neuter',
    'pluralEnding' => 's',
]);
$assertSame('Auto', $germanNounParadigm['lemma'], 'German noun lemma is preserved');
$assertSame(16, count($germanNounParadigm['forms']), 'German noun paradigm contains 16 singular/plural article/case forms');
$assertSame('des Autos', $form($germanNounParadigm, 'singular_definite_genitive')['surface'], 'German definite singular genitive');
$assertSame('eines Autos', $form($germanNounParadigm, 'singular_indefinite_genitive')['surface'], 'German indefinite singular genitive');
$assertSame('dem Auto', $form($germanNounParadigm, 'singular_definite_dative')['surface'], 'German definite singular dative');
$assertSame('einem Auto', $form($germanNounParadigm, 'singular_indefinite_dative')['surface'], 'German indefinite singular dative');
$assertSame('der Autos', $form($germanNounParadigm, 'plural_definite_genitive')['surface'], 'German definite plural genitive');
$assertSame('Autos', $form($germanNounParadigm, 'plural_indefinite_nominative')['surface'], 'German indefinite plural uses no article');
$germanTischParadigm = $german->inflect([
    'lemma' => 'Tisch',
    'gender' => 'masculine',
    'pluralEnding' => 'e',
]);
$assertSame('des Tisches', $form($germanTischParadigm, 'singular_definite_genitive')['surface'], 'German arbitrary noun uses selected gender');
$assertSame('den Tischen', $form($germanTischParadigm, 'plural_definite_dative')['surface'], 'German arbitrary noun uses selected plural ending');
try {
    $german->conjugate(['lemma' => 'aufmachen', 'verbClass' => 'weak-simple', 'auxiliary' => 'haben']);
    throw new RuntimeException('Expected prefixed German verbs to be rejected.');
} catch (InvalidArgumentException) {
    $assertions++;
}

$latin = new LatinMorphologyProvider();
$latinParadigm = $latin->conjugate([
    'lemma' => 'amo',
    'conjugation' => 'first',
]);
$assertSame('amās', $form($latinParadigm, 'present_2sg')['surface'], 'Latin first-conjugation present active');
$assertSame('amābam', $form($latinParadigm, 'imperfect_1sg')['surface'], 'Latin first-conjugation imperfect active');
$assertSame('amābunt', $form($latinParadigm, 'future_3pl')['surface'], 'Latin first-conjugation future active');
$assertSame('amātur', $form($latinParadigm, 'indicative_present_passive_3sg')['surface'], 'Latin present passive');
$assertSame('amābātur', $form($latinParadigm, 'indicative_imperfect_passive_3sg')['surface'], 'Latin imperfect passive');
$assertSame('amābitur', $form($latinParadigm, 'indicative_future_passive_3sg')['surface'], 'Latin future passive');
$assertSame('amāvit', $form($latinParadigm, 'indicative_perfect_active_3sg')['surface'], 'Latin perfect active');
$assertSame('amātus (-a, -um) est', $form($latinParadigm, 'indicative_perfect_passive_3sg')['surface'], 'Latin perfect passive includes gender variants');
$assertSame('amāverat', $form($latinParadigm, 'indicative_pluperfect_active_3sg')['surface'], 'Latin pluperfect active');
$assertSame('amātus (-a, -um) erit', $form($latinParadigm, 'indicative_future_perfect_passive_3sg')['surface'], 'Latin future perfect passive');
$assertSame('amātus (-a, -um) fuerit', $form($latinParadigm, 'indicative_future_perfect_double_compound_3sg')['surface'], 'Latin optional resultative double compound');
$assertSame('amet', $form($latinParadigm, 'subjunctive_present_active_3sg')['surface'], 'Latin present active subjunctive');
$assertSame('amētur', $form($latinParadigm, 'subjunctive_present_passive_3sg')['surface'], 'Latin present passive subjunctive');
$assertSame('amāret', $form($latinParadigm, 'subjunctive_imperfect_active_3sg')['surface'], 'Latin imperfect active subjunctive');
$assertSame('amārētur', $form($latinParadigm, 'subjunctive_imperfect_passive_3sg')['surface'], 'Latin imperfect passive subjunctive');
$assertSame('amāverit', $form($latinParadigm, 'subjunctive_perfect_active_3sg')['surface'], 'Latin perfect active subjunctive');
$assertSame('amātus (-a, -um) sit', $form($latinParadigm, 'subjunctive_perfect_passive_3sg')['surface'], 'Latin perfect passive subjunctive');
$assertSame('amāvisset', $form($latinParadigm, 'subjunctive_pluperfect_active_3sg')['surface'], 'Latin pluperfect active subjunctive');
$assertSame('amātus (-a, -um) esset', $form($latinParadigm, 'subjunctive_pluperfect_passive_3sg')['surface'], 'Latin pluperfect passive subjunctive');
$assertSame('amā! (pl. amāte!)', $form($latinParadigm, 'imperative_present_active')['surface'], 'Latin present active imperative');
$assertSame('amāre! (pl. amāminī!)', $form($latinParadigm, 'imperative_present_passive')['surface'], 'Latin present passive imperative');
$assertSame('amātō! (pl. amātōte! / amantō!)', $form($latinParadigm, 'imperative_future_active')['surface'], 'Latin future active imperative');
$assertSame('amātor! (pl. amātōminī! / amantor!)', $form($latinParadigm, 'imperative_future_passive')['surface'], 'Latin future passive imperative');
$assertSame('amārī', $form($latinParadigm, 'present_passive_infinitive')['surface'], 'Latin present passive infinitive');
$assertSame('amāvisse', $form($latinParadigm, 'perfect_active_infinitive')['surface'], 'Latin perfect active infinitive');
$assertSame('amātum īrī', $form($latinParadigm, 'future_passive_infinitive')['surface'], 'Latin future passive infinitive');
$assertSame('amāns', $form($latinParadigm, 'present_active_participle')['surface'], 'Latin present active participle');
$assertSame('amandus (-a, -um)', $form($latinParadigm, 'future_passive_participle')['surface'], 'Latin gerundive');
$assertSame('amandī', $form($latinParadigm, 'gerund_genitive')['surface'], 'Latin genitive gerund');
$assertSame('amātū', $form($latinParadigm, 'supine_ablative')['surface'], 'Latin supine ablative');
$assertSame('amātūrus est', $form($latinParadigm, 'active_periphrastic_present_3sg')['surface'], 'Latin active periphrastic construction');
$assertSame('amandus est', $form($latinParadigm, 'passive_periphrastic_present_3sg')['surface'], 'Latin passive periphrastic construction');
$assertSame('amāssit', $form($latinParadigm, 'sigmatic_aorist_subjunctive_3sg')['surface'], 'Latin lexeme-specific sigmatic aorist');
$assertSame('amāssō', $form($latinParadigm, 'sigmatic_future_indicative_1sg')['surface'], 'Latin lexeme-specific sigmatic future');
$assertSame('attested', $form($latinParadigm, 'sigmatic_future_indicative_1sg')['status'], 'Latin archaic form retains source status');
$assertSame(true, str_contains($form($latinParadigm, 'indicative_present_passive_3sg')['note'], 'deponent'), 'Latin passive forms carry deponent guidance');
$assertSame('generated', $form($latinParadigm, 'indicative_perfect_passive_3sg')['status'], 'Latin compound passive is marked generated');
$assertSame(
    count(array_column($latinParadigm['forms'], 'id')),
    count(array_unique(array_column($latinParadigm['forms'], 'id'))),
    'Latin form IDs are unique'
);
$assertSame('puellae', $form($latin->inflect([
    'lemma' => 'puella',
    'declension' => 'first',
    'gender' => 'feminine',
]), 'genitive_singular')['surface'], 'Latin first-declension genitive singular');
$assertSame('puellis', $form($latin->inflect([
    'lemma' => 'puella',
    'declension' => 'first',
    'gender' => 'feminine',
]), 'dative_plural')['surface'], 'Latin first-declension dative plural');

try {
    $conjugator->conjugate('食べ', VerbClass::Godan);
    throw new RuntimeException('Expected invalid godan ending to be rejected.');
} catch (InvalidArgumentException) {
    $assertions++;
}

try {
    $nounMorphology->describe('猫', ['invalid']);
    throw new RuntimeException('Expected unsupported particle to be rejected.');
} catch (InvalidArgumentException) {
    $assertions++;
}

$germanAdjective = $german->inflectAdjective([
    'lemma' => 'alt',
    'articleType' => 'strong',
]);
$assertSame('alter', $form($germanAdjective, 'adj_strong_sg_masculine_nominative')['surface'], 'German strong adjective masculine nominative singular');
$assertSame('altes', $form($germanAdjective, 'adj_strong_sg_neuter_nominative')['surface'], 'German strong adjective neuter nominative singular');
$germanAdjWeak = $german->inflectAdjective([
    'lemma' => 'alt',
    'articleType' => 'weak',
]);
$assertSame('alt', $form($germanAdjWeak, 'adj_weak_sg_neuter_nominative')['surface'], 'German weak adjective neuter nominative singular has no ending after definite article');
$assertSame('alt', $form($germanAdjWeak, 'adj_weak_sg_masculine_nominative')['surface'], 'German weak adjective masculine nominative singular has no ending after definite article');
$assertSame('alten', $form($germanAdjWeak, 'adj_weak_sg_masculine_genitive')['surface'], 'German weak adjective masculine genitive singular ends in -en');

$germanAdjectiveMixed = $german->inflectAdjective([
    'lemma' => 'gut',
    'articleType' => 'mixed',
]);
$assertSame('besser', $form($germanAdjectiveMixed, 'comparative')['surface'], 'German comparative for gut');
$assertSame('am besten', $form($germanAdjectiveMixed, 'superlative')['surface'], 'German superlative for gut');
$enAdj = $english->inflectAdjective(['lemma' => 'good']);
$assertSame('better', $form($enAdj, 'comparative')['surface'], 'English comparative for good');
$assertSame('best', $form($enAdj, 'superlative')['surface'], 'English superlative for good');
$enAdjBad = $english->inflectAdjective(['lemma' => 'bad']);
$assertSame('worse', $form($enAdjBad, 'comparative')['surface'], 'English comparative for bad');
$assertSame('worst', $form($enAdjBad, 'superlative')['surface'], 'English superlative for bad');
$enAdjY = $english->inflectAdjective(['lemma' => 'happy']);
$assertSame('happier', $form($enAdjY, 'comparative')['surface'], 'English y-stem comparative');
$assertSame('happiest', $form($enAdjY, 'superlative')['surface'], 'English y-stem superlative');
$laAdj = $latin->inflectAdjective(['lemma' => 'bonus', 'adjectiveDeclension' => 'first_second']);
$assertSame('bonae', $form($laAdj, 'adj_first_second_singular_feminine_genitive')['surface'], 'Latin first_second feminine genitive singular');
$frAdj = $french->inflectAdjective(['lemma' => 'grand', 'adjectiveGender' => 'masculine']);
$assertSame('grande', $form($frAdj, 'feminine_sing')['surface'], 'French feminine singular from masculine stem');
$assertSame('grands', $form($frAdj, 'masculine_plur')['surface'], 'French masculine plural');
$jaProvider = new \LinguaeOmnibus\Language\JapaneseMorphologyProvider();
$jaAdj = $jaProvider->inflectAdjective(['lemma' => '大きい', 'adjectiveClass' => 'i-adjective']);
$assertSame('大きいです', $form($jaAdj, 'polite')['surface'], 'Japanese i-adjective polite form');

// ─── Conjunctions ───
$deConj = $german->inflectConjunction(['lemma' => 'weil', 'conjunctionType' => 'subordinating']);
$assertSame('weil', $form($deConj, 'base')['surface'], 'German subordinating conjunction weil');
$enConj = $english->inflectConjunction(['lemma' => 'because', 'conjunctionType' => 'subordinating']);
$assertSame('because', $form($enConj, 'base')['surface'], 'English subordinating conjunction because');
$laConj = $latin->inflectConjunction(['lemma' => 'et', 'conjunctionType' => 'coordinating']);
$assertSame('et', $form($laConj, 'base')['surface'], 'Latin coordinating conjunction et');
$frConj = $french->inflectConjunction(['lemma' => 'mais', 'conjunctionType' => 'coordinating']);
$assertSame('mais', $form($frConj, 'base')['surface'], 'French coordinating conjunction mais');
$jaConj = $jaProvider->inflectConjunction(['lemma' => 'と', 'conjunctionType' => 'coordinating']);
$assertSame('と', $form($jaConj, 'base')['surface'], 'Japanese coordinating conjunction と');

// ─── Prepositions ───
$dePrep = $german->inflectPreposition(['lemma' => 'mit', 'governsCase' => 'dative']);
$assertSame('mit', $form($dePrep, 'base')['surface'], 'German dative-governing preposition mit');
$enPrep = $english->inflectPreposition(['lemma' => 'in', 'prepositionType' => 'simple']);
$assertSame('in', $form($enPrep, 'base')['surface'], 'English simple preposition in');
$laPrep = $latin->inflectPreposition(['lemma' => 'de', 'governsCase' => 'ablative']);
$assertSame('de', $form($laPrep, 'base')['surface'], 'Latin ablative-governing preposition de');
$frPrep = $french->inflectPreposition(['lemma' => 'dans', 'prepositionType' => 'simple']);
$assertSame('dans', $form($frPrep, 'base')['surface'], 'French simple preposition dans');
$jaPrep = $jaProvider->inflectPreposition(['lemma' => 'は', 'particleType' => 'topic']);
$assertSame('は', $form($jaPrep, 'prt_topic')['surface'], 'Japanese topic particle は');

// ─── Adverbs ───
$deAdv = $german->inflectAdverb(['lemma' => 'schnell', 'adverbType' => 'manner']);
$assertSame('schnell', $form($deAdv, 'base')['surface'], 'German adverb schnell');
$assertSame('schneller', $form($deAdv, 'comparative')['surface'], 'German adverb comparative schneller');
$assertSame('am schnellsten', $form($deAdv, 'superlative')['surface'], 'German adverb superlative am schnellsten');
$enAdv = $english->inflectAdverb(['lemma' => 'quickly', 'adverbType' => 'manner']);
$assertSame('quickly', $form($enAdv, 'base')['surface'], 'English adverb quickly');
$laAdv = $latin->inflectAdverb(['lemma' => 'celeriter', 'adverbType' => 'manner']);
$assertSame('celeriter', $form($laAdv, 'base')['surface'], 'Latin adverb celeriter');
$frAdv = $french->inflectAdverb(['lemma' => 'vite', 'adverbType' => 'manner']);
$assertSame('vite', $form($frAdv, 'base')['surface'], 'French adverb vite');
$jaAdv = $jaProvider->inflectAdverb(['lemma' => '速く', 'adverbType' => 'manner']);
$assertSame('速く', $form($jaAdv, 'base')['surface'], 'Japanese adverb 速く');

// ─── Pronouns ───
$dePron = $german->inflectPronoun(['person' => 'first', 'gender' => 'masculine', 'pronounType' => 'personal']);
$assertSame('ich', $form($dePron, 'personal_nominative')['surface'], 'German first-person masculine nominative ich');
$assertSame('mich', $form($dePron, 'personal_accusative')['surface'], 'German first-person masculine accusative mich');
$enPron = $english->inflectPronoun(['person' => 'first', 'number' => 'plural', 'pronounType' => 'possessive']);
$assertSame('our / ours', $form($enPron, 'prn_possessive_first_plural')['surface'], 'English first-person plural possessive');
$laPron = $latin->inflectPronoun(['person' => 'first', 'pronounType' => 'personal']);
$assertSame('ego', $form($laPron, 'prn_personal_first_nominative')['surface'], 'Latin first-person nominative ego');
$frPron = $french->inflectPronoun(['person' => 'first', 'number' => 'singular', 'pronounType' => 'subject']);
$assertSame('je', $form($frPron, 'prn_subject_first_singular')['surface'], 'French first-person singular subject je');
$jaPron = $jaProvider->inflectPronoun(['person' => 'first', 'number' => 'singular', 'pronounType' => 'subject']);
$assertSame('私 / わたし', $form($jaPron, 'prn_subject_first_singular')['surface'], 'Japanese first-person singular subject');

// ─── Determiners ───
$deDet = $german->inflectDeterminer(['determinerType' => 'definite', 'gender' => 'masculine', 'number' => 'singular', 'case' => 'nominative']);
$assertSame('der', $form($deDet, 'det_definite_singular_nominative')['surface'], 'German definite masculine nominative der');
$deDetGen = $german->inflectDeterminer(['determinerType' => 'definite', 'gender' => 'feminine', 'number' => 'singular', 'case' => 'genitive']);
$assertSame('der', $form($deDetGen, 'det_definite_singular_genitive')['surface'], 'German definite feminine genitive der');
$enDet = $english->inflectDeterminer(['determinerType' => 'definite', 'number' => 'singular']);
$assertSame('the', $form($enDet, 'det_definite_singular')['surface'], 'English definite singular the');
$laDet = $latin->inflectDeterminer(['determinerType' => 'demonstrative', 'number' => 'singular', 'gender' => 'masculine']);
$assertSame('hic / ille / ipse', $form($laDet, 'det_demonstrative_singular_masculine')['surface'], 'Latin demonstrative masculine singular');
$frDet = $french->inflectDeterminer(['determinerType' => 'definite', 'gender' => 'feminine', 'number' => 'singular']);
$assertSame('la', $form($frDet, 'det_definite_feminine_singular')['surface'], 'French definite feminine singular la');
$jaDet = $jaProvider->inflectDeterminer(['determinerType' => 'demonstrative', 'number' => 'singular']);
$assertSame('これ / 那れ / あれ / これら', $form($jaDet, 'det_demonstrative_singular')['surface'], 'Japanese demonstrative singular');

// ─── Numerals ───
$deNum = $german->inflectNumeral(['value' => '1', 'numeralType' => 'ordinal']);
$assertSame('erster', $form($deNum, 'num_ordinal_1')['surface'], 'German ordinal 1 erster');
$enNum = $english->inflectNumeral(['value' => '3', 'numeralType' => 'cardinal']);
$assertSame('three', $form($enNum, 'num_cardinal_3')['surface'], 'English cardinal 3 three');
$laNum = $latin->inflectNumeral(['value' => '2', 'numeralType' => 'ordinal']);
$assertSame('secundus', $form($laNum, 'num_ordinal_2')['surface'], 'Latin ordinal 2 secundus');
$frNum = $french->inflectNumeral(['value' => '1', 'numeralType' => 'ordinal']);
$assertSame('premier', $form($frNum, 'num_ordinal_1')['surface'], 'French ordinal 1 premier');
$jaNum = $jaProvider->inflectNumeral(['value' => '1', 'numeralType' => 'cardinal']);
$assertSame('一', $form($jaNum, 'num_cardinal_1')['surface'], 'Japanese cardinal 1 一');

fwrite(STDOUT, 'OK (' . $assertions . " assertions)\n");
