# Lohoy ReCaptchaEnterprise

This module extends the Magento native ReCaptcha UI functionality to integrate Google ReCaptcha Enterprise instead of the default implementation. It leverages the [official Google Cloud PHP Client for reCAPTCHA Enterprise](https://cloud.google.com/php/docs/reference/cloud-recaptcha-enterprise/latest) under the hood.

## Requirements

* PHP >= 8.1
* Magento ReCaptchaEnterprise module

## Installation

1. Add the module to your project via Composer:
   ```bash
   composer require lohoy/magento-recaptcha-enterprise
   ```

2. Enable the module:
   ```bash
   bin/magento module:enable Lohoy_ReCaptchaEnterprise
   bin/magento setup:upgrade
   ```

## Configuration

To configure the module from the Magento Admin:

1. Navigate to **Stores > Configuration > Security > Google reCAPTCHA Storefront**.
2. Expand the **reCAPTCHA v3 Invisible** section.
3. Provide the credentials specific to your Google Cloud Enterprise project:
   * **Google Cloud Project ID**: Your Google Cloud project ID.
   * **Google Credentials Source**: How the Service Account credentials JSON file is provided:
     * **File path on server** (default): fill **Google Credentials JSON File Path** with the absolute path to the file (e.g., `/var/www/html/magento/credentials.json`).
     * **Encrypted JSON**: paste the content of the JSON file in **Google Credentials JSON**. It is stored encrypted in the database (with the Magento crypt key), so no file has to exist on the server. It is flagged as sensitive, so it is never exported by `bin/magento app:config:dump`, and it can be set from the CLI:
       ```bash
       bin/magento config:set recaptcha_frontend/type_recaptcha_v3/google_credentials_source json
       bin/magento config:sensitive:set recaptcha_frontend/type_recaptcha_v3/google_credentials_json "$(cat credentials.json)"
       ```

   Leave the path or JSON empty to use the `GOOGLE_APPLICATION_CREDENTIALS` environment variable or Application Default Credentials.

### Admin Panel

To protect admin forms (admin login, admin forgot password, ...) with reCAPTCHA Enterprise, fill the same settings in **Stores > Configuration > Security > Google reCAPTCHA Admin Panel > reCAPTCHA v3 Invisible** (default scope only). They are read when the request runs in the `adminhtml` area, and are independent from the Storefront settings. CLI paths use `recaptcha_backend` instead of `recaptcha_frontend`:
```bash
bin/magento config:set recaptcha_backend/type_recaptcha_v3/google_project_id my-gcp-project
```

> **Warning:** fill these settings before enabling reCAPTCHA v3 on admin forms (or before upgrading to this version): with an empty Project ID, validation always fails and admins can no longer log in. To recover:
> ```bash
> bin/magento security:recaptcha:disable-for-user-login
> bin/magento security:recaptcha:disable-for-user-forgot-password
> ```

![Magento Admin Configuration Screenshot](docs/config.png)
