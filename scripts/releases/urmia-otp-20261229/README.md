# Urmia City SMS verification

Only the private SMS-only API uses urmia_city_login. Map it to urmia_city_otp with the IPPanel code variable. Preserve the existing generic otp variable and the service deletion event. An unsupported sender fails closed. Never resend automatically on uncertain delivery.

Test with UrmiaOtpPatternTest, ServiceDeleteOtpTemplateTest, SmsTemplateRegistryTest and node --test relay/n8n/urmia-city-otp.test.cjs. Run the latter with BALE_RELAY_CODE_PATH against the production candidate too. No live SMS is required.

Publish only the extra template row in the active Verify & Map Template node, check that every other parameter and connection is unchanged and pin the new active version. Production contains independent relay changes. Never replace the node with the repository copy. Install the two PHP classes via the shared operator, retain the international verification overlay and activate the FPM pools. Verify the driver and public login pages. Roll back the PHP attempt and activate with --phase before prior to reverting the relay change. Preserve unrelated concurrent edits.
