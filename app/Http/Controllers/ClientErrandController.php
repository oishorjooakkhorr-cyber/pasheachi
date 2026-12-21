<?php

namespace App\Http\Controllers;

use App\Models\Errand;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClientErrandController extends Controller
{
    public function index(Request $request): View
    {
        $client = $request->user();

        $errands = Errand::query()
            ->with(['familyMember', 'category', 'payment', 'dispute', 'review'])
            ->where('client_id', $client->id)
            ->orderByDesc('created_at')
            ->get();

        return view('client.errands.index', compact('errands'));
    }
}
