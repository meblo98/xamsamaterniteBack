<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVisiteRequest;
use App\Http\Requests\UpdateVisiteRequest;
use App\Models\Visite;

class VisiteController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Visite::class);
    }

    public function create()
    {
        $this->authorize('create', Visite::class);
    }

    public function store(StoreVisiteRequest $request)
    {
        $this->authorize('create', Visite::class);
    }

    public function show($id)
    {
        $this->authorize('viewAny', Visite::class);
    }

    public function edit(Visite $visite)
    {
        $this->authorize('viewAny', Visite::class);
    }

    public function update(UpdateVisiteRequest $request, $id)
    {
        $this->authorize('viewAny', Visite::class);
    }

    public function destroy($id)
    {
        $this->authorize('viewAny', Visite::class);
    }
}
