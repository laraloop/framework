import { defineTheme } from '@astryxdesign/core/theme';
import { neutralTheme } from '@astryxdesign/theme-neutral/built';
import { palette, white } from './palette';

const { accent } = palette;

export const indigoTheme = defineTheme({
  name: 'laraloop-indigo',
  extends: neutralTheme,
  // Neutral owns component styling, status colors and chart categories.
  // These overrides only tint surfaces and pair solid accents with readable text.
  tokens: {
    '--color-background-body': ['#F2F3F9', '#0E1020'],
    '--color-background-surface': ['#FFFFFF', '#15182B'],
    '--color-background-card': ['#FFFFFF', '#1D2137'],
    '--color-background-popover': ['#FFFFFF', '#242940'],
    '--color-background-muted': ['#EBEDF7', '#252B45'],
    '--color-text-primary': ['#272947', '#E8EBFB'],
    '--color-icon-primary': ['#272947', '#E8EBFB'],
    '--color-text-secondary': ['#5A607B', '#ACB5D5'],
    '--color-icon-secondary': ['#5A607B', '#ACB5D5'],
    '--color-text-disabled': ['#8990AA', '#697595'],
    '--color-icon-disabled': ['#8990AA', '#697595'],
    '--color-neutral': ['#E4E7F3', '#303854'],
    '--color-border': ['#27294724', '#D0D5FF29'],
    '--color-border-emphasized': ['#7B829C', '#7F8EB5'],
    '--color-background-inverted': ['#272947', '#E8EBFB'],
    '--color-skeleton': ['#DCE0EF', '#3D486C'],
    '--color-track': ['#E4E7F3', '#303854'],
    '--color-overlay': ['#0E102080', '#000000B3'],
    '--color-overlay-hover': ['#2729470C', '#E8EBFB0C'],
    '--color-overlay-pressed': ['#27294719', '#E8EBFB19'],
    '--color-tint-hover': ['#272947', '#E8EBFB'],
    '--color-accent': [accent.light[35], accent.dark[75]],
    '--color-on-accent': [white, accent.dark[10]],
    '--color-accent-muted': [accent.light[95], accent.dark[20]],
    '--color-text-accent': [accent.light[30], accent.dark[80]],
    '--color-icon-accent': [accent.light[30], accent.dark[80]],
  },
});
