/* global fetch */
import console from 'node:console';
import { setTimeout as delay } from 'node:timers/promises';
import assert from 'node:assert/strict';
import { spawn, spawnSync, execFileSync } from 'node:child_process';
import { randomBytes } from 'node:crypto';
import {
  cpSync,
  existsSync,
  lstatSync,
  mkdirSync,
  mkdtempSync,
  openSync,
  closeSync,
  readFileSync,
  readdirSync,
  realpathSync,
  rmSync,
  statSync,
  writeFileSync,
} from 'node:fs';
import { findPackageJSON } from 'node:module';
import { createServer } from 'node:net';
import { tmpdir } from 'node:os';
import { dirname, join, resolve } from 'node:path';
import process from 'node:process';
import { fileURLToPath } from 'node:url';
import { verifyParagraph } from '../tests/plugin-fixtures/plugin-consumer/browser.mjs';

const workspace = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const keep = process.argv.includes('--keep');
const root = realpathSync(
  mkdtempSync(join(tmpdir(), 'laraloop-056-consumer-')),
);
const host = join(root, 'host');
const archives = join(root, 'archives');
const fixture = join(workspace, 'tests/plugin-fixtures/plugin-consumer');
const source = join(workspace, 'examples/paragraph');
const author = join(root, 'author');
const json = (path) => JSON.parse(readFileSync(path, 'utf8'));
const save = (path, value, secret = false) => {
  mkdirSync(dirname(path), { recursive: true });
  writeFileSync(
    path,
    typeof value === 'string' ? value : `${JSON.stringify(value, null, 2)}\n`,
    { mode: secret ? 0o600 : 0o644 },
  );
};
const env = {
  ...process.env,
  COMPOSER_HOME: join(root, 'composer-home'),
  COMPOSER_AUTH: '{}',
};
let sequence = 0;
async function run(command, args, cwd = host, overrides = {}) {
  const name = `${++sequence}-${command.split('/').at(-1)}`;
  const log = join(root, 'logs', `${name}.log`);
  mkdirSync(dirname(log), { recursive: true });
  const fd = openSync(log, 'w');
  try {
    await new Promise((done, reject) => {
      const child = spawn(command, args, {
        cwd,
        env: { ...env, ...overrides },
        stdio: ['ignore', fd, fd],
      });
      child.once('error', reject);
      child.once('exit', (code) =>
        code === 0
          ? done()
          : reject(new Error(`${name} exited ${code}: ${log}`)),
      );
    });
  } finally {
    closeSync(fd);
  }
  return readFileSync(log, 'utf8');
}
function noSymlinks(directory) {
  for (const entry of readdirSync(directory)) {
    const file = join(directory, entry);
    const stat = lstatSync(file);
    assert.equal(stat.isSymbolicLink(), false, `Unexpected symlink: ${file}`);
    if (stat.isDirectory()) noSymlinks(file);
  }
}
async function inspectPlugin(version) {
  const archive = join(archives, `laraloop-examples-paragraph-${version}.zip`);
  const unpacked = join(root, `inspect-${version}`);
  mkdirSync(unpacked);
  await run('unzip', ['-q', archive, '-d', unpacked], root);
  noSymlinks(unpacked);
  const composer = json(join(unpacked, 'composer.json'));
  assert.equal(composer.name, 'laraloop-examples/paragraph');
  assert.equal(composer.version, version);
  assert.equal(
    composer.autoload['psr-4']['LaraloopExamples\\Paragraph\\'],
    'src/',
  );
  assert.ok(existsSync(join(unpacked, 'src/Fields/Paragraph.php')));
  assert.ok(existsSync(join(unpacked, 'src/Entries/ParagraphEntry.php')));
  const tgz = join(
    unpacked,
    'frontend',
    `laraloop-examples-paragraph-${version}.tgz`,
  );
  const entries = await run('tar', ['-tzf', tgz], root);
  assert.doesNotMatch(entries, /node_modules|package\/src\/|\.env|workspace/);
  await run('tar', ['-xzf', tgz, '-C', unpacked], root);
  noSymlinks(join(unpacked, 'package'));
  const js = json(join(unpacked, 'package/package.json'));
  assert.equal(js.name, '@laraloop-examples/paragraph');
  assert.equal(js.version, version);
  assert.equal(js.exports['.'].types, './dist/index.d.ts');
  for (const target of Object.values(js.exports).flatMap(Object.values))
    assert.ok(existsSync(join(unpacked, 'package', target)), target);
  assert.ok(js.sideEffects.includes('**/*.css'));
  assert.match(
    readFileSync(join(unpacked, 'package/dist/style.css'), 'utf8'),
    /white-space:\s*pre-wrap/,
  );
  assert.doesNotMatch(
    readFileSync(join(unpacked, 'package/dist/index.js'), 'utf8'),
    /stylex\.create|@laraloop\/core\//,
  );
  assert.equal(js.devDependencies, undefined);
  return {
    version,
    composerBytes: statSync(archive).size,
    frontendBytes: statSync(tgz).size,
  };
}
function databaseEnvironment(overrides = {}) {
  return JSON.parse(
    execFileSync('php', ['artisan', 'fixture:environment'], {
      cwd: host,
      env: { ...env, ...overrides },
      encoding: 'utf8',
    }).trim(),
  );
}
async function freePort() {
  return new Promise((done, reject) => {
    const server = createServer();
    server.once('error', reject);
    server.listen(0, '127.0.0.1', () => {
      const port = server.address().port;
      server.close(() => done(port));
    });
  });
}
let server;
let complete = false;
try {
  console.log(`Isolated qualification: ${root}`);
  mkdirSync(archives);
  // Pack the current frontend and the committed PHP distribution separately.
  // Composer artifact repositories need the version normally supplied by the tag.
  const version = json(join(workspace, 'frontend/package.json')).version;
  const phpZip = join(archives, 'laraloop-laraloop-' + version + '.zip');
  await run(
    'git',
    ['archive', '--format=zip', '--output=' + phpZip, 'HEAD'],
    workspace,
  );
  await run(
    'php',
    [
      '-r',
      `
    $zip = new ZipArchive();
    if ($zip->open($argv[1]) !== true) exit(1);
    $manifest = json_decode($zip->getFromName('composer.json'),true,512,JSON_THROW_ON_ERROR);
    $manifest['version'] = $argv[2];
    $zip->addFromString('composer.json',json_encode($manifest,JSON_THROW_ON_ERROR));
    if (!$zip->close()) exit(1);
  `,
      phpZip,
      version,
    ],
    root,
  );
  await run(
    'pnpm',
    ['pack', '--pack-destination', root],
    join(workspace, 'frontend'),
  );
  const coreDependency =
    '@laraloop/core@file:' + join(root, 'laraloop-core-' + version + '.tgz');
  const authorFrontend = join(author, 'frontend');
  for (const name of [
    'src',
    'README.md',
    'composer.json',
    'frontend/package.json',
    'frontend/tsconfig.json',
    'frontend/vite.config.ts',
    'frontend/src',
  ]) {
    cpSync(join(source, name), join(author, name), { recursive: true });
  }
  await run(
    'composer',
    ['config', 'repositories.core', 'artifact', archives],
    author,
  );
  await run(
    'composer',
    ['install', '--prefer-dist', '--no-interaction'],
    author,
  );
  assert.equal(
    json(join(author, 'composer.lock')).packages.find(
      (p) => p.name === 'laraloop/laraloop',
    ).dist.type,
    'zip',
  );
  cpSync(
    join(fixture, 'pnpm-workspace.yaml'),
    join(authorFrontend, 'pnpm-workspace.yaml'),
  );
  await run('pnpm', ['add', '--save-dev', coreDependency], authorFrontend);
  assert.ok(
    realpathSync(
      join(authorFrontend, 'node_modules/@laraloop/core'),
    ).startsWith(authorFrontend + '/'),
  );
  const binary = join(author, 'vendor/bin/laraloop-pack-plugin');
  await run(
    process.execPath,
    [join(workspace, 'scripts/fixtures/check-plugin-packaging.mjs'), binary],
    root,
  );
  const manifests = [
    join(author, 'composer.json'),
    join(authorFrontend, 'package.json'),
  ];
  const originals = manifests.map((path) => readFileSync(path, 'utf8'));
  async function pack(version) {
    const output = join(
      author,
      'dist',
      `laraloop-examples-paragraph-${version}.zip`,
    );
    const log = await run(binary, [`--version=${version}`], author);
    assert.ok(log.includes(output));
    assert.deepEqual(
      manifests.map((path) => readFileSync(path, 'utf8')),
      originals,
    );
    cpSync(
      output,
      join(archives, `laraloop-examples-paragraph-${version}.zip`),
    );
    return inspectPlugin(version);
  }
  const releases = [await pack('0.1.0')];
  const duplicate = spawnSync(binary, ['--version=0.1.0'], {
    cwd: author,
    env,
    encoding: 'utf8',
  });
  assert.equal(duplicate.status, 1);
  assert.match(duplicate.stderr, /Release already exists/);
  const firstArchive = 'laraloop-examples-paragraph-0.1.0.zip';
  assert.deepEqual(
    readFileSync(join(author, 'dist', firstArchive)),
    readFileSync(join(archives, firstArchive)),
  );
  console.log('Archives qualified; creating one external Laravel host.');
  await run(
    'composer',
    [
      'create-project',
      'laravel/laravel',
      host,
      '^13.0',
      '--no-install',
      '--no-scripts',
      '--no-interaction',
    ],
    root,
  );
  const composer = json(join(host, 'composer.json'));
  composer.require.php = '^8.3';
  composer.require['laravel/framework'] = '^13.46';
  composer.require['laraloop/laraloop'] = version;
  composer.require['laraloop-examples/paragraph'] = '0.1.0';
  composer.config.platform = { php: '8.3.33' };
  composer.repositories = [{ type: 'artifact', url: archives }];
  save(join(host, 'composer.json'), composer);
  const port = await freePort();
  const base = `http://127.0.0.1:${port}`;
  const credentials = {
    email: 'admin@example.com',
    password: randomBytes(18).toString('hex'),
  };
  save(join(root, 'credentials.json'), credentials, true);
  const database = join(host, 'database/plugin.sqlite');
  save(
    join(host, '.env'),
    `APP_NAME="Paragraph plugin"\nAPP_ENV=local\nAPP_KEY=base64:${randomBytes(32).toString('base64')}\nAPP_DEBUG=false\nAPP_URL=${base}\nAPP_LOCALE=en\nDB_CONNECTION=sqlite\nDB_DATABASE=${database}\nSESSION_DRIVER=database\nCACHE_STORE=file\nQUEUE_CONNECTION=sync\nMAIL_MAILER=array\nINERTIA_SSR_ENABLED=false\nFIXTURE_PASSWORD=${credentials.password}\n`,
    true,
  );
  await run('composer', ['install', '--prefer-dist', '--no-interaction']);
  for (const name of [
    'app',
    'database',
    'routes',
    'resources',
    'tests',
    'vite.config.ts',
    'tsconfig.json',
  ])
    cpSync(join(fixture, name), join(host, name), { recursive: true });
  rmSync(join(host, 'vite.config.js'), { force: true });
  // Leave the skeleton's own User, factory and bootstrap intact.
  const core = json(
    join(authorFrontend, 'node_modules/@laraloop/core/package.json'),
  );
  save(join(host, 'package.json'), {
    private: true,
    type: 'module',
    packageManager: json(join(workspace, 'package.json')).packageManager,
    dependencies: { ...core.peerDependencies },
    devDependencies: {
      vite: '8.3.7',
      'laravel-vite-plugin': '3.2.0',
      '@vitejs/plugin-react': '6.1.2',
      typescript: '6.0.3',
      '@types/react': '19.3.0',
      '@types/react-dom': '19.3.0',
    },
  });
  cpSync(
    join(fixture, 'pnpm-workspace.yaml'),
    join(host, 'pnpm-workspace.yaml'),
  );
  async function frontend(version) {
    await run('pnpm', [
      'add',
      coreDependency,
      `@laraloop-examples/paragraph@file:vendor/laraloop-examples/paragraph/frontend/laraloop-examples-paragraph-${version}.tgz`,
    ]);
    await run('pnpm', ['exec', 'tsc', '--noEmit']);
    await run('pnpm', ['exec', 'vite', 'build']);
    assert.equal(
      json(join(host, 'node_modules/@laraloop-examples/paragraph/package.json'))
        .version,
      version,
    );
    const resolvePackage = (name, from) =>
      realpathSync(findPackageJSON(name, from));
    const hostManifest = join(host, 'package.json');
    const pluginManifest = resolvePackage(
      '@laraloop-examples/paragraph',
      hostManifest,
    );
    const coreManifest = resolvePackage('@laraloop/core', hostManifest);
    for (const peer of Object.keys(json(pluginManifest).peerDependencies)) {
      const installed = resolvePackage(peer, hostManifest);
      assert.equal(
        resolvePackage(peer, pluginManifest),
        installed,
        `Paragraph resolves a different ${peer}`,
      );
      if (peer !== '@laraloop/core')
        assert.equal(
          resolvePackage(peer, coreManifest),
          installed,
          `Core resolves a different ${peer}`,
        );
    }
    console.log(`Shared peer paths verified for Paragraph ${version}.`);
    assert.equal(
      existsSync(join(host, 'node_modules/@stylexjs/unplugin')),
      false,
    );
    assert.equal(
      existsSync(join(host, 'node_modules/@astryxdesign/cli')),
      false,
    );
    assert.doesNotMatch(
      readFileSync(join(host, 'pnpm-lock.yaml'), 'utf8'),
      /workspace:|link:|Worktrees/,
    );
  }
  await frontend('0.1.0');
  noSymlinks(join(host, 'vendor/laraloop-examples/paragraph'));
  noSymlinks(join(host, 'vendor/laraloop/laraloop'));
  save(database, '');
  const effective = databaseEnvironment();
  assert.deepEqual(effective, {
    environment: 'local',
    driver: 'sqlite',
    database,
    base: host,
  });
  console.log(`Verified demo database: ${effective.database}`);
  await run('php', ['artisan', 'migrate', '--force']);
  await run('php', ['artisan', 'db:seed', '--force']);
  // HTTP tests use an independent in-memory SQLite connection, never the preview database.
  const testing = {
    APP_ENV: 'testing',
    DB_DATABASE: ':memory:',
    SESSION_DRIVER: 'array',
    CACHE_STORE: 'array',
  };
  assert.deepEqual(databaseEnvironment(testing), {
    environment: 'testing',
    driver: 'sqlite',
    database: ':memory:',
    base: host,
  });
  console.log(
    (
      await run(
        'php',
        ['vendor/bin/phpunit', '--filter=ParagraphTest'],
        host,
        testing,
      )
    ).trim(),
  );
  const fd = openSync(join(root, 'server.log'), 'a');
  server = spawn(
    'php',
    [
      '-S',
      `127.0.0.1:${port}`,
      join(
        host,
        'vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php',
      ),
    ],
    {
      cwd: join(host, 'public'),
      env,
      detached: true,
      stdio: ['ignore', fd, fd],
    },
  );
  closeSync(fd);
  server.unref();
  for (let attempt = 0; ; attempt++) {
    try {
      const response = await fetch(`${base}/admin/login`);
      assert.equal(response.status, 200);
      break;
    } catch (error) {
      if (attempt === 80) throw error;
      await delay(250);
    }
  }
  const before = await verifyParagraph({
    base,
    credentials,
    output: root,
    revision: '0.1.0',
  });
  console.log(
    'Create/Edit/Detail qualified; updating the same host and database.',
  );
  const entry = join(authorFrontend, 'src/ParagraphEntryContent.tsx');
  const original = readFileSync(entry, 'utf8');
  assert.match(original, /whiteSpace: 'pre-wrap'/);
  save(
    entry,
    original.replace(
      "whiteSpace: 'pre-wrap'",
      "whiteSpace: 'pre-wrap', fontWeight: 600",
    ),
  );
  releases.push(await pack('0.1.1'));
  await run('composer', [
    'require',
    'laraloop-examples/paragraph:0.1.1',
    '--prefer-dist',
    '--no-interaction',
  ]);
  await frontend('0.1.1');
  assert.equal(
    json(join(host, 'composer.lock')).packages.find(
      (p) => p.name === 'laraloop-examples/paragraph',
    ).version,
    '0.1.1',
  );
  assert.doesNotMatch(
    readFileSync(join(host, 'pnpm-lock.yaml'), 'utf8'),
    /laraloop-examples-paragraph-0\.1\.0/,
  );
  const after = await verifyParagraph({
    base,
    credentials,
    output: root,
    revision: '0.1.1',
    previous: before,
  });
  console.log(
    (
      await run(
        'php',
        ['vendor/bin/phpunit', '--filter=ParagraphTest'],
        host,
        testing,
      )
    ).trim(),
  );
  save(join(root, 'result.json'), {
    base,
    host,
    database,
    pid: server.pid,
    releases,
    coreBytes: statSync(phpZip).size,
    before,
    after,
    credentialsFile: join(root, 'credentials.json'),
  });
  complete = true;
  console.log(
    `PASS. ${base}/admin/posts/create\nDetail: ${base}/admin/posts/${after.id}\nCredentials: ${join(root, 'credentials.json')}\nEvidence: ${join(root, 'result.json')}`,
  );
} finally {
  if (!keep || !complete) {
    if (server) server.kill('SIGTERM');
    // Keep failed logs for diagnosis. Successful ephemeral runs remove only their own directory.
    if (complete) rmSync(root, { recursive: true, force: true });
  }
}
