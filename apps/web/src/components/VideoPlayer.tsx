'use client';

import { useEffect, useRef, useState } from 'react';

interface VideoPlayerProps {
  src: string;
  type?: 'hls' | 'rtmp' | 'mp4';
  autoPlay?: boolean;
  muted?: boolean;
  className?: string;
}

export default function VideoPlayer({ 
  src, 
  type = 'hls', 
  autoPlay = true, 
  muted = true,
  className = '' 
}: VideoPlayerProps) {
  const videoRef = useRef<HTMLVideoElement>(null);
  const [isLoaded, setIsLoaded] = useState(false);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    const video = videoRef.current;
    if (!video) return;

    if (type === 'hls') {
      loadHLS(video, src);
    } else if (type === 'rtmp') {
      loadRTMP(video, src);
    } else {
      video.src = src;
    }
  }, [src, type]);

  const loadHLS = async (video: HTMLVideoElement, url: string) => {
    try {
      // Dynamic import of hls.js
      const Hls = (await import('hls.js')).default;
      
      if (Hls.isSupported()) {
        const hls = new Hls({
          debug: false,
          enableWorker: true,
          lowLatencyMode: true,
          backBufferLength: 90,
        });

        hls.loadSource(url);
        hls.attachMedia(video);

        hls.on(Hls.Events.MANIFEST_PARSED, () => {
          setIsLoaded(true);
          if (autoPlay) {
            video.play().catch(console.error);
          }
        });

        hls.on(Hls.Events.ERROR, (event: string, data: any) => {
          if (data.fatal) {
            switch (data.type) {
              case Hls.ErrorTypes.NETWORK_ERROR:
                hls.startLoad();
                break;
              case Hls.ErrorTypes.MEDIA_ERROR:
                hls.recoverMediaError();
                break;
              default:
                hls.destroy();
                setError('Stream error occurred');
                break;
            }
          }
        });

        return () => hls.destroy();
      } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
        // Native HLS support (Safari)
        video.src = url;
        video.addEventListener('loadedmetadata', () => {
          setIsLoaded(true);
          if (autoPlay) {
            video.play().catch(console.error);
          }
        });
      }
    } catch (err) {
      setError('Failed to load HLS stream');
      console.error(err);
    }
  };

  const loadRTMP = (video: HTMLVideoElement, url: string) => {
    // RTMP requires Flash or transcoding, so we'll use a proxy
    // For now, we'll show an error message
    setError('RTMP streams require server-side transcoding');
  };

  const handlePlay = () => {
    if (videoRef.current) {
      videoRef.current.play();
    }
  };

  const handlePause = () => {
    if (videoRef.current) {
      videoRef.current.pause();
    }
  };

  const handleFullscreen = () => {
    if (videoRef.current) {
      if (videoRef.current.requestFullscreen) {
        videoRef.current.requestFullscreen();
      } else if ((videoRef.current as any).webkitRequestFullscreen) {
        (videoRef.current as any).webkitRequestFullscreen();
      }
    }
  };

  return (
    <div className={`relative bg-black ${className}`}>
      {error && (
        <div className="absolute inset-0 flex items-center justify-center bg-gray-900">
          <div className="text-center">
            <p className="text-red-400 mb-2">{error}</p>
            <button 
              onClick={() => setError(null)}
              className="bg-blue-600 hover:bg-blue-700 px-4 py-2 rounded"
            >
              Retry
            </button>
          </div>
        </div>
      )}

      {!isLoaded && !error && (
        <div className="absolute inset-0 flex items-center justify-center bg-gray-900">
          <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-white"></div>
        </div>
      )}

      <video
        ref={videoRef}
        className="w-full h-full"
        autoPlay={autoPlay}
        muted={muted}
        playsInline
        controls
      />

      {/* Custom controls overlay */}
      <div className="absolute bottom-0 left-0 right-0 bg-gradient-to-t from-black to-transparent p-4 opacity-0 hover:opacity-100 transition-opacity">
        <div className="flex items-center gap-4">
          <button
            onClick={handlePlay}
            className="text-white hover:text-gray-300"
          >
            ▶
          </button>
          <button
            onClick={handlePause}
            className="text-white hover:text-gray-300"
          >
            ⏸
          </button>
          <button
            onClick={handleFullscreen}
            className="text-white hover:text-gray-300"
          >
            ⛶
          </button>
        </div>
      </div>
    </div>
  );
}
