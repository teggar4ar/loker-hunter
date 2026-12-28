<?php

namespace App\Settings;

use App\Models\Setting;
use App\Models\SettingVersion;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

class SettingsStore
{
    /**
     * @return array<string, int|string>
     */
    public function overrides(): array
    {
        $overrides = Setting::query()
            ->whereIn('key', SettingDefinitions::allKeys())
            ->get()
            ->mapWithKeys(fn (Setting $setting): array => [$setting->key => $setting->value])
            ->all();

        ksort($overrides);

        return $overrides;
    }

    /**
     * @return array<string, int|string>
     */
    public function values(): array
    {
        return $this->snapshot()->values;
    }

    public function snapshot(): SettingsSnapshot
    {
        return SettingsSnapshot::fromOverrides($this->overrides());
    }

    /**
     * @param  array<array-key, mixed>  $input
     */
    public function saveSection(string $section, array $input): SettingsSnapshot
    {
        $normalized = SettingsValidator::validateSection($section, $input, $this->overrides());

        return DB::transaction(function () use ($normalized): SettingsSnapshot {
            foreach ($normalized as $key => $value) {
                $definition = SettingDefinitions::find($key);

                if ($definition === null) {
                    throw new LogicException("Kunci pengaturan tidak dikenal: {$key}.");
                }

                if ($value === $definition['default']) {
                    Setting::query()->whereKey($key)->delete();

                    continue;
                }

                Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
            }

            return $this->writeVersion();
        });
    }

    public function resetKey(string $section, string $key): SettingsSnapshot
    {
        $definition = SettingDefinitions::find($key);

        if ($definition === null || $definition['section'] !== $section) {
            throw new InvalidArgumentException('Kunci pengaturan tidak dikenal untuk bagian ini.');
        }

        return DB::transaction(function () use ($key): SettingsSnapshot {
            Setting::query()->whereKey($key)->delete();

            return $this->writeVersion();
        });
    }

    private function writeVersion(): SettingsSnapshot
    {
        $snapshot = $this->snapshot();

        SettingVersion::query()->create([
            'snapshot' => $snapshot->values,
            'snapshot_hash' => $snapshot->snapshotHash,
            'rules_hash' => $snapshot->rulesHash,
        ]);

        return $snapshot;
    }
}
