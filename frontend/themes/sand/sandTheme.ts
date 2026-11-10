import { defineTheme } from '@astryxdesign/core/theme';
import { neutralTheme } from '@astryxdesign/theme-neutral/built';
import { palette, white } from './palette';

const { accent } = palette;

export const sandTheme = defineTheme({
  name: 'laraloop-sand',
  extends: neutralTheme,
  // Neutral owns component styling, status colors and chart categories.
  // These overrides only tint surfaces and pair solid accents with readable text.
  tokens: {
    '--color-background-body': ['#F6F3ED', '#17130F'],
    '--color-background-surface': ['#FFFEFC', '#201A15'],
    '--color-background-card': ['#FFFEFC', '#2A221B'],
    '--color-background-popover': ['#FFFEFC', '#32291F'],
    '--color-background-muted': ['#EFE9DF', '#30261D'],
    '--color-text-primary': ['#3E3024', '#F0E7DB'],
    '--color-icon-primary': ['#3E3024', '#F0E7DB'],
    '--color-text-secondary': ['#6E5D4D', '#C0AE99'],
    '--color-icon-secondary': ['#6E5D4D', '#C0AE99'],
    '--color-text-disabled': ['#A09282', '#82705D'],
    '--color-icon-disabled': ['#A09282', '#82705D'],
    '--color-neutral': ['#EBE3D7', '#423426'],
    '--color-border': ['#3E302424', '#E8CFAD29'],
    '--color-border-emphasized': ['#917D67', '#9A8267'],
    '--color-background-inverted': ['#3E3024', '#F0E7DB'],
    '--color-skeleton': ['#E2D7C8', '#57432E'],
    '--color-track': ['#EBE3D7', '#423426'],
    '--color-overlay': ['#07101680', '#000000B3'],
    '--color-overlay-hover': ['#3E30240C', '#F0E7DB0C'],
    '--color-overlay-pressed': ['#3E302419', '#F0E7DB19'],
    '--color-tint-hover': ['#3E3024', '#F0E7DB'],
    '--color-accent': [accent.light[35], accent.dark[75]],
    '--color-on-accent': [white, accent.dark[10]],
    '--color-accent-muted': [accent.light[95], accent.dark[20]],
    '--color-text-accent': [accent.light[30], accent.dark[80]],
    '--color-icon-accent': [accent.light[30], accent.dark[80]],
  },
});
