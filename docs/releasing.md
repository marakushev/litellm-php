# Releasing 0.1.0

The [v0.1.0 release](https://github.com/marakushev/litellm-php/releases/tag/v0.1.0) distributes the two packages as separate archives. The steps below describe how to prepare a release and publish the packages to Packagist.

| Composer package | Distribution repository |
| --- | --- |
| [litellm-php/client](https://packagist.org/packages/litellm-php/client) | [marakushev/litellm-php-client](https://github.com/marakushev/litellm-php-client) |
| [litellm-php/symfony-bundle](https://packagist.org/packages/litellm-php/symfony-bundle) | [marakushev/litellm-symfony-bundle](https://github.com/marakushev/litellm-symfony-bundle) |

1. Run `composer check` and the real-Proxy suite. Review the CI matrix on GitHub, and check documentation, licenses and changelog.
2. Update the changelog and tag the release in the main repository.
3. Build the client and Bundle archives and attach them to a GitHub release for the tag.
4. Split `packages/client` and `packages/bundle` into their respective distribution repositories. Preserve the package metadata and shared documentation added to each distribution repository. Push the release tag in each distribution repository so Packagist can derive the Composer version.
5. Check that Packagist has indexed the tag. Verify each package in a clean Composer project without path repositories or development stability flags.

For reviewable local release directories:

```sh
php tools/build-release.php 0.1.0
```

This creates `dist/client` and `dist/bundle`, adds archive-only version metadata, and does not touch Git. It refuses to overwrite an existing build directory. The generated `dist/` is ignored by Git.
