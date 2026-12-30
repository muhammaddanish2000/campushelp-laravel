<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SlaCalendarController extends Controller
{
    public function index()
    {
        return view('tickets.calendar', [
            'holidays' => DB::table('sla_holidays')->orderBy('closed_on')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'closed_on' => ['required', 'date_format:Y-m-d', 'unique:sla_holidays,closed_on'],
            'name' => ['required', 'string', 'max:100'],
            'replacement' => ['sometimes', 'boolean'],
        ]);
        DB::table('sla_holidays')->insert($data + ['created_at' => now(), 'updated_at' => now()]);

        return to_route('calendar.index')->with('success', 'Closure added. Existing deadlines are unchanged.');
    }

    public function destroy(int $id)
    {
        abort_unless(DB::table('sla_holidays')->where('id', $id)->delete(), 404);

        return to_route('calendar.index')->with('success', 'Closure removed. Existing deadlines are unchanged.');
    }
}
