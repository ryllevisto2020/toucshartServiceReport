<?php

namespace App\Http\Controllers;

use App\Models\Issue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class NotificationController extends Controller
{
    /**
     * Get notification count and recent notifications
     */
    public function getNotifications()
    {
        try {
            // Get unread/pending issues count
            $pendingCount = Issue::whereIn('status', ['pending', 'in-progress'])->count();
            $criticalCount = Issue::where('status', 'critical')->count();
            
            // Get recent issues (last 5)
            $recentIssues = Issue::whereIn('status', ['pending', 'in-progress', 'critical'])
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get()
                ->map(function($issue) {
                    return [
                        'id' => $issue->id,
                        'incident_id' => $issue->incident_id,
                        'title' => $issue->issue_title,
                        'client' => $issue->client_name,
                        'status' => $issue->status,
                        'time' => $issue->reported_at->diffForHumans(),
                        'is_critical' => $issue->status === 'critical',
                    ];
                });

            return response()->json([
                'success' => true,
                'total_count' => $pendingCount + $criticalCount,
                'pending_count' => $pendingCount,
                'critical_count' => $criticalCount,
                'notifications' => $recentIssues,
                'has_new' => $this->checkForNewIssues(),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch notifications: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check if there are new issues since last check
     */
    private function checkForNewIssues()
    {
        $cacheKey = 'user_last_issue_check_' . (auth()->check() ? auth()->id() : session()->getId());
        $lastCheck = Cache::get($cacheKey, now()->subMinutes(5));
        
        $newIssuesCount = Issue::where('created_at', '>', $lastCheck)->count();
        
        return $newIssuesCount > 0;
    }

    /**
     * Mark notifications as seen
     */
    public function markAsSeen()
    {
        $cacheKey = 'user_last_issue_check_' . (auth()->check() ? auth()->id() : session()->getId());
        Cache::put($cacheKey, now(), now()->addDay());

        return response()->json([
            'success' => true,
            'message' => 'Notifications marked as seen'
        ]);
    }

    /**
     * Get total issue count for comparison
     */
    public function getCount()
    {
        return response()->json([
            'success' => true,
            'total_count' => Issue::count(),
            'pending_count' => Issue::where('status', 'pending')->count(),
            'critical_count' => Issue::where('status', 'critical')->count(),
            'resolved_count' => Issue::where('status', 'resolved')->count(),
        ]);
    }
}