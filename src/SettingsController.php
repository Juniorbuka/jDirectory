<?php

namespace Jevo\JDirectory;

use Illuminate\Http\Request;

class SettingsController
{
    public function index(Request $request)
    {
        return view('directory::settings', [
            'configs' => [
                [
                    'name' => 'Товари',
                    'resource' => 123,
                ],
                [
                    'name' => 'Довідники',
                    'resource' => 45,
                ],
            ],
        ]);
    }
}
