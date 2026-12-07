<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Country;
use Illuminate\Database\ForeignKeyConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CountryController extends Controller
{
    public function index(): View
    {
        return view('admin.countries.index', [
            'countries' => Country::orderBy('name')->orderBy('id')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.countries.form', ['country' => new Country]);
    }

    public function store(Request $request): RedirectResponse
    {
        Country::create($request->validate(['name' => ['required', 'string', 'max:50']]));

        return to_route('admin.countries.index')->with('status', 'Страна добавлена.');
    }

    public function edit(Country $country): View
    {
        return view('admin.countries.form', compact('country'));
    }

    public function update(Request $request, Country $country): RedirectResponse
    {
        $country->update($request->validate(['name' => ['required', 'string', 'max:50']]));

        return to_route('admin.countries.index')->with('status', 'Страна изменена.');
    }

    public function destroy(Country $country): RedirectResponse
    {
        try {
            $country->delete();
        } catch (ForeignKeyConstraintViolationException) {
            return back()->withErrors(['country' => 'Страна используется в каталоге фильмов.']);
        }

        return to_route('admin.countries.index')->with('status', 'Страна удалена.');
    }
}
