import { createElement, type ReactNode } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const state = vi.hoisted(() => ({
    showPassword: false,
}));
const clicks = vi.hoisted(() => [] as Array<() => void>);

vi.mock('react', async (importOriginal) => {
    const actual = await importOriginal<typeof import('react')>();
    return {
        ...actual,
        useState: <T>(initial: T) => {
            const value = state.showPassword ? (true as T) : initial;
            const setValue = (next: T | ((previous: T) => T)): void => {
                const nextValue =
                    typeof next === 'function'
                        ? (next as (previous: T) => T)(value)
                        : next;
                state.showPassword = Boolean(nextValue);
            };
            return [value, setValue] as const;
        },
    };
});

type TextFieldProps = {
    label?: string;
    name?: string;
    type?: string;
    required?: boolean;
    slotProps?: {
        htmlInput?: Record<string, unknown>;
        input?: { endAdornment?: ReactNode };
    };
};

vi.mock('@mui/material', async (importOriginal) => {
    const actual = await importOriginal<typeof import('@mui/material')>();
    const { createElement: h } = await import('react');
    return {
        ...actual,
        TextField: (props: TextFieldProps) =>
            h(
                'div',
                { 'data-testid': 'field' },
                h('label', null, props.label),
                h('input', {
                    name: props.name,
                    type: props.type,
                    required: props.required,
                    ...props.slotProps?.htmlInput,
                }),
                props.slotProps?.input?.endAdornment ?? null,
            ),
        InputAdornment: ({ children }: { children?: ReactNode }) =>
            h('span', null, children),
        IconButton: ({
            children,
            onClick,
            'aria-label': ariaLabel,
            type,
        }: {
            children?: ReactNode;
            onClick?: () => void;
            'aria-label'?: string;
            type?: string;
        }) => {
            if (onClick) {
                clicks.push(onClick);
            }
            return h(
                'button',
                { type, onClick, 'aria-label': ariaLabel },
                children,
            );
        },
    };
});

import PasswordInput from '@/components/password-input';

describe('PasswordInput toggle', () => {
    beforeEach(() => {
        state.showPassword = false;
        clicks.length = 0;
    });

    it('toggles password visibility and Indonesian aria-label', () => {
        const first = renderToStaticMarkup(
            createElement(PasswordInput, {
                id: 'password',
                name: 'password',
                label: 'Password',
            }),
        );
        expect(first).toContain('type="password"');
        expect(first).toContain('aria-label="Tampilkan password"');
        expect(clicks).toHaveLength(1);
        clicks[0]?.();
        const second = renderToStaticMarkup(
            createElement(PasswordInput, {
                id: 'password',
                name: 'password',
                label: 'Password',
            }),
        );
        expect(second).toContain('type="text"');
        expect(second).toContain('aria-label="Sembunyikan password"');
        expect(clicks).toHaveLength(2);
        clicks[1]?.();
        const third = renderToStaticMarkup(
            createElement(PasswordInput, {
                id: 'password',
                name: 'password',
                label: 'Password',
            }),
        );
        expect(third).toContain('type="password"');
        expect(third).toContain('aria-label="Tampilkan password"');
    });
});
