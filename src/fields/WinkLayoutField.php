<?php

declare(strict_types=1);

namespace wink\craftplugin\fields;

use Craft;
use craft\base\ElementInterface;
use craft\base\Field;
use wink\craftplugin\Plugin;
use yii\db\Schema;

/**
 * WinkLayoutField — a custom field type that lets editors pick a Wink
 * inventory layout from a dropdown populated via the Wink API.
 *
 * The stored value is the layout identifier string (e.g. "GRID", "CAROUSEL").
 */
class WinkLayoutField extends Field
{
    /**
     * @inheritdoc
     */
    public static function displayName(): string
    {
        return Craft::t('wink', 'Wink Layout');
    }

    /**
     * @inheritdoc
     */
    public static function icon(): string
    {
        return 'share-nodes';
    }

    /**
     * @inheritdoc
     */
    public function getContentColumnType(): array|string
    {
        return Schema::TYPE_STRING;
    }

    /**
     * @inheritdoc
     */
    public function normalizeValue(mixed $value, ?ElementInterface $element): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (string) $value;
    }

    /**
     * @inheritdoc
     */
    public function getInputHtml(mixed $value, ?ElementInterface $element): string
    {
        $layouts = $this->getLayoutOptions();

        return Craft::$app->getView()->renderTemplate(
            'wink/fields/wink-layout-field',
            [
                'field'   => $this,
                'value'   => $value,
                'layouts' => $layouts,
            ]
        );
    }

    /**
     * @inheritdoc
     */
    public function getElementValidationRules(): array
    {
        return [
            ['string'],
        ];
    }

    /**
     * Returns an array of options suitable for a `<select>` element.
     *
     * Falls back to an empty array when the API is unavailable so that
     * the CP does not break on configuration errors.
     *
     * @return array<int, array{value: string, label: string}>
     */
    private function getLayoutOptions(): array
    {
        try {
            $layouts = Plugin::getInstance()->getWink()->getLayouts();
        } catch (\RuntimeException $e) {
            Craft::error('WinkLayoutField: ' . $e->getMessage(), __METHOD__);
            return [];
        }

        $options = [
            ['value' => '', 'label' => Craft::t('wink', '— Select a layout —')],
        ];

        foreach ($layouts as $layout) {
            $options[] = [
                'value' => $layout['identifier'],
                'label' => $layout['name'] . ' (' . $layout['type'] . ')',
            ];
        }

        return $options;
    }
}
