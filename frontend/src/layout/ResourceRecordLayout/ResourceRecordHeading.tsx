import { useTranslator } from '@astryxdesign/core/i18n';
import { ResourceTableHeading } from '../../tables/ResourceTableHeading';
import { ActionButton } from '../../actions/ActionButton';
import { HeaderActions } from '../../actions/HeaderActions';
import type { ActionData } from '../../actions/types';
import type { PageProps } from '../../pages/types';

export function ResourceRecordHeading({
  page,
  title,
  onAction,
  disabled,
}: {
  page: PageProps;
  title: string;
  onAction: (action: ActionData) => void;
  disabled: boolean;
}) {
  const t = useTranslator();
  const primary = page.actions.header.find((action) => action.primary);
  const secondary = page.actions.header.filter((action) => !action.primary);
  return (
    <ResourceTableHeading
      title={title}
      actionsLabel={t('@laraloop.page_actions')}
      actions={
        <HeaderActions
          actions={secondary}
          onAction={onAction}
          disabled={disabled}
          label={t('@laraloop.actions')}
        />
      }
      primary={
        primary && (
          <ActionButton
            action={primary}
            onAction={onAction}
            disabled={disabled}
            primary
          />
        )
      }
    />
  );
}
