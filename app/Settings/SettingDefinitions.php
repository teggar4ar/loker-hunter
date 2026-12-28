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

    public const TYPE_INTEGER = 'integer';

    public const TYPE_DECIMAL = 'decimal';

    public const RELATION_LTE = 'lte';

    public const RELATION_LT = 'lt';

    public const KEY_CRAWL_FREQUENCY_HOURS = 'operational.crawl_frequency_hours';

    public const KEY_AI_DAILY_CAP = 'operational.ai_daily_cap';

    public const KEY_BUDGET_TARGET_USD = 'operational.budget_target_usd';

    public const KEY_BUDGET_CAP_USD = 'operational.budget_cap_usd';

    public const KEY_BUDGET_WARNING_PCT = 'operational.budget_warning_pct';

    /**
     * @return array<string, SettingDefinition>
     */
    public static function definitions(): array
    {
        return [
            self::KEY_CRAWL_FREQUENCY_HOURS => [
                'key' => self::KEY_CRAWL_FREQUENCY_HOURS,
                'section' => self::SECTION_OPERATIONAL,
                'level' => 'M',
                'type' => self::TYPE_INTEGER,
                'default' => 6,
                'min' => 1,
                'max' => 24,
                'label' => 'Frekuensi cek crawl',
                'unit' => 'jam',
            ],
            self::KEY_AI_DAILY_CAP => [
                'key' => self::KEY_AI_DAILY_CAP,
                'section' => self::SECTION_OPERATIONAL,
                'level' => 'M',
                'type' => self::TYPE_INTEGER,
                'default' => 100,
                'min' => 1,
                'max' => 100,
                'label' => 'Kuota AI harian',
                'unit' => 'lowongan/hari',
            ],
            self::KEY_BUDGET_TARGET_USD => [
                'key' => self::KEY_BUDGET_TARGET_USD,
                'section' => self::SECTION_OPERATIONAL,
                'level' => 'M',
                'type' => self::TYPE_DECIMAL,
                'default' => '10.00',
                'min' => '0.01',
                'max' => '1000.00',
                'label' => 'Target biaya bulanan',
                'unit' => 'USD/bulan',
            ],
            self::KEY_BUDGET_CAP_USD => [
                'key' => self::KEY_BUDGET_CAP_USD,
                'section' => self::SECTION_OPERATIONAL,
                'level' => 'M',
                'type' => self::TYPE_DECIMAL,
                'default' => '15.00',
                'min' => '0.01',
                'max' => '1000.00',
                'label' => 'Cap biaya bulanan',
                'unit' => 'USD/bulan',
            ],
            self::KEY_BUDGET_WARNING_PCT => [
                'key' => self::KEY_BUDGET_WARNING_PCT,
                'section' => self::SECTION_OPERATIONAL,
                'level' => 'M',
                'type' => self::TYPE_INTEGER,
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

    /**
     * @param  array<string, int|string>  $overrides
     * @return array<string, int|string>
     */
    public static function effectiveValues(array $overrides = []): array
    {
        $values = self::defaults();

        foreach ($overrides as $key => $value) {
            if (! array_key_exists($key, $values)) {
                throw new InvalidArgumentException("Kunci pengaturan tidak dikenal: {$key}.");
            }

            $values[$key] = $value;
        }

        ksort($values);

        return $values;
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
     * @return SettingDefinition|null
     */
    public static function findInSection(string $key, string $section): ?array
    {
        $definition = self::find($key);

        if ($definition === null || $definition['section'] !== $section) {
            return null;
        }

        return $definition;
    }

    /**
     * @param  array<int, int|string>  $keys
     * @return list<int|string>
     */
    public static function unknownKeys(array $keys, ?string $section = null): array
    {
        $unknown = [];

        foreach ($keys as $key) {
            $known = is_string($key)
                && ($section === null ? self::has($key) : self::findInSection($key, $section) !== null);

            if (! $known) {
                $unknown[] = $key;
            }
        }

        return $unknown;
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
                'type' => self::RELATION_LTE,
                'left' => self::KEY_BUDGET_TARGET_USD,
                'right' => self::KEY_BUDGET_CAP_USD,
            ],
            [
                'type' => self::RELATION_LT,
                'left' => self::KEY_BUDGET_WARNING_PCT,
                'right' => 100,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function relationMessages(): array
    {
        return [
            self::KEY_BUDGET_TARGET_USD => 'Target biaya bulanan tidak boleh melebihi cap biaya bulanan.',
            self::KEY_BUDGET_CAP_USD => 'Cap biaya bulanan tidak boleh lebih kecil dari target biaya bulanan.',
            self::KEY_BUDGET_WARNING_PCT => 'Ambang peringatan biaya harus kurang dari 100.',
        ];
    }
}
