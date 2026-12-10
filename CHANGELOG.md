# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.0.1] - 10 December 2026
### Fixed
- Region field in Danish billing and shipping addresses is now labelled "Region" instead of "State"
- Postcode field in the Danish shipping address now uses the same "Postcode" label as the billing address
- Added Danish (da_DK) translations for the address field labels

## [1.0.0] - 27 November 2026
### Added
- Initial release: Danish address settings for the Loki Checkout (street name, house number and addition labels, 4-digit postcode mask and placeholder, region label, country grid layout for DK)

### Fixed
- Country-specific address settings now apply only when Denmark is selected
- Migrated to the new address-specific and country-specific layout handles of Loki Checkout

