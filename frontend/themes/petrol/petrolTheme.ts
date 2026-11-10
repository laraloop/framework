import { defineTheme } from '@astryxdesign/core/theme';
import { neutralTheme } from '@astryxdesign/theme-neutral/built';
import { palette, white } from './palette';

const { accent } = palette;

export const petrolTheme = defineTheme({
  name: 'laraloop-petrol',
  extends: neutralTheme,
  // Neutral owns component styling, status colors and chart categories.
  // These overrides only tint surfaces and pair solid accents with readable text.
  tokens: {
    '--color-background-body': ['#F0F5F7', '#030C11'],
    '--color-background-surface': ['#FFFFFF', '#061219'],
    '--color-background-card': ['#FFFFFF', '#0B1C25'],
    '--color-background-popover': ['#FFFFFF', '#102530'],
    '--color-background-muted': ['#EAF1F4', '#0E2531'],
    '--color-text-primary': ['#00293C', '#DCE9EF'],
    '--color-icon-primary': ['#00293C', '#DCE9EF'],
    '--color-text-secondary': ['#4C6470', '#9EB3BF'],
    '--color-icon-secondary': ['#4C6470', '#9EB3BF'],
    '--color-text-disabled': ['#82949E', '#57717F'],
    '--color-icon-disabled': ['#82949E', '#57717F'],
    '--color-neutral': ['#E3EDF1', '#163342'],
    '--color-border': ['#00293C24', '#A5D3EB29'],
    '--color-border-emphasized': ['#708794', '#607F90'],
    '--color-background-inverted': ['#00293C', '#DCE9EF'],
    '--color-skeleton': ['#D9E5EB', '#244454'],
    '--color-track': ['#E3EDF1', '#163342'],
    '--color-overlay': ['#07101680', '#000000B3'],
    '--color-overlay-hover': ['#00293C0C', '#DCE9EF0C'],
    '--color-overlay-pressed': ['#00293C19', '#DCE9EF19'],
    '--color-tint-hover': ['#00293C', '#DCE9EF'],
    '--color-accent': [accent.light[35], accent.dark[75]],
    '--color-on-accent': [white, accent.dark[10]],
    '--color-accent-muted': [accent.light[95], accent.dark[20]],
    '--color-text-accent': [accent.light[30], accent.dark[80]],
    '--color-icon-accent': [accent.light[30], accent.dark[80]],
  },
});
