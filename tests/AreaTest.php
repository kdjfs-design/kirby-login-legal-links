<?php

namespace Tests;

use Kdjfs\LoginLegalLinks\KirbyVersion;
use Kdjfs\LoginLegalLinks\LoginViewController;
use Kirby\Cms\App;

// Exists on Kirby 6 only; the alias keeps the file loadable on Kirby 5
use Kirby\Panel\Controller\View\LoginViewController as CoreLoginViewController;

class AreaTest extends PluginTestCase
{
    /**
     * Returns the login view as the core builds it: component and props.
     *
     * @param \Kirby\Cms\App $kirby Kirby instance
     * @return array{component: string, props: array} Core view
     */
    protected function coreView(App $kirby): array
    {
        if (KirbyVersion::isSixOrNewer() === true) {
            return (new CoreLoginViewController('method'))->load()->render();
        }

        return $kirby->core()->area('login')['views']['login']['action']();
    }

    /**
     * Returns the login view with the plugin's extension applied.
     *
     * @param \Kirby\Cms\App $kirby Kirby instance
     * @return array{component: string, props: array} Extended view
     */
    protected function pluginView(App $kirby): array
    {
        if (KirbyVersion::isSixOrNewer() === true) {
            return (new LoginViewController('method'))->load()->render();
        }

        $area = $kirby->plugin('kdjfs/login-legal-links')->extends()['areas']['login'];

        return $area($kirby)['views']['login']['action']();
    }

    /**
     * Removes the random `key` Kirby 6 gives every rendered component, at any
     * depth. It differs on each render and would make equal views unequal.
     *
     * @param array $view Rendered view or part of it
     * @return array The same data without any `key` entry of a component
     */
    protected function withoutKeys(array $view): array
    {
        unset($view['key']);

        return array_map(
            fn ($value) => is_array($value) ? $this->withoutKeys($value) : $value,
            $view
        );
    }

    /**
     * Early warning for Kirby updates: the extension relies on the core login
     * view carrying component and props. If this fails after an update, read
     * kirby/config/areas/login.php again before anything else.
     *
     * @return void
     */
    public function testCoreLoginViewStillHasTheExpectedShape(): void
    {
        $view = $this->coreView($this->kirby());

        $this->assertSame('k-login-view', $view['component']);
        $this->assertIsArray($view['props']);
        $this->assertArrayHasKey('methods', $view['props']);
    }

    /**
     * On Kirby 6 the extension replaces the action of the `login.view` route;
     * if Kirby renames the route, the links would silently disappear.
     *
     * @return void
     */
    public function testAreaReplacesTheRouteKirbyActuallyServes(): void
    {
        $kirby = $this->kirby();
        $area  = $kirby->plugin('kdjfs/login-legal-links')->extends()['areas']['login']($kirby);

        if (KirbyVersion::isSixOrNewer() === true) {
            $this->assertArrayHasKey('login.view', $kirby->core()->area('login')['views']);
            $this->assertSame(LoginViewController::class, $area['views']['login.view']['action']);
        } else {
            $this->assertArrayHasKey('login', $kirby->core()->area('login')['views']);
            $this->assertArrayHasKey('login', $area['views']);
        }
    }

    public function testWrapperKeepsAllOriginalPropsAndAddsItsOwn(): void
    {
        $kirby = $this->kirby([
            'options' => ['kdjfs.login-legal-links' => [
                'links'  => [['label' => 'Impressum', 'link' => 'impressum']],
                'newTab' => true,
            ]],
        ]);

        $original = $this->coreView($kirby);
        $wrapped  = $this->pluginView($kirby);

        $this->assertSame($original['component'], $wrapped['component']);

        foreach ($original['props'] as $key => $value) {
            $this->assertEquals(
                is_array($value) ? $this->withoutKeys($value) : $value,
                is_array($wrapped['props'][$key]) ? $this->withoutKeys($wrapped['props'][$key]) : $wrapped['props'][$key],
                'Prop ' . $key . ' changed'
            );
        }

        $this->assertSame([['label' => 'Impressum', 'url' => 'https://example.com/impressum']], $wrapped['props']['legalLinks']);
        $this->assertTrue($wrapped['props']['legalLinksNewTab']);
    }

    public function testWarningsOnlyReachThePanelInDebugMode(): void
    {
        $quiet = $this->pluginView($this->kirby());
        $debug = $this->pluginView($this->kirby(['options' => ['debug' => true]]));

        $this->assertSame([], $quiet['props']['legalLinksWarnings']);
        $this->assertNotEmpty($debug['props']['legalLinksWarnings']);
    }

    public function testWarningsUseThePanelLanguage(): void
    {
        $view = $this->pluginView($this->kirby(['options' => ['debug' => true, 'panel' => ['language' => 'de']]]));

        $this->assertSame(
            ['Keine Rechtslinks gesetzt, weder in der Konfiguration noch im Panel.'],
            $view['props']['legalLinksWarnings']
        );
    }

    /**
     * The login must never break because of this plugin. Malformed YAML in
     * the site field makes the resolution throw when it is read; the view
     * has to come back exactly as the core built it.
     *
     * A resolver that throws directly on `$kirby->site()->blueprint()`
     * cannot be used here: Kirby resolves every core area, including `site`,
     * as soon as any single area is requested (Cms/Loader.php, areas()), so
     * the exception would already surface while building $original instead
     * of inside the plugin's try block. The `yaml.handler` option switches
     * the parser used for `Field::yaml()` to Symfony's, which throws a
     * `ParseException` on invalid YAML – Spyc, the default, repairs almost
     * anything silently.
     *
     * @return void
     */
    public function testBrokenResolutionLeavesTheViewUntouched(): void
    {
        $kirby = $this->kirby([
            'options' => ['yaml.handler' => 'symfony'],
            'blueprints' => ['site' => [
                'fields' => ['legal' => ['type' => 'login-legal-links']],
            ]],
            'site' => [
                'content' => ['legal' => "a: [1, 2\nb: unterminated \"quote"],
            ],
        ]);

        $this->assertEquals(
            $this->withoutKeys($this->coreView($kirby)),
            $this->withoutKeys($this->pluginView($kirby))
        );
    }
}
