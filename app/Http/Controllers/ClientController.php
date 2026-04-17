<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ClientController extends Controller
{
    /**
     * Store a newly created client
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'code' => 'nullable|string|max:50|unique:clients,code',
                'contact_person' => 'nullable|string|max:255',
                'email' => 'nullable|email|max:255',
                'phone' => 'nullable|string|max:20',
                'address' => 'nullable|string',
            ]);

            $client = Client::create($validated);

            return response()->json([
                'success' => true,
                'client' => [
                    'id' => $client->id,
                    'name' => $client->name,
                    'display_name' => $client->display_name,
                    'code' => $client->code,
                ],
                'message' => 'Client created successfully'
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            \Log::error('Failed to create client', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create client: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get clients for dropdown (alternative to InventoryController method)
     */
    public function index()
    {
        try {
            $clients = Client::active()
                ->orderBy('name')
                ->get()
                ->map(fn($client) => [
                    'id' => $client->id,
                    'name' => $client->name,
                    'display_name' => $client->display_name,
                    'code' => $client->code,
                ]);

            return response()->json([
                'success' => true,
                'clients' => $clients
            ]);

        } catch (\Exception $e) {
            \Log::error('Failed to fetch clients', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch clients'
            ], 500);
        }
    }
}