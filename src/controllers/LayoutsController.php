<?php

declare(strict_types=1);

namespace wink\craftplugin\controllers;

use Craft;
use craft\web\Controller;
use wink\craftplugin\Plugin;
use yii\web\Response;

/**
 * Layouts controller — provides JSON and HTML endpoints for layout data.
 *
 * The JSON endpoint is used by the WinkLayoutField to populate its
 * select dropdown via an XHR when the field editor loads.
 */
class LayoutsController extends Controller
{
    /**
     * @inheritdoc
     */
    protected array|bool|int $allowAnonymous = false;

    /**
     * Renders the layouts index page in the CP (informational only).
     */
    public function actionIndex(): Response
    {
        try {
            $layouts = Plugin::getInstance()->getWink()->getLayouts();
            $error = null;
        } catch (\RuntimeException $e) {
            $layouts = [];
            $error = $e->getMessage();
            Craft::error($e->getMessage(), __METHOD__);
        }

        return $this->renderTemplate('wink/_cp/layouts', [
            'layouts' => $layouts,
            'error'   => $error,
        ]);
    }

    /**
     * Returns available layouts as a JSON array.
     *
     * Used by the field input template to populate the dropdown.
     *
     * GET /actions/wink/layouts/list
     *
     * @return Response JSON array of {identifier, name, type} objects.
     */
    public function actionList(): Response
    {
        $this->requireAcceptsJson();

        try {
            $layouts = Plugin::getInstance()->getWink()->getLayouts();
        } catch (\RuntimeException $e) {
            Craft::error($e->getMessage(), __METHOD__);

            return $this->asJson([
                'success' => false,
                'error'   => Craft::t('wink', 'Could not load layouts: {message}', [
                    'message' => $e->getMessage(),
                ]),
                'data'    => [],
            ]);
        }

        return $this->asJson([
            'success' => true,
            'data'    => $layouts,
        ]);
    }

    /**
     * Flushes the layouts cache and returns a redirect.
     *
     * POST /actions/wink/layouts/refresh
     */
    public function actionRefresh(): Response
    {
        $this->requirePostRequest();
        $this->requireCpRequest();

        Plugin::getInstance()->getWink()->invalidateCache();

        Craft::$app->getSession()->setNotice(Craft::t('wink', 'Layout cache cleared.'));

        return $this->redirectToPostedUrl();
    }
}
