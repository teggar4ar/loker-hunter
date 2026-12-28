<?php

namespace App\Settings;

use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use LogicException;

/**
 * @phpstan-import-type SettingDefinition from SettingDefinitions
 */
class SettingsValidator
{
    /**
     * @param  array<array-key, mixed>  $input
     * @param  array<string, int|string>  $currentOverrides
     * @return array<string, int|string>
     *
     * @throws ValidationException
     */
    public static function validateSection(string $section, array $input, array $currentOverrides = []): array
    {
        $result = self::inspect($section, $input, $currentOverrides);

        if ($result['errors'] !== []) {
            throw ValidationException::withMessages($result['errors']);
        }

        return $result['normalized'];
    }

    /**
     * @param  array<array-key, mixed>  $input
     * @param  array<string, int|string>  $currentOverrides
     * @return array<string, string>
     */
    public static function errors(string $section, array $input, array $currentOverrides = []): array
    {
        return self::inspect($section, $input, $currentOverrides)['errors'];
    }

    /**
     * @param  array<string, int|string>  $effective
     *
     * @throws ValidationException
     */
    public static function validateValues(array $effective): void
    {
        $errors = self::validateRelations($effective);

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * @param  array<array-key, mixed>  $input
     * @param  array<string, int|string>  $currentOverrides
     * @return array{normalized: array<string, int|string>, errors: array<string, string>}
     */
    private static function inspect(string $section, array $input, array $currentOverrides): array
    {
        if (! array_key_exists($section, SettingDefinitions::sections())) {
            throw new InvalidArgumentException("Bagian pengaturan tidak dikenal: {$section}.");
        }

        $errors = [];
        $normalized = [];

        foreach ($input as $key => $raw) {
            $keyString = (string) $key;
            $definition = is_string($key) ? SettingDefinitions::findInSection($key, $section) : null;

            if ($definition === null) {
                $errors[$keyString] = 'Kunci pengaturan tidak dikenal.';

                continue;
            }

            $result = self::normalize($definition, $raw);

            if (! $result['ok']) {
                $errors[$keyString] = $result['message'];

                continue;
            }

            $normalized[$key] = $result['value'];
        }

        if ($errors !== []) {
            return ['normalized' => [], 'errors' => $errors];
        }

        $effective = SettingDefinitions::defaults();

        foreach ($currentOverrides as $key => $value) {
            if (array_key_exists($key, $effective)) {
                $effective[$key] = $value;
            }
        }

        foreach ($normalized as $key => $value) {
            $effective[$key] = $value;
        }

        return ['normalized' => $normalized, 'errors' => self::validateRelations($effective)];
    }

    /**
     * @param  array<string, int|string>  $effective
     * @return array<string, string>
     */
    private static function validateRelations(array $effective): array
    {
        $errors = [];
        $messages = [
            SettingDefinitions::KEY_BUDGET_TARGET_USD => 'Target biaya bulanan tidak boleh melebihi cap biaya bulanan.',
            SettingDefinitions::KEY_BUDGET_CAP_USD => 'Cap biaya bulanan tidak boleh lebih kecil dari target biaya bulanan.',
            SettingDefinitions::KEY_BUDGET_WARNING_PCT => 'Ambang peringatan biaya harus kurang dari 100.',
        ];

        foreach (SettingDefinitions::relations() as $relation) {
            $left = $effective[$relation['left']] ?? null;
            $right = is_string($relation['right'])
                ? ($effective[$relation['right']] ?? null)
                : $relation['right'];

            if ($left === null || $right === null) {
                continue;
            }

            $comparison = self::compare($left, $right);
            $violated = $relation['type'] === SettingDefinitions::RELATION_LTE
                ? $comparison > 0
                : $comparison >= 0;

            if (! $violated) {
                continue;
            }

            $errorKeys = [$relation['left']];

            if (is_string($relation['right'])) {
                $errorKeys[] = $relation['right'];
            }

            foreach ($errorKeys as $errorKey) {
                $errors[$errorKey] ??= $messages[$errorKey] ?? 'Nilai pengaturan tidak memenuhi aturan relasi.';
            }
        }

        return $errors;
    }

    /**
     * @param  SettingDefinition  $definition
     * @return array{ok: true, value: int|string}|array{ok: false, message: string}
     */
    private static function normalize(array $definition, mixed $raw): array
    {
        if ($definition['type'] === SettingDefinitions::TYPE_INTEGER) {
            $value = self::normalizeInteger($raw);

            if ($value === null) {
                return ['ok' => false, 'message' => 'Harus berupa bilangan bulat.'];
            }

            $min = $definition['min'];
            $max = $definition['max'];

            if (! is_int($min) || ! is_int($max)) {
                throw new LogicException("Rentang {$definition['key']} harus berupa integer.");
            }

            if ($value < $min || $value > $max) {
                return ['ok' => false, 'message' => "Harus antara {$min} dan {$max}."];
            }

            return ['ok' => true, 'value' => $value];
        }

        $cents = self::normalizeDecimalCents($raw);

        if ($cents === null) {
            return ['ok' => false, 'message' => 'Harus berupa angka desimal dengan maksimal 2 angka di belakang koma.'];
        }

        $min = $definition['min'];
        $max = $definition['max'];

        if (! is_string($min) || ! is_string($max)) {
            throw new LogicException("Rentang {$definition['key']} harus berupa desimal string.");
        }

        if ($cents < self::toCents($min) || $cents > self::toCents($max)) {
            return ['ok' => false, 'message' => "Harus antara {$min} dan {$max}."];
        }

        return [
            'ok' => true,
            'value' => sprintf('%d.%02d', intdiv($cents, 100), $cents % 100),
        ];
    }

    private static function normalizeInteger(mixed $raw): ?int
    {
        if (is_int($raw)) {
            return $raw;
        }

        if (is_string($raw) && preg_match('/^[+-]?\d+$/D', $raw) === 1) {
            return (int) $raw;
        }

        return null;
    }

    private static function normalizeDecimalCents(mixed $raw): ?int
    {
        if (is_int($raw)) {
            $raw = (string) $raw;
        }

        if (! is_string($raw) || preg_match('/^\d+(?:\.\d{1,2})?$/D', $raw) !== 1) {
            return null;
        }

        $parts = explode('.', $raw, 2);
        $whole = ltrim($parts[0], '0');
        $whole = $whole === '' ? '0' : $whole;

        if (strlen($whole) > 15) {
            return PHP_INT_MAX;
        }

        $fraction = str_pad($parts[1] ?? '', 2, '0');

        return ((int) $whole) * 100 + (int) $fraction;
    }

    private static function toCents(string $value): int
    {
        $cents = self::normalizeDecimalCents($value);

        if ($cents === null) {
            throw new LogicException("Nilai desimal tidak valid: {$value}.");
        }

        return $cents;
    }

    private static function compare(int|string $left, int|string $right): int
    {
        if (is_int($left) && is_int($right)) {
            return $left <=> $right;
        }

        if (is_string($left) && is_string($right)) {
            return self::toCents($left) <=> self::toCents($right);
        }

        throw new LogicException('Tipe nilai relasi tidak cocok.');
    }
}
