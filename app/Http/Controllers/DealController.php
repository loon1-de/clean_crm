<?php

namespace App\Http\Controllers;

use App\Models\Deal;
use App\Models\Contact;
use App\Models\Activity;
use Illuminate\Http\Request;


class DealController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;

        // ✅ Query（不要 get）
        $query = Deal::with(['contact', 'activities'])
            ->where('tenant_id', $tenantId);

        // 🔍 Search（必须在 get 之前）
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                    ->orWhereHas('contact', function ($q2) use ($request) {
                        $q2->where('name', 'like', '%' . $request->search . '%');
                    });
            });
        }

        // ✅ 现在才执行
        $deals = $query->latest()->get();

        // ✅ Collection 分组（正确）
        $newDeals = $deals->where('stage', 'new');
        $progressDeals = $deals->where('stage', 'progress');
        $wonDeals = $deals->where('stage', 'won');
        $lostDeals = $deals->where('stage', 'lost');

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
        $request->validate([
            'title' => 'required',
            'contact_id' => 'required',
            'amount' => 'nullable|numeric',
            'stage' => 'required',
        ]);

        Deal::create([
            'tenant_id' => auth()->user()->tenant_id,
            'contact_id' => $request->contact_id,
            'title' => $request->title,
            'amount' => $request->amount ?? 0,
            'stage' => $request->stage,
        ]);

        return redirect()->route('deals.index')->with('success', 'Deal created successfully');;
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $deal = Deal::where('tenant_id', auth()->user()->tenant_id)
            ->with('contact')
            ->findOrFail($id);

        $activities = Activity::where('tenant_id', auth()->user()->tenant_id)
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

        $contacts = Contact::where('tenant_id', auth()->user()->tenant_id)->get();

        return view('deals.edit', compact('deal', 'contacts'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $deal = Deal::where('tenant_id', auth()->user()->tenant_id)
            ->findOrFail($id);

        $request->validate([
            'title' => 'required',
            'contact_id' => 'required',
            'amount' => 'nullable|numeric',
            'stage' => 'required',
        ]);

        $deal->update([
            'contact_id' => $request->contact_id,
            'title' => $request->title,
            'amount' => $request->amount ?? 0,
            'stage' => $request->stage,
        ]);

        return redirect()->route('deals.index');
    }

    public function updateStage(Request $request, Deal $deal)
    {
        if ($deal->tenant_id !== auth()->user()->tenant_id) {
            abort(403);
        }

        $request->validate([
            'stage' => 'required|in:new,progress,won,lost'
        ]);

        $deal->update([
            'stage' => $request->stage
        ]);

        Activity::create([
            'tenant_id' => auth()->user()->tenant_id,
            'deal_id' => $deal->id,
            'type' => 'status_change',
            'note' => 'Moved to ' . $request->stage,
        ]);

        if ($request->ajax()) {
            return response()->json(['success' => true]);
        }

        return back();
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
}
