import {
    createElement,
    type ComponentProps,
    type FormEvent,
    type ReactNode,
} from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import Operational, { keysToSync } from '@/pages/settings/operational';

const mocks = vi.hoisted(() => ({
    put: vi.fn(),
    delete: vi.fn(),
    visit: vi.fn(),
    setData: vi.fn(),
}));

type State = {
    errors: Record<string, string>;
    flashStatus: string | null;
    formData: Record<string, string>;
    submit: ((event: FormEvent<HTMLFormElement>) => void) | null;
};

const state = vi.hoisted((): State => ({
    errors: {},
    flashStatus: null,
    formData: {},
    submit: null,
}));

const buttonClicks = vi.hoisted(
    () => new Map<string, { disabled?: boolean; onClick?: () => void }>(),
);

vi.mock('@inertiajs/react', () => {
    return {
        Head: () => null,
        router: { delete: mocks.delete, visit: mocks.visit },
        usePage: () => ({
            props: {
                flash: { status: state.flashStatus },
                errors: state.errors,
            },
            url: '/settings/operational',
        }),
        useForm: (initial: Record<string, string>) => {
            state.formData = initial;

            return {
                data: initial,
                setData: mocks.setData,
                put: mocks.put,
                processing: false,
                recentlySuccessful: false,
            };
        },
    };
});

vi.mock('@mui/material', async (importOriginal) => {
    const actual = await importOriginal<typeof import('@mui/material')>();
    const { createElement: h } = await import('react');

    type BoxMockProps = {
        component?: string;
        onSubmit?: (event: FormEvent<HTMLFormElement>) => void;
        children?: ReactNode;
        [key: string]: unknown;
    };

    return {
        ...actual,
        Box: (props: BoxMockProps) => {
            if (props.component === 'form' && props.onSubmit) {
                state.submit = props.onSubmit;
            }

            return h(
                actual.Box,
                props as unknown as ComponentProps<typeof actual.Box>,
            );
        },
        Button: ({
            children,
            onClick,
            disabled,
            type,
            'data-test': testId,
        }: {
            children?: ReactNode;
            onClick?: () => void;
            disabled?: boolean;
            type?: 'button' | 'submit';
            'data-test'?: string;
        }) => {
            if (testId) {
                buttonClicks.set(testId, { disabled, onClick });
            }

            return h(
                'button',
                { 'data-test': testId, type, disabled, onClick },
                children,
            );
        },
    };
});

vi.mock('ziggy-js', () => ({
    route: (name: string, params?: { key?: string }): string => {
        if (name === 'settings.operational.reset') {
            return `/settings/operational/${params?.key ?? ''}`;
        }

        if (name === 'settings.operational.edit') {
            return '/settings/operational';
        }

        if (name === 'settings.operational.update') {
            return '/settings/operational';
        }

        return `/${name}`;
    },
}));

const definitions = [
    {
        key: 'operational.crawl_frequency_hours',
        label: 'Frekuensi cek crawl',
        unit: 'jam',
        type: 'integer' as const,
        default: 6,
        min: 1,
        max: 24,
    },
    {
        key: 'operational.ai_daily_cap',
        label: 'Kuota AI harian',
        unit: 'lowongan/hari',
        type: 'integer' as const,
        default: 100,
        min: 1,
        max: 100,
    },
    {
        key: 'operational.budget_target_usd',
        label: 'Target biaya bulanan',
        unit: 'USD/bulan',
        type: 'decimal' as const,
        default: '10.00',
        min: '0.01',
        max: '1000.00',
    },
    {
        key: 'operational.budget_cap_usd',
        label: 'Cap biaya bulanan',
        unit: 'USD/bulan',
        type: 'decimal' as const,
        default: '15.00',
        min: '0.01',
        max: '1000.00',
    },
    {
        key: 'operational.budget_warning_pct',
        label: 'Ambang peringatan biaya',
        unit: '% dari cap',
        type: 'integer' as const,
        default: 80,
        min: 1,
        max: 99,
    },
];

const defaultValues = {
    'operational.crawl_frequency_hours': 6,
    'operational.ai_daily_cap': 100,
    'operational.budget_target_usd': '10.00',
    'operational.budget_cap_usd': '15.00',
    'operational.budget_warning_pct': 80,
};

const defaultStatus = {
    banners: {
        sections: [
            {
                key: 'llm',
                label: 'LLM',
                message: 'Bagian LLM belum dikonfigurasi.',
            },
            {
                key: 'email',
                label: 'Email',
                message: 'Bagian email belum dikonfigurasi.',
            },
        ],
        profile_incomplete: true,
        profile_message: 'Profil belum lengkap.',
    },
};

function renderOperational(overrides: Record<string, number | string> = {}) {
    return renderToStaticMarkup(
        createElement(Operational, {
            values: defaultValues,
            overrides,
            definitions,
            status: defaultStatus,
        }),
    );
}

describe('Operational settings page', () => {
    beforeEach(() => {
        state.errors = {};
        state.flashStatus = null;
        state.formData = {};
        state.submit = null;
        mocks.put.mockClear();
        mocks.delete.mockClear();
        mocks.visit.mockClear();
        mocks.setData.mockClear();
        buttonClicks.clear();
    });

    it('renders five fields with labels, units, ranges, defaults, and banners without links', () => {
        const html = renderOperational();

        expect(html).toContain('Frekuensi cek crawl');
        expect(html).toContain('Kuota AI harian');
        expect(html).toContain('Target biaya bulanan');
        expect(html).toContain('Cap biaya bulanan');
        expect(html).toContain('Ambang peringatan biaya');
        expect(html).toContain('Satuan: jam · Rentang: 1–24 · Default: 6');
        expect(html).toContain('Bagian LLM belum dikonfigurasi.');
        expect(html).toContain('Bagian email belum dikonfigurasi.');
        expect(html).toContain('Profil belum lengkap.');
        expect(html).toContain('aria-label="Bagian pengaturan"');
        expect(html).toContain('Operasional');
        expect(html).not.toContain('<a ');
    });

    it('shows server validation errors per field', () => {
        state.errors = {
            'operational.ai_daily_cap': 'Harus antara 1 dan 100.',
            'operational.budget_target_usd':
                'Target biaya bulanan tidak boleh melebihi cap biaya bulanan.',
        };

        const html = renderOperational();

        expect(html).toContain('Harus antara 1 dan 100.');
        expect(html).toContain(
            'Target biaya bulanan tidak boleh melebihi cap biaya bulanan.',
        );
    });

    it('shows success flash status', () => {
        state.flashStatus = 'Setelan operasional disimpan.';

        expect(renderOperational()).toContain('Setelan operasional disimpan.');
    });

    it('submits all operational values with PUT', () => {
        renderOperational();

        expect(state.formData).toEqual({
            'operational.crawl_frequency_hours': '6',
            'operational.ai_daily_cap': '100',
            'operational.budget_target_usd': '10.00',
            'operational.budget_cap_usd': '15.00',
            'operational.budget_warning_pct': '80',
        });

        const preventDefault = vi.fn();
        state.submit?.({
            preventDefault,
        } as unknown as FormEvent<HTMLFormElement>);

        expect(preventDefault).toHaveBeenCalled();
        expect(mocks.put).toHaveBeenCalledWith(
            '/settings/operational',
            expect.objectContaining({ preserveScroll: true }),
        );
    });

    it('syncs only changed keys unless save just succeeded', () => {
        const next = {
            ...defaultValues,
            'operational.ai_daily_cap': 50,
        };

        expect(keysToSync(definitions, defaultValues, next, false)).toEqual([
            'operational.ai_daily_cap',
        ]);
        expect(keysToSync(definitions, defaultValues, next, true)).toEqual(
            definitions.map((definition) => definition.key),
        );
        expect(
            keysToSync(definitions, defaultValues, defaultValues, false),
        ).toEqual([]);
    });

    it('enables reset only when an override exists and deletes it by key', () => {
        renderOperational({
            'operational.ai_daily_cap': 50,
        });

        const overridden = buttonClicks.get('reset-operational.ai_daily_cap');
        const defaulted = buttonClicks.get(
            'reset-operational.crawl_frequency_hours',
        );

        expect(overridden?.disabled).toBe(false);
        expect(defaulted?.disabled).toBe(true);

        overridden?.onClick?.();

        expect(mocks.delete).toHaveBeenCalledWith(
            '/settings/operational/operational.ai_daily_cap',
            expect.objectContaining({ preserveScroll: true }),
        );
    });
});
