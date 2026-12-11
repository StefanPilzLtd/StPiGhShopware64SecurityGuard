# Third-party notices

Small adaptations of Shopware's feature-tag compilation and customer logout fixes are included under the MIT license. The checked attribute-access environment retains Shopware Struct/escaping behavior. Upstream references:

- [Quoted feature flag compilation](https://github.com/shopware/shopware/commit/445c6763cc093fbd651e0efaa4150deae4ae60da)
- [Customer logout identity invalidation](https://github.com/shopware/shopware/commit/5cc84ddd817ad0c1d07f9b3c79ab346d50514a77)
- [Closure-only Context callbacks](https://github.com/shopware/shopware/commit/e43423bcc93c618c3036f94c12aa29514da8cf2e) (reference for stricter template-side method restrictions)
- [Shopware 6.4.16 source and license](https://github.com/shopware/shopware/tree/v6.4.16.0)

Additional adaptations in 0.3.0 are based on the supplied `swag/platform-security` 1.0.39 package, authored by shopware AG and declaring MIT in its `composer.json`. Reference archive SHA-256: `ba20f4a04baa091fc5d65711b68191a6797cbabdaa94d48c3d63ce9c3ca225e6`. Adapted concepts/code: NEXT-22891 (newsletter route), NEXT-23325 (combined quantity validator/error), NEXT-24679 (SQL handler), NEXT-32889 (state-machine ACL), NEXT-37140 (bounded search), NEXT-40390 (recovery route), and NEXT-24667 (separate SEO callback extension). Changes use decorators/listeners, channel-aware configuration, preserved DI options, bounded Unicode input without search logging, and the project's existing closure-only policy. No complete official plugin, bootstrap class shadows, server configuration or Administration assets are redistributed.

The original Shopware license notice and additional author attribution are retained below:

```text
Copyright 2019 shopware AG
Copyright shopware AG (SwagPlatformSecurity adaptations)

Permission is hereby granted, free of charge, to any person obtaining a copy of this software and associated
documentation files (the "Software"), to deal in the Software without restriction, including without limitation the
rights to use, copy, modify, merge, publish, distribute, sublicense, and/or sell copies of the Software, and to permit
persons to whom the Software is furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR IMPLIED, INCLUDING BUT NOT LIMITED TO
THE WARRANTIES OF MERCHANTABILITY, FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER LIABILITY, WHETHER IN AN ACTION OF CONTRACT,
TORT OR OTHERWISE, ARISING FROM, OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE SOFTWARE.
```

No SDK, Twig, Symfony, Guzzle, browser or PHP runtime is bundled. Those projects retain their own licenses.
