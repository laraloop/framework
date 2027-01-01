import assert from 'node:assert/strict';
import { execFileSync, spawnSync } from 'node:child_process';
import {
  cpSync,
  existsSync,
  mkdirSync,
  mkdtempSync,
  readFileSync,
  rmSync,
  writeFileSync,
} from 'node:fs';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';
import process from 'node:process';
import { fileURLToPath, URL } from 'node:url';

// Exercise the Composer proxy installed from a core ZIP. Neither project needs Laravel.
const binary = resolve(process.argv[2]);
const root = mkdtempSync(join(tmpdir(), 'laraloop-056-packer-'));
try {
  const author = join(root, 'author');
  const consumer = join(root, 'consumer');
  cpSync(
    fileURLToPath(
      new URL('../../tests/plugin-fixtures/plugin-packer/', import.meta.url),
    ),
    author,
    { recursive: true },
  );
  const version = '1.2.3';
  const composerFile = join(author, 'composer.json');
  const jsFile = join(author, 'frontend/package.json');
  const composer = readFileSync(composerFile, 'utf8');
  const js = readFileSync(jsFile, 'utf8');
  execFileSync('composer', ['dump-autoload', '--no-plugins', '--no-scripts'], {
    cwd: author,
    stdio: 'inherit',
  });
  assert.ok(existsSync(join(author, 'deps/autoload.php')));
  execFileSync(binary, [`--version=${version}`], {
    cwd: author,
    stdio: 'inherit',
  });
  assert.equal(readFileSync(composerFile, 'utf8'), composer);
  assert.equal(readFileSync(jsFile, 'utf8'), js);

  mkdirSync(consumer);
  writeFileSync(
    join(consumer, 'composer.json'),
    JSON.stringify({
      require: { 'fixture/notes': version },
      repositories: [
        { type: 'artifact', url: join(author, 'dist') },
        { 'packagist.org': false },
      ],
    }),
  );
  execFileSync(
    'composer',
    ['install', '--no-interaction', '--no-plugins', '--no-scripts'],
    { cwd: consumer, stdio: 'inherit' },
  );
  const result = execFileSync(
    'php',
    [
      '-r',
      'require "vendor/autoload.php"; echo (new Fixture\\Notes\\Note)::class, " ", fixture_note_label();',
    ],
    { cwd: consumer, encoding: 'utf8' },
  );
  assert.equal(result, 'Fixture\\Notes\\Note Nota');
  const installed = join(consumer, 'vendor/fixture/notes');
  assert.equal(existsSync(join(installed, 'deps')), false);
  assert.equal(existsSync(join(installed, 'lang/en/notes.php')), false);
  assert.equal(existsSync(join(installed, 'frontend/build.mjs')), false);
  const css = execFileSync('tar', [
    '-xOzf',
    join(installed, 'frontend/fixture-note-1.2.3.tgz'),
    'package/dist/style.css',
  ]);
  assert.deepEqual(css, readFileSync(join(author, 'design/note.css')));

  const conflicting = JSON.parse(composer);
  conflicting.archive.exclude.push('/helpers.php');
  writeFileSync(composerFile, JSON.stringify(conflicting));
  const failed = spawnSync(binary, ['--version=1.2.4'], {
    cwd: author,
    encoding: 'utf8',
  });
  assert.equal(failed.status, 1);
  assert.match(
    failed.stderr,
    /Missing required file in Composer ZIP: helpers\.php/,
  );
  assert.doesNotMatch(failed.stdout, /Release prepared/);
  assert.equal(existsSync(join(author, 'dist/fixture-notes-1.2.4.zip')), false);
  process.stdout.write(
    'PASS: installed PHP autoload, translation, root build input, compiled tarball and archive exclusions.\n',
  );
} finally {
  rmSync(root, { recursive: true, force: true });
}
