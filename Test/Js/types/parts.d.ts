/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/*
 * The one name a part file reaches that is not its own: the variable of the closure the consent runtime wraps
 * its parts in. Everything else this module's part may rely on is the consent core's published browser contract
 * (`ExtensionDeps` and the types it names), which the check adds from the core itself.
 */

/** The extension parts this module contributes, by part code */
interface MicrosoftParts {
    'signal-microsoft': ExtensionFactory;
}

declare const parts: MicrosoftParts;
