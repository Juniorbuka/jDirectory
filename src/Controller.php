<?php

namespace Jevo\JDirectory;

use EvolutionCMS\Models\SiteContent;
use Illuminate\Http\Request;
use Jevo\JDirectory\Filters;
use Jevo\JDirectory\JDirectory;
use Illuminate\Support\Facades\View;

class Controller
{
    public function index(Request $request)
    {
        return view('directory::index', [
        ]);
    }

    public function show(JDirectory $directory, SiteContent $container, ?SiteContent $folder = null)
    {
        if ($container->id) {
            $config = $directory->getConfig($container->id);

            // Якщо для цього ресурсу немає конфігурації довідника — повертаємо 404.
            if ($config === null) {
                abort(404);
            }

            $current = $folder ?? $container;
            $sessionKey = 'directory::limit.' . $container->id;
            $limit   = (int) session()->get($sessionKey, $config['default_limit']);
            $items   = $directory->getResources($current, $config, $limit);
            $crumbs  = $directory->getCrumbs($current, $container);

            return view('directory::list', [
                'container' => $container,
                'folder'    => $folder,
                'crumbs'    => $crumbs,
                'items'     => $items,
                'config'    => $config,
                'lang'      => $config['lang'],
                'currentLimit' => $limit,
            ]);
        }

        abort(404);
    }

    public function setLimit(Request $request, SiteContent $container, JDirectory $directory)
    {
        $limit = $request->input('limit');

        if ($container->id) {
            $config = $directory->getConfig($container->id);

            if ($config !== null && is_numeric($limit)) {
                $limit = (int) $limit;
                $allowedLimits = array_map('intval', $config['limits']);

                if (in_array($limit, $allowedLimits, true)) {
                    $sessionKey = 'directory::limit.' . $container->id;
                    session()->put($sessionKey, $limit);
                    return response()->json(['status' => 'success']);
                }
            }
        }

        return response()->json(['status' => 'failed']);
    }

    public function action(Request $request, JDirectory $directory)
    {
        $action   = $request->input('action');
        $selected = $request->input('selected');

        if (is_string($action) && !empty($selected)) {
            $action = 'action' . ucfirst($action);

            if (method_exists($directory, $action)) {
                if ($selected === 'all') {
                    $config = $directory->getConfig((int) $request->input('container_id'));

                    if ($config === null) {
                        return response()->json(['status' => 'failed'], 404);
                    }

                    $resources = (new Filters())
                        ->injectFilters(SiteContent::query(), array_keys($config['columns']))
                        ->where('parent', (int) $request->input('folder_id'));
                } elseif (is_array($selected)) {
                    $resources = SiteContent::query()->whereIn('id', array_map('intval', $selected));
                } else {
                    return response()->json(['status' => 'failed']);
                }

                call_user_func([$directory, $action], $resources);

                return response()->json(['status' => 'success']);
            }
        }

        return response()->json(['status' => 'failed']);
    }
}
