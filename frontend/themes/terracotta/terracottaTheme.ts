import { defineTheme } from '@astryxdesign/core/theme';
import { neutralTheme } from '@astryxdesign/theme-neutral/built';
import { palette, white } from './palette';

const { accent } = palette;

export const terracottaTheme = defineTheme({
  name: 'laraloop-terracotta',
  extends: neutralTheme,
  // Neutral owns component styling, status colors and chart categories.
  // These overrides only tint surfaces and pair solid accents with readable text.
  tokens: {
    '--color-background-body': ['#FAF3EF', '#1B110E'],
    '--color-background-surface': ['#FFFDFB', '#251813'],
    '--color-background-card': ['#FFFDFB', '#30201A'],
    '--color-background-popover': ['#FFFDFB', '#39271F'],
    '--color-background-muted': ['#F5E9E1', '#3B271F'],
    '--color-text-primary': ['#4B2D23', '#F6E7DE'],
    '--color-icon-primary': ['#4B2D23', '#F6E7DE'],
    '--color-text-secondary': ['#745A4D', '#CDB2A3'],
    '--color-icon-secondary': ['#745A4D', '#CDB2A3'],
    '--color-text-disabled': ['#A88E7F', '#90705F'],
    '--color-icon-disabled': ['#A88E7F', '#90705F'],
    '--color-neutral': ['#EFDFD5', '#4B3126'],
    '--color-border': ['#4B2D2324', '#EFD1BE29'],
    '--color-border-emphasized': ['#947966', '#A7846F'],
    '--color-background-inverted': ['#4B2D23', '#F6E7DE'],
    '--color-skeleton': ['#E8D4C6', '#5E3F30'],
    '--color-track': ['#EFDFD5', '#4B3126'],
    '--color-overlay': ['#1B110E80', '#000000B3'],
    '--color-overlay-hover': ['#4B2D230C', '#F6E7DE0C'],
    '--color-overlay-pressed': ['#4B2D2319', '#F6E7DE19'],
    '--color-tint-hover': ['#4B2D23', '#F6E7DE'],
    '--color-accent': [accent.light[35], accent.dark[75]],
    '--color-on-accent': [white, accent.dark[10]],
    '--color-accent-muted': [accent.light[95], accent.dark[20]],
    '--color-text-accent': [accent.light[30], accent.dark[80]],
    '--color-icon-accent': [accent.light[30], accent.dark[80]],
  },
});
