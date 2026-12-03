<?php

namespace App\Http\Controllers;

use App\Services\StaffSearchService;
use Illuminate\Http\Request;

class StaffSearchController extends Controller
{
    public function search(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $limit = (int) $request->input('limit', 20);

        return response()->json(StaffSearchService::search($q, $limit));
    }
}
