'use client';

import { useEffect, useState } from 'react';
import { api } from '@/lib/api';
import { subscribeToChannel, unsubscribeFromChannel } from '@/lib/echo';

// Interface definitions
interface Channel {
  id: number;
  name: string;
  description?: string;
  category: string;
  language: string;
  status: string;
  channel_settings?: any;
}

interface Content {
  id: number;
  title: string;
  description?: string;
  file_path: string;
  metadata?: any;
}

interface ContentPool {
  id: number;
  name: string;
  description?: string;
  type: string;
  is_active: boolean;
  priority: number;
}

interface RtmpDestination {
  id: number;
  name: string;
  rtmp_url: string;
  stream_key: string;
  is_backup: boolean;
  priority: number;
  status: string;
}

interface ExternalInput {
  id: number;
  name: string;
  type: string;
  source_url: string;
  is_active: boolean;
  auto_takeover: boolean;
  priority: number;
  status: string;
}

interface Overlay {
  id: number;
  name: string;
  type: string;
  image_path?: string;
  content?: string;
  x_position: number;
  y_position: number;
  width: number;
  height: number;
  z_index: string;
  is_visible: boolean;
  opacity: number;
}

interface TwitchIntegration {
  id: number;
  twitch_channel_id: string;
  twitch_username: string;
  sync_title: boolean;
  sync_category: boolean;
  sync_schedule: boolean;
}

interface ModerationSettings {
  id: number;
  emote_only_enabled: boolean;
  emote_only_fallback_enabled: boolean;
  emote_only_threshold: number;
  slow_mode_enabled: boolean;
  slow_mode_interval: number;
  sub_only_enabled: boolean;
  follower_only_enabled: boolean;
  blocked_words: string[];
  blocked_users: string[];
  moderators: string[];
}

interface PlayoutEvent {
  type: string;
  channel_id: number;
  content_id?: number;
  timestamp: string;
  metadata?: any;
}

type TabType = 'overview' | 'content' | 'schedule' | 'destinations' | 'inputs' | 'overlays' | 'twitch' | 'moderation' | 'blueprint';

export default function Dashboard() {
  const [channels, setChannels] = useState<Channel[]>([]);
  const [selectedChannel, setSelectedChannel] = useState<Channel | null>(null);
  const [activeTab, setActiveTab] = useState<TabType>('overview');
  const [streamStatus, setStreamStatus] = useState<any>(null);
  const [events, setEvents] = useState<PlayoutEvent[]>([]);
  const [content, setContent] = useState<Content[]>([]);
  const [contentPools, setContentPools] = useState<ContentPool[]>([]);
  const [rtmpDestinations, setRtmpDestinations] = useState<RtmpDestination[]>([]);
  const [externalInputs, setExternalInputs] = useState<ExternalInput[]>([]);
  const [overlays, setOverlays] = useState<Overlay[]>([]);
  const [twitchIntegration, setTwitchIntegration] = useState<TwitchIntegration | null>(null);
  const [moderationSettings, setModerationSettings] = useState<ModerationSettings | null>(null);
  const [loading, setLoading] = useState(false);

  useEffect(() => {
    loadChannels();
  }, []);

  useEffect(() => {
    if (selectedChannel) {
      loadChannelData(selectedChannel.id);
      const unsubscribe = subscribeToChannel(selectedChannel.id, (event: PlayoutEvent) => {
        setEvents(prev => [event, ...prev].slice(0, 10));
      });
      return () => {
        if (unsubscribe) unsubscribeFromChannel(selectedChannel.id);
      };
    }
  }, [selectedChannel]);

  const loadChannels = async () => {
    setLoading(true);
    try {
      const response = await api.getChannels();
      if (response.success && response.data) {
        setChannels(response.data);
        if (response.data.length > 0 && !selectedChannel) {
          setSelectedChannel(response.data[0]);
        }
      }
    } catch (error) {
      console.error('Failed to load channels:', error);
    } finally {
      setLoading(false);
    }
  };

  const loadChannelData = async (channelId: number) => {
    setLoading(true);
    try {
      const [status, contentRes, poolsRes, rtmpRes, inputsRes, overlaysRes, twitchRes, modRes] = await Promise.all([
        api.getStreamStatus(channelId),
        api.getContent(),
        api.getContentPools(),
        api.getRtmpDestinations(channelId),
        api.getExternalInputs(channelId),
        api.getOverlays(channelId),
        api.getTwitchIntegration(channelId),
        api.getModerationSettings(channelId)
      ]);

      if (status.success) setStreamStatus(status.data);
      if (contentRes.success && contentRes.data) setContent(contentRes.data);
      if (poolsRes.success && poolsRes.data) setContentPools(poolsRes.data);
      if (rtmpRes.success && rtmpRes.data) setRtmpDestinations(rtmpRes.data);
      if (inputsRes.success && inputsRes.data) setExternalInputs(inputsRes.data);
      if (overlaysRes.success && overlaysRes.data) setOverlays(overlaysRes.data);
      if (twitchRes.success) setTwitchIntegration(twitchRes.data);
      if (modRes.success) setModerationSettings(modRes.data);
    } catch (error) {
      console.error('Failed to load channel data:', error);
    } finally {
      setLoading(false);
    }
  };

  const handleStartStream = async () => {
    if (selectedChannel) {
      const response = await api.startStream(selectedChannel.id);
      if (response.success) loadChannelData(selectedChannel.id);
    }
  };

  const handleStopStream = async () => {
    if (selectedChannel) {
      const response = await api.stopStream(selectedChannel.id);
      if (response.success) loadChannelData(selectedChannel.id);
    }
  };

  const handleSwitchStream = async () => {
    if (selectedChannel) {
      const response = await api.switchStream(selectedChannel.id);
      if (response.success) loadChannelData(selectedChannel.id);
    }
  };

  const tabs: { id: TabType; label: string; icon: string }[] = [
    { id: 'overview', label: 'Overview', icon: '📊' },
    { id: 'content', label: 'Content', icon: '🎬' },
    { id: 'schedule', label: 'Schedule', icon: '📅' },
    { id: 'destinations', label: 'Destinations', icon: '📡' },
    { id: 'inputs', label: 'Inputs', icon: '🔌' },
    { id: 'overlays', label: 'Overlays', icon: '🎨' },
    { id: 'twitch', label: 'Twitch', icon: '🎮' },
    { id: 'moderation', label: 'Moderation', icon: '🛡️' },
    { id: 'blueprint', label: 'Blueprint', icon: '📋' },
  ];

  return (
    <div className="min-h-screen bg-gray-900 text-white">
      <div className="container mx-auto px-4 py-8">
        <div className="flex justify-between items-center mb-8">
          <h1 className="text-3xl font-bold">TV Playout Dashboard</h1>
          <div className="flex gap-2">
            <button onClick={loadChannels} className="bg-gray-700 hover:bg-gray-600 px-4 py-2 rounded">
              Refresh
            </button>
          </div>
        </div>

        <div className="grid grid-cols-1 lg:grid-cols-4 gap-6">
          {/* Channels Sidebar */}
          <div className="bg-gray-800 rounded-lg p-4">
            <h2 className="text-lg font-semibold mb-4">Channels</h2>
            <div className="space-y-2">
              {channels.map(channel => (
                <button
                  key={channel.id}
                  onClick={() => setSelectedChannel(channel)}
                  className={`w-full text-left p-3 rounded transition ${
                    selectedChannel?.id === channel.id
                      ? 'bg-blue-600'
                      : 'bg-gray-700 hover:bg-gray-600'
                  }`}
                >
                  <div className="font-medium">{channel.name}</div>
                  <div className="text-sm text-gray-300">{channel.category}</div>
                  <div className={`text-xs mt-1 ${
                    channel.status === 'active' ? 'text-green-400' : 'text-gray-400'
                  }`}>
                    {channel.status}
                  </div>
                </button>
              ))}
            </div>
          </div>

          {/* Main Content Area */}
          <div className="lg:col-span-3 space-y-6">
            {selectedChannel ? (
              <>
                {/* Stream Controls */}
                <div className="bg-gray-800 rounded-lg p-6">
                  <div className="flex justify-between items-center mb-4">
                    <h2 className="text-xl font-semibold">Stream Controls</h2>
                    <div className="flex gap-2">
                      {streamStatus?.status === 'live' ? (
                        <>
                          <button onClick={handleStopStream} className="bg-red-600 hover:bg-red-700 px-4 py-2 rounded">
                            Stop Stream
                          </button>
                          <button onClick={handleSwitchStream} className="bg-yellow-600 hover:bg-yellow-700 px-4 py-2 rounded">
                            Switch Source
                          </button>
                        </>
                      ) : (
                        <button onClick={handleStartStream} className="bg-green-600 hover:bg-green-700 px-4 py-2 rounded">
                          Start Stream
                        </button>
                      )}
                    </div>
                  </div>
                  <div className="grid grid-cols-4 gap-4">
                    <div>
                      <div className="text-gray-400 text-sm">Status</div>
                      <div className={`font-semibold ${
                        streamStatus?.status === 'live' ? 'text-green-400' : 'text-gray-300'
                      }`}>
                        {streamStatus?.status || 'Idle'}
                      </div>
                    </div>
                    <div>
                      <div className="text-gray-400 text-sm">Viewers</div>
                      <div className="font-semibold">{streamStatus?.viewer_count || 0}</div>
                    </div>
                    <div>
                      <div className="text-gray-400 text-sm">Bitrate</div>
                      <div className="font-semibold">{streamStatus?.bitrate || '0 kbps'}</div>
                    </div>
                    <div>
                      <div className="text-gray-400 text-sm">Engine</div>
                      <div className="font-semibold">{streamStatus?.playout_engine || 'FFmpeg'}</div>
                    </div>
                  </div>
                </div>

                {/* Tabs */}
                <div className="bg-gray-800 rounded-lg">
                  <div className="flex border-b border-gray-700 overflow-x-auto">
                    {tabs.map(tab => (
                      <button
                        key={tab.id}
                        onClick={() => setActiveTab(tab.id)}
                        className={`px-4 py-3 whitespace-nowrap transition ${
                          activeTab === tab.id
                            ? 'bg-blue-600 text-white'
                            : 'text-gray-300 hover:bg-gray-700'
                        }`}
                      >
                        <span className="mr-2">{tab.icon}</span>
                        {tab.label}
                      </button>
                    ))}
                  </div>

                  <div className="p-6">
                    {loading ? (
                      <div className="text-center text-gray-400">Loading...</div>
                    ) : (
                      <>
                        {activeTab === 'overview' && (
                          <div className="space-y-4">
                            <h3 className="text-lg font-semibold">Channel Overview</h3>
                            <div className="grid grid-cols-2 gap-4">
                              <div className="bg-gray-700 p-4 rounded">
                                <div className="text-gray-400 text-sm">Name</div>
                                <div className="font-medium">{selectedChannel.name}</div>
                              </div>
                              <div className="bg-gray-700 p-4 rounded">
                                <div className="text-gray-400 text-sm">Category</div>
                                <div className="font-medium">{selectedChannel.category}</div>
                              </div>
                              <div className="bg-gray-700 p-4 rounded">
                                <div className="text-gray-400 text-sm">Language</div>
                                <div className="font-medium">{selectedChannel.language}</div>
                              </div>
                              <div className="bg-gray-700 p-4 rounded">
                                <div className="text-gray-400 text-sm">Status</div>
                                <div className="font-medium">{selectedChannel.status}</div>
                              </div>
                            </div>
                            {selectedChannel.channel_settings && (
                              <div className="bg-gray-700 p-4 rounded">
                                <div className="text-gray-400 text-sm mb-2">Encoding Settings</div>
                                <div className="grid grid-cols-2 gap-2 text-sm">
                                  <div>Resolution: {selectedChannel.channel_settings.resolution}</div>
                                  <div>Bitrate: {selectedChannel.channel_settings.bitrate} kbps</div>
                                  <div>Format: {selectedChannel.channel_settings.encoding_format}</div>
                                </div>
                              </div>
                            )}
                          </div>
                        )}

                        {activeTab === 'content' && (
                          <div className="space-y-4">
                            <h3 className="text-lg font-semibold">Content Library</h3>
                            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                              {content.map(item => (
                                <div key={item.id} className="bg-gray-700 p-4 rounded">
                                  <div className="font-medium">{item.title}</div>
                                  <div className="text-sm text-gray-300">{item.file_path}</div>
                                </div>
                              ))}
                            </div>
                            <div className="mt-4">
                              <h4 className="font-medium mb-2">Content Pools</h4>
                              <div className="space-y-2">
                                {contentPools.map(pool => (
                                  <div key={pool.id} className="bg-gray-700 p-3 rounded flex justify-between items-center">
                                    <div>
                                      <div className="font-medium">{pool.name}</div>
                                      <div className="text-sm text-gray-300">{pool.type}</div>
                                    </div>
                                    <div className={`px-2 py-1 rounded text-xs ${pool.is_active ? 'bg-green-600' : 'bg-gray-600'}`}>
                                      {pool.is_active ? 'Active' : 'Inactive'}
                                    </div>
                                  </div>
                                ))}
                              </div>
                            </div>
                          </div>
                        )}

                        {activeTab === 'destinations' && (
                          <div className="space-y-4">
                            <h3 className="text-lg font-semibold">RTMP Destinations</h3>
                            <div className="space-y-2">
                              {rtmpDestinations.map(dest => (
                                <div key={dest.id} className="bg-gray-700 p-4 rounded">
                                  <div className="flex justify-between items-center">
                                    <div>
                                      <div className="font-medium">{dest.name}</div>
                                      <div className="text-sm text-gray-300">{dest.rtmp_url}</div>
                                    </div>
                                    <div className="flex gap-2">
                                      {dest.is_backup && <span className="bg-yellow-600 px-2 py-1 rounded text-xs">Backup</span>}
                                      <span className={`px-2 py-1 rounded text-xs ${dest.status === 'active' ? 'bg-green-600' : 'bg-gray-600'}`}>
                                        {dest.status}
                                      </span>
                                    </div>
                                  </div>
                                </div>
                              ))}
                            </div>
                          </div>
                        )}

                        {activeTab === 'inputs' && (
                          <div className="space-y-4">
                            <h3 className="text-lg font-semibold">External Inputs</h3>
                            <div className="space-y-2">
                              {externalInputs.map(input => (
                                <div key={input.id} className="bg-gray-700 p-4 rounded">
                                  <div className="flex justify-between items-center">
                                    <div>
                                      <div className="font-medium">{input.name}</div>
                                      <div className="text-sm text-gray-300">{input.source_url}</div>
                                    </div>
                                    <div className="flex gap-2">
                                      <span className="bg-blue-600 px-2 py-1 rounded text-xs">{input.type.toUpperCase()}</span>
                                      {input.auto_takeover && <span className="bg-purple-600 px-2 py-1 rounded text-xs">Auto</span>}
                                      <span className={`px-2 py-1 rounded text-xs ${input.status === 'connected' ? 'bg-green-600' : 'bg-gray-600'}`}>
                                        {input.status}
                                      </span>
                                    </div>
                                  </div>
                                </div>
                              ))}
                            </div>
                          </div>
                        )}

                        {activeTab === 'overlays' && (
                          <div className="space-y-4">
                            <h3 className="text-lg font-semibold">Overlays</h3>
                            <div className="space-y-2">
                              {overlays.map(overlay => (
                                <div key={overlay.id} className="bg-gray-700 p-4 rounded">
                                  <div className="flex justify-between items-center">
                                    <div>
                                      <div className="font-medium">{overlay.name}</div>
                                      <div className="text-sm text-gray-300">{overlay.type}</div>
                                    </div>
                                    <div className="flex gap-2">
                                      <span className={`px-2 py-1 rounded text-xs ${overlay.is_visible ? 'bg-green-600' : 'bg-gray-600'}`}>
                                        {overlay.is_visible ? 'Visible' : 'Hidden'}
                                      </span>
                                      <span className="bg-blue-600 px-2 py-1 rounded text-xs">Z: {overlay.z_index}</span>
                                    </div>
                                  </div>
                                </div>
                              ))}
                            </div>
                          </div>
                        )}

                        {activeTab === 'twitch' && (
                          <div className="space-y-4">
                            <h3 className="text-lg font-semibold">Twitch Integration</h3>
                            {twitchIntegration ? (
                              <div className="bg-gray-700 p-4 rounded space-y-2">
                                <div><span className="text-gray-400">Channel:</span> {twitchIntegration.twitch_username}</div>
                                <div><span className="text-gray-400">Sync Title:</span> {twitchIntegration.sync_title ? '✓' : '✗'}</div>
                                <div><span className="text-gray-400">Sync Category:</span> {twitchIntegration.sync_category ? '✓' : '✗'}</div>
                                <div><span className="text-gray-400">Sync Schedule:</span> {twitchIntegration.sync_schedule ? '✓' : '✗'}</div>
                              </div>
                            ) : (
                              <div className="text-gray-400">No Twitch integration configured</div>
                            )}
                          </div>
                        )}

                        {activeTab === 'moderation' && (
                          <div className="space-y-4">
                            <h3 className="text-lg font-semibold">Moderation Settings</h3>
                            {moderationSettings ? (
                              <div className="bg-gray-700 p-4 rounded space-y-2">
                                <div><span className="text-gray-400">Emote Only:</span> {moderationSettings.emote_only_enabled ? '✓' : '✗'}</div>
                                <div><span className="text-gray-400">Emote Fallback:</span> {moderationSettings.emote_only_fallback_enabled ? '✓' : '✗'}</div>
                                <div><span className="text-gray-400">Slow Mode:</span> {moderationSettings.slow_mode_enabled ? '✓' : '✗'}</div>
                                <div><span className="text-gray-400">Sub Only:</span> {moderationSettings.sub_only_enabled ? '✓' : '✗'}</div>
                                <div><span className="text-gray-400">Follower Only:</span> {moderationSettings.follower_only_enabled ? '✓' : '✗'}</div>
                                <div><span className="text-gray-400">Blocked Words:</span> {moderationSettings.blocked_words.length}</div>
                                <div><span className="text-gray-400">Moderators:</span> {moderationSettings.moderators.length}</div>
                              </div>
                            ) : (
                              <div className="text-gray-400">No moderation settings configured</div>
                            )}
                          </div>
                        )}

                        {activeTab === 'blueprint' && (
                          <div className="space-y-4">
                            <h3 className="text-lg font-semibold">Channel Blueprint</h3>
                            <div className="flex gap-2">
                              <button className="bg-blue-600 hover:bg-blue-700 px-4 py-2 rounded">
                                Export Blueprint
                              </button>
                              <button className="bg-green-600 hover:bg-green-700 px-4 py-2 rounded">
                                Import Blueprint
                              </button>
                            </div>
                            <p className="text-gray-400 text-sm">
                              Export your channel configuration (settings, pools, destinations, inputs, overlays) as a blueprint for import into other channels.
                            </p>
                          </div>
                        )}
                      </>
                    )}
                  </div>
                </div>

                {/* Real-time Events */}
                <div className="bg-gray-800 rounded-lg p-6">
                  <h2 className="text-xl font-semibold mb-4">Real-time Events</h2>
                  <div className="space-y-2 max-h-48 overflow-y-auto">
                    {events.length === 0 ? (
                      <div className="text-gray-400">No events yet</div>
                    ) : (
                      events.map((event, index) => (
                        <div key={index} className="bg-gray-700 p-3 rounded text-sm">
                          <div className="flex justify-between">
                            <span className="font-medium">{event.type}</span>
                            <span className="text-gray-400">
                              {new Date(event.timestamp).toLocaleTimeString()}
                            </span>
                          </div>
                        </div>
                      ))
                    )}
                  </div>
                </div>
              </>
            ) : (
              <div className="bg-gray-800 rounded-lg p-6 text-center text-gray-400">
                Select a channel to view details
              </div>
            )}
          </div>
        </div>
      </div>
    </div>
  );
}
