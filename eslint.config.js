import js from '@eslint/js';
import tseslint from 'typescript-eslint';
import hooks from 'eslint-plugin-react-hooks';
import a11y from 'eslint-plugin-jsx-a11y';
export default tseslint.config(
  {
    ignores: [
      '**/node_modules/**',
      '**/vendor/**',
      '**/dist/**',
      'frontend/themes/*/laraloop-*',
      'playground/resources/js/themes/ocean/app-ocean.*',
      '**/public/build/**',
      '**/public/build-browser/**',
      '**/storage/**',
      '.agents/**',
      '.specify/**',
      '**/test-results/**',
      '**/playwright-report/**',
    ],
  },
  js.configs.recommended,
  ...tseslint.configs.recommended,
  {
    files: [
      'frontend/src/**/*.{ts,tsx}',
      'examples/paragraph/frontend/src/**/*.{ts,tsx}',
      'tests/plugin-fixtures/plugin-consumer/resources/js/**/*.{ts,tsx}',
      'playground/resources/js/**/*.{ts,tsx}',
    ],
    plugins: { 'react-hooks': hooks, 'jsx-a11y': a11y },
    rules: {
      ...hooks.configs.recommended.rules,
      ...a11y.configs.recommended.rules,
    },
  },
);
