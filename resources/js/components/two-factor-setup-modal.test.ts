import { createElement, type ReactNode } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { describe, expect, it, vi } from 'vitest';
import AlertError from '@/components/alert-error';
import TwoFactorSetupModal, {
    TwoFactorVerificationStep,
} from '@/components/two-factor-setup-modal';

vi.mock('@inertiajs/react', () => ({
    Form: ({ children }: { children: (props: unknown) => unknown }) =>
        children({ errors: {}, processing: false }),
    useHttp: () => ({
        get: () => Promise.resolve([]),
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
    route: (name: string) => `/${name}`,
}));

const modalProps = {
    isOpen: true,
    onClose: vi.fn(),
    requiresConfirmation: false,
    twoFactorEnabled: false,
    qrCodeSvg: '<svg></svg>',
    manualSetupKey: 'KUNCI-CONTOH',
    clearSetupData: vi.fn(),
    fetchSetupData: vi.fn(async () => {}),
    errors: [],
};

describe('TwoFactorSetupModal', () => {
    it('renders Indonesian setup copy with outlined TextField and copy action', () => {
        const html = renderToStaticMarkup(
            createElement(TwoFactorSetupModal, {
                ...modalProps,
                requiresConfirmation: true,
            }),
        );

        expect(html).toContain('Aktifkan autentikasi dua faktor');
        expect(html).toContain('Lanjutkan');
        expect(html).toContain('Kunci penyiapan');
        expect(html).toContain('atau, masukkan kode secara manual');
        expect(html).toContain('aria-label="Salin kunci penyiapan"');
        expect(html).toContain('MuiInputLabel-outlined');
        expect(html).toContain('MuiOutlinedInput-notchedOutline');
        expect(html).toContain('readOnly=""');
        expect(html).not.toContain('Enable two-factor authentication');
        expect(html).not.toContain('Setup key');
        expect(html).not.toContain('Copy setup key');
        expect(html).not.toContain('or, enter the code manually');
        expect(html).not.toContain('>Continue<');
    });

    it('renders Indonesian enabled state with close action', () => {
        const html = renderToStaticMarkup(
            createElement(TwoFactorSetupModal, {
                ...modalProps,
                twoFactorEnabled: true,
            }),
        );

        expect(html).toContain('Autentikasi dua faktor aktif');
        expect(html).toContain('Tutup');
        expect(html).not.toContain('Two-factor authentication enabled');
        expect(html).not.toContain('>Close<');
    });

    it('renders verification step with outlined OTP TextField', () => {
        const html = renderToStaticMarkup(
            createElement(TwoFactorVerificationStep, {
                onClose: vi.fn(),
                onBack: vi.fn(),
            }),
        );

        expect(html).toContain('Kode autentikasi');
        expect(html).toContain('Kembali');
        expect(html).toContain('Konfirmasi');
        expect(html).toContain('name="code"');
        expect(html).toContain('MuiInputLabel-outlined');
        expect(html).toContain('MuiOutlinedInput-notchedOutline');
        expect(html).toContain('inputMode="numeric"');
        expect(html).toContain('pattern="[0-9]*"');
        expect(html).not.toContain('Authentication code');
        expect(html).not.toContain('>Back<');
        expect(html).not.toContain('>Confirm<');
    });
});

describe('AlertError', () => {
    it('renders Indonesian error title by default', () => {
        const html = renderToStaticMarkup(
            createElement(AlertError, { errors: ['Gagal mengambil kode QR'] }),
        );

        expect(html).toContain('Terjadi kesalahan.');
        expect(html).not.toContain('Something went wrong.');
    });
});
