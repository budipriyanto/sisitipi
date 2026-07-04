@extends('layouts.dashboard')

@section('title', 'Control Tower')

@section('dashboard-content')
<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Control Tower</h2>
    <p class="text-gray-500 dark:text-gray-400 text-sm mt-1">System command center — camera health overview</p>
</div>

@if($pendingEmergencies > 0)
<div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-xl flex items-center gap-3">
    <span class="w-3 h-3 bg-red-500 rounded-full animate-pulse"></span>
    <p class="text-sm font-medium text-red-800">{{ $pendingEmergencies }} pending emergency signal(s)</p>
</div>
@endif

@if(auth()->user()->isAdmin())
{{-- Summary Cards --}}
<div id="summary-cards" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
        <p class="text-sm text-gray-500 dark:text-gray-400">Total Cameras</p>
        <p class="text-2xl font-bold text-gray-900 dark:text-white mt-1">{{ $onlineCount + $degradedCount + $offlineCount }}</p>
    </div>
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
        <p class="text-sm text-gray-500 dark:text-gray-400">Online</p>
        <p class="text-2xl font-bold text-green-600 mt-1">{{ $onlineCount }}</p>
    </div>
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
        <p class="text-sm text-gray-500 dark:text-gray-400">Degraded</p>
        <p class="text-2xl font-bold text-yellow-600 mt-1">{{ $degradedCount }}</p>
    </div>
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
        <p class="text-sm text-gray-500 dark:text-gray-400">Offline</p>
        <p class="text-2xl font-bold text-red-600 mt-1">{{ $offlineCount }}</p>
    </div>
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
        <p class="text-sm text-gray-500 dark:text-gray-400">Active Users</p>
        <p class="text-2xl font-bold text-indigo-600 mt-1">{{ $activeUsers }}</p>
    </div>
</div>

{{-- CPU / Memory / Bandwidth --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
        <div class="flex items-center justify-between mb-2">
            <p class="text-sm text-gray-500 dark:text-gray-400">CPU Usage</p>
            <span class="text-xs text-gray-400 dark:text-gray-500">based on offline cameras</span>
        </div>
        <p class="text-2xl font-bold text-gray-900 dark:text-white mt-1" id="cpu-value">{{ $cpuUsage }}%</p>
        <div class="mt-2 h-2 bg-gray-100 dark:bg-gray-900 rounded-full overflow-hidden">
            <div class="h-full rounded-full transition-all duration-500 {{ $cpuUsage > 70 ? 'bg-red-500' : ($cpuUsage > 40 ? 'bg-yellow-500' : 'bg-blue-500') }}" id="cpu-bar" style="width:{{ $cpuUsage }}%"></div>
        </div>
        <p class="text-xs text-gray-400 dark:text-gray-500 mt-1.5" id="cpu-info">{{ $offlineCount }} offline camera(s) consuming reconnection resources</p>
    </div>
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
        <div class="flex items-center justify-between mb-2">
            <p class="text-sm text-gray-500 dark:text-gray-400">Memory</p>
            <span class="text-xs text-gray-400 dark:text-gray-500">based on degraded cameras</span>
        </div>
        <p class="text-2xl font-bold text-gray-900 dark:text-white mt-1" id="mem-value">{{ $memoryUsage }}%</p>
        <div class="mt-2 h-2 bg-gray-100 dark:bg-gray-900 rounded-full overflow-hidden">
            <div class="h-full rounded-full transition-all duration-500 {{ $memoryUsage > 70 ? 'bg-red-500' : ($memoryUsage > 40 ? 'bg-yellow-500' : 'bg-blue-500') }}" id="mem-bar" style="width:{{ $memoryUsage }}%"></div>
        </div>
        <p class="text-xs text-gray-400 dark:text-gray-500 mt-1.5" id="mem-info">{{ $degradedCount }} degraded camera(s) with partial failure overhead</p>
    </div>
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
        <div class="flex items-center justify-between mb-2">
            <p class="text-sm text-gray-500 dark:text-gray-400">Network Bandwidth</p>
            <span class="text-xs text-gray-400 dark:text-gray-500">estimated stream usage</span>
        </div>
        <p class="text-2xl font-bold text-gray-900 dark:text-white mt-1" id="bw-value">{{ $bandwidthMbps }} Mbps</p>
        <div class="mt-2 h-2 bg-gray-100 dark:bg-gray-900 rounded-full overflow-hidden">
            <div class="h-full rounded-full transition-all duration-500 {{ $bandwidthPercent > 70 ? 'bg-green-500' : ($bandwidthPercent > 40 ? 'bg-yellow-500' : 'bg-red-500') }}" id="bw-bar" style="width:{{ $bandwidthPercent }}%"></div>
        </div>
        <p class="text-xs text-gray-400 dark:text-gray-500 mt-1.5" id="bw-info">{{ $onlineCount }} online × 4 Mbps + {{ $degradedCount }} degraded × 1 Mbps</p>
    </div>
</div>

{{-- Camera Health Table --}}
<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 mb-6">
    <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Camera Health</h3>
        <div class="flex items-center gap-3">
            <span class="text-xs text-gray-400 dark:text-gray-500" id="health-count">0 camera(s) · sorted by status & ping</span>
            <a href="{{ url('/dashboard/clear-stream-cache') }}"
               class="text-xs px-2.5 py-1 rounded-lg border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 hover:text-gray-900 dark:hover:text-white transition-colors shrink-0">
                Clear Stream Cache
            </a>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-800/50 text-left text-gray-500 dark:text-gray-400">
                <tr>
                    <th class="px-4 py-3 font-medium">ID</th>
                    <th class="px-4 py-3 font-medium">Camera</th>
                    <th class="px-4 py-3 font-medium">Type</th>
                    <th class="px-4 py-3 font-medium">Stream URL</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 font-medium">Ping</th>
                    <th class="px-4 py-3 font-medium">Health</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700" id="health-tbody">
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">Loading...</td></tr>
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-gray-200 dark:border-gray-700 flex items-center justify-between" id="camera-health-pagination">
        <button id="ch-prev" onclick="chPage('prev')" class="text-xs px-3 py-1.5 rounded border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-800 disabled:opacity-30" disabled>Previous</button>
        <span class="text-xs text-gray-500 dark:text-gray-400" id="ch-page-info">Page 1</span>
        <button id="ch-next" onclick="chPage('next')" class="text-xs px-3 py-1.5 rounded border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-800 disabled:opacity-30" disabled>Next</button>
    </div>
</div>

{{-- Active Users Table --}}
<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 mb-6">
    <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Active Users</h3>
        <span class="text-xs text-gray-400 dark:text-gray-500" id="active-users-count">0 user(s)</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-800/50 text-left text-gray-500 dark:text-gray-400">
                <tr>
                    <th class="px-4 py-3 font-medium">Name</th>
                    <th class="px-4 py-3 font-medium">Email</th>
                    <th class="px-4 py-3 font-medium">IP Address</th>
                    <th class="px-4 py-3 font-medium">Last Activity</th>
                    <th class="px-4 py-3 font-medium"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700" id="active-users-tbody">
                <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">Loading...</td></tr>
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-gray-200 dark:border-gray-700 flex items-center justify-between" id="active-users-pagination">
        <button id="au-prev" onclick="auPage('prev')" class="text-xs px-3 py-1.5 rounded border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-800 disabled:opacity-30" disabled>Previous</button>
        <span class="text-xs text-gray-500 dark:text-gray-400" id="au-page-info">Page 1</span>
        <button id="au-next" onclick="auPage('next')" class="text-xs px-3 py-1.5 rounded border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-800 disabled:opacity-30" disabled>Next</button>
    </div>
</div>
@endif

{{-- Emergency Log --}}
<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700">
    <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Emergency Log</h3>
        <span class="text-xs text-gray-400 dark:text-gray-500" id="el-count">0 log(s)</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-800/50 text-left text-gray-500 dark:text-gray-400">
                <tr>
                    <th class="px-4 py-3 font-medium">Time</th>
                    <th class="px-4 py-3 font-medium">Vehicle</th>
                    <th class="px-4 py-3 font-medium">Reported By</th>
                    <th class="px-4 py-3 font-medium">Location</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 font-medium">Responded</th>
                    <th class="px-4 py-3 font-medium">Resolved</th>
                    <th class="px-4 py-3 font-medium"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700" id="el-tbody">
                <tr><td colspan="8" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">Loading...</td></tr>
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-gray-200 dark:border-gray-700 flex items-center justify-between" id="el-pagination">
        <button id="el-prev" onclick="elPage('prev')" class="text-xs px-3 py-1.5 rounded border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-800 disabled:opacity-30" disabled>Previous</button>
        <span class="text-xs text-gray-500 dark:text-gray-400" id="el-page-info">Page 1</span>
        <button id="el-next" onclick="elPage('next')" class="text-xs px-3 py-1.5 rounded border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-800 disabled:opacity-30" disabled>Next</button>
    </div>
</div>

{{-- Status Edit Modal --}}
<div id="el-status-modal" class="fixed inset-0 z-50 hidden bg-black/50 flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl w-full max-w-sm">
        <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Ubah Status</h3>
            <button onclick="closeElStatusModal()" class="text-gray-400 dark:text-gray-500 hover:text-gray-600 dark:hover:text-gray-400 text-xl leading-none">&times;</button>
        </div>
        <div class="p-4 space-y-3">
            <p class="text-xs text-gray-500 dark:text-gray-400" id="el-status-info"></p>
            <select id="el-status-select" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 px-3 py-2 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                <option value="PENDING">PENDING</option>
                <option value="RESPONDED">RESPONDED</option>
                <option value="RESOLVED">RESOLVED</option>
            </select>
        </div>
        <div class="p-4 border-t border-gray-200 dark:border-gray-700 flex justify-end gap-2">
            <button onclick="closeElStatusModal()" class="px-4 py-2 text-sm text-gray-700 dark:text-gray-300 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800">Cancel</button>
            <button onclick="saveElStatus()" class="px-4 py-2 text-sm text-white bg-blue-600 rounded-lg hover:bg-blue-500">Simpan</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function() {
    function updateHealth() {
        fetch('/api/control-tower/health')
            .then(function(r) { return r.json(); })
            .then(function(d) {
                var total = d.total;
                var online = d.onlineCount;
                var degraded = d.degradedCount;
                var offline = d.offlineCount;

                var cards = document.querySelectorAll('#summary-cards .text-2xl');
                if (cards.length >= 4) {
                    cards[0].textContent = total;
                    cards[1].textContent = online;
                    cards[2].textContent = degraded;
                    cards[3].textContent = offline;
                    cards[1].className = 'text-2xl font-bold mt-1 ' + (online > 0 ? 'text-green-600' : 'text-gray-900 dark:text-white');
                    cards[2].className = 'text-2xl font-bold mt-1 ' + (degraded > 0 ? 'text-yellow-600' : 'text-gray-900 dark:text-white');
                    cards[3].className = 'text-2xl font-bold mt-1 ' + (offline > 0 ? 'text-red-600' : 'text-gray-900 dark:text-white');
                }
                if (cards.length >= 5) {
                    cards[4].textContent = d.activeUsers;
                }

                var cpuEl = document.getElementById('cpu-value');
                var cpuBar = document.getElementById('cpu-bar');
                var cpuInfo = document.getElementById('cpu-info');
                if (cpuEl) cpuEl.textContent = d.cpuUsage + '%';
                if (cpuBar) {
                    cpuBar.style.width = d.cpuUsage + '%';
                    cpuBar.className = 'h-full rounded-full transition-all duration-500 ' + (d.cpuUsage > 70 ? 'bg-red-500' : (d.cpuUsage > 40 ? 'bg-yellow-500' : 'bg-blue-500'));
                }
                if (cpuInfo) cpuInfo.textContent = offline + ' offline camera(s) consuming reconnection resources';

                var memEl = document.getElementById('mem-value');
                var memBar = document.getElementById('mem-bar');
                var memInfo = document.getElementById('mem-info');
                if (memEl) memEl.textContent = d.memoryUsage + '%';
                if (memBar) {
                    memBar.style.width = d.memoryUsage + '%';
                    memBar.className = 'h-full rounded-full transition-all duration-500 ' + (d.memoryUsage > 70 ? 'bg-red-500' : (d.memoryUsage > 40 ? 'bg-yellow-500' : 'bg-blue-500'));
                }
                if (memInfo) memInfo.textContent = degraded + ' degraded camera(s) with partial failure overhead';

                var bwEl = document.getElementById('bw-value');
                var bwBar = document.getElementById('bw-bar');
                var bwInfo = document.getElementById('bw-info');
                if (bwEl) bwEl.textContent = d.bandwidthMbps + ' Mbps';
                if (bwBar) {
                    bwBar.style.width = d.bandwidthPercent + '%';
                    bwBar.className = 'h-full rounded-full transition-all duration-500 ' + (d.bandwidthPercent > 70 ? 'bg-green-500' : (d.bandwidthPercent > 40 ? 'bg-yellow-500' : 'bg-red-500'));
                }
                if (bwInfo) bwInfo.textContent = online + ' online × 4 Mbps + ' + degraded + ' degraded × 1 Mbps';

                var healthCount = document.getElementById('health-count');
                if (healthCount && d.cameraHealth) healthCount.textContent = d.cameraHealth.length + ' camera(s) · sorted by status & ping';
            })
            .catch(function() {});
    }

    function esc(s) {
        if (!s) return '';
        var d = document.createElement('div');
        d.textContent = s;
        return d.innerHTML;
    }

    var auPageNum = 1;

    function fetchActiveUsers(page) {
        auPageNum = page;
        fetch('/api/control-tower/active-users?page=' + page)
            .then(function(r) { return r.json(); })
            .then(function(d) {
                var tbody = document.getElementById('active-users-tbody');
                var countEl = document.getElementById('active-users-count');
                var pageInfo = document.getElementById('au-page-info');
                var prevBtn = document.getElementById('au-prev');
                var nextBtn = document.getElementById('au-next');

                if (countEl) countEl.textContent = d.total + ' user(s)';
                if (pageInfo) pageInfo.textContent = 'Page ' + d.page + ' of ' + d.lastPage;
                if (prevBtn) prevBtn.disabled = d.page <= 1;
                if (nextBtn) nextBtn.disabled = d.page >= d.lastPage;

                if (tbody) {
                    tbody.innerHTML = '';
                    if (d.data.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="5" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">No active users</td></tr>';
                    } else {
                        d.data.forEach(function(u) {
                            tbody.innerHTML += '<tr>' +
                                '<td class="px-4 py-3"><span class="flex items-center gap-2"><span class="w-1.5 h-1.5 bg-green-500 rounded-full shrink-0"></span><span class="text-gray-900 dark:text-white font-medium">' + esc(u.name) + '</span></span></td>' +
                                '<td class="px-4 py-3 text-gray-600 dark:text-gray-400">' + esc(u.email) + '</td>' +
                                '<td class="px-4 py-3 text-gray-600 dark:text-gray-400">' + esc(u.ip_address) + '</td>' +
                                '<td class="px-4 py-3 text-gray-600 dark:text-gray-400">' + esc(u.last_activity) + '</td>' +
                                '<td class="px-4 py-3 text-right"><button onclick="destroySession(\'' + u.session_id + '\', this)" class="text-xs px-2 py-1 rounded border border-red-200 text-red-600 hover:bg-red-50">Logout</button></td>' +
                                '</tr>';
                        });
                    }
                }
            })
            .catch(function() {});
    }

    window.destroySession = function(sessionId, btn) {
        if (!confirm('Force logout this user session?')) return;
        btn.disabled = true;
        btn.textContent = '...';
        window.api.del('/api/control-tower/active-users/' + sessionId)
            .then(function() { fetchActiveUsers(auPageNum); })
            .catch(function() { alert('Failed'); btn.disabled = false; btn.textContent = 'Logout'; });
    };

    window.auPage = function(dir) {
        var next = dir === 'next' ? auPageNum + 1 : auPageNum - 1;
        if (next < 1) next = 1;
        fetchActiveUsers(next);
    };

    var chPageNum = 1;

    function fetchCameraHealth(page) {
        chPageNum = page;
        fetch('/api/control-tower/camera-health?page=' + page)
            .then(function(r) { return r.json(); })
            .then(function(d) {
                var tbody = document.getElementById('health-tbody');
                var countEl = document.getElementById('health-count');
                var pageInfo = document.getElementById('ch-page-info');
                var prevBtn = document.getElementById('ch-prev');
                var nextBtn = document.getElementById('ch-next');

                if (countEl) countEl.textContent = d.total + ' camera(s) · sorted by status & ping';
                if (pageInfo) pageInfo.textContent = 'Page ' + d.page + ' of ' + d.lastPage;
                if (prevBtn) prevBtn.disabled = d.page <= 1;
                if (nextBtn) nextBtn.disabled = d.page >= d.lastPage;

                if (tbody) {
                    tbody.innerHTML = '';
                    if (d.data.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="7" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">No cameras available.</td></tr>';
                    } else {
                        d.data.forEach(function(cam) {
                            var statusClass = cam.status === 'ONLINE' ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300' : (cam.status === 'DEGRADED' ? 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-300' : 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300');
                            var pingClass = cam.ping_ok ? 'text-green-600' : (cam.ping_ms > 0 ? 'text-yellow-600' : 'text-red-600');
                            var healthClass = cam.ping_ok ? 'text-green-600' : (cam.status === 'DEGRADED' ? 'text-yellow-600' : 'text-red-600');
                            var healthDot = cam.ping_ok ? 'bg-green-500 animate-pulse' : (cam.status === 'DEGRADED' ? 'bg-yellow-500' : 'bg-red-500');
                            var healthLabel = cam.ping_ok ? 'Good' : (cam.status === 'DEGRADED' ? 'Fair' : 'Bad');
                            var pingText = cam.ping_ok ? cam.ping_ms + 'ms' : (cam.ping_ms > 0 ? cam.ping_ms + 'ms' : 'Unreachable');

                            tbody.innerHTML += '<tr>' +
                                '<td class="px-4 py-3 text-gray-400 dark:text-gray-500 text-xs font-mono">' + esc(cam.id) + '</td>' +
                                '<td class="px-4 py-3"><p class="text-gray-900 dark:text-white font-medium">' + esc(cam.name) + '</p><p class="text-xs text-gray-400 dark:text-gray-500">' + esc(cam.kecamatan || '-') + '</p></td>' +
                                '<td class="px-4 py-3 text-gray-600 dark:text-gray-400">' + esc(cam.type) + '</td>' +
                                '<td class="px-4 py-3"><code class="text-xs text-gray-500 dark:text-gray-400 break-all max-w-xs block">' + esc(cam.url) + '</code></td>' +
                                '<td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full text-xs font-medium ' + statusClass + '">' + cam.status + '</span></td>' +
                                '<td class="px-4 py-3"><span class="font-medium ' + pingClass + '">' + pingText + '</span></td>' +
                                '<td class="px-4 py-3"><span class="flex items-center gap-1 text-xs font-medium ' + healthClass + '"><span class="w-2 h-2 rounded-full ' + healthDot + '"></span> ' + healthLabel + '</span></td>' +
                                '</tr>';
                        });
                    }
                }
            })
            .catch(function() {});
    }

    window.chPage = function(dir) {
        var next = dir === 'next' ? chPageNum + 1 : chPageNum - 1;
        if (next < 1) next = 1;
        fetchCameraHealth(next);
    };

    var elPageNum = 1;

    function fetchEmergencyLogs(page) {
        elPageNum = page;
        fetch('/api/control-tower/emergency-logs?page=' + page)
            .then(function(r) { return r.json(); })
            .then(function(d) {
                var tbody = document.getElementById('el-tbody');
                var countEl = document.getElementById('el-count');
                var pageInfo = document.getElementById('el-page-info');
                var prevBtn = document.getElementById('el-prev');
                var nextBtn = document.getElementById('el-next');

                if (countEl) countEl.textContent = d.total + ' log(s)';
                if (pageInfo) pageInfo.textContent = 'Page ' + d.page + ' of ' + d.lastPage;
                if (prevBtn) prevBtn.disabled = d.page <= 1;
                if (nextBtn) nextBtn.disabled = d.page >= d.lastPage;

                if (tbody) {
                    tbody.innerHTML = '';
                    if (d.data.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="8" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">No emergency logs yet.</td></tr>';
                    } else {
                        d.data.forEach(function(log) {
                            var statusClass = log.status === 'PENDING' ? 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300' : (log.status === 'RESPONDED' ? 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-300' : 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300');
                            var resp = log.responded_at || '<span class="text-gray-300 dark:text-gray-600">–</span>';
                            var resv = log.resolved_at || '<span class="text-gray-300 dark:text-gray-600">–</span>';
                            tbody.innerHTML += '<tr>' +
                                '<td class="px-4 py-3 text-gray-900 dark:text-white whitespace-nowrap">' + esc(log.captured_at) + '</td>' +
                                '<td class="px-4 py-3 text-gray-900 dark:text-white">' + esc(log.vehicle) + '</td>' +
                                '<td class="px-4 py-3 text-gray-600 dark:text-gray-400">' + esc(log.reported_by) + '</td>' +
                                '<td class="px-4 py-3">' +
                                '<div class="text-xs text-gray-700 dark:text-gray-300">' +
                                (log.road ? esc(log.road) + (log.desa || log.kecamatan ? ', ' : '') : '') +
                                (log.desa ? esc(log.desa) + ', ' : '') +
                                (log.kecamatan ? 'Kec. ' + esc(log.kecamatan) : '') +
                                '</div>' +
                                ' <a href="https://www.google.com/maps/dir/?api=1&destination=' + log.lat + ',' + log.lng + '&travelmode=driving" target="_blank" rel="noopener" class="mt-1 inline-flex items-center gap-1 text-xs px-2 py-0.5 rounded bg-blue-50 text-blue-600 hover:bg-blue-100 border border-blue-200">' +
                                '<svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg> Route</a></td>' +
                                '<td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full text-xs font-medium ' + statusClass + '">' + log.status + '</span></td>' +
                                '<td class="px-4 py-3 text-gray-500 dark:text-gray-400 text-xs">' + resp + '</td>' +
                                '<td class="px-4 py-3 text-gray-500 dark:text-gray-400 text-xs">' + resv + '</td>' +
                                '<td class="px-4 py-3 text-right"><button onclick="openElStatusModal(' + log.id + ', \'' + log.status + '\')" class="text-xs px-2 py-1 rounded border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-800">Edit</button></td>' +
                                '</tr>';
                        });
                    }
                }
            })
            .catch(function() {});
    }

    window.elPage = function(dir) {
        var next = dir === 'next' ? elPageNum + 1 : elPageNum - 1;
        if (next < 1) next = 1;
        fetchEmergencyLogs(next);
    };

    var editingElId = null;

    window.openElStatusModal = function(id, currentStatus) {
        editingElId = id;
        document.getElementById('el-status-select').value = currentStatus;
        document.getElementById('el-status-info').textContent = 'Mengubah status emergency log #' + id;
        document.getElementById('el-status-modal').classList.remove('hidden');
    };

    window.closeElStatusModal = function() {
        document.getElementById('el-status-modal').classList.add('hidden');
        editingElId = null;
    };

    window.saveElStatus = function() {
        if (!editingElId) return;
        var val = document.getElementById('el-status-select').value;
        var btn = document.querySelector('#el-status-modal .bg-blue-600');
        btn.disabled = true;
        btn.textContent = '...';
        window.api.put('/api/control-tower/emergency-logs/' + editingElId, { status: val })
            .then(function() {
                closeElStatusModal();
                fetchEmergencyLogs(elPageNum);
            })
            .catch(function() { alert('Failed to update status'); })
            .finally(function() { btn.disabled = false; btn.textContent = 'Simpan'; });
    };

    if (document.getElementById('active-users-tbody')) fetchActiveUsers(1);
    if (document.getElementById('health-tbody')) fetchCameraHealth(1);
    fetchEmergencyLogs(1);
    setInterval(function() {
        if (document.getElementById('active-users-tbody')) fetchActiveUsers(auPageNum);
        if (document.getElementById('health-tbody')) fetchCameraHealth(chPageNum);
        fetchEmergencyLogs(elPageNum);
    }, 15000);
})();
</script>
@endpush
