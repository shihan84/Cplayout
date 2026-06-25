export interface Channel {
    id: number;
    user_id: number;
    name: string;
    description?: string;
    category: string;
    language: string;
    target_audience?: string;
    branding_assets?: Record<string, any>;
    metadata?: Record<string, any>;
    status: 'active' | 'inactive' | 'maintenance';
    created_at: string;
    updated_at: string;
}
export interface ChannelSetting {
    id: number;
    channel_id: number;
    resolution: string;
    bitrate: number;
    encoding_format: string;
    default_schedule_parameters?: Record<string, any>;
    created_at: string;
    updated_at: string;
}
export interface Content {
    id: number;
    title: string;
    description?: string;
    file_path: string;
    file_type: string;
    duration?: number;
    file_size?: number;
    thumbnail_path?: string;
    metadata?: Record<string, any>;
    status: 'processing' | 'ready' | 'error';
    created_at: string;
    updated_at: string;
}
export interface Media {
    id: number;
    user_id: number;
    content_id: number;
    file_path: string;
    file_type: string;
    upload_date: string;
    metadata?: Record<string, any>;
}
export interface Schedule {
    id: number;
    channel_id: number;
    content_id: number;
    start_time: string;
    end_time: string;
    priority: number;
    status: 'scheduled' | 'playing' | 'completed' | 'cancelled';
    created_at: string;
    updated_at: string;
}
export interface LiveStream {
    id: number;
    channel_id: number;
    stream_key: string;
    rtmp_url: string;
    hls_url: string;
    status: 'idle' | 'live' | 'error';
    viewer_count?: number;
    started_at?: string;
    ended_at?: string;
}
export interface Distribution {
    id: number;
    channel_id: number;
    platform_id: number;
    status: 'active' | 'inactive' | 'error';
    last_sync_at?: string;
    created_at: string;
    updated_at: string;
}
export interface Platform {
    id: number;
    name: string;
    api_endpoint: string;
    credentials?: Record<string, any>;
    supported_formats: string[];
}
export interface User {
    id: number;
    name: string;
    email: string;
    role: 'owner' | 'admin' | 'operator' | 'moderator' | 'viewer';
    created_at: string;
    updated_at: string;
}
export interface PlayoutEvent {
    type: 'play' | 'pause' | 'stop' | 'next' | 'error';
    channel_id: number;
    content_id?: number;
    timestamp: string;
    metadata?: Record<string, any>;
}
export interface ScheduleUpdateEvent {
    type: 'schedule_created' | 'schedule_updated' | 'schedule_deleted';
    channel_id: number;
    schedule_id: number;
    timestamp: string;
}
export interface ApiResponse<T> {
    success: boolean;
    data?: T;
    error?: string;
    message?: string;
}
export interface PaginatedResponse<T> {
    data: T[];
    current_page: number;
    per_page: number;
    total: number;
    last_page: number;
}
