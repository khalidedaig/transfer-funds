<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transfert d'argent</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="min-h-screen flex items-center justify-center bg-white dark:bg-gray-900">
    <section class="py-8 antialiased md:py-16 w-full">
        <div class="mx-auto max-w-2xl px-4">
            <div class="text-center mb-8">
                <h2 class="text-2xl font-semibold text-gray-900 dark:text-white sm:text-3xl">Transfert d'argent</h2>
                <a href="{{ route('analytics') }}" class="inline-block mt-2 text-sm text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300">
                    View Analytics Dashboard →
                </a>
            </div>

            @if(isset($results))
                <div class="mb-6 rounded-lg border p-4 {{ collect($results)->every(fn($r) => $r['success']) ? 'border-green-300 bg-green-50 dark:border-green-800 dark:bg-green-900/20' : 'border-yellow-300 bg-yellow-50 dark:border-yellow-800 dark:bg-yellow-900/20' }}">
                    <h3 class="text-lg font-semibold mb-3 {{ collect($results)->every(fn($r) => $r['success']) ? 'text-green-800 dark:text-green-300' : 'text-yellow-800 dark:text-yellow-300' }}">
                        Résultats du transfert
                    </h3>
                    <ul class="space-y-2">
                        @foreach($results as $result)
                            <li class="flex items-center text-sm {{ $result['success'] ? 'text-green-700 dark:text-green-400' : 'text-red-700 dark:text-red-400' }}">
                                @if($result['success'])
                                    <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                    </svg>
                                    Transfert réussi vers le bénéficiaire #{{ $result['beneficiary_id'] }}
                                @else
                                    <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                                    </svg>
                                    Échec pour le bénéficiaire #{{ $result['beneficiary_id'] }}: {{ $result['error'] }}
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div>
                <form action="{{ route('transfer-funds') }}" method="post"
                    class="w-full rounded-lg border border-gray-200 bg-white p-6 shadow-lg dark:border-gray-700 dark:bg-gray-800 sm:p-8">
                        @csrf
                        <div class="space-y-6">
                            <div>
                                <label for="amount" class="block text-sm font-medium text-gray-900 dark:text-white mb-2">
                                    Somme à transférer*
                                </label>
                                <div class="relative">
                                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                            stroke-width="1.5" stroke="currentColor" class="w-5 h-5 text-gray-400">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M14.121 7.629A3 3 0 0 0 9.017 9.43c-.023.212-.002.425.028.636l.506 3.541a4.5 4.5 0 0 1-.43 2.65L9 16.5l1.539-.513a2.25 2.25 0 0 1 1.422 0l.655.218a2.25 2.25 0 0 0 1.718-.122L15 15.75M8.25 12H12m9 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                        </svg>
                                    </div>
                                    <input type="number" name="amount" id="amount" step="0.01" required
                                        class="block w-full rounded-lg border border-gray-300 bg-gray-50 py-2.5 pl-10 pr-3 text-sm text-gray-900 focus:border-green-500 focus:ring-green-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder:text-gray-400 dark:focus:border-green-500 dark:focus:ring-green-500"
                                        placeholder="100.00">
                                </div>
                            </div>

                            <div>
                                <label for="beneficiary" class="block text-sm font-medium text-gray-900 dark:text-white mb-2">
                                    Bénéficiaires* <span class="text-xs text-gray-500 dark:text-gray-400">(Ctrl/Cmd pour sélectionner plusieurs)</span>
                                </label>
                                <select id="beneficiary" name="beneficiary[]" required
                                    class="block w-full rounded-lg border border-gray-300 bg-gray-50 py-2 px-3 text-sm text-gray-900 focus:border-green-500 focus:ring-green-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-green-500 dark:focus:ring-green-500"
                                    multiple
                                    size="4">
                                    @foreach ($users as $user)
                                        <option value="{{ $user->id }}" class="py-2">{{ $user->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <button type="submit"
                            class="w-full mt-6 text-white bg-green-600 hover:bg-green-700 focus:ring-4 focus:outline-none focus:ring-green-300 font-medium rounded-lg text-sm px-5 py-3 text-center dark:bg-green-600 dark:hover:bg-green-700 dark:focus:ring-green-800">
                            Effectuer le transfert
                        </button>
                </form>
            </div>
        </div>
    </section>

</body>

</html>
