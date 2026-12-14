<?php

namespace App\Http\Controllers;

use App\Services\TechnologySuggester;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TechnologyController extends Controller
{
    public function suggest(Request $request, TechnologySuggester $suggester): JsonResponse
    {
        $data = $request->validate([
            'software_type' => ['required', Rule::in(TechnologySuggester::types())],
        ]);

        return response()->json(['suggested' => $suggester->suggest($data['software_type'])]);
    }
}
