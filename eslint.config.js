import js from '@eslint/js';
import { defineConfig } from 'eslint/config';
import prettier from 'eslint-config-prettier';
import reactHooks from 'eslint-plugin-react-hooks';
import tseslint from 'typescript-eslint';

export default defineConfig(
    {
        ignores: [
            'vendor/**',
            'node_modules/**',
            'public/**',
            'bootstrap/ssr/**',
            '.pnpm-store/**',
            'storage/**',
        ],
    },
    {
        files: ['resources/js/**/*.{ts,tsx}'],
        extends: [
            js.configs.recommended,
            tseslint.configs.recommendedTypeChecked,
            reactHooks.configs.flat.recommended,
        ],
        languageOptions: {
            parserOptions: {
                projectService: true,
                tsconfigRootDir: import.meta.dirname,
            },
        },
        rules: {
            'no-restricted-syntax': [
                'error',
                {
                    selector:
                        'JSXAttribute[name.name="dangerouslySetInnerHTML"]',
                    message:
                        'dangerouslySetInnerHTML dilarang untuk konten lowongan; render sebagai teks biasa (NFR-SEC-17).',
                },
            ],
        },
    },
    {
        files: ['resources/js/**/*.d.ts'],
        rules: {
            '@typescript-eslint/no-unused-vars': 'off',
        },
    },
    prettier,
);
