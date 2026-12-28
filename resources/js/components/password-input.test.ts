import { createElement } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { describe, expect, it } from 'vitest';
import PasswordInput from '@/components/password-input';

describe('PasswordInput', () => {
    it('renders an outlined TextField with a floating label and Indonesian toggle', () => {
        const html = renderToStaticMarkup(
            createElement(PasswordInput, {
                id: 'password',
                name: 'password',
                label: 'Password',
                placeholder: 'Masukkan password',
                autoComplete: 'current-password',
                required: true,
                helperText: 'Minimal 12 karakter.',
                passwordRules: 'minlength: 12',
            }),
        );
        expect(html).toContain('MuiInputLabel-root');
        expect(html).toContain('MuiInputLabel-outlined');
        expect(html).toContain('MuiOutlinedInput-notchedOutline');
        expect(html).toContain('<legend');
        expect(html).toContain('Password');
        expect(html).toContain('type="password"');
        expect(html).toContain('placeholder="Masukkan password"');
        expect(html).toContain('autoComplete="current-password"');
        expect(html).toContain('passwordrules="minlength: 12"');
        expect(html).toContain('Minimal 12 karakter.');
        expect(html).toContain('aria-label="Tampilkan password"');
        expect(html).not.toContain('Show password');
    });
});
