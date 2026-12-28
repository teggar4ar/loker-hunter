import { createElement, type ReactNode } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import AppLayout from '@/layouts/app-layout';

const mocks = vi.hoisted(() => ({
    post: vi.fn(),
    state: { url: '/' },
}));

const buttons = vi.hoisted(
    () => [] as Array<{ label: string; onClick?: () => void }>,
);

const iconButtons = vi.hoisted(
    () => [] as Array<{ label?: string; onClick?: () => void }>,
);

const navItems = vi.hoisted(
    () =>
        [] as Array<{
            label: string;
            href?: string;
            selected?: boolean;
            disabled?: boolean;
            current?: string;
            onClick?: () => void;
        }>,
);

vi.mock('@inertiajs/react', async () => {
    const { createElement: h } = await import('react');
    return {
        Link: ({ children, href }: { children?: ReactNode; href: string }) =>
            h('a', { href }, children),
        router: mocks,
        usePage: () => ({
            props: { auth: { user: { id: 1, username: 'pemilik' } } },
            url: mocks.state.url,
        }),
    };
});

vi.mock('@mui/material', async (importOriginal) => {
    const actual = await importOriginal<typeof import('@mui/material')>();
    const { createElement: h } = await import('react');
    return {
        ...actual,
        Button: ({
            children,
            onClick,
        }: {
            children?: ReactNode;
            onClick?: () => void;
        }) => {
            if (typeof children === 'string') {
                buttons.push({ label: children, onClick });
            }
            return h('button', { onClick }, children);
        },
        IconButton: ({
            children,
            onClick,
            'aria-label': ariaLabel,
        }: {
            children?: ReactNode;
            onClick?: () => void;
            'aria-label'?: string;
        }) => {
            iconButtons.push({ label: ariaLabel, onClick });
            return h('button', { 'aria-label': ariaLabel, onClick }, children);
        },
        ListItemButton: ({
            children,
            href,
            selected,
            disabled,
            'aria-current': current,
            onClick,
        }: {
            children?: ReactNode;
            href?: string;
            selected?: boolean;
            disabled?: boolean;
            'aria-current'?: string;
            onClick?: () => void;
        }) => {
            const childList = Array.isArray(children) ? children : [children];
            const label = childList.find(
                (child) =>
                    (child as { props?: { primary?: string } } | null)?.props
                        ?.primary,
            ) as { props?: { primary?: string } } | undefined;
            if (label?.props?.primary) {
                navItems.push({
                    label: label.props.primary,
                    href,
                    selected,
                    disabled,
                    current,
                    onClick,
                });
            }
            return h('button', { disabled, onClick }, children);
        },
        ListItemText: ({ primary }: { primary: string }) =>
            h('span', null, primary),
    };
});

vi.mock('ziggy-js', () => {
    const paths: Record<string, string> = {
        home: '/',
        logout: '/logout',
        'settings.index': '/settings',
    };
    return {
        route: (name: string) => paths[name] ?? `/${name}`,
    };
});

describe('AppLayout', () => {
    beforeEach(() => {
        mocks.state.url = '/';
        mocks.post.mockClear();
        buttons.length = 0;
        iconButtons.length = 0;
        navItems.length = 0;
    });

    it('renders desktop sidebar with brand, destinations, username, and Keluar', () => {
        const html = renderToStaticMarkup(
            createElement(AppLayout, null, 'Isi halaman'),
        );
        expect(html).toContain('Loker Hunter');
        expect(html).toContain('pemilik');
        expect(html.match(/Segera/g)).toHaveLength(2);
        expect(html).not.toContain('Dasbor');

        const labels = navItems.map((item) => item.label);
        expect(labels).toEqual(['Daftar', 'Profil', 'Sumber', 'Pengaturan']);

        const daftar = navItems.find((item) => item.label === 'Daftar');
        const profil = navItems.find((item) => item.label === 'Profil');
        const sumber = navItems.find((item) => item.label === 'Sumber');
        const pengaturan = navItems.find((item) => item.label === 'Pengaturan');

        expect(daftar).toMatchObject({
            href: '/',
            selected: true,
            disabled: undefined,
            current: 'page',
        });
        expect(pengaturan).toMatchObject({
            href: '/settings',
            selected: false,
            disabled: undefined,
        });
        expect(profil?.disabled).toBe(true);
        expect(sumber?.disabled).toBe(true);
        expect(profil?.href).toBeUndefined();
        expect(sumber?.href).toBeUndefined();

        const keluar = buttons.find((button) => button.label === 'Keluar');
        keluar?.onClick?.();
        expect(mocks.post).toHaveBeenCalledWith('/logout');
    });

    it('marks Pengaturan active on settings routes', () => {
        mocks.state.url = '/settings/operational';
        renderToStaticMarkup(createElement(AppLayout, null, 'Isi halaman'));

        const daftar = navItems.find((item) => item.label === 'Daftar');
        const pengaturan = navItems.find((item) => item.label === 'Pengaturan');
        expect(daftar?.selected).toBe(false);
        expect(pengaturan?.selected).toBe(true);
        expect(pengaturan?.current).toBe('page');
    });

    it('renders mobile top bar with hamburger button', () => {
        renderToStaticMarkup(createElement(AppLayout, null, 'Isi halaman'));

        const hamburger = iconButtons.find(
            (button) => button.label === 'Buka navigasi',
        );
        expect(hamburger).toBeDefined();
        expect(typeof hamburger?.onClick).toBe('function');
    });
});
