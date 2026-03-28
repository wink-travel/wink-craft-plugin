<?php

declare(strict_types=1);

namespace wink\craftplugin\models;

use craft\base\Model;

/**
 * Wink plugin settings model.
 *
 * Stores Client ID, Client Secret, and the target environment
 * (production or staging).
 */
class Settings extends Model
{
    public const ENVIRONMENT_PRODUCTION = 'production';
    public const ENVIRONMENT_STAGING = 'staging';

    /** OAuth2 Client ID issued by Wink IAM. */
    public string $clientId = '';

    /** OAuth2 Client Secret issued by Wink IAM. */
    public string $clientSecret = '';

    /**
     * Target environment: "production" or "staging".
     *
     * @phpstan-var self::ENVIRONMENT_*
     */
    public string $environment = self::ENVIRONMENT_PRODUCTION;

    /**
     * @inheritdoc
     */
    public function rules(): array
    {
        return [
            [['clientId', 'clientSecret', 'environment'], 'required'],
            [['clientId', 'clientSecret'], 'string'],
            ['environment', 'in', 'range' => [self::ENVIRONMENT_PRODUCTION, self::ENVIRONMENT_STAGING]],
        ];
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels(): array
    {
        return [
            'clientId'     => 'Client ID',
            'clientSecret' => 'Client Secret',
            'environment'  => 'Environment',
        ];
    }

    /**
     * Returns the CDN base URL for the configured environment.
     */
    public function getCdnBaseUrl(): string
    {
        return match ($this->environment) {
            self::ENVIRONMENT_STAGING => 'https://staging-elements.wink.travel',
            default                   => 'https://elements.wink.travel',
        };
    }

    /**
     * Returns the IAM (OAuth2 token endpoint) base URL.
     */
    public function getIamBaseUrl(): string
    {
        return match ($this->environment) {
            self::ENVIRONMENT_STAGING => 'https://staging-iam.wink.travel',
            default                   => 'https://iam.wink.travel',
        };
    }

    /**
     * Returns the API base URL.
     */
    public function getApiBaseUrl(): string
    {
        return match ($this->environment) {
            self::ENVIRONMENT_STAGING => 'https://staging-api.wink.travel',
            default                   => 'https://api.wink.travel',
        };
    }
}
