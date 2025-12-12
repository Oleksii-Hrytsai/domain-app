<?php

namespace App\Http\Controllers;

use App\Services\NginxService;
use App\Services\VirtualHostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VirtualHostController extends Controller
{
    private VirtualHostService $virtualHostService;
    private NginxService $nginxService;

    public function __construct(VirtualHostService $virtualHostService, NginxService $nginxService)
    {
        $this->virtualHostService = $virtualHostService;
        $this->nginxService = $nginxService;
    }

    /**
     * Create virtual host
     */
    public function create(Request $request): JsonResponse
    {
        $request->validate([
            'domain' => 'required|string|max:255',
            'port' => 'nullable|integer|min:8081|max:8100',
        ]);

        $domain = $request->input('domain');
        $port = $request->input('port'); // Auto-assigned if not provided

        $result = $this->virtualHostService->create($domain, $port);

        if ($result['success']) {
            // Reload Nginx configuration
            $reloadResult = $this->nginxService->reload();
            
            if (!$reloadResult['success']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Virtual host created but failed to reload Nginx',
                    'error' => $reloadResult['error'],
                ], 500);
            }

            return response()->json([
                'success' => true,
                'message' => $result['message'],
                'data' => [
                    'domain' => $result['domain'],
                    'port' => $result['port'],
                    'url' => "http://localhost:{$result['port']}",
                    'note' => 'Access directly via port or add entry to /etc/hosts: 127.0.0.1 ' . $domain,
                ],
            ], 201);
        }

        return response()->json([
            'success' => false,
            'message' => $result['message'],
        ], 400);
    }

    /**
     * Delete virtual host
     */
    public function delete(Request $request, string $domain): JsonResponse
    {
        $result = $this->virtualHostService->delete($domain);

        if ($result['success']) {
            // Reload Nginx configuration
            $reloadResult = $this->nginxService->reload();
            
            if (!$reloadResult['success']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Virtual host deleted but failed to reload Nginx',
                    'error' => $reloadResult['error'],
                ], 500);
            }

            return response()->json([
                'success' => true,
                'message' => $result['message'],
                'data' => [
                    'domain' => $result['domain'],
                ],
            ], 200);
        }

        return response()->json([
            'success' => false,
            'message' => $result['message'],
        ], 404);
    }

    /**
     * List all virtual hosts
     */
    public function list(): JsonResponse
    {
        $hosts = $this->virtualHostService->list();

        return response()->json([
            'success' => true,
            'data' => $hosts,
            'count' => count($hosts),
        ], 200);
    }

    /**
     * Get virtual host details
     */
    public function show(string $domain): JsonResponse
    {
        if (!$this->virtualHostService->exists($domain)) {
            return response()->json([
                'success' => false,
                'message' => 'Virtual host not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'domain' => $domain,
                'exists' => true,
            ],
        ], 200);
    }
}

