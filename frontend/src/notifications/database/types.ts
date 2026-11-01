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
