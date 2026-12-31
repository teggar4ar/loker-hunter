import { createElement, type ReactNode } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import SettingsLayout from '@/layouts/settings-layout';

const mocks = vi.hoisted(() => ({
    visit: vi.fn(),
    state: { url: '/settings/operational' },
}));

const items = vi.hoisted(
    () =>
        [] as Array<{
            label: string;
            onClick?: () => void;
            selected?: boolean;
            current?: string;
        }>,
);

vi.mock('@inertiajs/react', () => ({
    router: { visit: mocks.visit },
    usePage: () => ({ url: mocks.state.url }),
}));

vi.mock('@mui/material', async (importOriginal) => {
    const actual = await importOriginal<typeof import('@mui/material')>();
    const { createElement: h } = await import('react');

    return {
        ...actual,
        ListItemButton: ({
            children,
            onClick,
            selected,
            'aria-current': current,
        }: {
            children?: ReactNode;
            onClick?: () => void;
            selected?: boolean;
            'aria-current'?: string;
        }) => {
            const label = (children as { props?: { primary?: string } } | null)
                ?.props?.primary;

            if (label) {
                items.push({ label, onClick, selected, current });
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
        'settings.account.edit': '/settings/account',
    };

    return {
        route: (name: string, _params?: unknown, absolute = true) =>
            `${absolute ? 'https://localhost' : ''}${paths[name] ?? `/${name}`}`,
    };
});

describe('SettingsLayout', () => {
    beforeEach(() => {
        items.length = 0;
        mocks.visit.mockClear();
        mocks.state.url = '/settings/operational';
    });

    it('links Operational and Account sections', () => {
        const html = renderToStaticMarkup(
            createElement(SettingsLayout, null, 'Isi bagian'),
        );

        expect(html).toContain('Operasional');
        expect(html).toContain('Akun');
        expect(html).not.toContain('Keamanan');

        const operasional = items.find((item) => item.label === 'Operasional');
        const account = items.find((item) => item.label === 'Akun');

        operasional?.onClick?.();
        account?.onClick?.();

        expect(mocks.visit).toHaveBeenCalledWith('/settings/operational');
        expect(mocks.visit).toHaveBeenCalledWith('/settings/account');
    });

    it('marks the active settings section from the current url', () => {
        mocks.state.url = '/settings/account';

        renderToStaticMarkup(createElement(SettingsLayout, null, 'Isi bagian'));

        const operasional = items.find((item) => item.label === 'Operasional');
        const account = items.find((item) => item.label === 'Akun');

        expect(operasional?.selected).toBe(false);
        expect(operasional?.current).toBeUndefined();
        expect(account?.selected).toBe(true);
        expect(account?.current).toBe('page');
    });
});
