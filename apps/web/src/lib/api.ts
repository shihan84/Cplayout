// Temporary local interfaces - will use @tv-playout/shared when properly linked
interface Channel {
  id: number;
  name: string;
  description?: string;
  category: string;
  language: string;
  targetAudience?: string;
  status: string;
  created_at: string;
  updated_at: string;
}

interface Schedule {
  id: number;
  channel_id: number;
  content_id: number;
  start_time: string;
  end_time: string;
  status: string;
  created_at: string;
  updated_at: string;
}

interface ApiResponse<T> {
  success: boolean;
  data?: T;
  message?: string;
  error?: string;
}

interface PaginatedResponse<T> {
  data: T[];
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
}

const API_BASE_URL = process.env.NEXT_PUBLIC_API_URL || 'http://localhost:8000/api';

class ApiClient {
  private baseUrl: string;

  constructor(baseUrl: string) {
    this.baseUrl = baseUrl;
  }

  private async request<T>(
    endpoint: string,
    options: RequestInit = {}
  ): Promise<ApiResponse<T>> {
    const url = `${this.baseUrl}${endpoint}`;
    const token = localStorage.getItem('auth_token');

    const headers: Record<string, string> = {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      ...(options.headers as Record<string, string>),
    };

    if (token) {
      headers['Authorization'] = `Bearer ${token}`;
    }

    try {
      const response = await fetch(url, {
        ...options,
        headers,
      });

      const text = await response.text();
      console.log('Raw response:', text);

      const data = JSON.parse(text);

      if (!response.ok) {
        return {
          success: false,
          error: data.error || data.message || 'An error occurred',
        };
      }

      return {
        success: true,
        data,
      };
    } catch (error) {
      console.error('Request error:', error);
      return {
        success: false,
        error: error instanceof Error ? error.message : 'Network error',
      };
    }
  }

  // Channels
  async getChannels(): Promise<ApiResponse<Channel[]>> {
    return this.request<Channel[]>('/public/channels');
  }

  async getChannel(id: number): Promise<ApiResponse<Channel>> {
    return this.request<Channel>(`/channels/${id}`);
  }

  async createChannel(data: Partial<Channel>): Promise<ApiResponse<Channel>> {
    return this.request<Channel>('/channels', {
      method: 'POST',
      body: JSON.stringify(data),
    });
  }

  async updateChannel(id: number, data: Partial<Channel>): Promise<ApiResponse<Channel>> {
    return this.request<Channel>(`/channels/${id}`, {
      method: 'PUT',
      body: JSON.stringify(data),
    });
  }

  async deleteChannel(id: number): Promise<ApiResponse<void>> {
    return this.request<void>(`/channels/${id}`, {
      method: 'DELETE',
    });
  }

  // Schedules
  async getChannelSchedule(channelId: number): Promise<ApiResponse<Schedule[]>> {
    return this.request<Schedule[]>(`/public/channels/${channelId}/schedule`);
  }

  async createSchedule(channelId: number, data: Partial<Schedule>): Promise<ApiResponse<Schedule>> {
    return this.request<Schedule>(`/channels/${channelId}/schedule`, {
      method: 'POST',
      body: JSON.stringify(data),
    });
  }

  async updateSchedule(channelId: number, scheduleId: number, data: Partial<Schedule>): Promise<ApiResponse<Schedule>> {
    return this.request<Schedule>(`/channels/${channelId}/schedule/${scheduleId}`, {
      method: 'PUT',
      body: JSON.stringify(data),
    });
  }

  async deleteSchedule(channelId: number, scheduleId: number): Promise<ApiResponse<void>> {
    return this.request<void>(`/channels/${channelId}/schedule/${scheduleId}`, {
      method: 'DELETE',
    });
  }

  // Stream
  async startStream(channelId: number): Promise<ApiResponse<any>> {
    return this.request<any>(`/channels/${channelId}/stream/start`, {
      method: 'POST',
    });
  }

  async stopStream(channelId: number): Promise<ApiResponse<any>> {
    return this.request<any>(`/channels/${channelId}/stream/stop`, {
      method: 'POST',
    });
  }

  async getStreamStatus(channelId: number): Promise<ApiResponse<any>> {
    return this.request<any>(`/channels/${channelId}/stream/status`);
  }

  async switchStream(channelId: number): Promise<ApiResponse<any>> {
    return this.request<any>(`/channels/${channelId}/stream/switch`, {
      method: 'POST',
    });
  }

  // Content
  async getContent(): Promise<ApiResponse<any[]>> {
    return this.request<any[]>('/content');
  }

  async getContentPools(): Promise<ApiResponse<any[]>> {
    return this.request<any[]>('/content-pools');
  }

  // RTMP Destinations
  async getRtmpDestinations(channelId: number): Promise<ApiResponse<any[]>> {
    return this.request<any[]>(`/channels/${channelId}/rtmp-destinations`);
  }

  // External Inputs
  async getExternalInputs(channelId: number): Promise<ApiResponse<any[]>> {
    return this.request<any[]>(`/channels/${channelId}/external-inputs`);
  }

  // Overlays
  async getOverlays(channelId: number): Promise<ApiResponse<any[]>> {
    return this.request<any[]>(`/channels/${channelId}/overlays`);
  }

  // Twitch Integration
  async getTwitchIntegration(channelId: number): Promise<ApiResponse<any>> {
    return this.request<any>(`/channels/${channelId}/twitch-integration`);
  }

  // Moderation Settings
  async getModerationSettings(channelId: number): Promise<ApiResponse<any>> {
    return this.request<any>(`/channels/${channelId}/moderation-settings`);
  }
}

export const api = new ApiClient(API_BASE_URL);
