import { createRoot } from 'react-dom/client';
import { useState } from 'react';
import { Theme } from '@astryxdesign/core/theme';
import {
  Badge,
  Button,
  Card,
  CheckboxInput,
  DropdownMenu,
  Grid,
  Heading,
  HStack,
  Icon,
  LayerProvider,
  ProgressBar,
  Text,
  TextInput,
  VStack,
} from '@astryxdesign/core';
import * as themes from '@laraloop/core/themes';
import '@laraloop/core/style.css';

const params = new URLSearchParams(location.search);
const name = params.get('skin') ?? 'neutral';
const theme = themes[`${name}Theme` as keyof typeof themes];
const mode = params.get('mode') === 'dark' ? 'dark' : 'light';
function Preview() {
  const [selected, setSelected] = useState(true);
  const [value, setValue] = useState('Theme preview');
  return (
    <Theme theme={theme} mode={mode}>
      <LayerProvider>
        <VStack
          padding={6}
          gap={6}
          minHeight="100dvh"
          style={{ backgroundColor: 'var(--color-background-body)' }}
        >
          <Heading level={1}>
            {name} · {mode}
          </Heading>
          <Text color="secondary">
            Isolated palette qualification. No product preferences.
          </Text>
          <Grid columns={{ minWidth: 300, max: 2 }} gap={6}>
            <Card padding={6}>
              <VStack gap={5}>
                <Heading level={3}>Controls and feedback</Heading>
                <TextInput label="Name" value={value} onChange={setValue} />
                <TextInput
                  label="Email"
                  value=""
                  onChange={() => {}}
                  status={{ type: 'error', message: 'Enter an email address.' }}
                  statusVariant="detached"
                />
                <CheckboxInput
                  label="Selected record"
                  value={selected}
                  onChange={setSelected}
                />
                <HStack gap={3}>
                  <Button label="Save changes" variant="primary" />
                  <Button label="Cancel" variant="secondary" />
                </HStack>
                <HStack gap={3}>
                  <Badge label="Published" variant="success" />
                  <Badge label="Warning" variant="warning" />
                  <Badge label="Failed" variant="error" />
                </HStack>
              </VStack>
            </Card>
            <Card padding={6}>
              <VStack gap={5}>
                <Heading level={3}>Surface and data</Heading>
                <Text color="secondary">
                  Secondary text stays readable on the card surface.
                </Text>
                <ProgressBar label="Goal" value={65} hasValueLabel />
                <ProgressBar label="Published" value={80} variant="success" />
                <HStack gap={3} wrap="wrap">
                  {['blue', 'orange', 'purple', 'green'].map((color) => (
                    <HStack gap={1} key={color}>
                      <Icon
                        icon="info"
                        color="inherit"
                        style={{
                          color: `var(--color-data-categorical-${color})`,
                        }}
                      />
                      <Text>{color}</Text>
                    </HStack>
                  ))}
                </HStack>
                <DropdownMenu
                  button={{ label: 'Actions', variant: 'secondary' }}
                  items={[
                    { label: 'View details', onClick: () => {} },
                    { label: 'Edit record', onClick: () => {} },
                    { label: 'Archive', onClick: () => {} },
                  ]}
                />
              </VStack>
            </Card>
          </Grid>
        </VStack>
      </LayerProvider>
    </Theme>
  );
}
createRoot(document.getElementById('app')!).render(<Preview />);
