<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GuideController extends Controller
{
    public function __invoke(): View
    {
        $path = base_path('docs/SYSTEM-GUIDE-AR.md');
        $markdown = File::exists($path) ? File::get($path) : '# دليل التشغيل غير موجود بعد';

        return view('admin.guide.index', [
            'html' => Str::markdown($markdown, [
                'html_input' => 'strip',
                'allow_unsafe_links' => false,
            ]),
        ]);
    }
}
