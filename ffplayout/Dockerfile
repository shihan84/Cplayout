# Build stage
FROM rust:latest as builder

WORKDIR /build

# Install build dependencies
RUN apt-get update && apt-get install -y \
    git \
    pkg-config \
    libssl-dev \
    libx11-dev \
    libxext-dev \
    libxrender-dev \
    libxtst-dev \
    libxi-dev \
    libfontconfig1-dev \
    libfreetype6-dev \
    && rm -rf /var/lib/apt/lists/*

# Clone ffplayout repository
RUN git clone https://github.com/ffplayout/ffplayout.git .

# Build ffplayout
RUN cargo build --release

# Runtime stage
FROM debian:bookworm-slim

WORKDIR /app

# Install runtime dependencies
RUN apt-get update && apt-get install -y \
    ffmpeg \
    libx11-6 \
    libxext6 \
    libxrender1 \
    libxtst6 \
    libxi6 \
    libfontconfig1 \
    libfreetype6 \
    curl \
    && rm -rf /var/lib/apt/lists/*

# Copy ffplayout binary from builder
COPY --from=builder /build/target/release/ffplayout /usr/local/bin/ffplayout

# Create necessary directories
RUN mkdir -p /config /media /hls /recordings

# Set environment variables
ENV FFPLAYOUT_GUI=false
ENV FFPLAYOUT_LOG_LEVEL=info

# Expose ports
EXPOSE 8787 8585

# Run ffplayout
CMD ["ffplayout", "-l", "0.0.0.0:8787", "-m", "0.0.0.0:8585"]
