<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Settings\ConfigurationStatus;
use App\Settings\SettingDefinitions;
use App\Settings\SettingsSnapshot;
use App\Settings\SettingsStore;
use App\Settings\SettingsValidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class OperationalController extends Controller
{
    /**
     * Show the operational settings page.
     */
    public function edit(SettingsStore $store): Response
    {
        $overrides = $store->overrides();
        $snapshot = SettingsSnapshot::fromOverrides($overrides);

        return Inertia::render('settings/operational', [
            'values' => $snapshot->values,
            'overrides' => $overrides,
            'definitions' => $this->definitions(),
            'status' => ConfigurationStatus::resolve()->toArray(),
        ]);
    }

    /**
     * Update the operational settings section.
     */
    public function update(Request $request, SettingsStore $store): RedirectResponse
    {
        $validated = SettingsValidator::validateSection(
            SettingDefinitions::SECTION_OPERATIONAL,
            $request->except(['_token', '_method']),
            $store->overrides(),
        );

        $store->saveSection(SettingDefinitions::SECTION_OPERATIONAL, $validated);

        return redirect()->back()->with('status', 'Setelan operasional disimpan.');
    }

    /**
     * Reset one operational setting to its default value.
     */
    public function reset(SettingsStore $store, string $key): RedirectResponse
    {
        try {
            $store->resetKey(SettingDefinitions::SECTION_OPERATIONAL, $key);
        } catch (InvalidArgumentException) {
            abort(404, 'Kunci pengaturan tidak dikenal untuk bagian Operasional.');
        }

        return redirect()->back()->with('status', 'Setelan operasional direset.');
    }

    /**
     * @return list<array{
     *     key: string,
     *     label: string,
     *     unit: string,
     *     type: 'integer'|'decimal',
     *     default: int|string,
     *     min: int|string,
     *     max: int|string
     * }>
     */
    private function definitions(): array
    {
        $definitions = [];

        foreach (SettingDefinitions::definitions() as $definition) {
            if ($definition['section'] !== SettingDefinitions::SECTION_OPERATIONAL) {
                continue;
            }

            $definitions[] = [
                'key' => $definition['key'],
                'label' => $definition['label'],
                'unit' => $definition['unit'],
                'type' => $definition['type'],
                'default' => $definition['default'],
                'min' => $definition['min'],
                'max' => $definition['max'],
            ];
        }

        return $definitions;
    }
}
