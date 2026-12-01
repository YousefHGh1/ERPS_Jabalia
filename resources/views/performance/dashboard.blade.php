@extends('layout.master')

@section('title')
{{ __('Performance Monitoring') }}
@endsection

@section('page_title')
{{ __('controll_panel') }}
@endsection

@section('sub_main')
{{ __('home') }}
@endsection

@section('sub_title')
{{ __('Performance Monitoring') }}
@endsection

@section('content')
    <div class="container-fluid performance-dashboard">
        {{-- ترويسة الصفحة — موحّدة مع هوية القسم --}}
        <x-page-header
            title="{{ __('Performance Monitoring') }}"
            subtitle="{{ __('Monitor system performance, database, cache, and server metrics') }}"
        />

        @cannot('monitor performance')
            <div class="alert alert-warning" role="alert">
                {{ __('ليس لديك صلاحية كافية لعرض لوحة مراقبة الأداء.') }}
            </div>
        @endcannot

        @can('monitor performance')
        <section class="performance-overview mb-5" aria-label="Performance overview">
            <div class="performance-overview-heading">
                <div>
                    <span class="performance-eyebrow">{{ __('Live system metrics') }}</span>
                    <h2>{{ __('System Overview') }}</h2>
                </div>
                <span class="performance-live-mark is-loading" id="performance_connection_state" role="status" aria-live="polite"><i class="fas fa-circle" aria-hidden="true"></i><span class="performance-state-label">{{ __('Loading metrics') }}</span></span>
            </div>
            <div class="performance-kpi-grid" role="list">
                <article class="performance-kpi performance-kpi-load" role="listitem">
                    <div class="performance-kpi-label"><span class="performance-kpi-icon"><i class="fas fa-server" aria-hidden="true"></i></span>{{ __('Server Load') }}</div>
                    <strong id="server_load" class="performance-kpi-value" dir="ltr">--</strong>
                    <span class="performance-kpi-note">{{ __('Current server load') }}</span>
                </article>
                <article class="performance-kpi performance-kpi-memory" role="listitem">
                    <div class="performance-kpi-label"><span class="performance-kpi-icon"><i class="fas fa-memory" aria-hidden="true"></i></span>{{ __('Memory Usage') }}</div>
                    <strong id="memory_kpi" class="performance-kpi-value" dir="ltr">--</strong>
                    <span class="performance-kpi-note">{{ __('Current memory utilization') }}</span>
                    <div class="performance-kpi-track"><span id="memory_kpi_bar"></span></div>
                </article>
                <article class="performance-kpi performance-kpi-database" role="listitem">
                    <div class="performance-kpi-label"><span class="performance-kpi-icon"><i class="fas fa-database" aria-hidden="true"></i></span>{{ __('Database Size') }}</div>
                    <strong id="database_kpi" class="performance-kpi-value" dir="ltr">--</strong>
                    <span class="performance-kpi-note">{{ __('Total database storage') }}</span>
                </article>
                <article class="performance-kpi performance-kpi-cache" role="listitem">
                    <div class="performance-kpi-label"><span class="performance-kpi-icon"><i class="fas fa-bolt" aria-hidden="true"></i></span>{{ __('Cache Hit Rate') }}</div>
                    <strong id="cache_kpi" class="performance-kpi-value" dir="ltr">--</strong>
                    <span class="performance-kpi-note">{{ __('Cache efficiency') }}</span>
                    <div class="performance-kpi-track"><span id="cache_kpi_bar"></span></div>
                </article>
            </div>
        </section>

        <div class="row performance-content-grid">
            <!-- Charts Section -->
            <div class="col-lg-8 performance-primary-column">
                <!-- Memory Usage Chart -->
                <div class="card card-custom shadow-sm gutter-b performance-panel performance-chart-panel">
                    <div class="card-header border-0 pt-7">
                        <h3 class="card-title align-items-start flex-column">
                            <span class="card-label font-weight-bolder text-dark">{{ __('Memory Utilization') }}</span>
                        </h3>
                        <div class="card-toolbar">
                            <button class="btn btn-light-primary btn-sm font-weight-bolder" onclick="refreshMetrics(this)">
                                <i class="fas fa-sync-alt mr-2"></i>{{ __('Refresh') }}
                            </button>
                        </div>
                    </div>
                    <div class="card-body performance-chart-body">
                        <div id="memory_chart" class="admin-chart-container performance-memory-chart"></div>
                    </div>
                </div>

                <!-- Database Performance -->
                <section class="performance-panel performance-database-panel">
                    <div class="card-header border-0 pt-7">
                        <h3 class="card-title align-items-start flex-column">
                            <span class="card-label font-weight-bolder text-dark">{{ __('Database Performance') }}</span>
                        </h3>
                    </div>
                    <div class="performance-db-kpis" id="db_metrics_table">
                        <div class="performance-db-kpi">
                            <span class="performance-db-kpi-label"><i class="fas fa-plug" aria-hidden="true"></i>{{ __('Connections') }}</span>
                            <strong id="db_connections" dir="ltr">--</strong>
                            <span class="performance-db-status label label-light-success">{{ __('Good') }}</span>
                        </div>
                        <div class="performance-db-kpi">
                            <span class="performance-db-kpi-label"><i class="fas fa-hourglass-half" aria-hidden="true"></i>{{ __('Slow Queries') }}</span>
                            <strong id="slow_queries" dir="ltr">--</strong>
                            <span class="performance-db-status label label-light-success" id="slow_queries_status">{{ __('Good') }}</span>
                        </div>
                        <div class="performance-db-kpi">
                            <span class="performance-db-kpi-label"><i class="fas fa-table" aria-hidden="true"></i>{{ __('Tables Count') }}</span>
                            <strong id="tables_count" dir="ltr">--</strong>
                            <span class="performance-db-status label label-light-info">{{ __('Normal') }}</span>
                        </div>
                        <div class="performance-db-kpi">
                            <span class="performance-db-kpi-label"><i class="fas fa-database" aria-hidden="true"></i>{{ __('Total Size') }}</span>
                            <strong id="db_size" dir="ltr">--</strong>
                            <span class="performance-db-status label label-light-info">{{ __('Normal') }}</span>
                        </div>
                    </div>
                </section>
            </div>

            <!-- Side Panels -->
            <div class="col-lg-4 performance-side-column">
                <!-- System Health -->
                <div class="card card-custom shadow-sm gutter-b performance-panel performance-health-panel">
                    <div class="card-header border-0 pt-7">
                        <h3 class="card-title align-items-start flex-column">
                            <span class="card-label font-weight-bolder text-dark">{{ __('System Health') }}</span>
                        </h3>
                    </div>
                    <div class="card-body pt-5">
                        <div class="performance-health-metric mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-dark-75 font-weight-bolder">{{ __('Disk Usage') }}</span>
                                <span class="text-dark-75 font-weight-bolder" id="disk_usage">--</span>
                            </div>
                            <div class="progress performance-progress">
                                <div class="progress-bar bg-primary" id="disk_progress" style="width: 0%"></div>
                            </div>
                        </div>
                        <div class="performance-health-metric mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-dark-75 font-weight-bolder">{{ __('Memory Usage') }}</span>
                                <span class="text-dark-75 font-weight-bolder" id="memory_usage">--</span>
                            </div>
                            <div class="progress performance-progress">
                                <div class="progress-bar bg-warning" id="memory_progress" style="width: 0%"></div>
                            </div>
                        </div>
                        <div class="performance-health-metric mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-dark-75 font-weight-bolder">{{ __('Cache Hit Rate') }}</span>
                                <span class="text-dark-75 font-weight-bolder" id="cache_hit_rate">--</span>
                            </div>
                            <div class="progress performance-progress">
                                <div class="progress-bar bg-success" id="cache_progress" style="width: 0%"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="card card-custom shadow-sm gutter-b mt-5 performance-panel performance-actions-panel">
                    <div class="card-header border-0 pt-7">
                        <h3 class="card-title align-items-start flex-column">
                            <span class="card-label font-weight-bolder text-dark">{{ __('Quick Actions') }}</span>
                        </h3>
                    </div>
                    <div class="card-body pt-5">
                        <div class="row performance-actions-grid">
                            <div class="col-6 mb-4">
                                <button onclick="clearCache()" class="admin-quick-action-card w-100 border-0 bg-transparent">
                                    <i class="fa fa-broom text-info"></i>
                                    <span class="font-weight-bolder text-dark-75">{{ __('Clear Cache') }}</span>
                                </button>
                            </div>
                            <div class="col-6 mb-4">
                                <button onclick="generateReport()" class="admin-quick-action-card w-100 border-0 bg-transparent">
                                    <i class="fa fa-file-pdf text-success"></i>
                                    <span class="font-weight-bolder text-dark-75">{{ __('Generate Report') }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Alerts -->
                <div class="card card-custom shadow-sm gutter-b mt-5 performance-panel performance-alerts-panel">
                    <div class="card-header border-0 pt-7">
                        <h3 class="card-title align-items-start flex-column">
                            <span class="card-label font-weight-bolder text-dark">{{ __('System Alerts') }}</span>
                        </h3>
                    </div>
                    <div class="card-body pt-5" id="alerts_container">
                        <div class="performance-empty-state text-center text-muted py-5">
                            <i class="fas fa-check-circle fa-2x text-success mb-3"></i>
                            <p>{{ __('No alerts') }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endcan
    </div>
@endsection

@section('scripts')
    <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.45.1/dist/apexcharts.min.js"></script>
    <script>
        let memoryChartInstance = null;

        $(document).ready(function() {
            loadMetrics();
        });

        function loadMetrics() {
            setMetricsConnectionState('loading');
            $.get('{{ route("performance.metrics") }}')
                .done(function(data) {
                    setMetricsConnectionState('live');
                    updateSystemStats(data);
                    updateDatabaseStats(data.database);
                    updateMemoryChart(data.memory);
                    updateSystemHealth(data);
                    updateAlerts(data.alerts);
                })
                .fail(function() {
                    setMetricsConnectionState('error');
                    console.error('Failed to load performance metrics');
                });
        }

        function setMetricsConnectionState(state) {
            const $state = $('#performance_connection_state');
            const labels = {
                loading: '{{ __("Loading metrics") }}',
                live: '{{ __("Live") }}',
                error: '{{ __("Metrics unavailable") }}'
            };
            $state.removeClass('is-loading is-live is-error').addClass('is-' + state);
            $state.find('.performance-state-label').text(labels[state]);
        }

        function updateSystemStats(data) {
            const load = Number(data.system?.server_load);
            if (Number.isFinite(load)) $('#server_load').text(load.toFixed(2));

            const memoryPercent = Number(data.memory?.usage_percentage);
            if (Number.isFinite(memoryPercent)) {
                $('#memory_kpi').text(memoryPercent.toFixed(1) + '%');
                $('#memory_kpi_bar').css('width', Math.max(0, Math.min(100, memoryPercent)) + '%');
            }

            const databaseSize = Number(data.database?.total_size);
            if (Number.isFinite(databaseSize)) $('#database_kpi').text(formatBytes(databaseSize));

            const cacheRate = Number(data.cache?.hit_rate);
            if (Number.isFinite(cacheRate)) {
                $('#cache_kpi').text(cacheRate.toFixed(1) + '%');
                $('#cache_kpi_bar').css('width', Math.max(0, Math.min(100, cacheRate)) + '%');
            }
        }

        function updateDatabaseStats(db) {
            if (db.error) {
                console.error('Database metrics error:', db.error);
                return;
            }

            $('#db_connections').text(db.connections ?? '--');
            $('#slow_queries').text(db.slow_queries ?? '--');
            $('#tables_count').text(db.tables_count ?? '--');
            $('#db_size').text(formatBytes(db.total_size || 0));

            // Update slow queries status
            const slowStatus = db.slow_queries > 10 ? 'danger' : 'success';
            const slowText = db.slow_queries > 10 ? '{{ __('High') }}' : '{{ __('Good') }}';
            $('#slow_queries_status')
                .removeClass('label-light-success label-light-danger')
                .addClass('label-light-' + slowStatus)
                .text(slowText);
        }

        function updateMemoryChart(memory) {
            if (!memory) return;

            const memoryPercent = Math.max(0, Math.min(100, Number(memory.usage_percentage) || 0));
            const memoryLimit = Number(memory.limit);
            const peakUsage = Number(memory.peak_usage);
            const hasFiniteLimit = Number.isFinite(memoryLimit) && memoryLimit > 0;
            const hasPeakPercentage = hasFiniteLimit && Number.isFinite(peakUsage) && peakUsage >= 0;
            const peakPercent = hasPeakPercentage
                ? Math.max(0, Math.min(100, peakUsage / memoryLimit * 100))
                : null;

            const options = {
                chart: {
                    type: 'radialBar',
                    height: 340,
                    fontFamily: 'Cairo, sans-serif',
                    toolbar: { show: false },
                    sparkline: { enabled: false }
                },
                series: hasPeakPercentage ? [memoryPercent, peakPercent] : [memoryPercent],
                labels: hasPeakPercentage
                    ? ['{{ __("Current Usage") }}', '{{ __("Peak Usage") }}']
                    : ['{{ __("Current Usage") }}'],
                colors: hasPeakPercentage ? ['#1f6fd1', '#13a89e'] : ['#1f6fd1'],
                plotOptions: {
                    radialBar: {
                        hollow: { size: '42%' },
                        track: { background: 'var(--ui-surface-2, #eef2f7)', strokeWidth: '100%' },
                        dataLabels: {
                            name: { fontSize: '13px', fontWeight: 600, offsetY: 24 },
                            value: { fontSize: '22px', fontWeight: 800, offsetY: -12, formatter: val => val.toFixed(1) + '%' },
                            total: {
                                show: true,
                                label: '{{ __("Current Usage") }}',
                                formatter: () => memoryPercent.toFixed(1) + '%'
                            }
                        }
                    }
                },
                stroke: { lineCap: 'round' },
                legend: { show: true, position: 'bottom', fontSize: '12px', markers: { width: 8, height: 8, radius: 8 } },
                responsive: [
                    { breakpoint: 768, options: { chart: { height: 290 }, legend: { position: 'bottom' } } },
                    { breakpoint: 480, options: { chart: { height: 260 }, plotOptions: { radialBar: { hollow: { size: '38%' } } } } }
                ]
            };

            if (memoryChartInstance) memoryChartInstance.destroy();
            memoryChartInstance = new ApexCharts(document.getElementById('memory_chart'), options);
            memoryChartInstance.render();
        }

        function updateSystemHealth(data) {
            if (data.system && data.system.disk_usage) {
                const diskPercent = data.system.disk_usage.usage_percentage || 0;
                $('#disk_usage').text(diskPercent + '%');
                $('#disk_progress').css('width', diskPercent + '%')
                    .removeClass('bg-primary bg-warning bg-danger')
                    .addClass(diskPercent > 85 ? 'bg-danger' : (diskPercent > 70 ? 'bg-warning' : 'bg-primary'));
            }

            if (data.memory) {
                const memPercent = data.memory.usage_percentage || 0;
                $('#memory_usage').text(memPercent + '%');
                $('#memory_progress').css('width', memPercent + '%')
                    .removeClass('bg-primary bg-warning bg-danger')
                    .addClass(memPercent > 80 ? 'bg-danger' : (memPercent > 60 ? 'bg-warning' : 'bg-primary'));
            }

            if (data.cache) {
                const cacheRate = data.cache.hit_rate || 0;
                $('#cache_hit_rate').text(cacheRate + '%');
                $('#cache_progress').css('width', cacheRate + '%')
                    .removeClass('bg-primary bg-warning bg-danger')
                    .addClass(cacheRate < 70 ? 'bg-warning' : 'bg-success');
            }
        }

        function updateAlerts(alerts) {
            const container = $('#alerts_container');
            
            if (!alerts || alerts.length === 0) {
                container.html(`
                    <div class="text-center text-muted py-5">
                        <i class="fas fa-check-circle fa-2x text-success mb-3"></i>
                        <p>{{ __('No alerts') }}</p>
                    </div>
                `);
                return;
            }

            const alertsHtml = alerts.map(alert => `
                <div class="alert alert-${alert.type === 'critical' ? 'danger' : 'warning'} d-flex align-items-center mb-3">
                    <i class="fas fa-exclamation-triangle mr-3"></i>
                    <div>
                        <strong>${alert.message}</strong>
                        <span class="badge badge-${alert.type === 'critical' ? 'danger' : 'warning'} mr-2">${alert.value}</span>
                    </div>
                </div>
            `).join('');

            container.html(alertsHtml);
        }

        function refreshMetrics(btn) {
            btn = btn || document.querySelector('.performance-dashboard .performance-chart-panel .card-toolbar button');
            if (!btn) {
                loadMetrics();
                return;
            }
            const originalHtml = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>{{ __('Loading...') }}';
            btn.disabled = true;

            loadMetrics();

            setTimeout(() => {
                btn.innerHTML = originalHtml;
                btn.disabled = false;
            }, 1000);
        }

        function clearCache() {
            if (!confirm('{{ __('Are you sure you want to clear the performance cache?') }}')) {
                return;
            }

            $.post('{{ route("performance.clear-cache") }}')
                .done(function(response) {
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: '{{ __('Success') }}',
                            text: response.message,
                            timer: 2000,
                            showConfirmButton: false
                        });
                        loadMetrics();
                    }
                })
                .fail(function() {
                    Swal.fire({
                        icon: 'error',
                        title: '{{ __('Error') }}',
                        text: '{{ __('Failed to clear cache') }}'
                    });
                });
        }

        function generateReport() {
            window.open('{{ route("performance.report") }}', '_blank');
        }

        function formatBytes(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
        }
    </script>
@endsection
