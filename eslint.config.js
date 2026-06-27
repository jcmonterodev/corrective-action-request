import {
    defineConfigWithVueTs,
    vueTsConfigs,
} from '@vue/eslint-config-typescript';
import prettier from 'eslint-config-prettier';
import importPlugin from 'eslint-plugin-import';
import simpleImportSort from 'eslint-plugin-simple-import-sort';
import vue from 'eslint-plugin-vue';

export default defineConfigWithVueTs(
    vue.configs['flat/essential'],
    vueTsConfigs.recommended,
    {
        ignores: [
            'vendor',
            'node_modules',
            'public',
            'bootstrap/ssr',
            'tailwind.config.js',
            'vite.config.ts',
            'resources/js/components/ui/*',
        ],
    },
    {
        plugins: {
            import: importPlugin,
            'simple-import-sort': simpleImportSort,
        },
        settings: {
            'import/resolver': {
                typescript: {
                    alwaysTryTypes: true,
                    project: './tsconfig.json',
                },
            },
        },
        rules: {
            'vue/multi-word-component-names': 'off',
            '@typescript-eslint/no-explicit-any': 'off',
            '@typescript-eslint/consistent-type-imports': [
                'error',
                {
                    prefer: 'type-imports',
                    fixStyle: 'separate-type-imports',
                },
            ],
            // 🔹 Remove old import/order
            'import/order': 'off',
            // 🔹 Add simple-import-sort rules
            'simple-import-sort/imports': [
                'error',
                {
                    groups: [
                        ['^vue'], // Vue first
                        ['^@inertiajs'], // Inertia second
                        ['^@/'], // Internal aliases
                        ['^\\.'], // Relative imports last
                    ],
                },
            ],
            'simple-import-sort/exports': 'error',
        },
    },
    prettier,
);
