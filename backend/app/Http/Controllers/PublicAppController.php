<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;

class PublicAppController extends Controller
{
    public function show(Request $request): RedirectResponse
    {
        $frontendUrl = rtrim(config('app.frontend_url', 'http://localhost:5173'), '/');
        $path = trim($request->path(), '/');
        $url = $frontendUrl.($path === '' ? '/' : '/'.$path);

        if ($request->getQueryString()) {
            $url .= '?'.$request->getQueryString();
        }

        return redirect()->away($url);
    }
}
