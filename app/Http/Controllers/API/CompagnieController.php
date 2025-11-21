<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompagnieRequest;
use App\Models\Compagnie;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CompagnieController extends Controller
{
    // GET /api/compagnies
    public function index()
    {
        $compagnies = Cache::remember('compagnies_all', 3600, function () {
            return Compagnie::all();
        });
        
        return response()->json($compagnies);
    }

    // POST /api/compagnies
    public function store(CompagnieRequest $request)
    {
        $compagnie = Compagnie::create($request->validated());
        
        // Invalider le cache des compagnies
        Cache::forget('compagnies_all');
        
        return response()->json($compagnie, 201);
    }

    // GET /api/compagnies/{id}
    public function show($id)
    {
        $compagnie = Compagnie::findOrFail($id);
        return response()->json($compagnie);
    }

    // PUT /api/compagnies/{id}
    public function update(CompagnieRequest $request, $id)
    {
        $compagnie = Compagnie::findOrFail($id);
        $compagnie->update($request->validated());
        
        // Invalider le cache des compagnies
        Cache::forget('compagnies_all');
        
        return response()->json($compagnie);
    }

    // DELETE /api/compagnies/{id}
    public function destroy($id)
    {
        $compagnie = Compagnie::findOrFail($id);
        $compagnie->delete();
        
        // Invalider le cache des compagnies
        Cache::forget('compagnies_all');
        
        return response()->json(['message' => 'Compagnie supprimée avec succès.']);
    }
}
