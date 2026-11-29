# Changelog

## [Unreleased] — from 233cb88 to fe2addb (2026-11-29)

### Added
- Second hand products have a new private "Notes" field for internal remarks. It is not shown to the public.
- A separate, optional secret (`SS_SECOND_HAND_SECRET_CODE_WRITE`) can be set for write actions (archive / remove from sale). If it is not set, the normal secret is used.
- The secret can now be set with the `SS_SECOND_HAND_SECRET_CODE` environment variable. The old `secret_codes` config still works as a fallback.
- Failed secret-code attempts are rate limited. After 20 failures from one IP address within 10 minutes, requests get a 429 response.
- New extension hook `updateSecondHandCMSFieldsAfterBuild` lets projects adjust the CMS fields once they have all been built.

### Changed
- The secret code is now sent in an `Authorization: Bearer <code>` header instead of in the URL. The `$ID` URL segment has been removed from the `secondhandproductlist` and `updatesecondhandproduct` routes.
- The export and update endpoints are disabled entirely unless a secret is configured. Unauthorised requests now get a proper 401 response instead of the page dying with a plain message.
- Creating the second hand admin group no longer creates a default admin member. The email, first name, surname and password settings are no longer used for this.
- In the CMS, the product title now appears first on the main tab. Price fields are now currency fields, and "Sale Price" is relabelled "Selling for Price".
- Order steps for removing and disabling second hand products no longer expect a log entry class, which gives cleaner order step logs.
- The product group page no longer shows filter links.
- The print view is no longer cached.
- The sold items check task file was renamed, to follow PSR-4.
- The dependencies on `sunnysideup/ecommerce` and `sunnysideup/google_address_field` now require `5.x-dev`.

### Removed
- The `second_hand_admin_user_password` config option, and the ability to set credentials for the admin user.

### Fixed
- Removed unneeded `Convert::raw2sql` calls. Inputs are now handled safely by the ORM or by prepared queries.
- Restoring a product now checks that it exists and is a second hand product. This also fixes a case where a missing product caused an error.
- "Remove from sale" now reports whether the product was actually unpublished.

### Security
- The CMS archive and restore links now carry a security token (CSRF protection). They also check that the user may edit and delete the product, and that it is a second hand product.
- The update endpoints require a valid security token when authenticated by a logged-in session, unless a secret code is used.
- The secret code is compared in a timing-safe way.
- The archive SQL now uses a prepared query. The database name is validated, and the price and user ID are cast to numbers.

### Dependencies
- No lock file changes were provided. `composer.json` now requires `sunnysideup/ecommerce` and `sunnysideup/google_address_field` at `5.x-dev` (previously `*`).

### ⚠️ Review carefully
- **Breaking API change:** clients calling the export or update endpoints must send the secret as a Bearer header. The URL segment is gone. Existing integrations will break until they are updated.
- **Endpoints are off by default** if neither the environment variable nor the `secret_codes` config is set.
- **Security tokens are required** on session-authenticated archive/restore/update requests. Any bookmarked or scripted links without a token will fail with a 403.
- **Default admin member is no longer created.** Check that the group and users still exist as expected.
- **Database schema change:** a new `Notes` field requires `dev/build`.
- **Cache config:** a new cache (`secondHandThrottle`) is added for the throttling.
- The task class file was renamed. The class name may no longer match the filename, which could break autoloading, so verify it.
- Pinning to `5.x-dev` dependencies may affect installs on other branches.


To save time and speed up development, we do not maintain a change log.

Please see commit log on github for changes or contact Sunny Side Up for more information.
