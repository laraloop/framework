import {
  HStack,
  Icon,
  type IconName,
  LinkProvider,
  NavHeadingMenu,
  NavHeadingMenuItem,
  NavIcon,
  Text,
  TopNavHeading,
} from '@astryxdesign/core';
import type { PanelPageProps } from '../pages/types';

export function PanelSwitcher({ panel }: { panel: PanelPageProps['panel'] }) {
  return (
    <TopNavHeading
      heading={panel.label}
      logo={
        panel.icon !== null ? (
          <NavIcon
            icon={
              <Icon icon={panel.icon as IconName | `${string}:${string}`} />
            }
          />
        ) : undefined
      }
      menu={
        panel.switcher.some((target) => target.key !== panel.key) ? (
          <LinkProvider component="a">
            <NavHeadingMenu>
              {panel.switcher.map((target) => (
                <NavHeadingMenuItem
                  key={target.key}
                  icon={
                    target.icon !== null ? (
                      <Icon
                        icon={target.icon as IconName | `${string}:${string}`}
                      />
                    ) : undefined
                  }
                  href={target.url ?? undefined}
                  aria-current={target.key === panel.key ? 'true' : undefined}
                  label={
                    <HStack
                      gap={3}
                      hAlign="between"
                      vAlign="center"
                      width="100%"
                    >
                      <Text>{target.label}</Text>
                      {target.key === panel.key && (
                        <Icon icon="laraloop:check" />
                      )}
                    </HStack>
                  }
                />
              ))}
            </NavHeadingMenu>
          </LinkProvider>
        ) : undefined
      }
    />
  );
}
