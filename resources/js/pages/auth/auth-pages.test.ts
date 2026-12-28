import { createElement, type ReactNode } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { beforeEach, describe, expect, it, vi } from 'vitest';

type InertiaMockState = {
    clearErrorsCalls: number;
    errors: Record<string, string>;
    layoutProps: unknown[];
    titles: string[];
};

const inertia = vi.hoisted((): InertiaMockState => ({
    clearErrorsCalls: 0,
    errors: {},
    layoutProps: [],
    titles: [],
}));

vi.mock('@inertiajs/react', async () => {
    const { createElement: h } = await import('react');
    return {
        Head: ({ title }: { title?: string }) => {
            inertia.titles.push(title ?? '');
            return h('title', null, title);
        },
        setLayoutProps: (props: unknown) => {
            inertia.layoutProps.push(props);
        },
        Form: ({
            action,
            method,
            children,
        }: {
            action?: string;
            method?: string;
            children: (args: {
                errors: Record<string, string>;
                processing: boolean;
                clearErrors: () => void;
            }) => ReactNode;
        }) =>
            h(
                'form',
                { action, method },
                children({
                    errors: inertia.errors,
                    processing: false,
                    clearErrors: () => {
                        inertia.clearErrorsCalls += 1;
                    },
                }),
            ),
    };
});

vi.mock('ziggy-js', () => {
    const paths: Record<string, string> = {
        'login.store': '/login',
        'setup.store': '/setup',
        'password.confirm.store': '/user/confirm-password',
        'two-factor.login.store': '/two-factor-challenge',
    };
    return {
        route: (name: string) => paths[name] ?? `/${name}`,
    };
});

import ConfirmPassword from '@/pages/auth/confirm-password';
import Login from '@/pages/auth/login';
import Setup from '@/pages/auth/setup';
import TwoFactorChallenge from '@/pages/auth/two-factor-challenge';

function render(element: ReturnType<typeof createElement>): string {
    return renderToStaticMarkup(element);
}

describe('auth pages', () => {
    beforeEach(() => {
        inertia.clearErrorsCalls = 0;
        inertia.errors = {};
        inertia.layoutProps = [];
        inertia.titles = [];
    });

    it('renders login with Indonesian floating-label fields', () => {
        const html = render(
            createElement(Login, { status: 'Akun aktif.', next: '/lowongan' }),
        );
        expect(html).toContain('<title>Masuk</title>');
        expect(html).toContain('Akun aktif.');
        expect(html).toContain('name="next"');
        expect(html).toContain('value="/lowongan"');
        expect(html).toContain('MuiInputLabel-outlined');
        expect(html).toContain('MuiOutlinedInput-notchedOutline');
        expect(html).toContain('Username');
        expect(html).toContain('Password');
        expect(html).toContain('Masukkan username');
        expect(html).toContain('Masukkan password');
        expect(html).toContain('data-test="login-button"');
        expect(html).toContain('Masuk');
        expect(html).not.toContain('Show password');
        expect(Login.layout).toEqual({
            title: 'Masuk ke akun Anda',
            description: 'Masukkan username dan password untuk melanjutkan.',
        });
    });

    it('renders setup with Indonesian fields and password rules', () => {
        const html = render(
            createElement(Setup, {
                passwordRules: 'minlength: 12; required: lower, upper;',
            }),
        );
        expect(html).toContain('<title>Buat akun</title>');
        expect(html).toContain('Kode setup');
        expect(html).toContain('Username');
        expect(html).toContain('Password');
        expect(html).toContain('Masukkan username');
        expect(html).toContain('Masukkan password');
        expect(html).toContain(
            'Minimal 12 karakter: huruf besar, kecil, angka, dan simbol.',
        );
        expect(html).toContain(
            'passwordrules="minlength: 12; required: lower, upper;"',
        );
        expect(html).toContain('data-test="setup-button"');
        expect(html).toContain('Buat akun');
        expect(Setup.layout).toEqual({
            title: 'Buat akun',
            description:
                'Masukkan kode setup, username, dan password untuk membuat akun.',
        });
    });

    it('renders confirm-password in Indonesian with floating label', () => {
        const html = render(createElement(ConfirmPassword));
        expect(html).toContain('<title>Konfirmasi password</title>');
        expect(html).toContain('MuiInputLabel-outlined');
        expect(html).toContain('MuiOutlinedInput-notchedOutline');
        expect(html).toContain('Password');
        expect(html).toContain('Masukkan password');
        expect(html).toContain('data-test="confirm-password-button"');
        expect(html).toContain('Konfirmasi password');
        expect(html).not.toContain('Confirm password');
        expect(html).not.toContain('secure area');
        expect(ConfirmPassword.layout).toEqual({
            title: 'Konfirmasi password',
            description:
                'Area ini dilindungi. Konfirmasi password Anda sebelum melanjutkan.',
        });
    });

    it('renders two-factor challenge in Indonesian with OTP input props', () => {
        const html = render(createElement(TwoFactorChallenge));
        expect(html).toContain('<title>Verifikasi dua faktor</title>');
        expect(html).toContain('MuiInputLabel-outlined');
        expect(html).toContain('MuiOutlinedInput-notchedOutline');
        expect(html).toContain('Kode autentikasi');
        expect(html).toContain('placeholder="000000"');
        expect(html).toContain('autoComplete="one-time-code"');
        expect(html).toContain('inputMode="numeric"');
        expect(html).toContain('pattern="[0-9]*"');
        expect(html).toContain('maxLength="6"');
        expect(html).toContain('Lanjutkan');
        expect(html).toContain('atau Anda dapat');
        expect(html).toContain('masuk menggunakan kode pemulihan');
        expect(html).not.toContain('Authentication code');
        expect(html).not.toContain('Recovery code');
        expect(html).not.toContain('Continue');
        expect(html).not.toContain('or you can');
        expect(inertia.layoutProps.at(-1)).toEqual({
            title: 'Kode autentikasi',
            description:
                'Masukkan kode autentikasi dari aplikasi autentikator Anda.',
        });
    });

    it('shows server validation errors on login fields', () => {
        inertia.errors = {
            username: 'Username wajib diisi.',
            password: 'Password wajib diisi.',
        };
        const html = render(createElement(Login, {}));
        expect(html).toContain('Username wajib diisi.');
        expect(html).toContain('Password wajib diisi.');
    });

    it('shows authentication code validation error on two-factor challenge', () => {
        inertia.errors = {
            code: 'Kode autentikasi tidak valid.',
        };
        const html = render(createElement(TwoFactorChallenge));
        expect(html).toContain('Kode autentikasi');
        expect(html).toContain('Kode autentikasi tidak valid.');
    });
});
