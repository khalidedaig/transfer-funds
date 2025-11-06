@extends('layouts.app')

@section('title', 'Performance Benchmark - Lock Bank')

@section('breadcrumbs')
    <x-breadcrumb :items="[['label' => 'Benchmark']]" />
@endsection

@section('content')
<div>
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900">Performance Benchmark</h1>
        <p class="mt-2 text-gray-600">Comparing Generated Columns vs Classic Methods & Database Views vs Multiple Queries</p>
    </div>

    <!-- Benchmark Configuration -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-8">
        <h2 class="text-xl font-bold text-gray-900 mb-4 flex items-center">
            <svg class="w-5 h-5 mr-2 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
            </svg>
            Benchmark Configuration
        </h2>
        <form method="GET" action="{{ route('benchmark') }}" class="grid grid-cols-1 md:grid-cols-[1fr_auto] gap-4 items-start">
            <div>
                <label for="iterations" class="block text-sm font-medium text-gray-700 mb-2">
                    Number of Iterations
                </label>
                <input
                    type="number"
                    id="iterations"
                    name="iterations"
                    value="{{ request('iterations', 50) }}"
                    min="10"
                    max="1000"
                    step="10"
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                    placeholder="Enter number of iterations"
                >
                <p class="mt-1 text-xs text-gray-500">Recommended: 50-100 for quick tests, 200-500 for accurate results</p>
            </div>
            <button
                type="submit"
                class="md:mt-7 px-6 py-2 bg-indigo-600 text-white font-semibold rounded-lg hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-colors whitespace-nowrap"
            >
                <span class="flex items-center">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                    Run Benchmark
                </span>
            </button>
        </form>
    </div>

    <!-- Info Banner -->
    <div class="bg-blue-50 border-l-4 border-blue-500 p-4 mb-8">
        <div class="flex">
            <div class="flex-shrink-0">
                <svg class="h-5 w-5 text-blue-500" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                </svg>
            </div>
            <div class="ml-3">
                <p class="text-sm text-blue-700">
                    These benchmarks were run <strong>{{ $benchmarks['iterations'] }} times</strong> to measure average performance.
                    Results demonstrate the performance benefits of using database-level optimizations.
                </p>
            </div>
        </div>
    </div>

    <!-- Benchmark 1: Generated Columns vs Classic Calculations -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-8">
        <h2 class="text-2xl font-bold text-gray-900 mb-4 flex items-center">
            <svg class="w-6 h-6 mr-2 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/>
            </svg>
            Test 1: Generated Columns vs Classic Calculations
        </h2>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <!-- Generated Columns (Winner) -->
            <div class="border-2 border-green-500 rounded-lg p-4 relative">
                <div class="absolute -top-3 left-4 bg-green-500 text-white px-3 py-1 rounded-full text-xs font-bold">
                    🏆 WINNER
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2 mt-2">Generated Columns (Database)</h3>
                <div class="space-y-2">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Total Time:</span>
                        <span class="font-mono font-bold text-green-600">{{ number_format($benchmarks['generated_columns']['time'], 2) }}ms</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Avg per Query:</span>
                        <span class="font-mono text-green-600">{{ number_format($benchmarks['generated_columns']['avg'], 2) }}ms</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Performance:</span>
                        <span class="font-mono font-bold text-green-600">{{ number_format($benchmarks['generated_columns']['improvement'], 1) }}% faster</span>
                    </div>
                </div>
                <div class="mt-4 p-3 bg-green-50 rounded text-xs text-gray-700">
                    ✓ Calculations done at database level (C/C++)<br>
                    ✓ No PHP iteration overhead<br>
                    ✓ Optimized by database engine
                </div>
            </div>

            <!-- Classic PHP Calculations -->
            <div class="border-2 border-gray-300 rounded-lg p-4">
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Classic PHP Calculations</h3>
                <div class="space-y-2">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Total Time:</span>
                        <span class="font-mono font-bold text-gray-900">{{ number_format($benchmarks['classic_calculations']['time'], 2) }}ms</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Avg per Query:</span>
                        <span class="font-mono text-gray-900">{{ number_format($benchmarks['classic_calculations']['avg'], 2) }}ms</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Performance:</span>
                        <span class="font-mono text-gray-500">Baseline</span>
                    </div>
                </div>
                <div class="mt-4 p-3 bg-gray-50 rounded text-xs text-gray-700">
                    ✗ Fetch data from database<br>
                    ✗ Loop through results in PHP<br>
                    ✗ Calculate for each row
                </div>
            </div>
        </div>

        <!-- Visual Comparison -->
        <div class="mt-6">
            <h4 class="text-sm font-semibold text-gray-700 mb-2">Visual Comparison</h4>
            <div class="space-y-2">
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <span class="text-xs text-gray-600">Generated Columns</span>
                        <span class="text-xs font-mono">{{ number_format($benchmarks['generated_columns']['time'], 2) }}ms</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-4">
                        <div class="bg-green-500 h-4 rounded-full" style="width: {{ ($benchmarks['generated_columns']['time'] / $benchmarks['classic_calculations']['time']) * 100 }}%"></div>
                    </div>
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <span class="text-xs text-gray-600">Classic Calculations</span>
                        <span class="text-xs font-mono">{{ number_format($benchmarks['classic_calculations']['time'], 2) }}ms</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-4">
                        <div class="bg-gray-500 h-4 rounded-full" style="width: 100%"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Benchmark 2: Database View vs Multiple Queries -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-8">
        <h2 class="text-2xl font-bold text-gray-900 mb-4 flex items-center">
            <svg class="w-6 h-6 mr-2 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/>
            </svg>
            Test 2: Database View vs Multiple Queries
        </h2>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <!-- Database View (Winner) -->
            <div class="border-2 border-blue-500 rounded-lg p-4 relative">
                <div class="absolute -top-3 left-4 bg-blue-500 text-white px-3 py-1 rounded-full text-xs font-bold">
                    🏆 WINNER
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2 mt-2">Database View (Single Query)</h3>
                <div class="space-y-2">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Total Time:</span>
                        <span class="font-mono font-bold text-blue-600">{{ number_format($benchmarks['database_view']['time'], 2) }}ms</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Avg per Query:</span>
                        <span class="font-mono text-blue-600">{{ number_format($benchmarks['database_view']['avg'], 2) }}ms</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Performance:</span>
                        <span class="font-mono font-bold text-blue-600">{{ number_format($benchmarks['database_view']['improvement'], 1) }}% faster</span>
                    </div>
                </div>
                <div class="mt-4 p-3 bg-blue-50 rounded text-xs text-gray-700">
                    ✓ Single database query<br>
                    ✓ One network round trip<br>
                    ✓ Database optimizes internally
                </div>
            </div>

            <!-- Multiple Queries -->
            <div class="border-2 border-gray-300 rounded-lg p-4">
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Multiple Queries</h3>
                <div class="space-y-2">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Total Time:</span>
                        <span class="font-mono font-bold text-gray-900">{{ number_format($benchmarks['multiple_queries']['time'], 2) }}ms</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Avg per Query:</span>
                        <span class="font-mono text-gray-900">{{ number_format($benchmarks['multiple_queries']['avg'], 2) }}ms</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Performance:</span>
                        <span class="font-mono text-gray-500">Baseline</span>
                    </div>
                </div>
                <div class="mt-4 p-3 bg-gray-50 rounded text-xs text-gray-700">
                    ✗ 4-6 separate queries<br>
                    ✗ Multiple network round trips<br>
                    ✗ Higher latency
                </div>
            </div>
        </div>

        <!-- Visual Comparison -->
        <div class="mt-6">
            <h4 class="text-sm font-semibold text-gray-700 mb-2">Visual Comparison</h4>
            <div class="space-y-2">
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <span class="text-xs text-gray-600">Database View</span>
                        <span class="text-xs font-mono">{{ number_format($benchmarks['database_view']['time'], 2) }}ms</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-4">
                        <div class="bg-blue-500 h-4 rounded-full" style="width: {{ ($benchmarks['database_view']['time'] / $benchmarks['multiple_queries']['time']) * 100 }}%"></div>
                    </div>
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <span class="text-xs text-gray-600">Multiple Queries</span>
                        <span class="text-xs font-mono">{{ number_format($benchmarks['multiple_queries']['time'], 2) }}ms</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-4">
                        <div class="bg-gray-500 h-4 rounded-full" style="width: 100%"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Summary -->
    <div class="bg-gradient-to-r from-green-50 to-blue-50 rounded-lg p-6 border border-gray-200">
        <h3 class="text-xl font-bold text-gray-900 mb-4">📊 Summary & Recommendations</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <h4 class="font-semibold text-gray-900 mb-2">✅ Use Generated Columns When:</h4>
                <ul class="space-y-1 text-sm text-gray-700">
                    <li>• Need to filter/sort by computed values</li>
                    <li>• Calculations are based on same-table columns</li>
                    <li>• Want to index computed values</li>
                    <li>• Processing large datasets</li>
                </ul>
            </div>
            <div>
                <h4 class="font-semibold text-gray-900 mb-2">✅ Use Database Views When:</h4>
                <ul class="space-y-1 text-sm text-gray-700">
                    <li>• Need aggregate statistics</li>
                    <li>• Complex queries repeated often</li>
                    <li>• Want to reduce controller complexity</li>
                    <li>• Multiple tables need joining</li>
                </ul>
            </div>
        </div>

        <div class="mt-6 p-4 bg-white rounded-lg">
            <p class="text-sm text-gray-700">
                <strong>Performance Gains in This App:</strong> By using generated columns and database views,
                we achieved <strong class="text-green-600">~{{ number_format($benchmarks['generated_columns']['improvement'], 0) }}% improvement</strong> for calculated fields
                and <strong class="text-blue-600">~{{ number_format($benchmarks['database_view']['improvement'], 0) }}% improvement</strong> for statistics queries!
            </p>
        </div>
    </div>

    <!-- CLI Command Info -->
    <div class="mt-8 bg-gray-800 text-white rounded-lg p-6">
        <h3 class="text-lg font-bold mb-2">🔧 Run Benchmark via CLI</h3>
        <p class="text-sm text-gray-300 mb-3">For more detailed benchmarks with custom iterations, use the artisan command:</p>
        <div class="bg-gray-900 rounded p-3 font-mono text-sm">
            php artisan benchmark:performance --iterations=100
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Loading state for benchmark form
    document.querySelector('form').addEventListener('submit', function(e) {
        const button = this.querySelector('button[type="submit"]');
        const originalContent = button.innerHTML;

        button.disabled = true;
        button.innerHTML = `
            <span class="flex items-center">
                <svg class="animate-spin h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                Running...
            </span>
        `;

        // Show info message
        const iterations = document.getElementById('iterations').value;
        const infoDiv = document.createElement('div');
        infoDiv.className = 'fixed top-4 right-4 bg-indigo-600 text-white px-6 py-3 rounded-lg shadow-lg z-50';
        infoDiv.innerHTML = `
            <div class="flex items-center">
                <svg class="animate-spin h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                Running ${iterations} iterations... Please wait
            </div>
        `;
        document.body.appendChild(infoDiv);
    });
</script>
@endpush
