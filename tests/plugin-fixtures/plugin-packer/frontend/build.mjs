import { copyFileSync, mkdirSync } from 'node:fs';

mkdirSync('dist');
copyFileSync('../design/note.css', 'dist/style.css');
