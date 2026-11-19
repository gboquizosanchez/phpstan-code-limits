<div align="center">

<img src="https://raw.githubusercontent.com/twitter/twemoji/master/assets/svg/1f4cf.svg" width="100" alt="Code Limits">

# `gboquizosanchez/phpstan-code-limits`

**Size, layout and expression limits for PHP code, as PHPStan rules**

[![Latest Stable Version](https://img.shields.io/packagist/v/gboquizosanchez/phpstan-code-limits.svg)](https://packagist.org/packages/gboquizosanchez/phpstan-code-limits)
[![Total Downloads](https://img.shields.io/packagist/dt/gboquizosanchez/phpstan-code-limits.svg)](https://packagist.org/packages/gboquizosanchez/phpstan-code-limits)
[![PHP](https://img.shields.io/badge/PHP-%5E8.4-777BB4?logo=php&logoColor=white)](https://packagist.org/packages/gboquizosanchez/phpstan-code-limits)
[![License: MIT](https://img.shields.io/badge/License-MIT-22C55E.svg)](LICENSE.md)
[![PHPStan](https://img.shields.io/badge/PHPStan-Level%20max-blue)](https://phpstan.org/)
[![Tests](https://img.shields.io/badge/Tests-Pest%20v5-9C27B0)](https://pestphp.com/)

---

*Too many parameters, a 120-character signature, a non-static closure?*
*`composer test` fails until it is fixed.*

</div>

---

## Why code limits?

Style rules written in a guide get skipped, and reviewing them by hand is slow. This extension turns
each limit into a regular PHPStan error with its own identifier, so the gate fails and whoever wrote
the code fixes it before review.

| Problem                                   | Without code limits         | With code limits                          |
|-------------------------------------------|-----------------------------|-------------------------------------------|
| A method grows to 6 parameters            | ❌ Spotted in review, maybe | ✅ `codeLimits.params` fails the analysis |
| A long signature on a single line         | ❌ Reformatted by hand      | ✅ `codeLimits.signature` points at it    |
| A closure that could be `static`          | ❌ Nobody notices           | ✅ `codeLimits.closureStatic`             |
| A function nobody can follow anymore      | ❌ Grows until it breaks    | ✅ Cognitive complexity capped at 15      |
| One rule does not fit a folder            | ❌ Ad hoc exceptions        | ✅ PHPStan's own `ignoreErrors`           |

---

## Version compatibility

| Package | PHPStan | PHP  |
|---------|---------|------|
| 1.x     | 2.x     | ^8.4 |

---

## 🚀 Features

- **One identifier per limit**: every error is `codeLimits.<rule>`, so each limit can be ignored on its own.
- **Configurable numbers and words**: parameters, returns, methods, line length and the American spelling list are PHPStan parameters.
- **Cognitive complexity included**: ships [`tomasvotruba/cognitive-complexity`](https://github.com/TomasVotruba/cognitive-complexity) with a function limit of 15.
- **One line of setup**: `code-limits-install` writes a single include into your `phpstan.neon`, with or without `phpstan/extension-installer`.
- **Laravel preset**: skips `config/` and the skeleton's path concatenations out of the box.
- **Dev only**: `--dev` dependency, nothing runs in production.

---

## 📦 Installation

```bash
composer require --dev gboquizosanchez/phpstan-code-limits
```

Then add the configuration to your `phpstan.neon`:

```bash
vendor/bin/code-limits-install
```

It writes the one line your `phpstan.neon` needs from this package, chosen for your project:

| Project                                          | Included file             |
|--------------------------------------------------|---------------------------|
| With `phpstan/extension-installer`               | `complexity.neon`         |
| With `phpstan/extension-installer`, Laravel      | `laravel.neon`            |
| Without `phpstan/extension-installer`            | `standalone.neon`         |
| Without `phpstan/extension-installer`, Laravel   | `standalone-laravel.neon` |

A project is Laravel when it has an `artisan` file. Lines written by older versions are replaced, and
running it again changes nothing.

The cognitive complexity limit has to come from that line: `tomasvotruba/cognitive-complexity` loads
its own defaults (function 9, class 40) after this extension, and with
[`phpstan/extension-installer`](https://github.com/phpstan/extension-installer) the extensions are
already loaded, so including them again would fail.

### Laravel preset

The Laravel entry points also skip the files the framework writes for you:

- `config/*`: every limit, since Laravel and `vendor:publish` write these files.
- `bootstrap/app.php` and `public/index.php`: `codeLimits.concat`, for the skeleton's
  `__DIR__.'/../...'` paths.

Those paths are resolved from the current working directory, so run PHPStan from the project root,
as `composer test` and IDEs do.

---

## 📋 Limits

| Identifier                   | Limit                                                                                                                                         |
|------------------------------|-----------------------------------------------------------------------------------------------------------------------------------------------|
| `codeLimits.params`          | At most 3 parameters per function or method. Promoted constructor parameters of a readonly class do not count.                                |
| `codeLimits.returns`         | At most 3 return statements per function or method.                                                                                           |
| `codeLimits.methods`         | At most 20 methods per class-like.                                                                                                            |
| `codeLimits.signature`       | A signature longer than 80 characters has one parameter per line with a trailing comma; a shorter one stays on one line.                      |
| `codeLimits.promotedCtor`    | A constructor with promoted properties has one parameter per line with a trailing comma.                                                      |
| `codeLimits.throw`           | `throw_if()` / `throw_unless()` on one line when it fits in 80 characters, otherwise one argument per line; condition and message stay inline. |
| `codeLimits.matchArm`        | A `match` arm with several conditions has one condition per line with a trailing comma.                                                       |
| `codeLimits.tuple`           | No returning an array just to destructure it with `[$a, $b] = ...`.                                                                           |
| `codeLimits.foreach`         | `foreach` iterates over a variable, a property or a single call, and its header fits in 80 characters.                                        |
| `codeLimits.nestedArgs`      | No two or more nested call levels in arguments, unless the statement fits in 80 characters.                                                   |
| `codeLimits.closureStatic`   | Closures and arrow functions are `static` unless they use `$this` or are bound by the framework.                                              |
| `codeLimits.closureUseOrder` | `use (...)` variables are ordered by first usage in the body.                                                                                 |
| `codeLimits.concat`          | String interpolation or `sprintf()` instead of `.` concatenation.                                                                             |
| `codeLimits.ellipsis`        | Three ASCII dots `...` instead of the single ellipsis character (U+2026).                                                                     |
| `codeLimits.transChoice`     | `trans_choice()` with replacements: one argument per line with a trailing comma, not `trans_choice('k', $n, ['count' => $n])`.                |
| `codeLimits.longCall`        | `sprintf()`, `__()`, `trans()` or `trans_choice()` with 2+ arguments on a line over 80 characters: one argument per line with a trailing comma.|
| `codeLimits.arraySpread`     | An array with a spread and 2+ items is written one item per line with a trailing comma: not `[...$a, ...$b]` on one line.                      |
| `codeLimits.spelling`        | American spelling in comments, strings and code, from a configurable list: `colour` becomes `color`.                               |
| `codeLimits.docblockShape`   | An array shape in a docblock is written one key per line with a trailing comma, unless it has up to 3 keys and fits in 80 characters.|
| `codeLimits.docblockRedundant` | A docblock repeats the code: `@return`, `@param` or `@var` equal to the native type, `@throws Throwable`, a description made of the name.|
| `codeLimits.docblockProse`   | A docblock is not prose that narrates the code: none without tags, and one line of text at most before the tags. A kept one needs an ignore with its reason.|
| `codeLimits.docblockInherited` | `@return`, `@param` or `@var` with the same type the parent class or interface already declares: PHPStan inherits it.                                     |
| `complexity.functionLike`    | Cognitive complexity of a function or method at most 15.                                                                                      |

---

## ⚙️ Configuration

The numbers are configurable:

```neon
parameters:
    codeLimits:
        maxParameters: 3
        maxReturns: 3
        maxMethods: 20
        maxLineLength: 80
    cognitive_complexity:
        function: 15 # after the code-limits include
```

`codeLimits.spelling` ships about 1,200 British => American forms, built from hand-written stems and
the suffixes each group accepts (`colour`, `colourful`, `organisation`, `analysed`, `centred`,
`travelling`...). Words that only look British (`otherwise`, `exercise`, `promise`, `analyses`) are never
matched, and pairs that American English also accepts (`cancelled`, `grey`, `judgement`) are left out.
In comments and strings a word matches as a whole word, in any case. Names, variables and namespaces
are split into words first (`getColourName`, `COLOUR_CODE`, `$colour`), so each word is checked on its own.
A comment or string with a letter with a diacritic (`é`, `ç`, `ñ`...) or one of the words of
`spellingForeignWords` (`le`, `un`, `des`, `pour`, `vous`... by default) is taken as not English and is
not checked; it is a heuristic, not a language detector, so a short text with none of them is still
checked. The files of the translations of every locale but `en` (`lang/fr/*`, `resources/lang/de/*`) are skipped
whole, by the regular expressions of `spellingSkipPaths`. Names in `use` imports are skipped, since they come from other packages; calls to a method or a function
of a package that is spelled the British way are reported, so turn that word off with `spellingSkip`. Add pairs, or turn defaults off, per project:

```neon
parameters:
    codeLimits:
        spellingAdd:
            cancelled: canceled
        spellingSkip:
            - centre
```

`codeLimits.longCall` covers a closed list of functions, a parameter you can change:

```neon
parameters:
    codeLimits:
        longCallFunctions:
            - sprintf
            - __
            - trans
            - trans_choice
            - vsprintf
```

Write the key as `longCallFunctions!` to replace the list instead of adding to it.

Turn a limit off, everywhere or for some paths, with PHPStan's own `ignoreErrors`:

```neon
parameters:
    ignoreErrors:
        -
            identifier: codeLimits.concat
            paths:
                - config/*
```

---

## 🧪 Testing

```bash
composer test
```

---

## Contributing

Contributions are welcome!

- 🐛 **Report bugs** via [GitHub Issues](https://github.com/gboquizosanchez/phpstan-code-limits/issues/new)
- 💡 **Suggest features** or improvements
- 🔧 **Submit pull requests** with fixes or enhancements

---

## Credits

- **Author**: [Germán Boquizo Sánchez](mailto:germanboquizosanchez@gmail.com)

---

## 📄 License

This package is open-source software licensed under the [MIT License](LICENSE.md).
