<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class VirtualHostService
{
    private string $sitesAvailablePath;
    private string $sitesEnabledPath;
    private string $htmlPath;

    public function __construct()
    {
        // Use absolute paths that work in both local and Docker environments
        $basePath = base_path();
        $this->sitesAvailablePath = $basePath . '/nginx/sites-available';
        $this->sitesEnabledPath = $basePath . '/nginx/sites-enabled';
        $this->htmlPath = $basePath . '/nginx/html';
    }

    /**
     * Create virtual host
     */
    public function create(string $domain, ?int $port = null): array
    {
        try {
            // Validate domain name
            if (!$this->isValidDomain($domain)) {
                return [
                    'success' => false,
                    'message' => 'Invalid domain name format',
                ];
            }

            // Check if virtual host already exists
            if ($this->exists($domain)) {
                return [
                    'success' => false,
                    'message' => 'Virtual host already exists',
                ];
            }

            // Create directories if they don't exist
            File::ensureDirectoryExists($this->sitesAvailablePath);
            File::ensureDirectoryExists($this->sitesEnabledPath);
            File::ensureDirectoryExists($this->htmlPath);

            // Auto-assign port if not provided
            if ($port === null || $port < 8081 || $port > 8100) {
                $port = $this->getNextAvailablePort();
                if (!$port) {
                    return [
                        'success' => false,
                        'message' => 'No available ports (8081-8100)',
                    ];
                }
            } else {
                // Check if port is already in use
                if ($this->isPortInUse($port)) {
                    return [
                        'success' => false,
                        'message' => "Port {$port} is already in use",
                    ];
                }
            }

            // Create Nginx configuration
            $configContent = $this->generateNginxConfig($domain, $port);
            $configPath = $this->sitesAvailablePath . '/' . $domain . '.conf';
            File::put($configPath, $configContent);

            // Create symlink in sites-enabled
            $enabledPath = $this->sitesEnabledPath . '/' . $domain . '.conf';
            if (File::exists($enabledPath) || is_link($enabledPath)) {
                if (is_link($enabledPath)) {
                    unlink($enabledPath);
                } else {
                    File::delete($enabledPath);
                }
            }
            // Create symlink using relative path (works in Docker)
            $relativePath = '../sites-available/' . $domain . '.conf';
            symlink($relativePath, $enabledPath);

            // Create HTML directory for domain
            $domainHtmlPath = $this->htmlPath . '/' . $domain;
            File::ensureDirectoryExists($domainHtmlPath);

            // Create HTML page
            $htmlContent = $this->generateHtmlPage($domain);
            File::put($domainHtmlPath . '/index.html', $htmlContent);

            return [
                'success' => true,
                'message' => 'Virtual host created successfully',
                'domain' => $domain,
                'port' => $port,
            ];
        } catch (\Exception $e) {
            Log::error('Failed to create virtual host', [
                'domain' => $domain,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Failed to create virtual host: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Delete virtual host
     */
    public function delete(string $domain): array
    {
        try {
            if (!$this->exists($domain)) {
                return [
                    'success' => false,
                    'message' => 'Virtual host does not exist',
                ];
            }

            // Remove symlink from sites-enabled
            $enabledPath = $this->sitesEnabledPath . '/' . $domain . '.conf';
            if (is_link($enabledPath)) {
                unlink($enabledPath);
            } elseif (File::exists($enabledPath)) {
                File::delete($enabledPath);
            }

            // Remove configuration from sites-available
            $configPath = $this->sitesAvailablePath . '/' . $domain . '.conf';
            if (File::exists($configPath)) {
                File::delete($configPath);
            }

            // Remove HTML directory
            $domainHtmlPath = $this->htmlPath . '/' . $domain;
            if (File::isDirectory($domainHtmlPath)) {
                File::deleteDirectory($domainHtmlPath);
            }

            return [
                'success' => true,
                'message' => 'Virtual host deleted successfully',
                'domain' => $domain,
            ];
        } catch (\Exception $e) {
            Log::error('Failed to delete virtual host', [
                'domain' => $domain,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Failed to delete virtual host: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Check if virtual host exists
     */
    public function exists(string $domain): bool
    {
        $configPath = $this->sitesAvailablePath . '/' . $domain . '.conf';
        return File::exists($configPath);
    }

    /**
     * List all virtual hosts
     */
    public function list(): array
    {
        $hosts = [];
        
        if (File::isDirectory($this->sitesAvailablePath)) {
            $files = File::files($this->sitesAvailablePath);
            
            foreach ($files as $file) {
                $domain = str_replace('.conf', '', $file->getFilename());
                $content = File::get($file->getPathname());
                $port = null;
                if (preg_match('/listen\s+(\d+)/', $content, $matches)) {
                    $port = (int)$matches[1];
                }
                $hosts[] = [
                    'domain' => $domain,
                    'port' => $port,
                    'enabled' => File::exists($this->sitesEnabledPath . '/' . $file->getFilename()),
                ];
            }
        }

        return $hosts;
    }

    /**
     * Generate Nginx configuration
     */
    private function generateNginxConfig(string $domain, int $port): string
    {
        // Використовуємо порт всередині контейнера (8081+ для віртуальних хостів)
        // Порт 80 залишаємо для API
        $internalPort = $port >= 8081 && $port <= 8100 ? $port : 8081;
        
        return <<<NGINX
server {
    listen {$internalPort};
    server_name {$domain};

    root /var/www/html/{$domain};
    index index.html;

    location / {
        try_files \$uri \$uri/ =404;
    }

    error_page 404 /404.html;
    error_page 500 502 503 504 /50x.html;
    
    access_log /var/log/nginx/{$domain}.access.log;
    error_log /var/log/nginx/{$domain}.error.log;
}
NGINX;
    }

    /**
     * Generate HTML page
     */
    private function generateHtmlPage(string $domain): string
    {
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HELLO {$domain}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        h1 {
            font-size: 3em;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
    </style>
</head>
<body>
    <h1>HELLO {$domain}</h1>
</body>
</html>
HTML;
    }

    /**
     * Validate domain name
     */
    private function isValidDomain(string $domain): bool
    {
        // Basic domain validation
        return preg_match('/^[a-zA-Z0-9]([a-zA-Z0-9\-]{0,61}[a-zA-Z0-9])?(\.[a-zA-Z0-9]([a-zA-Z0-9\-]{0,61}[a-zA-Z0-9])?)*$/', $domain);
    }

    /**
     * Get next available port
     */
    private function getNextAvailablePort(): ?int
    {
        for ($port = 8081; $port <= 8100; $port++) {
            if (!$this->isPortInUse($port)) {
                return $port;
            }
        }
        return null;
    }

    /**
     * Check if port is already in use
     */
    private function isPortInUse(int $port): bool
    {
        if (!File::isDirectory($this->sitesAvailablePath)) {
            return false;
        }

        $files = File::files($this->sitesAvailablePath);
        foreach ($files as $file) {
            $content = File::get($file->getPathname());
            if (preg_match("/listen\s+{$port}/", $content)) {
                return true;
            }
        }
        return false;
    }
}

