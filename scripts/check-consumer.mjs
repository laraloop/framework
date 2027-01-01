import { prepareThemes, verifyThemes } from './fixtures/check-panel-themes.mjs';
import { Buffer } from 'node:buffer';
import { mkdtempSync, readFileSync, readdirSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';
import { execFileSync, spawn } from 'node:child_process';
import { chromium, expect } from '@playwright/test';
import { openConsumerBrowser } from './consumer-browser.mjs';
import { once } from 'node:events';
import { setTimeout, clearTimeout } from 'node:timers';
import process from 'node:process';
import { URL } from 'node:url';
const root = process.cwd();
const directory = mkdtempSync(join(tmpdir(), 'laraloop-consumer-'));
const core = JSON.parse(
  readFileSync('frontend/package.json', 'utf8'),
);
function run(command, args, cwd) {
  execFileSync(command, args, { cwd, env: process.env, stdio: 'inherit' });
}
run(
  'pnpm',
  ['pack', '--pack-destination', directory],
  resolve(root, 'frontend'),
);
const archive = readdirSync(directory).find((file) => file.endsWith('.tgz'));
if (!archive) throw new Error('The package archive was not created.');
writeFileSync(
  join(directory, 'package.json'),
  JSON.stringify(
    {
      name: 'laraloop-consumer-check',
      private: true,
      type: 'module',
      dependencies: {
        '@laraloop/core': `file:./${archive}`,
        ...core.peerDependencies,
      },
      devDependencies: {
        typescript: '6.0.3',
        vite: '8.3.7',
        '@vitejs/plugin-react': '6.1.2',
        '@types/react': '19.3.0',
        '@types/react-dom': '19.3.0',
      },
    },
    null,
    2,
  ),
);
// A small Inertia payload exercises the public bootstrap and compiled Table styles.
// The consumer has no backend, source imports, aliases or StyleX compiler.
const messages = JSON.parse(
  execFileSync(
    'php',
    [
      '-r',
      'echo json_encode(require $argv[1]);',
      resolve(root, 'resources/lang/it/ui.php'),
    ],
    { encoding: 'utf8' },
  ),
);
const payload = {
  component: 'ResourceIndex',
  url: '/',
  version: null,
  clearHistory: false,
  encryptHistory: false,
  flash: {},
  props: {
    errors: {},
    panel: {
      key: 'consumer',
      theme: 'laraloop:neutral',
      label: 'Consumer',
      icon: 'laraloop:layout-panel-left',
      switcher: [
        {
          key: 'consumer',
          label: 'Consumer',
          icon: 'laraloop:layout-panel-left',
          url: null,
        },
      ],
      navigation: [],
      search: { recordsUrl: null, minQueryLength: 2 },
      notifications: {
        listUrl: '/consumer-notifications',
        unreadCountUrl: '/consumer-count',
        markAllReadUrl: '/consumer-read-all',
      },
    },
    resource: { key: 'records', label: 'Records' },
    localization: { locale: 'it', messages },
    links: { index: '/' },
    actions: { header: [], bulk: [] },
    table: {
      rowAction: null,
      columns: [
        {
          key: 'channels',
          type: 'badge-list',
          label: 'Channels',
          props: {},
          sortable: false,
          width: 200,
        },
        {
          key: 'quantity',
          width: 120,
          type: 'number',
          label: 'Quantity',
          props: {},
          sortable: false,
        },
        {
          key: 'title',
          minWidth: 180,
          type: 'text',
          label: 'Title',
          props: {},
          sortable: false,
        },
        {
          key: 'status',
          type: 'text',
          label: 'Status',
          props: {},
          sortable: false,
        },
      ],
      rows: [
        {
          key: '1',
          cells: {
            channels: { items: ['Web', 'Email'] },
            title: { text: 'Consumer record' },
            quantity: { text: '1.234,5' },
            status: { text: 'Draft' },
          },
          actions: [],
        },
      ],
      pagination: { page: 1, perPage: 25, total: 1, pageSizeOptions: [25] },
    },
    tableQuery: {
      valid: true,
      requestedSort: null,
      requestedPerPage: null,
      effectiveSort: null,
      errors: [],
      filters: [
        {
          field: 'status',
          operator: 'is',
          value: { type: 'enum', value: 'draft' },
        },
      ],
      config: {
        name: 'Search records',
        fields: [
          {
            key: 'status',
            label: 'Status',
            quickFilter: true,
            defaultOperator: 'is',
            operators: [
              {
                key: 'is',
                label: 'is',
                value: {
                  type: 'enum',
                  values: [{ value: 'draft', label: 'Draft' }],
                },
              },
            ],
          },
        ],
      },
    },
  },
};
const temporalFields = [
  {
    kind: 'field',
    name: 'day',
    type: 'date',
    label: 'Calendar day',
    props: { presentation: 'popover', min: '2026-01-01', max: null },
  },
  {
    kind: 'field',
    name: 'instant',
    type: 'date-time',
    label: 'Publication',
    props: {
      presentation: 'popover',
      hasSeconds: true,
      hourFormat: '24h',
      timeIncrement: 1,
      timeOptionInterval: null,
      timezone: 'Europe/Zurich',
      min: null,
      max: null,
    },
  },
  {
    kind: 'field',
    name: 'clock',
    type: 'time',
    label: 'Opening',
    props: {
      presentation: 'text-input',
      hasSeconds: true,
      hourFormat: '24h',
      increment: 1,
      min: null,
      max: null,
    },
  },
];
temporalFields.push(
  ...['file', 'image'].map((type) => ({
    kind: 'field',
    name: type,
    type,
    label: `Consumer ${type}`,
    props: {
      acceptedFileTypes: type === 'file' ? ['text/plain'] : ['image/png'],
      maxSize: 1024,
      mode: type === 'file' ? 'input' : 'dropzone',
      currentFile: null,
    },
  })),
);
temporalFields.push({
  kind: 'field',
  name: 'relatedTags',
  type: 'belongs-to-many',
  label: 'Related tags',
  props: {
    optionsUrl: '/relation-options',
    selectedOptions: [{ id: '0007', label: 'Consumer tag' }],
    placeholder: 'Search tags',
    minQueryLength: 1,
    debounceMs: 150,
    maxMenuItems: 10,
    hasEntriesOnFocus: false,
  },
});
const temporalFormPayload = {
  ...payload,
  component: 'ResourceForm',
  url: '/temporal-form.html',
  props: {
    ...payload.props,
    operation: 'create',
    formKey: 'temporal-consumer',
    submit: { method: 'post', url: '/unused' },
    form: {
      schema: temporalFields,
      values: {
        relatedTags: ['0007'],
        day: '2026-11-03',
        instant: '2026-11-04T00:07:45',
        clock: '10:07:45',
        file: { action: 'keep' },
        image: { action: 'keep' },
      },
      maxWidth: 720,
    },
  },
};
const temporalContent = [
  {
    key: 'instant',
    type: 'date-time',
    label: 'Publication',
    props: {},
    content: {
      text: '4 November 2026, 00:07:45',
      datetime: '2026-11-04T00:07:45+01:00',
    },
  },
  {
    key: 'clock',
    type: 'time',
    label: 'Opening',
    props: {},
    content: { text: '10:07:45', datetime: '10:07:45' },
  },
];
temporalContent.push({
  key: 'document',
  type: 'file',
  label: 'Document',
  props: {},
  content: {
    name: 'Consumer document.txt',
    size: 12,
    downloadUrl: '/download',
  },
});
payload.props.table.columns.push({
  key: 'document',
  type: 'file',
  label: 'Document',
  props: {},
  sortable: false,
});
payload.props.table.rows[0].cells.document = {
  name: 'Consumer document.txt',
  size: 12,
  downloadUrl: '/download',
};
temporalContent.push(
  {
    key: 'author',
    type: 'belongs-to',
    label: 'Author',
    props: {},
    content: { label: 'Consumer author', url: '/author' },
  },
  {
    key: 'relatedTags',
    type: 'belongs-to-many',
    label: 'Related tags',
    props: {},
    content: {
      items: [
        { label: 'Consumer tag', url: '/tag' },
        { label: 'Unavailable relation', url: null },
      ],
    },
  },
);
const temporalDetailPayload = {
  ...payload,
  component: 'ResourceDetail',
  url: '/temporal-detail.html',
  props: {
    ...payload.props,
    recordKey: '1',
    recordNavigation: { items: [], activeKey: 'detail' },
    detail: {
      schema: temporalContent.map((entry) => ({ ...entry, kind: 'entry' })),
    },
  },
};
payload.props.table.columns.push(
  ...temporalContent.map(({ key, type, label, props }) => ({
    key,
    type,
    label,
    props,
    sortable: false,
  })),
);
Object.assign(
  payload.props.table.rows[0].cells,
  Object.fromEntries(
    temporalContent.map((entry) => [entry.key, entry.content]),
  ),
);
payload.props.tableQuery.config.fields.push(
  ...['date', 'date-time'].map((renderer) => ({
    key: renderer,
    label: renderer,
    quickFilter: false,
    defaultOperator: 'is',
    operators: [
      {
        key: 'is',
        label: 'is',
        value: {
          type: 'custom',
          renderer,
          props: { label: renderer, timezone: 'Europe/Zurich' },
        },
      },
    ],
  })),
);
const hasOnePayload = {
  ...temporalDetailPayload,
  component: 'ResourceHasOne',
  url: '/has-one.html',
  props: {
    ...temporalDetailPayload.props,
    relation: {
      key: 'profile',
      label: 'Profile',
      resourceKey: 'profiles',
      url: '/has-one.html',
      record: { key: 'profile-1', title: 'Packed profile' },
      detail: temporalDetailPayload.props.detail,
      actions: [],
    },
  },
};
for (const [name, data] of [
  ['temporal-form', temporalFormPayload],
  ['temporal-detail', temporalDetailPayload],
  ['has-one', hasOnePayload],
]) {
  writeFileSync(
    join(directory, name + '.html'),
    `<html><body><script type="application/json" data-page="app">${JSON.stringify(data).replaceAll('<', '\\u003c')}</script><div id="app"></div><script type="module" src="/main.tsx"></script></body></html>`,
  );
}
const dashboardPayload = {
  ...payload,
  component: 'Dashboard',
  url: '/dashboard.html',
  props: {
    errors: {},
    panel: {
      key: 'consumer',
      theme: 'laraloop:neutral',
      label: 'Consumer',
      icon: 'laraloop:layout-panel-left',
      switcher: [
        {
          key: 'consumer',
          label: 'Consumer',
          icon: 'laraloop:layout-panel-left',
          url: null,
        },
      ],
      navigation: [],
      search: { recordsUrl: null, minQueryLength: 2 },
      notifications: {
        listUrl: '/notifications',
        unreadCountUrl: '/notifications/unread-count',
        markAllReadUrl: '/notifications/read-all',
      },
      account: null,
      logout: null,
      activeNavigationKey: 'laraloop:page:dashboard',
    },
    localization: { locale: 'it', messages },
    dashboard: {
      label: 'Dashboard consumer',
      schema: [
        {
          kind: 'grid',
          columns: { minWidth: 280, max: 3 },
          align: 'stretch',
          schema: [
            {
              kind: 'widget',
              widget: {
                key: 'counter',
                type: 'counter',
                label: 'Contatore distribuito',
                description: 'Sparkline dal tarball',
                props: { appearance: 'standard' },
                periods: null,
                periodLabel: null,
                reloadUrl: '/unused',
                data: {
                  value: 12,
                  text: '12',
                  comparison: {
                    percent: 20,
                    text: '+20%',
                    direction: 'up',
                    sentiment: 'favorable',
                    label: 'Rispetto al precedente',
                  },
                  sparkline: {
                    values: [1, 3, null, 4, 7, 12],
                    label: 'Andamento distribuito',
                  },
                },
              },
            },
            {
              kind: 'widget',
              widget: {
                key: 'goal',
                type: 'goal',
                label: 'Obiettivo distribuito',
                description: null,
                props: {},
                periods: null,
                periodLabel: null,
                reloadUrl: '/unused',
                data: {
                  value: 120,
                  text: '120',
                  target: 100,
                  targetText: '100',
                  percentage: 120,
                  percentageText: '120%',
                },
              },
            },
            {
              kind: 'widget',
              widget: {
                key: 'local',
                type: 'consumer:widget',
                label: 'Widget locale',
                description: null,
                props: {},
                periods: null,
                periodLabel: null,
                reloadUrl: '/unused',
                data: { text: 'Contratto pubblico verificato' },
              },
            },
          ],
        },
      ],
    },
  },
};
const partitionData = {
  total: 4,
  groups: [
    {
      key: 's:a',
      label: 'Group A',
      color: 'blue',
      value: 3,
      text: '3 units',
      percentage: 75,
      percentageText: '75%',
    },
    {
      key: 's:b',
      label: 'Group B',
      color: 'orange',
      value: 1,
      text: '1 unit',
      percentage: 25,
      percentageText: '25%',
    },
  ],
};
const chartData = {
  categories: [
    { key: 'a', label: 'First' },
    { key: 'b', label: 'Second' },
    { key: 'c', label: 'Third' },
  ],
  series: [
    {
      key: 'current',
      label: 'Current',
      color: 'teal',
      previousPeriod: false,
      periodLabel: null,
      points: [
        { key: 'a', value: 1, text: '1 unit', label: 'Actual first' },
        { key: 'b', value: 3, text: '3 units', label: 'Actual second' },
        { key: 'c', value: 2, text: '2 units', label: 'Actual third' },
      ],
    },
  ],
};
const tableWidgetData = {
  columns: payload.props.table.columns,
  rows: payload.props.table.rows,
  link: { label: 'All records', url: '/' },
};
const catalogWidgets = [
  ...['bar', 'donut'].map((appearance) => ({
    key: `partition-${appearance}`,
    type: 'partition',
    label: `Partition ${appearance}`,
    props: { appearance, legendValues: 'both' },
    data: partitionData,
  })),
  ...['line', 'area', 'bar'].map((appearance) => ({
    key: `chart-${appearance}`,
    type: 'chart',
    label: `Chart ${appearance}`,
    props: { appearance },
    data: chartData,
  })),
  {
    key: 'table',
    type: 'table',
    label: 'Table widget',
    props: {},
    data: tableWidgetData,
  },
];
dashboardPayload.props.dashboard.schema.push({
  kind: 'grid',
  columns: { minWidth: 320, max: 2 },
  align: 'stretch',
  schema: catalogWidgets.map((widget) => ({
    kind: 'widget',
    widget: {
      description: null,
      periods: null,
      periodLabel: null,
      reloadUrl: '/unused',
      ...widget,
    },
  })),
});
writeFileSync(
  join(directory, 'dashboard.html'),
  `<html><body><script type="application/json" data-page="app">${JSON.stringify(dashboardPayload).replaceAll('<', '\\u003c')}</script><div id="app"></div><script type="module" src="/main.tsx"></script></body></html>`,
);
writeFileSync(
  join(directory, 'index.html'),
  `<html><body><script type="application/json" data-page="app">${JSON.stringify(payload).replaceAll('<', '\\u003c')}</script><div id="app"></div><script type="module" src="/main.tsx"></script></body></html>`,
);
writeFileSync(
  join(directory, 'main.tsx'),
  `import { createLaraloopApp, type FieldValue, type FileDraft, type CurrentFile, type FileFieldProps, type FileContent, type TokenizerFieldProps, type BadgeContent, type LinkContent, type LinkProps, type ImageContent, type ImageProps, type TimestampContent, type TimestampProps, type DateFieldProps, type DateTimeFieldProps, type TimeFieldProps, type TemporalFilterProps, type ColumnData, type BadgeListContent, type BadgeListProps, type MultipleOptionsProps, type RelationOption, type BelongsToManyProps, type RelationReadItem, type RelationListContent, type RelationListProps, type BelongsToOption, type BelongsToProps, type FieldRendererProps, type FilterRendererProps, type FilterRegistration, type ActionData, type ActionSubmission, type ActionFormData, type LaraloopTheme, type DetailData, type EntryRendererProps, type WidgetRendererProps, type DashboardPageProps, type PartitionData, type PartitionProps, type ChartData, type ChartProps, type TableWidgetData, WidgetCard } from '@laraloop/core';
import '@laraloop/core/style.css';
import {consumerOceanTheme} from './theme/consumer-ocean.js';
import './theme/consumer-ocean.css';
import { Icon, TextInput } from '@astryxdesign/core';
const dashboard: DashboardPageProps = ${JSON.stringify({ panel: dashboardPayload.props.panel, localization: dashboardPayload.props.localization, dashboard: dashboardPayload.props.dashboard })};
void dashboard;
const partition: PartitionData = ${JSON.stringify(partitionData)};
const partitionProps: PartitionProps = {appearance:'donut',legendValues:'both'};
const chart: ChartData = ${JSON.stringify(chartData)};
const chartProps: ChartProps = {appearance:'area'};
const tableWidget: TableWidgetData = ${JSON.stringify(tableWidgetData)};
void [partition,partitionProps,chart,chartProps,tableWidget];
declare module '@astryxdesign/core/Icon' { interface IconVariantMap { filled:true; } }
function ConsumerWidget({widget,periodControl,isLoading,error}:WidgetRendererProps<{text:string}>) { return <WidgetCard heading={widget.label} actions={periodControl} isLoading={isLoading} error={error}>{widget.data.text}{location.pathname === '/ocean.html' && <><Icon icon="consumer:mark" variant="filled"/><Icon icon="laraloop:edit"/><Icon icon="consumer:override"/><span data-core-fallback><Icon icon="laraloop:create"/></span></>}</WidgetCard>; }
function Input({field,value,onChange}:FieldRendererProps<string>) { return <TextInput label={field.label} description={field.props.description} labelTooltip={field.props.labelTooltip} value={value} onChange={onChange}/>; }
function Entry({entry}:EntryRendererProps<{text:string}>) { return <span>{entry.content.text}</span>; }
const dateProps: DateFieldProps = {presentation:'adaptive-native',min:'2026-01-01',max:null};
const dateTimeProps: DateTimeFieldProps = {...dateProps,hasSeconds:true,hourFormat:'24h',timeIncrement:15,timeOptionInterval:30,timezone:'Europe/Zurich'};
const timeProps: TimeFieldProps = {presentation:'text-input',hasSeconds:true,hourFormat:'24h',increment:1};
const temporalFilter: TemporalFilterProps = {label:'Publication',timezone:'Europe/Zurich'};
void [dateProps,dateTimeProps,timeProps,temporalFilter];
const draft: FileDraft = {action:'keep'};
const uploadValue: FieldValue = draft;
const currentFile: CurrentFile = {name:'Test.txt',size:12,downloadUrl:'/download',previewUrl:null};
const fileProps: FileFieldProps = {acceptedFileTypes:['text/plain'],maxSize:1024,mode:'input',currentFile};
const fileContent: FileContent = currentFile;
void [uploadValue,fileProps,fileContent];
const numericValue: FieldValue = 1.3;
const multipleValue: FieldValue = ['0', 'web'];
const tokenizer: TokenizerFieldProps = {options:[{value:'0',label:'Other'}],hasCreate:true};
const badge: BadgeContent = {text:'Draft',variant:'host:custom',icon:'laraloop:view'};
const link: LinkContent & LinkProps = {text:'Post',url:'/posts',openInNewTab:true};
const image: ImageContent & ImageProps = {src:'/example.svg',alt:'Example',imageWidth:96,ratio:2,fit:'contain'};
const timestamp: TimestampContent & TimestampProps = {datetime:'2026-11-03T10:00:00.000+00:00',format:'relative',hasTooltip:true,isLive:false,autoThreshold:0};
void [tokenizer,badge,link,image,timestamp];
const multipleOptions: MultipleOptionsProps = {options: [{value:'0',label:'Other'}]};
const badges: BadgeListContent = {items: ['Web','Email']};
const badgeProps: BadgeListProps = {overflow:{minVisibleItems:0,maxVisibleItems:1,maxRows:1}};
const badgeColumn: ColumnData<BadgeListProps> = {key:'channels',type:'badge-list',label:'Channels',props:badgeProps,sortable:false,width:240,minWidth:120};
void [multipleValue,multipleOptions,badges,badgeColumn];
void numericValue;
const detail:DetailData = {schema:[{kind:'card',label:null,description:null,schema:[{kind:'grid',columns:{minWidth:320,repeat:'fit'},align:'start',schema:[{kind:'section',key:'content',label:'Content',description:null,schema:[{kind:'entry',key:'title',type:'consumer:text',label:'Title',props:{},content:{text:'Hello'}}]}]}]}]};
const selected:BelongsToOption = {id:'0007',label:'Publishing guide',auxiliaryData:{description:'published'}};
const belongsTo:BelongsToProps = {optionsUrl:'/admin/comments/_fields/post/options?operation=create',selectedOption:selected,placeholder:'Search…',minQueryLength:1,debounceMs:150,maxMenuItems:10,hasEntriesOnFocus:false};
const relationOption:RelationOption = selected;
const belongsToMany:BelongsToManyProps = {...belongsTo,selectedOptions:[relationOption]};
const relationRead:RelationReadItem = {label:'Consumer tag',url:'/tag'};
const relationList:RelationListContent = {items:[relationRead]};
const relationListProps:RelationListProps = {overflow:{minVisibleItems:0,maxVisibleItems:1,maxRows:1}};
void [belongsToMany,relationList,relationListProps];
console.log(detail.schema.length, belongsTo.selectedOption?.id);
function FilterControl({props,value,onChange,isDisabled,placeholder}:FilterRendererProps<string,{label:string}>) { return <TextInput label={props.label} value={value ?? ''} onChange={onChange} isDisabled={isDisabled} placeholder={placeholder}/>; }
const filter:FilterRegistration<string,{label:string}> = {powerSearch:{component:FilterControl, getString:(value,props)=>props.label+value},quick:FilterControl};
const theme:LaraloopTheme = {presets:{'app:ocean':consumerOceanTheme},icons:{'consumer:override':<svg data-host-override><circle cx="5" cy="5" r="4"/></svg>,...(location.pathname === '/ocean.html' ? {} : {'laraloop:edit':<span>edit</span>}),'consumer:command':<span>command</span>}};
const action:ActionData = {key:'run',label:'Run',icon:'consumer:command',iconOnly:false,primary:false,placement:{desktop:'menu',mobile:'menu'},destructive:false,disabled:false,denial:null,target:'standalone',behavior:{kind:'command',formUrl:null,submitUrl:'/run',dialog:null}};
const submission:ActionSubmission = {target:{kind:'standalone'},origin:{page:'index',query:{filters:'[]',sort:null,page:1}},data:{}};
const prepared:ActionFormData = {key:action.key,form:{schema:[{kind:'tabs',key:'post',schema:[{kind:'tab',key:'content',label:'Content',schema:[{kind:'grid',columns:{minWidth:220,max:2,repeat:'fill'},align:'stretch',schema:[{kind:'form-layout',direction:'vertical',schema:[{kind:'form-layout',direction:'horizontal-labels',schema:[{kind:'field',name:'title',type:'consumer:text',label:'Title',props:{description:'Public title',labelTooltip:'Concise title'}}]}]}]}]}]}],values:submission.data,maxWidth:720},dialog:{title:'Run',description:'',confirmLabel:'Run',cancelLabel:'Cancel'},excludedCount:0};
console.log(prepared.key);
void createLaraloopApp({theme,configure({registerField,registerFilter,registerEntry,registerWidget}) { registerWidget('consumer:widget',{content:ConsumerWidget}); registerField('consumer:text',{form:Input}); registerFilter('consumer:filter',filter); registerEntry('consumer:text',{content:Entry}); }});
`,
);
writeFileSync(
  join(directory, 'tsconfig.json'),
  JSON.stringify(
    {
      compilerOptions: {
        target: 'ES2022',
        module: 'ESNext',
        moduleResolution: 'Bundler',
        jsx: 'react-jsx',
        strict: true,
        noEmit: true,
        types: ['vite/client'],
        skipLibCheck: true,
      },
      include: ['main.tsx', 'themes.tsx'],
    },
    null,
    2,
  ),
);
writeFileSync(
  join(directory, 'vite.config.ts'),
  `import {defineConfig} from 'vite';
import react from '@vitejs/plugin-react';
export default defineConfig({plugins:[react()],build:{rolldownOptions:{input:{index:'index.html',dashboard:'dashboard.html',temporalForm:'temporal-form.html',temporalDetail:'temporal-detail.html',hasOne:'has-one.html',ocean:'ocean.html',themes:'themes.html'}}}});
`,
);
run(
  'npm',
  ['install', '--ignore-scripts', '--no-audit', '--no-fund'],
  directory,
);
prepareThemes(directory, core, archive);
const oceanPayload = JSON.parse(JSON.stringify(dashboardPayload));
oceanPayload.props.panel.theme = 'app:ocean';
writeFileSync(
  join(directory, 'ocean.html'),
  `<html><body><script type="application/json" data-page="app">${JSON.stringify(oceanPayload).replaceAll('<', '\\u003c')}</script><div id="app"></div><script type="module" src="/main.tsx"></script></body></html>`,
);
run(join(directory, 'node_modules/.bin/tsc'), ['--noEmit'], directory);
run(join(directory, 'node_modules/.bin/vite'), ['build'], directory);
const packedEntry = readFileSync(
  join(directory, 'node_modules/@laraloop/core/dist/index.js'),
  'utf8',
);
for (const icon of [
  'laraloop:create',
  'laraloop:view',
  'laraloop:edit',
  'laraloop:layout-panel-left',
  'laraloop:external-link',
]) {
  if (!packedEntry.includes(icon))
    throw new Error('Missing compiled icon: ' + icon);
}
const assets = readdirSync(join(directory, 'dist/assets'));
if (
  !assets.some((file) => file.endsWith('.css')) ||
  !assets.some((file) => file.endsWith('.js'))
)
  throw new Error('Consumer assets are missing.');
process.stdout.write(
  `Consumer verified without workspace or aliases: ${directory}\n`,
);

const server = spawn(
  join(directory, 'node_modules/.bin/vite'),
  ['preview', '--host', '127.0.0.1', '--port', '0'],
  { cwd: directory },
);
let browser;
try {
  const url = await new Promise((resolveUrl, reject) => {
    const timeout = setTimeout(
      () => reject(new Error('Consumer preview did not start')),
      15000,
    );
    server.once('error', reject);
    server.stdout.on('data', (chunk) => {
      const match = String(chunk).match(/http:\/\/127\.0\.0\.1:\d+\//);
      if (match) {
        clearTimeout(timeout);
        resolveUrl(match[0]);
      }
    });
  });
  browser = await openConsumerBrowser(chromium, { headless: true });
  const page = await browser.newPage({
    viewport: { width: 1280, height: 800 },
  });
  const errors = [];
  page.on('pageerror', (error) => {
    errors.push(error.message);
    process.stderr.write(error.message + '\n');
  });
  // Only HTTP fixtures are mocked: the Drawer and Operation come from the installed tarball.
  const operation = {
    id: 'consumer-operation',
    title: 'Operazione distribuita',
    status: 'completed',
    createdAt: '2026-11-02T08:00:00Z',
    startedAt: '2026-11-02T08:00:01Z',
    finishedAt: '2026-11-02T08:00:03Z',
    result: {
      message: 'Ricalcolo completato',
      tone: 'success',
      description: null,
    },
  };
  await page.route('**/consumer-count', (route) =>
    route.fulfill({ json: { unreadCount: 0 } }),
  );
  await page.route('**/consumer-notifications?*', (route) =>
    route.fulfill({
      json: {
        items: [
          {
            id: operation.id,
            message: operation.result.message,
            description: null,
            tone: 'success',
            icon: null,
            url: null,
            operationUrl: '/consumer-operation',
            createdAt: operation.createdAt,
            readAt: operation.finishedAt,
            updateUrl: '/unused',
            deleteUrl: '/unused',
          },
        ],
        nextCursor: null,
        unreadCount: 0,
      },
    }),
  );
  await page.route('**/consumer-operation', (route) =>
    route.fulfill({ json: operation }),
  );
  await page.goto(url);
  await expect(
    page.getByRole('link', { name: 'Consumer author', exact: true }),
  ).toHaveAttribute('href', '/author');
  await expect(
    page.getByRole('link', { name: 'Consumer tag', exact: true }),
  ).toHaveAttribute('href', '/tag');
  await expect(
    page.locator('.astryx-top-nav-heading svg.lucide-layout-panel-left'),
  ).toBeVisible();
  await page.getByRole('cell', { name: '1.234,5', exact: true }).waitFor();
  await expect(
    page
      .getByRole('cell', { name: 'Web Email', exact: true })
      .locator('.astryx-badge'),
  ).toHaveText(['Web', 'Email']);
  await expect(
    page.getByRole('cell', { name: 'Consumer record', exact: true }),
  ).toBeVisible();
  await expect(page.locator('time')).toHaveText([
    '4 November 2026, 00:07:45',
    '10:07:45',
  ]);
  await expect(page.locator('html')).toHaveAttribute('lang', 'it');
  await expect(
    page.getByRole('button', {
      name: 'Vai alla pagina successiva',
      exact: true,
    }),
  ).toBeVisible();
  await page
    .getByRole('button', { name: 'Opzioni vista', exact: true })
    .click();
  await page.getByRole('tab', { name: 'Colonne fisse', exact: true }).click();
  await page
    .getByRole('checkbox', { name: 'Colonna iniziale', exact: true })
    .check();
  await page.keyboard.press('Escape');
  const colors = [];
  for (const mode of ['Chiaro', 'Scuro']) {
    await page.getByRole('button', { name: 'Tema', exact: true }).click();
    await page
      .getByRole('menuitem', { name: new RegExp(`^${mode}( Selezionato)?$`) })
      .click();
    const filter = page
      .getByRole('combobox', { name: 'Status', exact: true })
      .locator('..');
    await expect(filter).toHaveCSS('font-weight', '600');
    await expect(filter).toHaveCSS('border-top-width', '1px');
    const background = await filter.evaluate(
      (el) => el.ownerDocument.defaultView.getComputedStyle(el).backgroundColor,
    );
    const activeBackground = await filter.evaluate((el) => {
      const probe = el.ownerDocument.createElement('span');
      probe.style.backgroundColor = 'var(--color-neutral)';
      el.append(probe);
      const color =
        el.ownerDocument.defaultView.getComputedStyle(probe).backgroundColor;
      probe.remove();
      return color;
    });
    expect(background).toBe(activeBackground);
    colors.push(background);
    const sticky = page.locator('tbody td').first();
    await expect(sticky).toHaveCSS('position', 'sticky');
    const surface = await sticky.evaluate((el) => {
      const probe = el.ownerDocument.createElement('span');
      probe.style.backgroundColor = 'var(--color-background-surface)';
      el.append(probe);
      const color =
        el.ownerDocument.defaultView.getComputedStyle(probe).backgroundColor;
      probe.remove();
      return color;
    });
    await expect(sticky).toHaveCSS('background-color', surface);
  }
  expect(colors[0]).not.toBe(colors[1]);
  await page.getByRole('button', { name: 'Cerca', exact: true }).click();
  const search = page.getByRole('dialog', { name: 'Cerca', exact: true });
  await expect(search.getByRole('combobox')).toBeFocused();
  await search.press('Escape');
  await expect(search).toBeHidden();
  process.stdout.write(
    'Consumer Global Search palette verified from the tarball.\n',
  );
  await page.getByRole('button', { name: /^Notifiche/ }).click();
  const drawer = page.getByRole('dialog', { name: 'Notifiche', exact: true });
  await drawer.getByText('Ricalcolo completato', { exact: true }).click();
  await expect(
    drawer.getByRole('heading', { name: operation.title }),
  ).toBeVisible();
  await expect(drawer.getByText('Completata', { exact: true })).toBeVisible();
  await expect(drawer.getByText('2 secondi', { exact: true })).toBeVisible();
  await expect(
    drawer.getByRole('button', { name: 'Torna alle notifiche' }),
  ).toBeFocused();
  await drawer.getByRole('button', { name: 'Chiudi notifiche' }).click();
  await expect(drawer).toHaveCount(0);
  process.stdout.write(
    'Consumer Operation Drawer verified from the tarball.\n',
  );
  await page.goto(new URL('dashboard.html', url).href);
  const counter = page.getByRole('region', {
    name: 'Contatore distribuito',
    exact: true,
  });
  await expect(counter.getByText('12', { exact: true })).toBeVisible();
  await expect(
    counter
      .getByRole('img', { name: 'Andamento distribuito' })
      .locator('svg.recharts-surface'),
  ).toBeVisible();
  await expect(counter.locator('path.recharts-line-curve')).toHaveAttribute(
    'd',
    /M/,
  );
  await expect(
    page.getByRole('region', { name: 'Obiettivo distribuito' }),
  ).toContainText('120%');
  await expect(
    page.getByRole('region', { name: 'Widget locale' }),
  ).toContainText('Contratto pubblico verificato');
  for (const appearance of ['bar', 'donut']) {
    const partition = page.getByRole('region', {
      name: `Partition ${appearance}`,
      exact: true,
    });
    await partition.scrollIntoViewIfNeeded();
    await expect(partition.getByRole('listitem')).toHaveText([
      'Group A3 units · 75%',
      'Group B1 unit · 25%',
    ]);
    await expect(partition.locator('svg.recharts-surface')).toBeVisible();
  }
  for (const appearance of ['line', 'area', 'bar']) {
    const chart = page.getByRole('region', {
      name: `Chart ${appearance}`,
      exact: true,
    });
    const canvas = chart.getByRole('application');
    await canvas.scrollIntoViewIfNeeded();
    await canvas.focus();
    await canvas.press('ArrowRight');
    await expect(chart.getByRole('tooltip')).toContainText('3 units');
    await expect(chart.getByRole('tooltip')).toContainText('Actual second');
  }
  const widgetTable = page.getByRole('region', {
    name: 'Table widget',
    exact: true,
  });
  await widgetTable.scrollIntoViewIfNeeded();
  await expect(widgetTable.getByRole('table')).toContainText('Consumer record');
  await expect(widgetTable.getByRole('table')).toContainText('1.234,5');
  await expect(
    widgetTable.getByRole('link', { name: 'All records' }),
  ).toBeVisible();
  process.stdout.write(
    'Consumer Partition, Chart (line/area/bar) and TableWidget verified from the tarball.\n',
  );
  if (!packedEntry.includes('recharts'))
    throw new Error('Library must preserve external Recharts imports.');
  process.stdout.write(
    'Consumer Dashboard, sparkline, Goal and local Widget verified from the tarball.\n',
  );
  await page.goto(new URL('temporal-form.html', url).href);
  await expect(
    page.getByRole('combobox', { name: 'Calendar day', exact: true }),
  ).toBeVisible();
  await expect(
    page.getByRole('textbox', { name: 'Ora di Publication', exact: true }),
  ).toHaveValue('00:07:45');
  await expect(
    page.getByRole('textbox', { name: 'Opening', exact: true }),
  ).toHaveValue('10:07:45');
  await expect(
    page.getByText('Consumer file', { exact: true }).first(),
  ).toBeVisible();
  await expect(
    page.getByText('Consumer image', { exact: true }).first(),
  ).toBeVisible();
  await page
    .locator('input[type="file"]')
    .first()
    .setInputFiles({
      name: 'Packed.txt',
      mimeType: 'text/plain',
      buffer: Buffer.from('Packed'),
    });
  await expect(page.getByText('Packed.txt', { exact: true })).toBeVisible();
  await expect(page.getByText('Consumer tag', { exact: true })).toBeVisible();
  await page.goto(new URL('temporal-detail.html', url).href);
  await expect(
    page.getByRole('link', { name: 'Consumer author', exact: true }),
  ).toHaveAttribute('href', '/author');
  await expect(
    page.getByRole('link', { name: 'Consumer tag', exact: true }),
  ).toHaveAttribute('href', '/tag');
  await expect(
    page.getByText('Unavailable relation', { exact: true }),
  ).toBeVisible();
  await expect(
    page.getByRole('link', { name: 'Unavailable relation', exact: true }),
  ).toHaveCount(0);
  process.stdout.write(
    'Consumer relation Field, Columns, Entries and public types verified from the tarball.\n',
  );
  await expect(
    page.getByRole('link', { name: 'Consumer document.txt', exact: true }),
  ).toHaveAttribute('href', '/download');
  process.stdout.write(
    'Consumer File/Image Fields and File Column/Entry registered from the tarball.\n',
  );
  await expect(page.locator('time')).toHaveText([
    '4 November 2026, 00:07:45',
    '10:07:45',
  ]);
  await expect(page.locator('time').first()).toHaveAttribute(
    'datetime',
    '2026-11-04T00:07:45+01:00',
  );
  process.stdout.write(
    'Consumer temporal Fields, Columns, Entries and Filter registrations verified from the tarball.\n',
  );
  await page.goto(new URL('has-one.html', url).href);
  await expect(
    page.getByRole('heading', { name: 'Packed profile', exact: true }),
  ).toBeVisible();
  await expect(
    page.getByRole('link', { name: 'Consumer author', exact: true }),
  ).toHaveAttribute('href', '/author');
  await expect(page.getByRole('table')).toHaveCount(0);
  process.stdout.write(
    'Consumer ResourceHasOne resolver and Detail renderers verified from the tarball.\n',
  );
  const screenshots = await verifyThemes(page, url, directory);
  process.stdout.write(
    `Compiled custom theme and seven palettes verified: ${screenshots}\n`,
  );
  expect(errors).toEqual([]);
  process.stdout.write(
    'Consumer applied active-filter and sticky-surface CSS in Light/Dark without a host compiler.\n',
  );
} finally {
  await browser?.close();
  server.kill('SIGTERM');
  await once(server, 'exit');
}
