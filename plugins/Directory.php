<?php

Event::listen('evolution.OnManagerNodePrerender', function($params) {
    $configs = evo()->directory->getConfigs();
    $docId = $params['ph']['id'] ?? null;

    if ($docId !== null && isset($configs[$docId])) {
        $config = evo()->directory->getConfig($docId);

        if ($config !== null) {
            // Передаємо масив параметрів у route(), щоб уникнути count(int) у Laravel-хелпері Evo.
            $params['ph'] = array_merge(
                $params['ph'],
                $config['tree_config'],
                [
                    'tree_page_click' => route('directory::show', ['container' => $docId]) . '?id=' . $docId,
                    'showChildren'    => '0',
                ]
            );
        }
    }

    return serialize($params['ph']);
});

Event::listen('evolution.OnManagerTreePrerender', function($params) {
    return evo()->directory->registerTreeScript();
});
