<?php

namespace Kdjfs\LoginLegalLinks;

use Kirby\Panel\Controller\View\LoginViewController as CoreLoginViewController;
use Kirby\Panel\Ui\View;

/**
 * Login view of Kirby 6 with the legal links added.
 *
 * Kirby 6 builds the login view in a controller and routes it as `login.view`.
 * Extending the controller keeps everything it does – state, methods,
 * challenges – and the plugin only adds its props to the finished view.
 */
final class LoginViewController extends CoreLoginViewController
{
    /**
     * Returns the core login view with the legal links as additional props.
     *
     * @return \Kirby\Panel\Ui\View Login view
     */
    public function load(): View
    {
        $view = parent::load();

        $view->attrs = [...$view->attrs, ...LoginView::props($this->kirby)];

        return $view;
    }
}
