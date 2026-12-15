
<?php
require __DIR__ . '/src/bootstrap.php';
use LinguaeOmnibus\Language\GermanMorphologyProvider;
 = new GermanMorphologyProvider();
 = ->inflectAdjective(['lemma' => 'gut', 'article' => 'mixed']);
echo json_encode(, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
