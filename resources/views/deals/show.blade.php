<x-app-layout>
    <div class="p-6 max-w-4xl mx-auto">

        <!-- Header -->
        <div class="flex justify-between items-center mb-4">

            <h2 class="text-2xl font-bold">
                {{ $deal->title }}
            </h2>

            <div class="flex items-center gap-3">

                <a href="{{ route('deals.edit', $deal->id) }}"
                    class="text-blue-500 hover:underline">
                    Edit
                </a>

                <a href="{{ route('deals.index') }}"
                    class="text-gray-500 text-sm hover:underline">
                    ← Back
                </a>

            </div>

        </div>

        <!-- Deal Info -->
        <div class="bg-white p-4 rounded shadow mb-4">

            <div class="mb-2">
                <span class="text-gray-500 text-sm">Amount:</span>
                <span class="font-semibold">
                    RM {{ number_format($deal->amount, 2) }}
                </span>
            </div>

            <div class="mb-2">
                <span class="text-gray-500 text-sm">Stage:</span>
                <span class="capitalize font-semibold">
                    {{ $deal->stage }}
                </span>
            </div>

            <div>
                <span class="text-gray-500 text-sm">Contact:</span>
                <span class="font-semibold">
                    {{ $deal->contact->name ?? '-' }}
                </span>
            </div>

        </div>

        <!-- Activity Section -->
        <div class="bg-white p-4 rounded shadow">

            <h3 class="text-lg font-bold mb-4">Activity Timeline</h3>

            <!-- 🔥 Success message -->
            @if(session('success'))
            <div class="bg-green-100 text-green-700 px-3 py-2 rounded mb-3 text-sm">
                {{ session('success') }}
            </div>
            @endif

            <!-- 🔥 Error -->
            @error('note')
            <div class="text-red-500 text-sm mb-2">
                {{ $message }}
            </div>
            @enderror

            <!-- 🔥 Add Note -->
            <form method="POST" action="{{ route('activities.store') }}" class="flex gap-2 mb-4">
                @csrf

                <input type="hidden" name="deal_id" value="{{ $deal->id }}">

                <input
                    type="text"
                    name="note"
                    placeholder="Write a note..."
                    class="flex-1 border rounded px-3 py-2 text-sm"
                    required>

                <button type="submit"
                    class="bg-blue-500 text-white px-4 py-2 rounded text-sm">
                    Add
                </button>
            </form>

            <!-- Timeline -->
            @forelse($activities as $activity)

            <div class="border-b py-3 text-sm">

                <div class="flex justify-between items-start">

                    <div>
                        @if($activity->type == 'note')
                        <div>📝 {{ $activity->note }}</div>
                        @else
                        <div class="text-blue-500">🔄 {{ $activity->note }}</div>
                        @endif
                    </div>

                    <div class="text-xs text-gray-400">
                        {{ $activity->created_at->format('d M Y H:i') }}
                    </div>

                </div>

            </div>

            @empty

            <div class="text-gray-400 text-sm">
                No activity yet
            </div>

            @endforelse

        </div>

    </div>
</x-app-layout>