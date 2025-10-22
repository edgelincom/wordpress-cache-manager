# Edgelin Cache Manager

A WordPress plugin to manage your Edgelin cache directly from your WordPress admin panel.

## Features

- View real-time cache statistics (hit rate, hits, misses, RAM/disk entries)
- Manually flush cache with one click
- Auto-flush cache when publishing or updating posts
- Simple API key configuration

## Installation

1. Download the plugin files
2. Upload to your `/wp-content/plugins/edgelin-cache-manager` directory
3. Activate the plugin through the WordPress admin panel
4. Go to **Edgelin Cache** in the admin menu
5. Enter your API key and configure settings

## Configuration

Get your API key from your [Edgelin](https://edgelin.com) dashboard and enter it in the plugin settings.

Optional: Enable auto-flush to automatically clear cache when content is published or updated.

## Usage

**View Statistics**
- Click "Refresh Statistics" to see current cache performance

**Flush Cache**
- Click "Flush All Cache" to clear both RAM and disk cache
- Confirm when prompted

**Auto-Flush**
- Enable in settings to automatically flush cache on content updates

## About Edgelin

Edgelin is an enterprise reverse proxy with intelligent two-tier caching that reduces server load by 90%, delivers sub-10ms response times, and scales effortlessly.

Learn more at [edgelin.com](https://edgelin.com)

## License

GPL v2 or later
