@extends('layouts.app')

@section('title', 'Transfer Funds - Lock Bank')

@section('breadcrumbs')
    <x-breadcrumb :items="[['label' => 'Transfer Funds']]" />
@endsection

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900">Transfer Funds</h1>
        <p class="mt-2 text-gray-600">Select sender, beneficiaries, and enter the amount to transfer</p>
    </div>

    <!-- Alert Messages -->
    @if(session('error'))
        <x-alert type="error">{{ session('error') }}</x-alert>
    @endif

    @if(session('message'))
        <x-alert :type="session('message_type')">{{ session('message') }}</x-alert>
    @endif

    @if(session('results'))
        <div class="mb-6 bg-white border border-gray-200 rounded-lg p-4">
            <h3 class="text-lg font-semibold mb-3 text-gray-800">Transfer Results</h3>
            <ul class="space-y-2">
                @foreach(session('results') as $result)
                    <li class="flex items-start">
                        @if($result['success'])
                            <svg class="w-5 h-5 text-green-500 mr-2 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                            <span class="text-sm text-green-700">
                                Transfer to user #{{ $result['beneficiary_id'] }} completed successfully
                            </span>
                        @else
                            <svg class="w-5 h-5 text-red-500 mr-2 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                            </svg>
                            <span class="text-sm text-red-700">
                                Transfer to user #{{ $result['beneficiary_id'] }} failed: {{ $result['error'] }}
                            </span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Transfer Form -->
    <div class="bg-white rounded-lg shadow-md p-6">
        <form action="{{ route('transfer.submit') }}" method="POST">
            @csrf

            <!-- Sender Selection -->
            <div class="mb-6">
                <label for="sender" class="block text-sm font-medium text-gray-700 mb-2">
                    Sender (Emetteur) <span class="text-red-500">*</span>
                </label>
                <select name="sender" id="sender" required
                    class="block w-full rounded-lg border border-gray-300 bg-white px-4 py-3 text-gray-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500 @error('sender') border-red-500 @enderror">
                    <option value="">-- Select Sender --</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" {{ old('sender') == $user->id ? 'selected' : '' }}>
                            {{ $user->name }} (Balance: ${{ number_format($user->balance, 2) }})
                        </option>
                    @endforeach
                </select>
                @error('sender')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Amount -->
            <div class="mb-6">
                <label for="amount" class="block text-sm font-medium text-gray-700 mb-2">
                    Amount per Beneficiary <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <span class="text-gray-500 sm:text-sm">$</span>
                    </div>
                    <input type="number" name="amount" id="amount" step="0.01" min="0.01" value="{{ old('amount') }}" required
                        class="block w-full rounded-lg border border-gray-300 pl-7 pr-4 py-3 text-gray-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500 @error('amount') border-red-500 @enderror"
                        placeholder="0.00">
                </div>
                @error('amount')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
                <p class="mt-1 text-xs text-gray-500">This amount will be transferred to each selected beneficiary</p>
            </div>

            <!-- Beneficiaries Selection -->
            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Beneficiaries <span class="text-red-500">*</span>
                </label>
                <p class="text-xs text-gray-500 mb-3">Select one or more beneficiaries to receive the funds</p>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 max-h-96 overflow-y-auto border border-gray-200 rounded-lg p-4">
                    @foreach($users as $user)
                        <label class="flex items-start p-3 border border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer">
                            <input type="checkbox" name="beneficiary[]" value="{{ $user->id }}"
                                {{ is_array(old('beneficiary')) && in_array($user->id, old('beneficiary')) ? 'checked' : '' }}
                                class="mt-1 h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                            <div class="ml-3">
                                <div class="text-sm font-medium text-gray-900">{{ $user->name }}</div>
                                <div class="text-xs text-gray-500">{{ $user->email }}</div>
                                <div class="text-xs text-gray-600 mt-1">Balance: ${{ number_format($user->balance, 2) }}</div>
                            </div>
                        </label>
                    @endforeach
                </div>
                @error('beneficiary')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
                @error('beneficiary.*')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Total Preview -->
            <div id="total-preview" class="hidden mb-6 bg-blue-50 border border-blue-200 rounded-lg p-4">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium text-gray-700">Total to be transferred:</span>
                    <span id="total-amount" class="text-lg font-bold text-blue-600">$0.00</span>
                </div>
                <p class="text-xs text-gray-600 mt-1">
                    <span id="beneficiary-count">0</span> beneficiary(ies) × $<span id="amount-display">0.00</span>
                </p>
            </div>

            <!-- Submit Button -->
            <div class="flex gap-4">
                <button type="submit"
                    class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-medium py-3 px-6 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition">
                    Transfer Funds
                </button>
                <a href="{{ route('dashboard') }}"
                    class="px-6 py-3 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    // Calculate total dynamically
    function updateTotal() {
        const amount = parseFloat(document.getElementById('amount').value) || 0;
        const checkedBoxes = document.querySelectorAll('input[name="beneficiary[]"]:checked');
        const count = checkedBoxes.length;
        const total = amount * count;

        if (count > 0 && amount > 0) {
            document.getElementById('total-preview').classList.remove('hidden');
            document.getElementById('total-amount').textContent = '$' + total.toFixed(2);
            document.getElementById('beneficiary-count').textContent = count;
            document.getElementById('amount-display').textContent = amount.toFixed(2);
        } else {
            document.getElementById('total-preview').classList.add('hidden');
        }
    }

    // Add event listeners
    document.getElementById('amount').addEventListener('input', updateTotal);
    document.querySelectorAll('input[name="beneficiary[]"]').forEach(checkbox => {
        checkbox.addEventListener('change', updateTotal);
    });

    // Prevent selecting sender as beneficiary
    const senderSelect = document.getElementById('sender');
    senderSelect.addEventListener('change', function() {
        const senderId = this.value;
        document.querySelectorAll('input[name="beneficiary[]"]').forEach(checkbox => {
            if (checkbox.value === senderId) {
                checkbox.checked = false;
                checkbox.disabled = true;
                checkbox.closest('label').classList.add('opacity-50', 'cursor-not-allowed');
            } else {
                checkbox.disabled = false;
                checkbox.closest('label').classList.remove('opacity-50', 'cursor-not-allowed');
            }
        });
        updateTotal();
    });

    // Initial update
    updateTotal();
</script>
@endpush
@endsection
