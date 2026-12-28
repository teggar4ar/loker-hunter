import { createTheme } from '@mui/material/styles';
import { describe, expect, it } from 'vitest';
import { inputsCustomizations } from '@/theme/customizations/inputs';

const theme = createTheme();
type OverrideFn = (args: { theme: typeof theme }) => Record<string, unknown>;
const outlined = inputsCustomizations.MuiOutlinedInput?.styleOverrides;
const rootOverride = outlined?.root;
const rootStyles =
    typeof rootOverride === 'function'
        ? (rootOverride as unknown as OverrideFn)({ theme })
        : rootOverride;
const notchedOverride = outlined?.notchedOutline;
const notchedStyles =
    typeof notchedOverride === 'function'
        ? (notchedOverride as unknown as OverrideFn)({ theme })
        : notchedOverride;
const inputLabelRoot = inputsCustomizations.MuiInputLabel?.styleOverrides?.root;

describe('inputs customizations', () => {
    it('keeps notchedOutline active and removes root border', () => {
        expect(rootStyles).toBeDefined();
        expect(rootStyles).not.toHaveProperty('border');
        expect(notchedStyles).toBeDefined();
        expect(notchedStyles).not.toHaveProperty('border', 'none');
        expect(notchedStyles).toHaveProperty('borderColor');
        expect(rootStyles).toHaveProperty(
            '&.Mui-focused .MuiOutlinedInput-notchedOutline',
        );
        expect(rootStyles).toHaveProperty(
            '&.Mui-error .MuiOutlinedInput-notchedOutline',
        );
        expect(rootStyles).toHaveProperty('&.Mui-focused');
        const focusedStyles = (rootStyles as Record<string, unknown>)[
            '&.Mui-focused'
        ];
        expect(focusedStyles).toHaveProperty('boxShadow');
        expect((focusedStyles as { boxShadow: string }).boxShadow).toContain(
            '0 0 0 3px',
        );
    });

    it('uses compact medium and small input heights with 8x12 input padding', () => {
        expect(outlined?.input).toEqual({
            padding: '8px 12px',
            lineHeight: '20px',
        });
        const variants = (
            rootStyles as {
                variants?: Array<{
                    props?: { size?: string };
                    style?: { height?: string };
                }>;
            }
        )?.variants;
        expect(
            variants?.find((variant) => variant.props?.size === 'medium')?.style
                ?.height,
        ).toBe('2.5rem');
        expect(
            variants?.find((variant) => variant.props?.size === 'small')?.style
                ?.height,
        ).toBe('2.25rem');
    });

    it('positions outlined floating labels and keeps FormLabel styling', () => {
        expect(inputsCustomizations.MuiFormLabel).toBeDefined();
        expect(inputLabelRoot).toHaveProperty(
            '&.MuiInputLabel-outlined',
            expect.objectContaining({
                transform: 'translate(12px, 10px) scale(1)',
            }),
        );
        expect(inputLabelRoot).toHaveProperty(
            '&.MuiInputLabel-outlined.MuiInputLabel-shrink',
            expect.objectContaining({
                transform: 'translate(12px, -9px) scale(0.857)',
            }),
        );
    });
});
