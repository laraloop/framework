import { defineTheme } from '@astryxdesign/core/theme';
import { neutralTheme } from '@astryxdesign/theme-neutral/built';
import { palette, white } from './palette';

const { accent } = palette;

export const sageTheme = defineTheme({
  name: 'laraloop-sage',
  extends: neutralTheme,
  // Neutral owns component styling, status colors and chart categories.
  // These overrides only tint surfaces and pair solid accents with readable text.
  tokens: {
    '--color-background-body': ['#F0F4F0', '#0C140F'],
    '--color-background-surface': ['#FFFFFF', '#121C15'],
    '--color-background-card': ['#FFFFFF', '#19271E'],
    '--color-background-popover': ['#FFFFFF', '#203025'],
    '--color-background-muted': ['#E8EFE9', '#1D2F23'],
    '--color-text-primary': ['#203D2A', '#E0ECE2'],
    '--color-icon-primary': ['#203D2A', '#E0ECE2'],
    '--color-text-secondary': ['#506657', '#A4BAAA'],
    '--color-icon-secondary': ['#506657', '#A4BAAA'],
    '--color-text-disabled': ['#86978B', '#5D7664'],
    '--color-icon-disabled': ['#86978B', '#5D7664'],
    '--color-neutral': ['#E0EAE2', '#293F30'],
    '--color-border': ['#203D2A24', '#BDD7C329'],
    '--color-border-emphasized': ['#758979', '#718D79'],
    '--color-background-inverted': ['#203D2A', '#E0ECE2'],
    '--color-skeleton': ['#D7E3D9', '#324F3C'],
    '--color-track': ['#E0EAE2', '#293F30'],
    '--color-overlay': ['#07101680', '#000000B3'],
    '--color-overlay-hover': ['#203D2A0C', '#E0ECE20C'],
    '--color-overlay-pressed': ['#203D2A19', '#E0ECE219'],
    '--color-tint-hover': ['#203D2A', '#E0ECE2'],
    '--color-accent': [accent.light[35], accent.dark[75]],
    '--color-on-accent': [white, accent.dark[10]],
    '--color-accent-muted': [accent.light[95], accent.dark[20]],
    '--color-text-accent': [accent.light[30], accent.dark[80]],
    '--color-icon-accent': [accent.light[30], accent.dark[80]],
  },
});
