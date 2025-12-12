<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;

class NginxService
{
    private string $nginxContainerName;

    public function __construct()
    {
        $this->nginxContainerName = env('NGINX_CONTAINER_NAME', 'nginx_manager_nginx');
    }

    /**
     * Execute command in Nginx container
     */
    private function executeInContainer(string $command): array
    {
        // Використовуємо sudo для доступу до docker socket
        $fullCommand = "sudo docker exec {$this->nginxContainerName} {$command} 2>&1";
        
        try {
            $result = Process::run($fullCommand);
            
            return [
                'success' => $result->successful(),
                'output' => $result->output(),
                'error' => $result->errorOutput(),
            ];
        } catch (\Exception $e) {
            Log::error('Nginx command execution failed', [
                'command' => $command,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'output' => '',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Start Nginx
     */
    public function start(): array
    {
        return $this->executeInContainer('nginx');
    }

    /**
     * Stop Nginx
     */
    public function stop(): array
    {
        return $this->executeInContainer('nginx -s stop');
    }

    /**
     * Restart Nginx
     */
    public function restart(): array
    {
        $stopResult = $this->stop();
        if (!$stopResult['success']) {
            return $stopResult;
        }

        sleep(1);

        return $this->start();
    }

    /**
     * Reload Nginx configuration
     */
    public function reload(): array
    {
        return $this->executeInContainer('nginx -s reload');
    }

    /**
     * Test Nginx configuration
     */
    public function testConfig(): array
    {
        return $this->executeInContainer('nginx -t');
    }

    /**
     * Get Nginx status
     */
    public function status(): array
    {
        $result = $this->executeInContainer('nginx -t');
        
        return [
            'success' => $result['success'],
            'status' => $result['success'] ? 'running' : 'stopped',
            'output' => $result['output'],
        ];
    }
}

