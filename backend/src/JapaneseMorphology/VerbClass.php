<?php
declare(strict_types=1);

namespace LinguaeOmnibus\JapaneseMorphology;

enum VerbClass: string
{
    case Godan = 'godan';
    case Ichidan = 'ichidan';
    case Suru = 'suru';
    case Kuru = 'kuru';
}
