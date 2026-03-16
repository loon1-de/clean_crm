<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Deal;
use App\Models\Contact;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create($dealId)
    {
        $deal = Deal::where('tenant_id', auth()->user()->tenant_id)
            ->findOrFail($dealId);

        return view('activities.create', compact('deal'));
    }

    /**
     * Store a newly created resource in storage.
     */
    // public function store(Request $request)
    // {
    //     $request->validate([
    //         'deal_id' => 'required',
    //         'type' => 'required',
    //         'note' => 'nullable',
    //     ]);

    //     Activity::create([
    //         'tenant_id' => auth()->user()->tenant_id,
    //         'deal_id' => $request->deal_id,
    //         'type' => $request->type,
    //         'note' => $request->note,
    //     ]);

    //     return redirect()->route('deals.index')->with('success', 'Activity created successfully');
    // }
    public function store(Request $request)
    {
        $request->validate([
            'deal_id' => 'required',
            'note' => 'required|string|max:255',
        ]);

        $deal = Deal::findOrFail($request->deal_id);

        if ($deal->tenant_id !== auth()->user()->tenant_id) {
            abort(403);
        }

        $activity = Activity::create([
            'tenant_id' => auth()->user()->tenant_id,
            'deal_id' => $deal->id,
            'type' => 'note',
            'note' => $request->note,
        ]);

        // 🔥 AJAX response
        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'note' => $activity->note,
                'time' => $activity->created_at->format('H:i')
            ]);
        }

        return back()->with('success', 'Note added');
    }


    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $deal = Deal::where('tenant_id', auth()->user()->tenant_id)
            ->with(['contact', 'activities' => function ($q) {
                $q->latest();
            }])
            ->findOrFail($id);

        return view('deals.show', compact('deal'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Activity $activity)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Activity $activity)
    {
        //
        Activity::create([
            'tenant_id' => auth()->user()->tenant_id,
            'deal_id' => $deal->id,
            'type' => 'status_change',
            'note' => 'Changed to ' . $request->stage,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Activity $activity)
    {
        //
    }
}
