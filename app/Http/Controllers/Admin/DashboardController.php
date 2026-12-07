<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Film;
use App\Models\Review;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'stats' => [
                'Фильмы' => Film::count(),
                'Категории' => Category::count(),
                'Пользователи' => User::count(),
                'Отзывы на модерации' => Review::where('is_approved', 0)->count(),
            ],
        ]);
    }
}
