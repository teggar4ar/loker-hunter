import { createElement, type ReactNode } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { describe, expect, it, vi } from 'vitest';
import AppLayout from '@/layouts/app-layout';

vi.mock('@inertiajs/react', async () => {
    const { createElement: h } = await import('react');

    return {
        Link: ({ children, href }: { children?: ReactNode; href: string }) =>
            h('a', { href }, children),
        router: { post: vi.fn(), visit: vi.fn() },
        usePage: () => ({
            props: { auth: { user: { id: 1, username: 'pemilik' } } },
        }),
    };
});

vi.mock('ziggy-js', () => ({
    route: (name: string) => `/${name}`,
}));

describe('AppLayout', () => {
    it('shows Daftar and Keluar navigation for the authenticated user', () => {
        const html = renderToStaticMarkup(
            createElement(AppLayout, null, 'Isi halaman'),
        );

        expect(html).toContain('Daftar');
        expect(html).toContain('href="/home"');
        expect(html).toContain('Keluar');
        expect(html).toContain('pemilik');
    });
});
