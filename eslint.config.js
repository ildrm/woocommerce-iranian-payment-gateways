export default [
    {
        files: ['**/*.js', '**/*.mjs'],
        languageOptions: {
            ecmaVersion: 'latest',
            globals: {
                AbortSignal: 'readonly', console: 'readonly', fetch: 'readonly', document: 'readonly', process: 'readonly',
                URL: 'readonly', URLSearchParams: 'readonly', window: 'readonly'
            }
        },
        rules: {
            'no-undef': 'error',
            'no-unused-vars': ['error', { argsIgnorePattern: '^_' }],
            'no-unreachable': 'error'
        }
    }
];
