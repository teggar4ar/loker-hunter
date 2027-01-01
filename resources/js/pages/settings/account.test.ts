import { createElement, type ReactNode } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { describe, expect, it, vi } from 'vitest';
import Account from '@/pages/settings/account';

type State = {
    errors: Record<string, string>;
    flashStatus: string | null;
};

const state = vi.hoisted((): State => ({
    errors: {},
    flashStatus: null,
}));
const forms = vi.hoisted(
    () => [] as Array<{ action?: string; method?: string }>,
);

vi.mock('@inertiajs/react', () => ({
    Form: ({
        action,
        method,
        children,
    }: {
        action?: string;
        method?: string;
        children:
            | ((props: {
                  errors: Record<string, string>;
                  processing: boolean;
              }) => ReactNode)
            | ReactNode;
    }) => {
        forms.push({ action, method });

        return typeof children === 'function'
            ? children({ errors: state.errors, processing: false })
            : children;
    },
    Head: () => null,
    useHttp: () => ({
        get: () => Promise.resolve([]),
    }),
    usePage: () => ({
        props: {
            flash: { status: state.flashStatus },
            errors: {},
        },
        url: '/settings/account',
    }),
}));

vi.mock('@mui/material', async (importOriginal) => {
    const actual = await importOriginal<typeof import('@mui/material')>();
    const { createElement: h } = await import('react');

    return {
        ...actual,
        Dialog: ({
            open,
            children,
        }: {
            open?: boolean;
            children?: ReactNode;
        }) => (open ? h('div', { role: 'dialog' }, children) : null),
    };
});

vi.mock('ziggy-js', () => ({
    route: (name: string) =>
        name === 'settings.account.update' ? '/settings/account' : `/${name}`,
}));

describe('Account settings page', () => {
    it('shows username form, password form, and two-factor panel', () => {
        state.errors = {};
        state.flashStatus = null;
        forms.length = 0;

        const html = renderToStaticMarkup(
            createElement(Account, {
                username: 'pemilik',
                passwordRules: 'minlength: 12',
                canManageTwoFactor: true,
                requiresConfirmation: true,
                twoFactorEnabled: true,
            }),
        );

        expect(html).toContain('Ubah username');
        expect(html).toContain('name="username"');
        expect(html).toContain('value="pemilik"');
        expect(html).toContain('id="username_current_password"');
        expect(html.match(/for="current_password"/g)).toHaveLength(1);
        expect(html).toContain('Ubah password');
        expect(html).toContain('Password baru');
        expect(html).toContain('Autentikasi dua faktor');
        expect(html).not.toContain('Update username');
        expect(html).not.toContain('Two-factor authentication');
        expect(forms).toContainEqual({
            action: '/settings/account',
            method: 'put',
        });
        expect(forms).toContainEqual({
            action: '/user-password.update',
            method: 'put',
        });
    });
    it('shows active two-factor status without a disable control', () => {
        state.errors = {};
        state.flashStatus = null;
        forms.length = 0;
        const html = renderToStaticMarkup(
            createElement(Account, {
                username: 'pemilik',
                passwordRules: 'minlength: 12',
                canManageTwoFactor: true,
                requiresConfirmation: true,
                twoFactorEnabled: true,
            }),
        );
        expect(html).toContain('Aktif');
        expect(html).not.toContain('Aktifkan');
        expect(html).not.toContain('Belum aktif');
        expect(html).toContain('Kode pemulihan 2FA');
        expect(html).not.toContain('Aktifkan autentikasi dua faktor');
        expect(html).not.toContain('Nonaktifkan');
        expect(html).not.toContain('two-factor.disable');
        expect(
            forms.some((form) => form.action === '/two-factor.disable'),
        ).toBe(false);
        expect(
            forms.some((form) => form.method?.toLowerCase() === 'delete'),
        ).toBe(false);
    });
    it('shows inactive two-factor status with activation control only', () => {
        state.errors = {};
        state.flashStatus = null;
        forms.length = 0;
        const html = renderToStaticMarkup(
            createElement(Account, {
                username: 'pemilik',
                passwordRules: 'minlength: 12',
                canManageTwoFactor: true,
                requiresConfirmation: true,
                twoFactorEnabled: false,
            }),
        );
        expect(html).toContain('Belum aktif');
        expect(html).toContain('Aktifkan autentikasi dua faktor');
        expect(html).not.toContain('Nonaktifkan');
        expect(html).not.toContain('two-factor.disable');
        expect(forms).toContainEqual({
            action: '/two-factor.enable',
            method: 'post',
        });
        expect(forms).not.toContainEqual({
            action: '/user/two-factor-authentication',
            method: 'delete',
        });
    });

    it('shows field validation errors and flash status', () => {
        state.errors = {
            username: 'Username sudah dipakai.',
            current_password: 'Password saat ini tidak cocok.',
        };
        state.flashStatus = 'Username tidak berubah.';
        forms.length = 0;

        const html = renderToStaticMarkup(
            createElement(Account, {
                username: 'pemilik',
                passwordRules: 'minlength: 12',
                canManageTwoFactor: false,
            }),
        );

        expect(html).toContain('Username sudah dipakai.');
        expect(html).toContain('Password saat ini tidak cocok.');
        expect(html).toContain('Username tidak berubah.');

        state.errors = {};
        state.flashStatus = null;
    });
});
