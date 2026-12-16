<?php

/**
 * Šablony e-mailů bez zastaralé přeložené verze (R202). Laravel překládá Markdown šablonu dvakrát
 * — pro HTML a pro textovou část — do dvou souborů, ale změnu šablony kontroluje v jednom procesu
 * jen jednou (CompilerEngine::$compiledOrNotExpired je podle šablony, ne podle přeloženého
 * souboru). Po nasazení změněné šablony se proto HTML přeložilo znovu a textová část zůstala ze
 * staré verze: chybějící proměnná by shodila odesílání všech souhrnů. Na hostingu se `view:clear`
 * nespustí, takže se kontrola před každou částí zopakuje.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

namespace App\Support;

use Illuminate\Mail\Markdown;
use Illuminate\Support\HtmlString;
use Illuminate\View\Engines\CompilerEngine;

final class MailMarkdown extends Markdown
{
    /**
     * HTML část e-mailu.
     *
     * @param  string  $view
     * @param  array<string, mixed>  $data
     * @param  mixed  $inliner
     */
    public function render($view, array $data = [], $inliner = null): HtmlString
    {
        $this->recheckTemplates();

        return parent::render($view, $data, $inliner);
    }

    /**
     * Textová část e-mailu.
     *
     * @param  string  $view
     * @param  array<string, mixed>  $data
     */
    public function renderText($view, array $data = []): HtmlString
    {
        $this->recheckTemplates();

        return parent::renderText($view, $data);
    }

    /**
     * Zapomene, které šablony už jsou v tomhle procesu zkontrolované.
     */
    private function recheckTemplates(): void
    {
        $engine = $this->view->getEngineResolver()->resolve('blade');
        if ($engine instanceof CompilerEngine) {
            $engine->forgetCompiledOrNotExpired();
        }
    }
}
