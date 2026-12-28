<?php

namespace App\Settings;

use InvalidArgumentException;

/**
 * @phpstan-type SettingDefinition array{
 *     key: string,
 *     section: string,
 *     level: 'M',
 *     type: 'integer'|'decimal',
 *     default: int|string,
 *     min: int|string,
 *     max: int|string,
 *     label: string,
 *     unit: string
 * }
 * @phpstan-type SettingRelation array{
 *     type: 'lte'|'lt',
 *     left: string,
 *     right: string|int
 * }
 */
final class SettingDefinitions
{
    public const SECTION_OPERATIONAL = 'operational';

    /**
     * @return array<string, SettingDefinition>
     */
    public static function definitions(): array
    {
        return [
            'operational.crawl_frequency_hours' => [
                'key' => 'operational.crawl_frequency_hours',
                'section' => self::SECTION_OPERATIONAL,
                'level' => 'M',
                'type' => 'integer',
                'default' => 6,
                'min' => 1,
                'max' => 24,
                'label' => 'Frekuensi cek crawl',
                'unit' => 'jam',
            ],
            'operational.ai_daily_cap' => [
                'key' => 'operational.ai_daily_cap',
                'section' => self::SECTION_OPERATIONAL,
                'level' => 'M',
                'type' => 'integer',
                'default' => 100,
                'min' => 1,
                'max' => 100,
                'label' => 'Kuota AI harian',
                'unit' => 'lowongan/hari',
            ],
            'operational.budget_target_usd' => [
                'key' => 'operational.budget_target_usd',
                'section' => self::SECTION_OPERATIONAL,
                'level' => 'M',
                'type' => 'decimal',
                'default' => '10.00',
                'min' => '0.01',
                'max' => '1000.00',
                'label' => 'Target biaya bulanan',
                'unit' => 'USD/bulan',
            ],
            'operational.budget_cap_usd' => [
                'key' => 'operational.budget_cap_usd',
                'section' => self::SECTION_OPERATIONAL,
                'level' => 'M',
                'type' => 'decimal',
                'default' => '15.00',
                'min' => '0.01',
                'max' => '1000.00',
                'label' => 'Cap biaya bulanan',
                'unit' => 'USD/bulan',
            ],
            'operational.budget_warning_pct' => [
                'key' => 'operational.budget_warning_pct',
                'section' => self::SECTION_OPERATIONAL,
                'level' => 'M',
                'type' => 'integer',
                'default' => 80,
                'min' => 1,
                'max' => 99,
                'label' => 'Ambang peringatan biaya',
                'unit' => '% dari cap',
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function allKeys(): array
    {
        return array_keys(self::definitions());
    }

    /**
     * @return array<string, int|string>
     */
    public static function defaults(): array
    {
        $defaults = [];

        foreach (self::definitions() as $key => $definition) {
            $defaults[$key] = $definition['default'];
        }

        return $defaults;
    }

    /**
     * @return list<string>
     */
    public static function keysForSection(string $section): array
    {
        $keys = [];

        foreach (self::definitions() as $key => $definition) {
            if ($definition['section'] === $section) {
                $keys[] = $key;
            }
        }

        return $keys;
    }

    public static function has(string $key): bool
    {
        return array_key_exists($key, self::definitions());
    }

    /**
     * @return SettingDefinition|null
     */
    public static function find(string $key): ?array
    {
        return self::definitions()[$key] ?? null;
    }

    /**
     * @param  array<int, int|string>  $keys
     * @return list<int|string>
     */
    public static function unknownKeys(array $keys, ?string $section = null): array
    {
        $definitions = self::definitions();

        return array_values(array_filter(
            $keys,
            function (int|string $key) use ($definitions, $section): bool {
                if (! is_string($key) || ! isset($definitions[$key])) {
                    return true;
                }

                return $section !== null && $definitions[$key]['section'] !== $section;
            },
        ));
    }

    /**
     * @return array<string, string>
     */
    public static function sections(): array
    {
        return [
            self::SECTION_OPERATIONAL => 'Operasional',
        ];
    }

    public static function sectionLabel(string $section): string
    {
        $label = self::sections()[$section] ?? null;

        if ($label === null) {
            throw new InvalidArgumentException("Bagian pengaturan tidak dikenal: {$section}.");
        }

        return $label;
    }

    /**
     * @return list<SettingRelation>
     */
    public static function relations(): array
    {
        return [
            [
                'type' => 'lte',
                'left' => 'operational.budget_target_usd',
                'right' => 'operational.budget_cap_usd',
            ],
            [
                'type' => 'lt',
                'left' => 'operational.budget_warning_pct',
                'right' => 100,
            ],
        ];
    }
}
