import '@laraloop/core/style.css';
import '@laraloop-examples/paragraph/style.css';
import { createLaraloopApp } from '@laraloop/core';
import { registerParagraph } from '@laraloop-examples/paragraph';

void createLaraloopApp({ configure: registerParagraph });
