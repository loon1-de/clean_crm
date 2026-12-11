@if ($errors->any())
<div class="bg-red-100 text-red-700 p-3 rounded mb-3">
    @foreach ($errors->all() as $error)
    <div>- {{ $error }}</div>
    @endforeach
</div>
@endif

<x-app-layout>
    <div class="p-6 max-w-6xl mx-auto">

        <div class="flex justify-between items-center mb-4">

            <h2 class="text-2xl font-bold">
                Edit Deal
            </h2>

            <div class="flex items-center gap-3">

                <a href="{{ route('deals.index') }}"
                    class="text-gray-500 text-sm hover:underline">
                    ← Back
                </a>

            </div>

        </div>
        <form method="POST" action="{{ route('deals.update', $deal->id) }}">
            @csrf
            @method('PUT')

            <input type="text" name="title" value="{{ $deal->title }}" class="border p-2 w-full mb-2">

            <select name="contact_id" class="border p-2 w-full mb-2">
                @foreach($contacts as $contact)
                <option value="{{ $contact->id }}" @selected(old('contact_id', $deal->contact_id) == $contact->id)>
                    {{ $contact->name }}{{ $contact->trashed() ? ' (archived)' : '' }}
                </option>
                @endforeach
            </select>

            <input type="number" name="amount" value="{{ $deal->amount }}" class="border p-2 w-full mb-2">

            <select name="stage" class="border p-2 w-full mb-2">
                @foreach(\App\Models\Deal::STAGES as $value => $label)
                <option value="{{ $value }}" @selected(old('stage', $deal->stage) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit"
                onclick="this.disabled=true; this.innerText='Saving...'; this.form.submit();"
                class="bg-blue-500 text-white px-4 py-2 rounded">
                Update
            </button>

        </form>

    </div>
</x-app-layout>
