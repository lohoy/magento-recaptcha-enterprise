<?php

declare(strict_types=1);

namespace Lohoy\ReCaptchaEnterprise\Model\Config;

use Lohoy\ReCaptchaEnterprise\Model\Config\Source\CredentialsSource;
use Magento\Framework\App\Area;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\State;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\ScopeInterface;

class EnterpriseConfig
{
    private const FIELD_PROJECT_ID         = 'google_project_id';
    private const FIELD_CREDENTIALS_SOURCE = 'google_credentials_source';
    private const FIELD_CREDENTIALS_FILE   = 'google_credentials_file';
    private const FIELD_CREDENTIALS_JSON   = 'google_credentials_json';
    private const FIELD_PUBLIC_KEY         = 'public_key';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly State $appState
    ) {}

    /**
     * Reads a type_recaptcha_v3 field from "Google reCAPTCHA Admin Panel" in the admin area,
     * from "Google reCAPTCHA Storefront" everywhere else.
     */
    private function getValue(string $field): string
    {
        try {
            $isAdmin = $this->appState->getAreaCode() === Area::AREA_ADMINHTML;
        } catch (LocalizedException) {
            $isAdmin = false;
        }

        return $isAdmin
            ? trim((string) $this->scopeConfig->getValue('recaptcha_backend/type_recaptcha_v3/' . $field))
            : trim((string) $this->scopeConfig->getValue(
                'recaptcha_frontend/type_recaptcha_v3/' . $field,
                ScopeInterface::SCOPE_WEBSITE
            ));
    }

    /**
     * Returns the Google Cloud Project ID.
     */
    public function getProjectId(): string
    {
        return $this->getValue(self::FIELD_PROJECT_ID);
    }

    /**
     * Returns the GCP credentials: decoded JSON array, or path to the JSON file.
     * Falls back to the GOOGLE_APPLICATION_CREDENTIALS env var if empty.
     *
     * @throws \JsonException if the stored JSON cannot be decoded
     */
    public function getCredentials(): array|string
    {
        $source = $this->getValue(self::FIELD_CREDENTIALS_SOURCE);

        if ($source === CredentialsSource::JSON) {
            // Already decrypted by ScopeConfig: the Encrypted backend_model is declared in config.xml
            $json = $this->getValue(self::FIELD_CREDENTIALS_JSON);
            if ($json !== '') {
                return json_decode($json, true, 512, JSON_THROW_ON_ERROR);
            }
        } else {
            $configValue = $this->getValue(self::FIELD_CREDENTIALS_FILE);
            if ($configValue !== '') {
                return $configValue;
            }
        }

        return (string) (getenv('GOOGLE_APPLICATION_CREDENTIALS') ?: '');
    }

    /**
     * Returns the reCAPTCHA Enterprise site key (public key).
     * Required by the Enterprise API to validate that the token was issued for this key.
     */
    public function getSiteKey(): string
    {
        return $this->getValue(self::FIELD_PUBLIC_KEY);
    }

    /**
     * Returns true if the module has the minimum required configuration.
     */
    public function isConfigured(): bool
    {
        return $this->getProjectId() !== '' && $this->getSiteKey() !== '';
    }
}
