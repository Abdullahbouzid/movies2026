<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Genre;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GenreController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.genres.index', [
            'genres' => Genre::withCount('movies')->orderBy('name')->get(),
            'editing' => $request->filled('edit') ? Genre::find($request->query('edit')) : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:60', 'unique:genres,name']]);

        Genre::create($data);

        return back()->with('status', 'تمت إضافة التصنيف');
    }

    public function update(Request $request, Genre $genre): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('genres', 'name')->ignore($genre->id)],
        ]);

        $genre->update($data);

        return redirect()->route('admin.genres.index')->with('status', 'تم تحديث التصنيف');
    }

    public function destroy(Genre $genre): RedirectResponse
    {
        if ($genre->movies()->exists()) {
            return back()->with('error', 'لا يمكن حذف تصنيف مرتبط بأفلام');
        }

        $genre->delete();

        return back()->with('status', 'تم حذف التصنيف');
    }
}
