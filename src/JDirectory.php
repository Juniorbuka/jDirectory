<?php

namespace Jevo\JDirectory;

use DocumentManager;
use EvolutionCMS\Models\{SiteContent, SiteTmplvar};
use Jevo\JDirectory\Filters;
use Illuminate\Support\Facades\View;

class JDirectory
{
    private $configs;

    /** @var array<string, string> */
    private static array $iconCache = [];

    /**
     * Повертає HTML SVG-іконки Tabler або fallback на FontAwesome, якщо пакет не встановлено.
     */
    public static function icon(string $tablerName, string $faClass, bool $singleQuotes = false): string
    {
        $cacheKey = $tablerName . '|' . $faClass . '|' . ($singleQuotes ? '1' : '0');

        if (isset(self::$iconCache[$cacheKey])) {
            return self::$iconCache[$cacheKey];
        }

        $html = null;

        if (function_exists('svg')) {
            try {
                $html = svg('tabler-' . $tablerName)->toHtml();
            } catch (\Throwable $e) {
                // Якщо набір іконок tabler недоступний, повертаємо іконку FontAwesome.
            }
        }

        if ($html === null || $html === '') {
            $html = '<i class="fa ' . e($faClass) . '"></i>';
        }

        if ($singleQuotes) {
            $html = str_replace('"', "'", $html);
        }

        return self::$iconCache[$cacheKey] = $html;
    }

    public function getConfigs()
    {
        if ($this->configs !== null) {
            return $this->configs;
        }

        $configs = [];

        foreach (glob(EVO_CORE_PATH . 'custom/directory/*.php') as $entry) {
            $config = include($entry);

            if (is_array($config) && isset($config['ids'])) {
                foreach ($config['ids'] as $id) {
                    $configs[$id] = $config;
                }
            }
        }

        return $this->configs = $configs;
    }

    public function getConfig($id)
    {
        $configs = $this->getConfigs();

        if (isset($configs[$id])) {
            $config = $configs[$id];
            $default = $this->getDefaultConfig();
            $config['columns'] = array_merge($default['columns'], $config['columns'] ?? []);
            $config['tree_config'] = array_merge($default['tree_config'], $config['tree_config'] ?? []);
            $config = array_merge($default, $config);
            $defaultLang = __('directory::messages');
            $config['lang'] = array_merge(
                is_array($defaultLang) ? $defaultLang : [],
                $config['lang'] ?? []
            );

            $sort = 0;
            $config['columns'] = array_map(function($column) use (&$sort) {
                if (!isset($column['order'])) {
                    $column['order'] = $sort++;
                }
                return $column;
            }, $config['columns']);

            uasort($config['columns'], function($a, $b) {
                if (!isset($a['sort']) || !isset($b['sort'])) {
                    return 0;
                }

                return $a['sort'] - $b['sort'];
            });

            $config['id'] = $id;

            return $config;
        }

        return null;
    }

    /**
     * Повертає пагінований список дочірніх ресурсів з відфільтрованими та обробленими TV.
     *
     * @return \Illuminate\Pagination\LengthAwarePaginator
     */
    public function getResources(SiteContent $parent, array $config, $limit = 25)
    {
        $names = array_keys($config['columns']);
        $tvs = $this->getTmplvarsValues($names);

        $items = $parent->children()
            ->withTVs($names)
            ->when(isset($config['query']), function ($query) use ($config) {
                return call_user_func($config['query'], $query);
            });

        $items = (new Filters())->injectFilters($items, array_keys($config['columns']));

        $items = $items
            ->orderBy('isfolder', 'desc')
            ->orderBy('menuindex')
            ->paginate($limit)
            ->appends(request()->only('filter'))
            ->through(function($item) use ($config, $tvs) {
                if (isset($config['prepare'])) {
                    $item = call_user_func($config['prepare'], $item, $config);
                }

                if (!($item instanceof SiteContent)) {
                    return false;
                }

                foreach ($tvs as $name => $options) {
                    if (isset($item->{$name}) && is_scalar($item->{$name})) {
                        $result = [];
                        $values = array_map('trim', explode('||', $item->{$name}));

                        foreach ($values as $value) {
                            if (isset($options['values'][$value])) {
                                $value = $options['values'][$value];
                            }

                            $result[] = $value;
                        }

                        $item->{$name} = implode(', ', $result);
                    }
                }

                return $item;
            });

        return $items;
    }

    public function actionPublish($resources)
    {
        $resources->update(['published' => 1]);
    }

    public function actionUnpublish($resources)
    {
        $resources->update(['published' => 0]);
    }

    public function actionDelete($resources)
    {
        $resources->update(['deleted' => 1]);
    }

    public function actionRestore($resources)
    {
        $resources->withTrashed()->update(['deleted' => 0]);
    }

    public function actionDuplicate($resources)
    {
        $resources->each(function($resource) {
            DocumentManager::duplicate([
                'id' => $resource->id,
            ]);
        });
    }

    public function getCrumbs(SiteContent $folder, SiteContent $container)
    {
        if ((int) $container->id === (int) $folder->id) {
            return [];
        }

        $parents = [];

        foreach (evo()->getParentIds($folder->id) as $id) {
            $parents[] = (int) $id;

            if ((int) $id === (int) $container->id) {
                break;
            }
        }

        $parents = array_values(array_filter(array_reverse($parents)));

        // Захист від порожнього WHERE IN / FIND_IN_SET, якщо батьків не знайдено.
        if ($parents === []) {
            return collect([$folder]);
        }

        $result = SiteContent::query()
            ->whereIn('id', $parents)
            ->orderByRaw("FIND_IN_SET(id, '" . implode(',', $parents) . "')")
            ->get();

        return $result->push($folder);
    }

    private function getTmplvarsValues(array $names = [])
    {
        if ($names === []) {
            return [];
        }

        $result = [];
        $rows = SiteTmplvar::whereIn('name', $names)->get()->keyBy('name');

        foreach ($names as $name) {
            $row = $rows->get($name);

            if (!empty($row->elements)) {
                $values   = [];
                $elements = ParseIntputOptions(ProcessTVCommand($row->elements, '', '', 'tvform', $tv = []));

                if (!empty($elements)) {
                    foreach ($elements as $element) {
                        // Безпечний розбір елементів TV без "==" (щоб не передавати null у strlen у PHP 8.5).
                        if (is_array($element)) {
                            $val = (string) ($element[0] ?? '');
                            $key = (string) ($element[1] ?? $val);
                        } else {
                            $parts = explode('==', (string) $element, 2);
                            $val = $parts[0];
                            $key = $parts[1] ?? $val;
                        }

                        if ($val === '') {
                            $val = $key;
                        }

                        if ($key === '') {
                            $key = $val;
                        }

                        $values[$key] = $val;
                    }
                }

                if (!empty($values)) {
                    $result[$name] = [
                        'values' => $values,
                    ];

                    if (in_array($row->type, ['checkbox', 'listbox-multiple'], true)) {
                        $result[$name]['multiple'] = true;
                    }
                }
            }
        }

        return $result;
    }

    public function registerTreeScript()
    {
        return View::make('directory::treescript')->toHtml();
    }

    private function getDefaultConfig()
    {
        return [
            'show_actions' => true,

            'actions' => [
                'publish',
                'unpublish',
                'delete',
                'restore',
                'duplicate',
            ],

            'tree_config' => [
                'icon'              => self::icon('list-details', 'fa-list-alt', true),
                'icon_folder_open'  => self::icon('list-details', 'fa-list-alt', true),
                'icon_folder_close' => self::icon('list-details', 'fa-list-alt', true),
            ],

            'columns' => [
                'pagetitle' => [
                    'caption' => __('directory::messages.pagetitle'),
                    'sort' => 0,
                    'renderer' => function($value, $row, $config) {
                        if ($row->isfolder) {
                            return '
                                ' . self::icon('folder', 'fa-folder') . '
                                <a href="' . route('directory::show', ['container' => $config['id'], 'folder' => $row->id]) . '">' . e($row->pagetitle) . '</a>
                            ';
                        } else {
                            return '
                                ' . self::icon('file', 'fa-file-o') . '
                                <a href="index.php?a=27&id=' . $row->id . '" title="' . e($config['lang']['edit_document'] ?? '') . '" target="main">' . e($row->pagetitle) . '</a>
                            ';
                        }
                    }
                ],
            ],

            'limits' => [
                10, 25, 50, 100
            ],

            'default_limit' => 25,
        ];
    }
}
