<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicAppController extends Controller
{
    public function show(Request $request): View
    {
        $path = $request->path();

        $stylesheet = match (true) {
            $path === 'find-scan' => 'findScan.css',
            $path === 'discover-centers' => 'discoverCenters.css',
            $path === 'compare-options' => 'compareOptions.css',
            str_starts_with($path, 'device-info/') => 'device_info.css',
            $path === 'understand-prescription' => 'prescription.css',
            $path === 'patient/login' => 'login.css',
            $path === 'patient/register' => 'signup.css',
            default => 'landingpage.css',
        };

        return view('public.react-app', compact('stylesheet'));
    }
}
