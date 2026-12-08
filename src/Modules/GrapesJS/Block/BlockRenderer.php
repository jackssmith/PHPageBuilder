<?php

namespace PHPageBuilder\Modules\GrapesJS\Block;

use PHPageBuilder\Contracts\PageContract;
use PHPageBuilder\Contracts\ThemeContract;
use PHPageBuilder\Extensions;
use PHPageBuilder\ThemeBlock;

class BlockRenderer
{
    protected ThemeContract $theme;

    protected PageContract $page;

    protected bool $forPageBuilder;

    public function __construct(
        ThemeContract $theme,
        PageContract $page,
        bool $forPageBuilder = false
    ) {
        $this->theme = $theme;
        $this->page = $page;
        $this->forPageBuilder = $forPageBuilder;
    }

    /**
     * Render blocks without page builder editing functionality.
     */
    public function notEditable(): self
    {
        $this->forPageBuilder = false;

        return $this;
    }

    /**
     * Render editable blocks.
     */
    public function editable(): self
    {
        $this->forPageBuilder = true;

        return $this;
    }

    /**
     * Render a block using its slug.
     */
    public function renderWithSlug(
        string $blockSlug,
        ?array $blockData = null,
        $id = null
    ): string {
        $blockPath = Extensions::getBlock($blockSlug);

        $themeBlock = $blockPath
            ? new ThemeBlock($this->theme, $blockPath, true, $blockSlug)
            : new ThemeBlock($this->theme, $blockSlug);

        return $this->render($themeBlock, $blockData, $id);
    }

    /**
     * Render a theme block.
     */
    public function render(
        ThemeBlock $themeBlock,
        ?array $blockData = null,
        $id = null
    ): string {
        $blockData = $blockData ?? [];

        $html = $themeBlock->isHtmlBlock()
            ? $this->renderHtmlBlock($themeBlock, $blockData)
            : $this->renderDynamicBlock($themeBlock, $blockData);

        $wrapperElement = $themeBlock->getWrapperElement();

        if ($this->forPageBuilder) {
            return $this->wrapForPageBuilder(
                $themeBlock,
                $html,
                $id ?? $themeBlock->getSlug(),
                $wrapperElement
            );
        }

        if (
            ! $themeBlock->isHtmlBlock()
            && isset($blockData['settings']['attributes']['style-identifier'])
        ) {
            return $this->wrapWithStyleIdentifier(
                $themeBlock,
                $html,
                $blockData['settings']['attributes']['style-identifier'],
                $wrapperElement
            );
        }

        return $html . $this->renderScript($themeBlock);
    }

    /**
     * Wrap a block for the page builder.
     */
    protected function wrapForPageBuilder(
        ThemeBlock $themeBlock,
        string $html,
        $id,
        string $wrapperElement
    ): string {
        $attributes = sprintf(
            'block-slug="%s" block-id="%s" wrapper="%s" is-html="%s"',
            phpb_e($themeBlock->getSlug()),
            phpb_e((string) $id),
            phpb_e($wrapperElement),
            $themeBlock->isHtmlBlock() ? 'true' : 'false'
        );

        return sprintf(
            '<phpb-block %s>%s%s</phpb-block>',
            $attributes,
            $html,
            $this->renderBuilderScript($themeBlock)
        );
    }

    /**
     * Wrap a dynamic block with its style identifier.
     */
    protected function wrapWithStyleIdentifier(
        ThemeBlock $themeBlock,
        string $html,
        string $styleIdentifier,
        string $wrapperElement
    ): string {
        return sprintf(
            '<%1$s class="%2$s">%3$s%4$s</%1$s>',
            $wrapperElement,
            phpb_e($styleIdentifier),
            $html,
            $this->renderScript($themeBlock)
        );
    }

    /**
     * Render the page builder script.
     */
    public function renderBuilderScript(ThemeBlock $themeBlock): string
    {
        $scriptFile = $themeBlock->getBuilderScriptFile();

        if (! $scriptFile) {
            return $this->renderScript($themeBlock, true);
        }

        $script = $this->loadScriptFile($scriptFile);

        return '<script>' . $this->removeWrappedScriptTags($script) . '</script>';
    }

    /**
     * Render the frontend script.
     */
    public function renderScript(
        ThemeBlock $themeBlock,
        bool $forPageBuilder = false
    ): string {
        $scriptFile = $themeBlock->getScriptFile();

        if (! $scriptFile) {
            return '';
        }

        $script = $this->removeWrappedScriptTags(
            $this->loadScriptFile($scriptFile)
        );

        if ($forPageBuilder) {
            return '<script>' . $script . '</script>';
        }

        return $this->wrapScriptWithScopeAndContextData($script);
    }

    /**
     * Load a PHP or JavaScript script file.
     */
    protected function loadScriptFile(string $filePath): string
    {
        if (strtolower(pathinfo($filePath, PATHINFO_EXTENSION)) !== 'php') {
            $content = file_get_contents($filePath);

            return $content === false ? '' : $content;
        }

        return $this->captureOutput(function () use ($filePath) {
            require $filePath;
        });
    }

    /**
     * Remove script tags surrounding JavaScript.
     */
    protected function removeWrappedScriptTags(string $script): string
    {
        return preg_replace(
            '~</?script(?:\s[^>]*)?>~i',
            '',
            $script
        ) ?? $script;
    }

    /**
     * Wrap frontend JavaScript with block context.
     */
    protected function wrapScriptWithScopeAndContextData(
        string $script
    ): string {
        $scriptId = 'phpb-script-' . bin2hex(random_bytes(16));

        return sprintf(
            '<script type="text/javascript" class="%1$s">
                (function() {
                    const scriptElement = document.currentScript;
                    if (!scriptElement) return;

                    scriptElement.addEventListener("run-script", function() {
                        const inPageBuilder = false;
                        const block = scriptElement.previousElementSibling;
                        if (!block) return;

                        const blockSelector = "." + block.className;

                        %2$s
                    });
                })();
            </script>',
            $scriptId,
            $script
        );
    }

    /**
     * Render an HTML theme block.
     */
    protected function renderHtmlBlock(
        ThemeBlock $themeBlock,
        array $blockData
    ): string {
        if ($themeBlock->getControllerFile()) {
            require_once $themeBlock->getControllerFile();

            $controllerClass = $themeBlock->getControllerClass();
            $controller = new $controllerClass();

            $model = new BaseModel(
                $themeBlock,
                $blockData,
                $this->page,
                $this->forPageBuilder
            );

            $controller->init(
                $model,
                $this->page,
                $this->forPageBuilder
            );

            $controller->handleRequest();
        }

        if (isset($blockData['html'])) {
            return $blockData['html'];
        }

        return $this->loadViewFile($themeBlock->getViewFile());
    }

    /**
     * Render a dynamic theme block.
     */
    protected function renderDynamicBlock(
        ThemeBlock $themeBlock,
        array $blockData
    ): string {
        $model = new BaseModel(
            $themeBlock,
            $blockData,
            $this->page,
            $this->forPageBuilder
        );

        if ($themeBlock->getModelFile()) {
            require_once $themeBlock->getModelFile();

            $modelClass = $themeBlock->getModelClass();

            $model = new $modelClass(
                $themeBlock,
                $blockData,
                $this->page,
                $this->forPageBuilder
            );

            if ($model->doNotRender()) {
                return '';
            }
        }

        $controller = new BaseController();

        if ($themeBlock->getControllerFile()) {
            require_once $themeBlock->getControllerFile();

            $controllerClass = $themeBlock->getControllerClass();
            $controller = new $controllerClass();
        }

        $controller->init(
            $model,
            $this->page,
            $this->forPageBuilder
        );

        $controller->handleRequest();

        // Variables exposed to the block view.
        $renderer = $this;
        $page = $this->page;
        $block = $model;

        $hasSkeleton = $model->hasSkeleton();
        $hasDynamicSkeleton = $model->hasDynamicSkeleton();

        unset($controller, $model, $blockData);

        $html = $this->loadViewFile($themeBlock->getViewFile());

        if (! $hasSkeleton) {
            return $html;
        }

        $className = 'skeleton-' . $themeBlock->getSlug() . ' skeleton-data';

        if (
            phpb_is_skeleton_data_request()
            || $hasDynamicSkeleton
        ) {
            return sprintf(
                '<span class="%s">%s</span>',
                phpb_e($className),
                $html
            );
        }

        return sprintf(
            '<span class="%s"></span>',
            phpb_e($className)
        );
    }

    /**
     * Load a PHP view file and capture its output.
     */
    protected function loadViewFile(string $filePath): string
    {
        return $this->captureOutput(function () use ($filePath) {
            require $filePath;
        });
    }

    /**
     * Capture PHP output safely.
     */
    protected function captureOutput(callable $callback): string
    {
        ob_start();

        try {
            $callback();

            return ob_get_contents() ?: '';
        } finally {
            ob_end_clean();
        }
    }
}
