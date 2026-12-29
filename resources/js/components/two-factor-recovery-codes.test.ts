import { createElement } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { describe, expect, it, vi } from 'vitest';

vi.mock('react', async (importOriginal) => {
    const actual = await importOriginal<typeof import('react')>();
    return {
        ...actual,
        useState: <T>() => [true as T, vi.fn()] as const,
    };
});

vi.mock('@inertiajs/react', () => ({
    Form: ({ children }: { children: (props: unknown) => unknown }) =>
        children({ errors: {}, processing: false }),
}));

vi.mock('ziggy-js', () => ({
    route: (name: string) => `/${name}`,
}));

import TwoFactorRecoveryCodes from '@/components/two-factor-recovery-codes';

describe('TwoFactorRecoveryCodes', () => {
    it('renders visible recovery codes with Indonesian labels', () => {
        const html = renderToStaticMarkup(
            createElement(TwoFactorRecoveryCodes, {
                recoveryCodesList: ['ABCD-1234', 'EFGH-5678'],
                fetchRecoveryCodes: vi.fn(async () => {}),
                errors: [],
            }),
        );

        expect(html).toContain('Kode pemulihan 2FA');
        expect(html).toContain('Sembunyikan kode pemulihan');
        expect(html).toContain('Buat ulang kode');
        expect(html).toContain('aria-label="Kode pemulihan"');
        expect(html).toContain('ABCD-1234');
        expect(html).toContain('Setiap kode pemulihan hanya dapat dipakai');
        expect(html).not.toContain('Hide recovery codes');
        expect(html).not.toContain('Regenerate codes');
        expect(html).not.toContain('Recovery codes');
    });
});
