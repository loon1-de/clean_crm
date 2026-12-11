<?php

namespace App\Http\Controllers;

use App\Models\Deal;
use App\Models\Contact;
use App\Models\Activity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DealController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $tenantId = auth()->user()->tenant_id;
        $deals = Deal::where('tenant_id', $tenantId)
            ->with(['contact' => fn ($query) => $query->where('tenant_id', $tenantId)])
            ->get();

        $newDeals = $deals->whereNotInStrict('stage', ['progress', 'won', 'lost']);
        $progressDeals = $deals->whereStrict('stage', 'progress');
        $wonDeals = $deals->whereStrict('stage', 'won');
        $lostDeals = $deals->whereStrict('stage', 'lost');

        return view('deals.index', compact(
            'newDeals',
            'progressDeals',
            'wonDeals',
            'lostDeals'
        ));
    }
    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $contacts = Contact::where('tenant_id', auth()->user()->tenant_id)->get();

        return view('deals.create', compact('contacts'));
    }


    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->saveDeal($request);

        return redirect()->route('deals.index')->with('success', 'Deal created successfully');
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $tenantId = auth()->user()->tenant_id;
        $deal = Deal::where('tenant_id', $tenantId)
            ->with(['contact' => fn ($query) => $query->where('tenant_id', $tenantId)])
            ->findOrFail($id);

        $activities = Activity::where('tenant_id', $tenantId)
            ->where('deal_id', $deal->id)
            ->latest()
            ->get();

        return view('deals.show', compact('deal', 'activities'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $deal = Deal::where('tenant_id', auth()->user()->tenant_id)
            ->findOrFail($id);

        $contacts = Contact::withTrashed()
            ->where('tenant_id', $deal->tenant_id)
            ->where(fn (Builder $query) => $query->whereNull('deleted_at')->orWhere('id', $deal->contact_id))
            ->get();

        return view('deals.edit', compact('deal', 'contacts'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $this->saveDeal($request, $id);

        return redirect()->route('deals.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $deal = Deal::where('tenant_id', auth()->user()->tenant_id)
            ->findOrFail($id);

        $deal->delete();

        return redirect()->route('deals.index');
    }

    private function saveDeal(Request $request, ?string $id = null): void
    {
        $tenantId = $request->user()->tenant_id;

        DB::transaction(function () use ($request, $tenantId, $id) {
            $deal = $id === null
                ? new Deal(['tenant_id' => $tenantId])
                : Deal::where('tenant_id', $tenantId)->lockForUpdate()->findOrFail($id);

            $attributes = $request->validate([
                'title' => ['required', 'string', 'max:255'],
                'contact_id' => ['required', 'integer'],
                'amount' => ['nullable', 'numeric'],
                'stage' => ['required', Rule::in(array_keys(Deal::STAGES))],
            ]);

            $contact = Contact::withTrashed()
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->find($attributes['contact_id']);

            if ($contact === null || ($contact->trashed() && (string) $contact->id !== (string) $deal->contact_id)) {
                throw ValidationException::withMessages(['contact_id' => 'Select an active contact in your workspace.']);
            }

            $attributes['amount'] ??= 0;
            $deal->fill($attributes)->save();
        }, 3);
    }
}
