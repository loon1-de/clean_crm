<x-app-layout>
    <div class="p-6 max-w-6xl mx-auto">

        <!-- Header -->
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-2xl font-bold">Deals</h2>

            <a href="{{ route('deals.create') }}"
                class="bg-blue-500 text-white px-4 py-2 rounded">
                + Add Deal
            </a>
        </div>

        <!-- Search -->
        <form method="GET" action="{{ route('deals.index') }}" class="mb-4 flex gap-2">

            <input type="text" name="search"
                value="{{ request('search') }}"
                placeholder="Search deals..."
                class="border rounded px-3 py-2 w-64">

            <button class="bg-blue-500 text-white px-4 py-2 rounded">
                Search
            </button>

            <a href="{{ route('deals.index') }}"
                class="px-4 py-2 bg-gray-200 rounded">
                Reset
            </a>

        </form>

        <!-- Pipeline -->
        <div class="grid grid-cols-4 gap-5">

            @foreach([
            'new' => $newDeals,
            'progress' => $progressDeals,
            'won' => $wonDeals,
            'lost' => $lostDeals
            ] as $stage => $stageDeals)

            <div class="bg-white border rounded shadow-sm flex flex-col">

                <!-- Header -->
                <div class="border-b px-3 py-2 bg-gray-50 flex justify-between">
                    <h3 class="font-semibold capitalize">
                        {{ $stage }}
                    </h3>
                    <span class="text-sm text-gray-500">
                        {{ $stageDeals->count() }}
                    </span>
                </div>

                <!-- Body -->
                <div class="p-3 space-y-3 max-h-[70vh] overflow-y-auto">

                    @forelse($stageDeals as $deal)

                    <div class="border rounded p-3 hover:shadow transition">

                        <!-- Title -->
                        <div class="font-medium">
                            <a href="{{ route('deals.show', $deal->id) }}"
                                class="text-blue-600 hover:underline">
                                {{ $deal->title }}
                            </a>
                        </div>

                        <!-- Contact -->
                        <div class="text-xs text-gray-500">
                            {{ $deal->contact->name ?? '-' }}
                        </div>

                        <!-- Amount -->
                        <div class="mt-1 text-sm font-semibold">
                            RM {{ number_format($deal->amount, 2) }}
                        </div>

                        <!-- Stage Update -->
                        <form method="POST" action="{{ route('deals.updateStage', $deal->id) }}" class="mt-2">
                            @csrf
                            @method('PATCH')

                            <select name="stage"
                                onchange="this.form.submit()"
                                class="text-xs border rounded px-2 py-1 w-full">

                                <option value="new" {{ $deal->stage == 'new' ? 'selected' : '' }}>New</option>
                                <option value="progress" {{ $deal->stage == 'progress' ? 'selected' : '' }}>Progress</option>
                                <option value="won" {{ $deal->stage == 'won' ? 'selected' : '' }}>Won</option>
                                <option value="lost" {{ $deal->stage == 'lost' ? 'selected' : '' }}>Lost</option>

                            </select>
                        </form>

                        <!-- 🔥 Add Note -->
                        <form method="POST" action="{{ route('activities.store') }}" class="mt-2 flex gap-1">
                            @csrf

                            <input type="hidden" name="deal_id" value="{{ $deal->id }}">

                            <input
                                type="text"
                                name="note"
                                placeholder="+ Note..."
                                class="flex-1 text-xs border rounded px-2 py-1"
                                required>

                            <button type="submit"
                                class="text-xs bg-gray-200 px-2 rounded">
                                Add
                            </button>
                        </form>

                        <!-- Actions -->
                        <div class="mt-2 flex justify-between text-xs">

                            <a href="{{ route('deals.show', $deal->id) }}"
                                class="text-green-600 hover:underline">
                                View
                            </a>

                            <a href="{{ route('deals.edit', $deal->id) }}"
                                class="text-blue-500 hover:underline">
                                Edit
                            </a>

                        </div>

                    </div>

                    @empty
                    <div class="text-sm text-gray-400 text-center py-6">
                        No deals
                    </div>
                    @endforelse

                </div>

            </div>

            @endforeach

        </div>

    </div>
</x-app-layout>