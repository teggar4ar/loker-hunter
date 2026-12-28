import { createElement, type ReactNode } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import SettingsLayout from '@/layouts/settings-layout';

const mocks = vi.hoisted(() => ({
    visit: vi.fn(),
}));

const items = vi.hoisted(
    () => [] as Array<{ label: string; onClick?: () => void }>,
);

vi.mock('@inertiajs/react', () => ({
    router: mocks,
}));

vi.mock('@mui/material', async (importOriginal) => {
    const actual = await importOriginal<typeof import('@mui/material')>();
    const { createElement: h } = await import('react');

    return {
        ...actual,
        ListItemButton: ({
            children,
            onClick,
        }: {
            children?: ReactNode;
            onClick?: () => void;
        }) => {
            const label = (children as { props?: { primary?: string } } | null)
                ?.props?.primary;

            if (label) {
                items.push({ label, onClick });
            }

            return h('button', { onClick }, children);
        },
        ListItemText: ({ primary }: { primary: string }) =>
            h('span', null, primary),
    };
});

vi.mock('ziggy-js', () => {
    const paths: Record<string, string> = {
        'settings.operational.edit': '/settings/operational',
        'security.edit': '/settings/security',
    };

    return {
        route: (name: string) => paths[name] ?? `/${name}`,
    };
});

describe('SettingsLayout', () => {
    beforeEach(() => {
        items.length = 0;
        mocks.visit.mockClear();
    });

    it('links Operational and Security sections', () => {
        const html = renderToStaticMarkup(
            createElement(SettingsLayout, null, 'Isi bagian'),
        );

        expect(html).toContain('Operasional');
        expect(html).toContain('Keamanan');

        const operasional = items.find((item) => item.label === 'Operasional');
        const keamanan = items.find((item) => item.label === 'Keamanan');

        operasional?.onClick?.();
        keamanan?.onClick?.();

        expect(mocks.visit).toHaveBeenCalledWith('/settings/operational');
        expect(mocks.visit).toHaveBeenCalledWith('/settings/security');
    });
});
