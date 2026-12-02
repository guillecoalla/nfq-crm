<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Client;
use App\Models\Opportunity;
use App\Models\Production;
use App\Models\Quote;
use App\Support\Catalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ActivityController extends Controller
{
    private const SUBJECTS = [
        'client' => Client::class,
        'opportunity' => Opportunity::class,
        'quote' => Quote::class,
        'production' => Production::class,
    ];

    public function store(Request $request)
    {
        $data = $request->validate([
            'subject_type' => ['required', Rule::in(array_keys(self::SUBJECTS))],
            'subject_id' => ['required', 'integer'],
            'type' => ['required', Rule::in(['nota', 'llamada', 'email', 'reunion'])],
            'body' => ['required', 'string', 'max:5000'],
        ]);
        $subject = self::SUBJECTS[$data['subject_type']]::findOrFail($data['subject_id']);
        $subject->log($data['body'], $data['type']);

        return back()->with('status', Catalog::ACTIVITY_TYPES[$data['type']].' registrada.');
    }

    public function destroy(Activity $activity)
    {
        abort_unless($activity->user_id === auth()->id() || auth()->user()->isAdmin(), 403);
        $activity->delete();

        return back();
    }
}
