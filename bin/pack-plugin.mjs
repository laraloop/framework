import { execFileSync } from 'node:child_process';
import {
  cpSync,
  existsSync,
  globSync,
  linkSync,
  lstatSync,
  mkdirSync,
  mkdtempSync,
  readdirSync,
  readFileSync,
  rmSync,
  symlinkSync,
  writeFileSync,
} from 'node:fs';
import {
  basename,
  isAbsolute,
  join,
  normalize,
  relative,
  resolve,
} from 'node:path';
import process from 'node:process';
import { parseArgs } from 'node:util';

const readManifest = (file) => JSON.parse(readFileSync(file, 'utf8'));
const writeManifest = (file, manifest) =>
  writeFileSync(file, JSON.stringify(manifest, null, 2) + '\n');

function copyReleaseFile(source, destination, include = () => true) {
  cpSync(source, destination, {
    recursive: true,
    filter(path) {
      if (!include(path)) return false;
      if (lstatSync(path).isSymbolicLink())
        throw new Error(`Unexpected symlink in release: ${path}`);
      return true;
    },
  });
}

function copyDocuments(source, destination) {
  for (const entry of readdirSync(source)) {
    if (
      /^(README(?:\..+)?|(?:LICENSE|LICENCE|NOTICE|COPYING|ATTRIBUTION)(?:[.-].+)?)$/i.test(
        entry,
      )
    )
      copyReleaseFile(join(source, entry), join(destination, entry));
  }
}

// Composer paths are relative to the plugin root; classmap also accepts wildcards.
function composerRuntimePaths(php, source, vendorDir) {
  const autoload = php.autoload ?? {};
  const paths = new Map();
  const exclude = (match) => skipRuntime(match, vendorDir);
  for (const file of [...(autoload.files ?? []), ...[php.bin ?? []].flat()])
    paths.set(localPath(file), 'file');
  for (const dir of [
    ...Object.values(autoload['psr-4'] ?? {}).flat(),
    ...Object.values(autoload['psr-0'] ?? {}).flat(),
    ...(php['include-path'] ?? []),
  ])
    paths.set(localPath(dir), 'directory');
  for (const pattern of autoload.classmap ?? []) {
    const path = localPath(pattern);
    const matches = path.includes('*')
      ? // The glob walker can emit a final wildcard match without visiting it.
        globSync(path, { cwd: source, exclude }).filter(
          (match) => !exclude(match),
        )
      : [path];
    if (!matches.length)
      throw new Error(`No files match Composer classmap: ${pattern}`);
    for (const match of matches) {
      paths.set(
        match,
        lstatSync(join(source, match)).isDirectory() ? 'directory' : 'file',
      );
    }
  }
  return paths;
}

function localPath(value) {
  const path = normalize(value || '.').replace(/\/$/, '') || '.';
  if (isAbsolute(value) || path === '..' || path.startsWith('../'))
    throw new Error(`Composer path outside the plugin: ${value}`);
  return path;
}

function skipRuntime(path, vendorDir) {
  const parts = path.split('/');
  return (
    path === vendorDir ||
    path.startsWith(vendorDir + '/') ||
    ['vendor', 'dist'].includes(parts[0]) ||
    parts.some(
      (part) =>
        ['node_modules', '.git', '.npmrc', 'auth.json'].includes(part) ||
        /^\.env(?:\.|$)/.test(part) ||
        part.startsWith('.laraloop-build-'),
    )
  );
}

function stagePhp(source, payload, required, vendorDir) {
  const roots = ['src', 'lang', 'resources', ...required.keys()];
  // Walk from the root so relative paths and broad PSR mappings keep their layout.
  for (const name of readdirSync(source)) {
    if (skipRuntime(name, vendorDir) || name === 'composer.json') continue;
    copyReleaseFile(join(source, name), join(payload, name), (path) => {
      const rel = relative(source, path);
      if (skipRuntime(rel, vendorDir)) return false;
      if (
        roots.some(
          (root) =>
            root === rel ||
            rel.startsWith(root + '/') ||
            root.startsWith(rel + '/'),
        )
      )
        return true;
      // A package-root mapping may resolve PHP anywhere. Keep unrelated root files private.
      return (
        name !== 'frontend' &&
        required.has('.') &&
        (lstatSync(path).isDirectory() || /\.(php|inc|hh)$/i.test(rel))
      );
    });
  }
  copyDocuments(source, payload);
}

function pack() {
  const {
    values: { version },
  } = parseArgs({ options: { version: { type: 'string' } } });
  if (!/^(0|[1-9]\d*)\.(0|[1-9]\d*)\.(0|[1-9]\d*)$/.test(version ?? ''))
    throw new Error('Usage: vendor/bin/laraloop-pack-plugin --version=X.Y.Z');

  const source = process.cwd();
  const frontend = join(source, 'frontend');
  const php = readManifest(join(source, 'composer.json'));
  const js = readManifest(join(frontend, 'package.json'));
  if (
    !/^[a-z0-9][a-z0-9_.-]*\/[a-z0-9][a-z0-9_.-]*$/.test(php.name ?? '') ||
    !/^(?:@[a-z0-9][a-z0-9_.-]*\/)?[a-z0-9][a-z0-9_.-]*$/.test(js.name ?? '')
  )
    throw new Error(
      'Expected package names in composer.json and frontend/package.json.',
    );
  if (!js.scripts?.build) throw new Error('Missing frontend build script.');

  const archiveName = php.name.replace('/', '-') + '-' + version;
  const output = resolve(source, 'dist');
  const release = join(output, archiveName + '.zip');
  if (existsSync(release))
    throw new Error(`Release already exists: ${release}`);
  mkdirSync(output, { recursive: true });
  const vendorDir = relative(
    source,
    execFileSync(
      'composer',
      ['config', '--absolute', '--no-plugins', '--no-scripts', 'vendor-dir'],
      { cwd: source, encoding: 'utf8' },
    ).trim(),
  );
  const required = composerRuntimePaths(php, source, vendorDir);
  const staging = mkdtempSync(join(output, '.pack-'));
  let build;
  try {
    // A sibling of frontend/ resolves ../design and other project inputs just as the author's build does.
    build = mkdtempSync(join(source, '.laraloop-build-'));
    const compiled = join(staging, 'compiled');
    const payload = join(staging, 'package');
    const tarballs = join(payload, 'frontend');
    mkdirSync(compiled);
    mkdirSync(tarballs, { recursive: true });
    stagePhp(source, payload, required, vendorDir);

    // Resolve build tools from the plugin's own install and stamp only the staged manifest.
    cpSync(frontend, build, {
      recursive: true,
      filter: (path) =>
        !['node_modules', 'dist', '.git'].includes(basename(path)) &&
        !basename(path).startsWith('.env'),
    });
    js.version = version;
    writeManifest(join(build, 'package.json'), js);
    symlinkSync(
      join(frontend, 'node_modules'),
      join(build, 'node_modules'),
      'dir',
    );
    execFileSync('pnpm', ['run', 'build'], { cwd: build, stdio: 'inherit' });

    copyReleaseFile(join(build, 'dist'), join(compiled, 'dist'));
    copyDocuments(source, compiled);
    copyDocuments(frontend, compiled);
    delete js.devDependencies;
    delete js.scripts;
    writeManifest(join(compiled, 'package.json'), js);
    execFileSync('pnpm', ['pack', '--pack-destination', tarballs], {
      cwd: compiled,
      stdio: 'inherit',
    });
    const tarball =
      js.name.replace(/^@/, '').replace('/', '-') + '-' + version + '.tgz';
    if (!existsSync(join(tarballs, tarball)))
      throw new Error(`Missing frontend archive: ${tarball}`);

    const tarballPath = 'frontend/' + tarball;
    // Preserve Composer exclusions and re-include only the generated frontend archive.
    if (php.archive?.exclude?.length)
      php.archive.exclude.push('!/' + tarballPath);
    for (const key of [
      'require-dev',
      'autoload-dev',
      'repositories',
      'config',
      'scripts',
    ])
      delete php[key];
    php.version = version;
    writeManifest(join(payload, 'composer.json'), php);
    execFileSync(
      'composer',
      [
        'archive',
        '--format=zip',
        '--no-plugins',
        '--no-scripts',
        `--file=${archiveName}`,
        `--dir=${staging}`,
      ],
      { cwd: payload, stdio: 'inherit' },
    );
    const archive = join(staging, archiveName + '.zip');
    required.set('composer.json', 'file');
    required.set(tarballPath, 'file');
    execFileSync(
      'php',
      [join(import.meta.dirname, 'check-plugin-archive.php'), archive],
      {
        input: JSON.stringify(Object.fromEntries(required)),
        stdio: ['pipe', 'inherit', 'inherit'],
      },
    );
    // Publish the verified ZIP exclusively, even when two builds finish together.
    linkSync(archive, release);
    process.stdout.write(`Release prepared: ${release}\n`);
  } finally {
    if (build) rmSync(build, { recursive: true, force: true });
    rmSync(staging, { recursive: true, force: true });
  }
}

try {
  pack();
} catch (error) {
  process.stderr.write(`${error.message}\n`);
  process.exitCode = 1;
}
