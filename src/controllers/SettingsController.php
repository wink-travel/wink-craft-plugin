<?php

declare(strict_types=1);

namespace wink\craftplugin\controllers;

use Craft;
use craft\web\Controller;
use wink\craftplugin\Plugin;
use yii\web\Response;

/**
 * Settings controller for the Wink CP settings page.
 *
 * Accessible at `/admin/settings/plugins/wink` (via the native plugin settings
 * route) and at `/admin/wink` (registered in Plugin::init()).
 */
class SettingsController extends Controller
{
    /**
     * @inheritdoc
     */
    protected array|bool|int $allowAnonymous = false;

    /**
     * Renders the main settings page.
     */
    public function actionIndex(): Response
    {
        $plugin = Plugin::getInstance();

        return $this->renderTemplate('wink/_cp/index', [
            'plugin'   => $plugin,
            'settings' => $plugin->getSettings(),
        ]);
    }

    /**
     * Saves the plugin settings from the submitted CP form.
     */
    public function actionSave(): ?Response
    {
        $this->requirePostRequest();
        $this->requireCpRequest();

        $plugin = Plugin::getInstance();
        $settings = $plugin->getSettings();

        $postedSettings = Craft::$app->getRequest()->getBodyParam('settings', []);

        // Build a new settings model from the posted data (immutable-style update)
        $newSettings = [
            'clientId'     => (string) ($postedSettings['clientId'] ?? ''),
            'clientSecret' => (string) ($postedSettings['clientSecret'] ?? ''),
            'environment'  => (string) ($postedSettings['environment'] ?? $settings->environment),
        ];

        // Preserve the existing secret when the placeholder was submitted
        if ($newSettings['clientSecret'] === '' || $newSettings['clientSecret'] === '••••••••') {
            $newSettings['clientSecret'] = $settings->clientSecret;
        }

        if (!Craft::$app->getPlugins()->savePluginSettings($plugin, $newSettings)) {
            Craft::$app->getSession()->setError(Craft::t('wink', 'Couldn\'t save Wink settings.'));

            Craft::$app->getUrlManager()->setRouteParams([
                'settings' => $plugin->getSettings(),
            ]);

            return null;
        }

        // Flush cached tokens so they are re-fetched with the new credentials
        $plugin->getWink()->invalidateCache();

        Craft::$app->getSession()->setNotice(Craft::t('wink', 'Wink settings saved.'));

        return $this->redirectToPostedUrl();
    }
}
