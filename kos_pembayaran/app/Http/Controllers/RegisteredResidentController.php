<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RegisteredResidentController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $filter = (string) $request->query('filter', 'all');

        $query = User::query()
            ->where('role', 'resident')
            ->where('status', 'active')
            ->with(['activeTenancy.room.property', 'activeTenancy.tenant'])
            ->latest('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('whatsapp_number', 'like', "%{$search}%");
            });
        }

        if ($filter === 'unlinked') {
            $query->whereDoesntHave('activeTenancy');
        } elseif ($filter === 'linked') {
            $query->whereHas('activeTenancy');
        }

        $residents = $query->paginate(20)->withQueryString();

        $totalCount = User::where('role', 'resident')->where('status', 'active')->count();
        $unlinkedCount = User::where('role', 'resident')->where('status', 'active')->whereDoesntHave('activeTenancy')->count();

        return view('residents.index', [
            'residents' => $residents,
            'search' => $search,
            'filter' => $filter,
            'totalCount' => $totalCount,
            'unlinkedCount' => $unlinkedCount,
        ]);
    }
}
