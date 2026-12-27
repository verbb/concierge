# Changelog

## 4.0.7 - 2026-12-28

### Fixed
- Fixed moderators being sent a registration email when a user is added in the control panel.
- Fixed moderators being sent a registration email when a guest enters their email address at a Commerce checkout. The email is now sent if the customer registers when they complete their order.
- Fixed moderators not being sent a registration email when someone registers with the email address of an existing inactive user.

## 4.0.6 - 2026-10-07

### Changed
- Require Verbb Base 3.0.20 or later so shared control-panel layouts use the current asset bundle namespace. ([verbb-base#3](https://github.com/verbb/verbb-base/issues/3))

## 4.0.5 - 2026-10-02

### Changed
- Updated the required version of `verbb/base` to 3.0.19.

## 4.0.4 - 2026-09-30

### Changed
- Route plugin settings through the plugin’s authorized settings controller.

## 4.0.3 - 2026-09-14

### Changed
- Updated documentation for clearer, more consistent guidance.

## 4.0.2 - 2026-09-13

### Changed
- Normalize plugin settings.

## 4.0.1 - 2024-11-01

### Fixed
- Fix moderator emails.

## 4.0.0 - 2024-10-31

### Changed
- Now requires Craft 5.0+.

## 3.0.1 - 2024-11-01

### Fixed
- Fix moderator emails.

## 3.0.0 - 2024-10-31
> {note} The plugin’s package name has changed to `verbb/concierge`. Squeeze will need be updated to 3.0 from a terminal, by running `composer require verbb/concierge && composer remove olivierbon/craft-concierge`.

### Changed
- Migration to `verbb/concierge`.
- Now requires Craft 4.0+.

## Removed
- Removed the ability to moderate users and deactivate by default. Use Craft‘s own **Settings** → **Users** → **Settings** → **Deactivate users by default** to achieve the same feature.
- Removed the Control Panel page for the plugin (no longer needed). Use a Custom Element Source for the User element to achieve the same feature of "Awaiting activation" users.

## 2.1.1 - 2019-01-20
- Changed icon color to match Crat CP.

## 2.1.0 - 2019-01-20
- Added French translation for CP and messages.

## 2.0.0 - 2019-01-17
- Initial release