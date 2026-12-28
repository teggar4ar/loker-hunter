<?php

namespace App\Settings;

use InvalidArgumentException;
use JsonSerializable;

final readonly class SettingsSnapshot implements JsonSerializable
{
    public const RULES_VERSION = '1';

    /**
     * @param  array<string, int|string>  $values
     */
    private function __construct(
        public array $values,
        public string $snapshotHash,
        public string $rulesHash,
    ) {}

    /**
     * @param  array<string, int|string>  $overrides
     */
    public static function fromOverrides(array $overrides = []): self
    {
        $values = SettingDefinitions::defaults();

        foreach ($overrides as $key => $value) {
            if (! array_key_exists($key, $values)) {
                throw new InvalidArgumentException("Kunci pengaturan tidak dikenal: {$key}.");
            }

            $values[$key] = $value;
        }

        ksort($values);

        return new self(
            $values,
            hash('sha256', self::canonicalJson($values)),
            self::rulesHash(),
        );
    }

    public static function rulesHash(): string
    {
        return hash('sha256', self::canonicalJson([
            'rules_version' => self::RULES_VERSION,
            's_values' => [],
        ]));
    }

    public function get(string $key): int|string
    {
        if (! array_key_exists($key, $this->values)) {
            throw new InvalidArgumentException("Kunci pengaturan tidak dikenal: {$key}.");
        }

        return $this->values[$key];
    }

    /**
     * @return array{values: array<string, int|string>, snapshot_hash: string, rules_hash: string}
     */
    public function toArray(): array
    {
        return [
            'values' => $this->values,
            'snapshot_hash' => $this->snapshotHash,
            'rules_hash' => $this->rulesHash,
        ];
    }

    /**
     * @return array{values: array<string, int|string>, snapshot_hash: string, rules_hash: string}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * @param  array<array-key, mixed>  $value
     */
    private static function canonicalJson(array $value): string
    {
        return json_encode(
            self::canonicalize($value),
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        );
    }

    /**
     * @param  array<array-key, mixed>  $value
     * @return array<array-key, mixed>
     */
    private static function canonicalize(array $value): array
    {
        if (array_is_list($value)) {
            $result = [];

            foreach ($value as $item) {
                $result[] = is_array($item) ? self::canonicalize($item) : $item;
            }

            return $result;
        }

        ksort($value);

        foreach ($value as $key => $item) {
            if (is_array($item)) {
                $value[$key] = self::canonicalize($item);
            }
        }

        return $value;
    }
}
