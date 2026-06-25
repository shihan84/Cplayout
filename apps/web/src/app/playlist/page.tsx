'use client';

import { useState, useEffect } from 'react';
import { api } from '@/lib/api';

interface Schedule {
  id: number;
  channel_id: number;
  content_id: number;
  start_time: string;
  end_time: string;
  status: string;
  order?: number;
}

interface Content {
  id: number;
  title: string;
  type: string;
  duration: number;
  thumbnail_path?: string;
}

interface TimelineItem {
  id: number;
  content: Content;
  schedule: Schedule;
  startTime: Date;
  endTime: Date;
}

export default function PlaylistEditor() {
  const [channelId, setChannelId] = useState<number | null>(null);
  const [channels, setChannels] = useState<any[]>([]);
  const [timelineItems, setTimelineItems] = useState<TimelineItem[]>([]);
  const [selectedDate, setSelectedDate] = useState(new Date());
  const [draggedItem, setDraggedItem] = useState<TimelineItem | null>(null);
  const [isPlaying, setIsPlaying] = useState(false);
  const [currentTime, setCurrentTime] = useState(new Date());

  useEffect(() => {
    loadChannels();
  }, []);

  useEffect(() => {
    if (channelId) {
      loadSchedule();
    }
  }, [channelId, selectedDate]);

  useEffect(() => {
    let interval: NodeJS.Timeout;
    if (isPlaying) {
      interval = setInterval(() => {
        setCurrentTime(new Date());
      }, 1000);
    }
    return () => clearInterval(interval);
  }, [isPlaying]);

  const loadChannels = async () => {
    const response = await api.getChannels();
    if (response.success && response.data) {
      setChannels(response.data);
      if (response.data.length > 0) {
        setChannelId(response.data[0].id);
      }
    }
  };

  const loadSchedule = async () => {
    if (!channelId) return;

    const response = await api.getChannelSchedule(channelId);
    if (response.success && response.data) {
      const items: TimelineItem[] = response.data.map((schedule: Schedule) => ({
        id: schedule.id,
        content: {
          id: schedule.content_id,
          title: `Content ${schedule.content_id}`,
          type: 'video',
          duration: 300,
        } as Content,
        schedule,
        startTime: new Date(schedule.start_time),
        endTime: new Date(schedule.end_time),
      }));
      setTimelineItems(items);
    }
  };

  const handleDragStart = (item: TimelineItem) => {
    setDraggedItem(item);
  };

  const handleDragOver = (e: React.DragEvent) => {
    e.preventDefault();
  };

  const handleDrop = (targetItem: TimelineItem) => {
    if (!draggedItem || draggedItem.id === targetItem.id) return;

    const newItems = [...timelineItems];
    const draggedIndex = newItems.findIndex(item => item.id === draggedItem.id);
    const targetIndex = newItems.findIndex(item => item.id === targetItem.id);

    const [removed] = newItems.splice(draggedIndex, 1);
    newItems.splice(targetIndex, 0, removed);

    // Recalculate times
    let currentTime = new Date(selectedDate);
    currentTime.setHours(0, 0, 0, 0);

    newItems.forEach((item, index) => {
      const duration = item.content.duration || 300;
      item.startTime = new Date(currentTime);
      item.endTime = new Date(currentTime.getTime() + duration * 1000);
      currentTime = new Date(item.endTime);
    });

    setTimelineItems(newItems);
    setDraggedItem(null);

    // Update backend
    updateScheduleOrder(newItems);
  };

  const updateScheduleOrder = async (items: TimelineItem[]) => {
    // API call to update schedule order
    console.log('Updating schedule order:', items);
  };

  const handleAddContent = () => {
    // Add new content to timeline
    const newItem: TimelineItem = {
      id: Date.now(),
      content: {
        id: Date.now(),
        title: 'New Content',
        type: 'video',
        duration: 300,
      },
      schedule: {
        id: 0,
        channel_id: channelId || 0,
        content_id: Date.now(),
        start_time: new Date().toISOString(),
        end_time: new Date().toISOString(),
        status: 'scheduled',
        order: timelineItems.length,
      },
      startTime: new Date(),
      endTime: new Date(),
    };

    setTimelineItems([...timelineItems, newItem]);
  };

  const handleRemoveItem = (itemId: number) => {
    setTimelineItems(timelineItems.filter(item => item.id !== itemId));
  };

  const formatTime = (date: Date) => {
    return date.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
  };

  const formatDuration = (seconds: number) => {
    const minutes = Math.floor(seconds / 60);
    const remainingSeconds = seconds % 60;
    return `${minutes}:${remainingSeconds.toString().padStart(2, '0')}`;
  };

  const getTimelinePosition = (startTime: Date) => {
    const startOfDay = new Date(selectedDate);
    startOfDay.setHours(0, 0, 0, 0);
    const diff = startTime.getTime() - startOfDay.getTime();
    const hours = diff / (1000 * 60 * 60);
    return (hours / 24) * 100;
  };

  const getTimelineWidth = (startTime: Date, endTime: Date) => {
    const diff = endTime.getTime() - startTime.getTime();
    const hours = diff / (1000 * 60 * 60);
    return (hours / 24) * 100;
  };

  return (
    <div className="min-h-screen bg-gray-900 text-white">
      <div className="container mx-auto px-4 py-8">
        <h1 className="text-3xl font-bold mb-8">Playlist Editor</h1>

        {/* Controls */}
        <div className="flex gap-4 mb-6">
          <select
            value={channelId || ''}
            onChange={(e) => setChannelId(Number(e.target.value))}
            className="bg-gray-800 border border-gray-700 rounded px-4 py-2"
          >
            {channels.map(channel => (
              <option key={channel.id} value={channel.id}>
                {channel.name}
              </option>
            ))}
          </select>

          <input
            type="date"
            value={selectedDate.toISOString().split('T')[0]}
            onChange={(e) => setSelectedDate(new Date(e.target.value))}
            className="bg-gray-800 border border-gray-700 rounded px-4 py-2"
          />

          <button
            onClick={() => setIsPlaying(!isPlaying)}
            className="bg-blue-600 hover:bg-blue-700 px-4 py-2 rounded"
          >
            {isPlaying ? 'Pause' : 'Play'}
          </button>

          <button
            onClick={handleAddContent}
            className="bg-green-600 hover:bg-green-700 px-4 py-2 rounded"
          >
            Add Content
          </button>
        </div>

        {/* Timeline */}
        <div className="bg-gray-800 rounded-lg p-6 mb-6">
          <div className="flex items-center mb-4">
            <div className="text-sm text-gray-400 mr-4">Current Time: {formatTime(currentTime)}</div>
            <div className="flex-1 h-2 bg-gray-700 rounded relative">
              <div
                className="absolute h-full bg-blue-600 rounded"
                style={{
                  left: `${getTimelinePosition(currentTime)}%`,
                  width: '2px',
                }}
              />
            </div>
          </div>

          {/* Time markers */}
          <div className="flex justify-between text-xs text-gray-500 mb-4">
            {Array.from({ length: 25 }, (_, i) => (
              <div key={i} className="w-8 text-center">
                {i.toString().padStart(2, '0')}:00
              </div>
            ))}
          </div>

          {/* Timeline items */}
          <div className="relative h-24 bg-gray-700 rounded">
            {timelineItems.map((item) => (
              <div
                key={item.id}
                draggable
                onDragStart={() => handleDragStart(item)}
                onDragOver={handleDragOver}
                onDrop={() => handleDrop(item)}
                className="absolute top-2 h-20 bg-blue-600 rounded cursor-move hover:bg-blue-700 transition-colors"
                style={{
                  left: `${getTimelinePosition(item.startTime)}%`,
                  width: `${Math.max(getTimelineWidth(item.startTime, item.endTime), 2)}%`,
                }}
              >
                <div className="p-2 text-xs truncate">
                  <div className="font-medium">{item.content.title}</div>
                  <div className="text-gray-300">
                    {formatTime(item.startTime)} - {formatTime(item.endTime)}
                  </div>
                  <div className="text-gray-400">
                    {formatDuration(item.content.duration)}
                  </div>
                </div>
                <button
                  onClick={() => handleRemoveItem(item.id)}
                  className="absolute top-1 right-1 text-red-400 hover:text-red-300"
                >
                  ×
                </button>
              </div>
            ))}
          </div>
        </div>

        {/* Playlist list */}
        <div className="bg-gray-800 rounded-lg p-6">
          <h2 className="text-xl font-semibold mb-4">Playlist Items</h2>
          <div className="space-y-2">
            {timelineItems.map((item, index) => (
              <div
                key={item.id}
                draggable
                onDragStart={() => handleDragStart(item)}
                onDragOver={handleDragOver}
                onDrop={() => handleDrop(item)}
                className={`flex items-center gap-4 p-4 rounded cursor-move transition-colors ${
                  draggedItem?.id === item.id ? 'bg-blue-600' : 'bg-gray-700 hover:bg-gray-600'
                }`}
              >
                <div className="text-gray-400 w-8">{index + 1}</div>
                <div className="flex-1">
                  <div className="font-medium">{item.content.title}</div>
                  <div className="text-sm text-gray-400">
                    {formatTime(item.startTime)} - {formatTime(item.endTime)}
                  </div>
                </div>
                <div className="text-sm text-gray-400">
                  {formatDuration(item.content.duration)}
                </div>
                <div className="text-sm px-2 py-1 rounded bg-gray-600">
                  {item.schedule.status}
                </div>
                <button
                  onClick={() => handleRemoveItem(item.id)}
                  className="text-red-400 hover:text-red-300"
                >
                  Remove
                </button>
              </div>
            ))}
          </div>
        </div>
      </div>
    </div>
  );
}
