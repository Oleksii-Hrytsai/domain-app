<?php

namespace App\Http\Controllers;

use App\Services\NginxService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NginxController extends Controller
{
    private NginxService $nginxService;

    public function __construct(NginxService $nginxService)
    {
        $this->nginxService = $nginxService;
    }

    /**
     * Start Nginx
     */
    public function start(): JsonResponse
    {
        $result = $this->nginxService->start();

        if ($result['success']) {
            return response()->json([
                'success' => true,
                'message' => 'Nginx started successfully',
                'output' => $result['output'],
            ], 200);
        }

        return response()->json([
            'success' => false,
            'message' => 'Failed to start Nginx',
            'error' => $result['error'],
        ], 500);
    }

    /**
     * Stop Nginx
     */
    public function stop(): JsonResponse
    {
        $result = $this->nginxService->stop();

        if ($result['success']) {
            return response()->json([
                'success' => true,
                'message' => 'Nginx stopped successfully',
                'output' => $result['output'],
            ], 200);
        }

        return response()->json([
            'success' => false,
            'message' => 'Failed to stop Nginx',
            'error' => $result['error'],
        ], 500);
    }

    /**
     * Restart Nginx
     */
    public function restart(): JsonResponse
    {
        $result = $this->nginxService->restart();

        if ($result['success']) {
            return response()->json([
                'success' => true,
                'message' => 'Nginx restarted successfully',
                'output' => $result['output'],
            ], 200);
        }

        return response()->json([
            'success' => false,
            'message' => 'Failed to restart Nginx',
            'error' => $result['error'],
        ], 500);
    }

    /**
     * Reload Nginx configuration
     */
    public function reload(): JsonResponse
    {
        // Test configuration first
        $testResult = $this->nginxService->testConfig();
        
        if (!$testResult['success']) {
            return response()->json([
                'success' => false,
                'message' => 'Nginx configuration test failed',
                'error' => $testResult['error'],
            ], 400);
        }

        $result = $this->nginxService->reload();

        if ($result['success']) {
            return response()->json([
                'success' => true,
                'message' => 'Nginx configuration reloaded successfully',
                'output' => $result['output'],
            ], 200);
        }

        return response()->json([
            'success' => false,
            'message' => 'Failed to reload Nginx configuration',
            'error' => $result['error'],
        ], 500);
    }

    /**
     * Get Nginx status
     */
    public function status(): JsonResponse
    {
        $result = $this->nginxService->status();

        return response()->json([
            'success' => true,
            'status' => $result['status'],
            'output' => $result['output'],
        ], 200);
    }
}


