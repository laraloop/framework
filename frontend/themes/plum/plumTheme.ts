import { defineTheme } from '@astryxdesign/core/theme';
import { neutralTheme } from '@astryxdesign/theme-neutral/built';
import { palette, white } from './palette';

const { accent } = palette;

export const plumTheme = defineTheme({
  name: 'laraloop-plum',
  extends: neutralTheme,
  // Neutral owns component styling, status colors and chart categories.
  // These overrides only tint surfaces and pair solid accents with readable text.
  tokens: {
    '--color-background-body': ['#F7F2F6', '#180F19'],
    '--color-background-surface': ['#FFFFFF', '#211623'],
    '--color-background-card': ['#FFFFFF', '#2B1E2D'],
    '--color-background-popover': ['#FFFFFF', '#342538'],
    '--color-background-muted': ['#F0E8EE', '#352438'],
    '--color-text-primary': ['#44283E', '#F1E4F0'],
    '--color-icon-primary': ['#44283E', '#F1E4F0'],
    '--color-text-secondary': ['#725C6C', '#C6ACC5'],
    '--color-icon-secondary': ['#725C6C', '#C6ACC5'],
    '--color-text-disabled': ['#A18C9B', '#886B87'],
    '--color-icon-disabled': ['#A18C9B', '#886B87'],
    '--color-neutral': ['#EADFE8', '#462E49'],
    '--color-border': ['#44283E24', '#E8CCE629'],
    '--color-border-emphasized': ['#8B7786', '#A080A1'],
    '--color-background-inverted': ['#44283E', '#F1E4F0'],
    '--color-skeleton': ['#E4D5E0', '#593C5C'],
    '--color-track': ['#EADFE8', '#462E49'],
    '--color-overlay': ['#180F1980', '#000000B3'],
    '--color-overlay-hover': ['#44283E0C', '#F1E4F00C'],
    '--color-overlay-pressed': ['#44283E19', '#F1E4F019'],
    '--color-tint-hover': ['#44283E', '#F1E4F0'],
    '--color-accent': [accent.light[35], accent.dark[75]],
    '--color-on-accent': [white, accent.dark[10]],
    '--color-accent-muted': [accent.light[95], accent.dark[20]],
    '--color-text-accent': [accent.light[30], accent.dark[80]],
    '--color-icon-accent': [accent.light[30], accent.dark[80]],
  },
});
