<?php

declare(strict_types=1);

namespace RewardBox\Core;

use RuntimeException;

/**
 * Class View
 * Simple PHP view renderer with layout support and output escaping.
 */
class View
{
    /**
     * Render a view file within a specified layout.
     *
     * @param string $view Relative view name (e.g. 'health/index')
     * @param array $data Variables to pass to the view
     * @param string|null $layout Layout name in views/layouts/ or null for raw view
     * @return string Rendered HTML output
     */
    public static function render(string $view, array $data = [], ?string $layout = 'base'): string
    {
        $baseDir = __DIR__ . '/../../views/';
        $viewPath = $baseDir . ltrim($view, '/') . '.php';

        if (!file_exists($viewPath)) {
            throw new RuntimeException("View file not found: {$viewPath}");
        }

        // Extract variables into local view scope
        extract($data, EXTR_SKIP);

        // Capture view content
        ob_start();
        require $viewPath;
        $content = ob_get_clean();

        // If no layout is specified, return raw content
        if ($layout === null) {
            return $content;
        }

        $layoutPath = $baseDir . 'layouts/' . $layout . '.php';
        if (!file_exists($layoutPath)) {
            throw new RuntimeException("Layout file not found: {$layoutPath}");
        }

        // Capture full layout with $content injected
        ob_start();
        require $layoutPath;
        return (string)ob_get_clean();
    }
}
