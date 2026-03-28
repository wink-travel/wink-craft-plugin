<?php

declare(strict_types=1);

namespace wink\craftplugin;

use Craft;
use craft\base\Plugin as BasePlugin;
use craft\events\RegisterComponentTypesEvent;
use craft\events\RegisterUrlRulesEvent;
use craft\services\Fields;
use craft\web\UrlManager;
use craft\web\View;
use wink\craftplugin\fields\WinkLayoutField;
use wink\craftplugin\models\Settings;
use wink\craftplugin\services\WinkService;
use wink\craftplugin\twigextensions\WinkTwigExtension;
use yii\base\Event;

/**
 * Wink Travel plugin for Craft CMS 5.
 *
 * Integrates Wink Travel web components (elements.wink.travel) into Craft CMS sites.
 */
class Plugin extends BasePlugin
{
    public string $schemaVersion = '1.0.0';

    public bool $hasCpSettings = true;

    public bool $hasCpSection = false;

    /**
     * @inheritdoc
     */
    public static function config(): array
    {
        return [
            'components' => [
                'wink' => WinkService::class,
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    public function init(): void
    {
        parent::init();

        // Register Twig extension for both CP and front-end
        Craft::$app->getView()->registerTwigExtension(new WinkTwigExtension());

        // Register custom field type
        Event::on(
            Fields::class,
            Fields::EVENT_REGISTER_FIELD_TYPES,
            function (RegisterComponentTypesEvent $event): void {
                $event->types[] = WinkLayoutField::class;
            }
        );

        // Register CP URL rules
        Event::on(
            UrlManager::class,
            UrlManager::EVENT_REGISTER_CP_URL_RULES,
            function (RegisterUrlRulesEvent $event): void {
                $event->rules['wink'] = 'wink/settings/index';
                $event->rules['wink/layouts'] = 'wink/layouts/index';
            }
        );

        // Inject CDN assets on front-end requests only
        if (!Craft::$app->getRequest()->getIsCpRequest()) {
            $this->registerFrontEndAssets();
        }

        Craft::info(self::class . ' plugin loaded', __METHOD__);
    }

    /**
     * Returns the WinkService component.
     */
    public function getWink(): WinkService
    {
        /** @var WinkService $wink */
        $wink = $this->get('wink');
        return $wink;
    }

    /**
     * @inheritdoc
     */
    protected function createSettingsModel(): ?Settings
    {
        return new Settings();
    }

    /**
     * @inheritdoc
     */
    protected function settingsHtml(): ?string
    {
        return Craft::$app->getView()->renderTemplate(
            'wink/settings',
            ['settings' => $this->getSettings()],
            View::TEMPLATE_MODE_CP
        );
    }

    /**
     * Registers CDN assets (JS + CSS) on front-end page loads.
     */
    private function registerFrontEndAssets(): void
    {
        /** @var Settings $settings */
        $settings = $this->getSettings();

        if (empty($settings->clientId)) {
            return;
        }

        $cdnBase = $settings->getCdnBaseUrl();

        Event::on(
            View::class,
            View::EVENT_END_BODY,
            function () use ($cdnBase): void {
                $view = Craft::$app->getView();
                $view->registerCssFile($cdnBase . '/styles.css');
                $view->registerJsFile(
                    $cdnBase . '/elements.js',
                    ['type' => 'module']
                );
            }
        );
    }
}
