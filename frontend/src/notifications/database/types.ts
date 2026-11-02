export type NotificationCapability = {
  listUrl: string;
  unreadCountUrl: string;
  markAllReadUrl: string;
};
export type DatabaseNotification = {
  id: string;
  message: string;
  description: string | null;
  tone: 'info' | 'success' | 'warning' | 'error';
  icon: string | null;
  url: string | null;
  operationUrl: string | null;
  createdAt: string;
  readAt: string | null;
  updateUrl: string;
  deleteUrl: string;
};
export type NotificationPage = {
  items: DatabaseNotification[];
  nextCursor: string | null;
  unreadCount: number;
};
export type NotificationFilter = 'all' | 'unread';

export type Operation = {
  id: string;
  title: string;
  status: 'queued' | 'running' | 'completed' | 'failed';
  createdAt: string;
  startedAt: string | null;
  finishedAt: string | null;
  result: {
    message: string;
    tone: 'success' | 'warning' | 'error';
    description: string | null;
  } | null;
};
