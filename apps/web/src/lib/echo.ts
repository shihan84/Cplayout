import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

declare global {
  interface Window {
    Echo?: Echo<any>;
    Pusher?: any;
  }
}

interface PlayoutEvent {
  type: string;
  channel_id: number;
  content_id?: number;
  timestamp: string;
  metadata?: any;
}

export function initEcho() {
  if (typeof window !== 'undefined' && !window.Echo) {
    window.Pusher = Pusher;

    window.Echo = new Echo({
      broadcaster: 'pusher',
      key: process.env.NEXT_PUBLIC_PUSHER_APP_KEY || 'your-pusher-key',
      cluster: process.env.NEXT_PUBLIC_PUSHER_APP_CLUSTER || 'mt1',
      wsHost: process.env.NEXT_PUBLIC_WS_HOST || 'localhost',
      wsPort: Number(process.env.NEXT_PUBLIC_WS_PORT) || 6001,
      wssPort: Number(process.env.NEXT_PUBLIC_WSS_PORT) || 6001,
      forceTLS: process.env.NEXT_PUBLIC_FORCE_TLS === 'true',
      enabledTransports: ['ws', 'wss'],
      disableStats: true,
      authorizer: (channel: any, options: any) => {
        return {
          authorize: (socketId: string, callback: Function) => {
            fetch('/api/broadcasting/auth', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
              },
              body: JSON.stringify({
                socket_id: socketId,
                channel_name: channel.name,
              }),
            })
              .then(response => response.json())
              .then(data => {
                callback(null, data);
              })
              .catch(error => {
                callback(error);
              });
          },
        };
      },
    });
  }

  return window.Echo;
}

export function subscribeToChannel(channelId: number, callback: (event: PlayoutEvent) => void) {
  const echo = initEcho();

  if (!echo) {
    console.error('Echo not initialized');
    return null;
  }

  const channel = echo.private(`channel.${channelId}`);

  // Listen for all playout events
  channel.listen('.playout.event', (e: PlayoutEvent) => {
    callback(e);
  });

  // Listen for specific event types
  channel.listen('.stream.started', (e: PlayoutEvent) => {
    callback({ ...e, type: 'stream_started' });
  });

  channel.listen('.stream.stopped', (e: PlayoutEvent) => {
    callback({ ...e, type: 'stream_stopped' });
  });

  channel.listen('.content.switched', (e: PlayoutEvent) => {
    callback({ ...e, type: 'content_switched' });
  });

  channel.listen('.schedule.created', (e: PlayoutEvent) => {
    callback({ ...e, type: 'schedule_created' });
  });

  channel.listen('.schedule.updated', (e: PlayoutEvent) => {
    callback({ ...e, type: 'schedule_updated' });
  });

  channel.listen('.schedule.deleted', (e: PlayoutEvent) => {
    callback({ ...e, type: 'schedule_deleted' });
  });

  return channel;
}

export function unsubscribeFromChannel(channelId: number) {
  const echo = initEcho();
  if (echo) {
    echo.leave(`channel.${channelId}`);
  }
}

export function subscribeToPublicChannel(callback: (event: PlayoutEvent) => void) {
  const echo = initEcho();

  if (!echo) {
    console.error('Echo not initialized');
    return null;
  }

  return echo.channel('public').listen('.playout.event', (e: PlayoutEvent) => {
    callback(e);
  });
}

export function unsubscribeFromPublicChannel() {
  const echo = initEcho();
  if (echo) {
    echo.leave('public');
  }
}

export function subscribeToUserChannel(userId: number, callback: (event: PlayoutEvent) => void) {
  const echo = initEcho();

  if (!echo) {
    console.error('Echo not initialized');
    return null;
  }

  return echo.private(`user.${userId}`).listen('.playout.event', (e: PlayoutEvent) => {
    callback(e);
  });
}

export function unsubscribeFromUserChannel(userId: number) {
  const echo = initEcho();
  if (echo) {
    echo.leave(`user.${userId}`);
  }
}
