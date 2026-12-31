<?php

namespace App\Http\Controllers;

use App\Services\SlaPolicyStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SlaSettingsController extends Controller
{
    public function index(SlaPolicyStore $store)
    {
        $history = DB::table('sla_policy_versions as v')
            ->leftJoin('users as u', 'v.user_id', '=', 'u.id')
            ->select('v.*', 'u.name as editor')->orderByDesc('v.id')->simplePaginate(10);

        return view('tickets.settings', $store->current() + [
            'history' => $history,
            'defaults' => $store->defaults(),
        ]);
    }

    public function update(Request $request, SlaPolicyStore $store)
    {
        $rules = [
            'version' => 'required|integer|min:0',
            'reason' => 'required|string|max:200',
            'targets' => 'required|array:critical,high,medium,low',
        ];
        foreach (SlaPolicyStore::PRIORITIES as $priority) {
            $prefix = "targets.$priority";
            $rules[$prefix] = 'required|array:'.implode(',', SlaPolicyStore::FIELDS);
            $rules["$prefix.first_response_minutes"] = 'required|integer|between:1,43200';
            $rules["$prefix.resolution_minutes"] = "required|integer|between:1,43200|gte:$prefix.first_response_minutes";
            $rules["$prefix.warning_percentage"] = 'required|integer|between:1,99';
        }
        $data = $request->validate($rules);
        $targets = array_map(fn ($row) => array_map('intval', $row), $data['targets']);
        $store->publish((int) $data['version'], $targets, $request->user()->id, $data['reason']);

        return to_route('sla.settings')->with('success', 'SLA targets saved for new tickets.');
    }
}
