<?php
declare(strict_types=1);

namespace LinguaeOmnibus\Language;

final class GeneratedForm
{
    /**
     * @param array<string, string> $features
     * @return array<string, mixed>
     */
    public static function verb(
        string $id,
        string $label,
        string $surface,
        array $features,
        string $ruleId,
        string $source,
        string $status = 'generated',
        ?array $components = null,
        ?string $section = null,
        ?string $requirement = null,
        ?string $variantOf = null,
        ?string $note = null
    ): array {
        $form = [
            'id' => $id,
            'label' => $label,
            'surface' => $surface,
            'features' => $features,
            'status' => $status,
            'ruleId' => $ruleId,
            'source' => $source,
        ];
        if ($components !== null) {
            $form['components'] = $components;
        }
        if ($section !== null) {
            $form['section'] = $section;
        }
        if ($requirement !== null) {
            $form['requirement'] = $requirement;
        }
        if ($variantOf !== null) {
            $form['variantOf'] = $variantOf;
        }
        if ($note !== null) {
            $form['note'] = $note;
        }

        return $form;
    }

    /**
     * @param array<string, string> $features
     * @return array<string, mixed>
     */
    public static function noun(
        string $id,
        string $label,
        string $surface,
        array $features,
        string $ruleId,
        string $source
    ): array {
        return [
            'id' => $id,
            'label' => $label,
            'surface' => $surface,
            'type' => 'inflection',
            'features' => $features,
            'status' => 'generated',
            'ruleId' => $ruleId,
            'source' => $source,
        ];
    }
}
