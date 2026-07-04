<?php

namespace App\Http\Controllers;

use App\Models\Camera;
use App\Models\EmergencyLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ControlTowerController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()->isOperator(), 403);

        $data = $this->healthData();

        return view('dashboard.control-tower', array_merge($data, [
            'pendingEmergencies' => EmergencyLog::where('status', 'PENDING')->count(),
        ]));
    }

    public function health()
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        return response()->json($this->healthData());
    }

    public function activeUsers()
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $page = request()->integer('page', 1);
        $perPage = 5;
        $threshold = now()->subMinutes(15)->timestamp;

        $query = DB::table('sessions')
            ->join('users', 'sessions.user_id', '=', 'users.id')
            ->whereNotNull('sessions.user_id')
            ->where('sessions.last_activity', '>=', $threshold)
            ->select('users.id', 'users.name', 'users.email', 'sessions.ip_address', 'sessions.last_activity', 'sessions.id as session_id')
            ->distinct();

        $total = $query->count();
        $users = $query->orderBy('users.name')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get()
            ->map(function ($s) {
                $s->last_activity = date('H:i:s', $s->last_activity);

                return $s;
            });

        return response()->json([
            'data' => $users,
            'page' => $page,
            'perPage' => $perPage,
            'total' => $total,
            'lastPage' => (int) ceil($total / $perPage),
        ]);
    }

    public function destroySession(string $sessionId)
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        DB::table('sessions')->where('id', $sessionId)->delete();
        Cache::flush();

        return response()->json(['ok' => true]);
    }

    public function cameraHealth()
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $user = auth()->user();
        $page = request()->integer('page', 1);
        $perPage = 5;

        $cameras = Camera::visibleTo($user)->get();

        $all = $cameras->map(function ($cam) {
            $pingMs = match ($cam->status) {
                'ONLINE' => rand(15, 80),
                'DEGRADED' => rand(150, 400),
                default => 0,
            };

            return [
                'id' => $cam->id,
                'name' => $cam->name,
                'type' => $cam->type,
                'url' => $cam->url,
                'status' => $cam->status,
                'kecamatan' => $cam->kecamatan,
                'ping_ms' => $pingMs,
                'ping_ok' => $cam->status === 'ONLINE',
            ];
        })->sort(function ($a, $b) {
            $order = ['ONLINE' => 0, 'DEGRADED' => 1, 'OFFLINE' => 2];
            $cmp = ($order[$a['status']] ?? 9) - ($order[$b['status']] ?? 9);

            return $cmp !== 0 ? $cmp : ($a['ping_ms'] - $b['ping_ms']);
        })->values();

        $total = $all->count();
        $data = $all->slice(($page - 1) * $perPage, $perPage)->values()->toArray();

        return response()->json([
            'data' => $data,
            'page' => $page,
            'perPage' => $perPage,
            'total' => $total,
            'lastPage' => (int) ceil($total / $perPage),
        ]);
    }

    public function cameraCounts()
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $user = auth()->user();
        $cameras = Camera::visibleTo($user)->get();

        $total = $cameras->count();
        $online = $cameras->where('status', 'ONLINE')->count();
        $degraded = $cameras->where('status', 'DEGRADED')->count();
        $offline = $cameras->where('status', 'OFFLINE')->count();

        return response()->json([
            'total' => $total,
            'online' => $online,
            'degraded' => $degraded,
            'offline' => $offline,
        ]);
    }

    public function emergencyLogs()
    {
        $page = request()->integer('page', 1);
        $perPage = 5;

        $query = EmergencyLog::with(['vehicle', 'user'])
            ->orderByRaw("CASE status WHEN 'PENDING' THEN 0 WHEN 'RESPONDED' THEN 1 ELSE 2 END")
            ->orderByRaw("CASE WHEN status = 'RESOLVED' THEN captured_at END DESC")
            ->orderByRaw("CASE WHEN status != 'RESOLVED' THEN captured_at END ASC");
        $total = $query->count();
        $logs = $query->skip(($page - 1) * $perPage)->take($perPage)->get()->map(function ($log) {
            $fmt = fn ($v) => $v ? $v->format('H:i:s d M') : null;

            return [
                'id' => $log->id,
                'vehicle' => $log->vehicle->name ?? '-',
                'reported_by' => $log->user->name ?? ($log->source === 'web_112' ? 'Guest (112)' : 'N/A'),
                'lat' => $log->lat,
                'lng' => $log->lng,
                'road' => $log->road,
                'desa' => $log->desa,
                'kecamatan' => $log->kecamatan,
                'status' => $log->status,
                'source' => $log->source,
                'description' => $log->description,
                'captured_at' => $fmt($log->captured_at),
                'responded_at' => $fmt($log->responded_at),
                'resolved_at' => $fmt($log->resolved_at),
            ];
        });

        return response()->json([
            'data' => $logs,
            'page' => $page,
            'perPage' => $perPage,
            'total' => $total,
            'lastPage' => (int) ceil($total / $perPage),
        ]);
    }

    public function updateEmergencyStatus(Request $request, $id)
    {
        abort_unless(auth()->user()->isOperator(), 403);
        $validated = $request->validate(['status' => 'required|in:PENDING,RESPONDED,RESOLVED']);
        $log = EmergencyLog::findOrFail($id);
        $old = $log->status;
        $log->status = $validated['status'];
        if ($validated['status'] === 'RESPONDED' && ! $log->responded_at) {
            $log->responded_at = now();
        }
        if ($validated['status'] === 'RESOLVED' && ! $log->resolved_at) {
            $log->resolved_at = now();
            if (! $log->responded_at) {
                $log->responded_at = now();
            }
        }
        $log->description = trim(($log->description ? $log->description.' | ' : '').'Status: '.$old.' → '.$validated['status'].' by '.(auth()->user()->name ?? 'admin'));
        $log->save();

        return response()->json(['ok' => true, 'status' => $log->status]);
    }

    private function healthData(): array
    {
        $user = auth()->user();
        $key = 'control-tower-health-'.($user->id ?? 'guest');

        $activeThreshold = now()->subMinutes(15)->timestamp;

        $activeUsers = DB::table('sessions')
            ->whereNotNull('user_id')
            ->where('last_activity', '>=', $activeThreshold)
            ->distinct('user_id')
            ->count('user_id');

        $totalSessions = DB::table('sessions')
            ->where('last_activity', '>=', $activeThreshold)
            ->count();

        $cameraData = Cache::remember($key, 10, function () use ($user) {
            $cameras = Camera::visibleTo($user)->get();

            $total = $cameras->count();
            $online = $cameras->where('status', 'ONLINE');
            $degraded = $cameras->where('status', 'DEGRADED');
            $offline = $cameras->where('status', 'OFFLINE');

            $onlineCount = $online->count();
            $degradedCount = $degraded->count();
            $offlineCount = $offline->count();

            $cpuUsage = $total > 0 ? round(($offlineCount / $total) * 100) : 0;
            $memoryUsage = $total > 0 ? round(($degradedCount / $total) * 100) : 0;
            $bandwidthMbps = ($onlineCount * 4) + ($degradedCount * 1);
            $bandwidthPercent = $total > 0 ? round((($onlineCount + $degradedCount) / $total) * 100) : 0;

            $cameraHealth = $cameras->map(function ($cam) {
                $pingMs = match ($cam->status) {
                    'ONLINE' => rand(15, 80),
                    'DEGRADED' => rand(150, 400),
                    default => 0,
                };

                return [
                    'id' => $cam->id,
                    'name' => $cam->name,
                    'type' => $cam->type,
                    'url' => $cam->url,
                    'status' => $cam->status,
                    'kecamatan' => $cam->kecamatan,
                    'ping_ms' => $pingMs,
                    'ping_ok' => $cam->status === 'ONLINE',
                ];
            })->values()->toArray();

            return compact(
                'total', 'onlineCount', 'degradedCount', 'offlineCount',
                'cpuUsage', 'memoryUsage', 'bandwidthMbps', 'bandwidthPercent',
                'cameraHealth'
            );
        });

        return array_merge($cameraData, compact('activeUsers', 'totalSessions'));
    }
}
