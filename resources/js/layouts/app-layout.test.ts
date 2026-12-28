import { createElement, type ReactNode } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import AppLayout from '@/layouts/app-layout';

const mocks = vi.hoisted(() => ({
    post: vi.fn(),
    visit: vi.fn(),
}));

const buttons = vi.hoisted(
    () => [] as Array<{ label: string; onClick?: () => void }>,
);

vi.mock('@inertiajs/react', async () => {
    const { createElement: h } = await import('react');

    return {
        Link: ({ children, href }: { children?: ReactNode; href: string }) =>
            h('a', { href }, children),
        router: mocks,
        usePage: () => ({
            props: { auth: { user: { id: 1, username: 'pemilik' } } },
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

            return h('button', null, children);
        },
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
        buttons.length = 0;
        mocks.post.mockClear();
        mocks.visit.mockClear();
    });

    it('shows Daftar and Keluar navigation for the authenticated user', () => {
        const html = renderToStaticMarkup(
            createElement(AppLayout, null, 'Isi halaman'),
        );

        expect(html).toContain('Daftar');
        expect(html).toContain('href="/"');
        expect(html).toContain('Keluar');
        expect(html).toContain('pemilik');

        const daftar = buttons.find((button) => button.label === 'Daftar');
        const pengaturan = buttons.find(
            (button) => button.label === 'Pengaturan',
        );
        const keluar = buttons.find((button) => button.label === 'Keluar');

        daftar?.onClick?.();
        pengaturan?.onClick?.();
        keluar?.onClick?.();

        expect(mocks.visit).toHaveBeenCalledWith('/');
        expect(mocks.visit).toHaveBeenCalledWith('/settings');
        expect(mocks.post).toHaveBeenCalledWith('/logout');
    });
});
